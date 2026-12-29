<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SchoolSetting;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function index(): View
    {
        $sucursales = Sucursal::withCount(['students', 'users'])
            ->with(['settings'])
            ->orderBy('id')
            ->get();

        $directorRole = Role::where('slug', 'director')->first();

        $admins = User::with(['role', 'sucursal'])
            ->when($directorRole, fn ($q) => $q->where('role_id', $directorRole->id))
            ->whereNotNull('sucursal_id')
            ->orderBy('sucursal_id')
            ->orderBy('id')
            ->get();

        return view('superadmin', [
            'sucursales' => $sucursales,
            'admins' => $admins,
        ]);
    }

    public function storeSucursal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'receipt_prefix' => ['nullable', 'string', 'max:20'],
            // Optional initial admin creation
            'admin_name' => ['nullable', 'string', 'max:120'],
            'admin_email' => ['nullable', 'email', 'max:160', 'unique:users,email'],
            'admin_password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'nombre.required' => 'Ingresa el nombre de la sucursal.',
            'admin_email.unique' => 'Ya existe una cuenta con ese correo electrónico.',
            'admin_password.min' => 'La contraseña del admin debe tener al menos 8 caracteres.',
        ]);

        if (! empty($validated['admin_email']) && empty($validated['admin_password'])) {
            return back()->withInput()->withErrors([
                'admin_password' => 'Ingresa una contraseña para el admin inicial.',
            ]);
        }

        $sucursal = DB::transaction(function () use ($validated) {
            $baseSlug = Str::slug($validated['nombre']) ?: 'sucursal';
            $slug = $baseSlug;
            $counter = 2;
            while (Sucursal::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $sucursal = Sucursal::create([
                'nombre' => trim($validated['nombre']),
                'slug' => $slug,
                'telefono' => trim($validated['telefono'] ?? '') ?: null,
                'email' => trim($validated['email'] ?? '') ?: null,
                'direccion' => trim($validated['direccion'] ?? '') ?: null,
                'estado' => 'Activa',
            ]);

            $prefix = trim($validated['receipt_prefix'] ?? '');
            if ($prefix === '') {
                $code = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $slug) ?: 'EB', 0, 3));
                $prefix = "{$code}-" . date('Y') . '-';
            }

            SchoolSetting::withoutGlobalScopes()->create([
                'sucursal_id' => $sucursal->id,
                'school_name' => $sucursal->nombre,
                'contact_email' => $sucursal->email ?: 'contacto@easybase.edu',
                'contact_phone' => $sucursal->telefono ?: '0000000000',
                'cutoff_day' => 'Cada 4 semanas hábiles',
                'late_fee_policy' => '10% tras vencimiento',
                'receipt_prefix' => $prefix,
                'plan_name' => 'Sucursal EasyBase',
                'migration_status' => 'Sucursal nueva lista',
                'training_progress' => 'Pendiente',
                'next_folio_number' => 1001,
            ]);

            if (! empty($validated['admin_email']) && ! empty($validated['admin_password'])) {
                $directorRole = Role::where('slug', 'director')->firstOrFail();
                User::create([
                    'sucursal_id' => $sucursal->id,
                    'role_id' => $directorRole->id,
                    'name' => trim($validated['admin_name'] ?? '') ?: "Admin {$sucursal->nombre}",
                    'email' => trim($validated['admin_email']),
                    'password' => $validated['admin_password'],
                    'status' => 'Activo',
                    'email_verified_at' => now(),
                ]);
            }

            return $sucursal;
        });

        return redirect()->route('superadmin.index')->with('status', "Sucursal '{$sucursal->nombre}' creada correctamente.");
    }

    public function toggleSucursal(Sucursal $sucursal): RedirectResponse
    {
        $nuevoEstado = $sucursal->estado === 'Activa' ? 'Inactiva' : 'Activa';
        $sucursal->update(['estado' => $nuevoEstado]);

        return redirect()->route('superadmin.index')->with('status', "Sucursal '{$sucursal->nombre}' ahora está {$nuevoEstado}.");
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sucursal_id' => ['required', 'integer', 'exists:sucursales,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ], [
            'sucursal_id.required' => 'Selecciona una sucursal.',
            'email.unique' => 'Ya existe una cuenta registrada con ese correo.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        $directorRole = Role::where('slug', 'director')->firstOrFail();

        $admin = User::create([
            'sucursal_id' => (int) $validated['sucursal_id'],
            'role_id' => $directorRole->id,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'password' => $validated['password'],
            'status' => 'Activo',
            'email_verified_at' => now(),
        ]);

        return redirect()->route('superadmin.index')->with('status', "Admin '{$admin->name}' creado y asignado a su sucursal.");
    }

    public function toggleAdmin(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            abort(403);
        }

        $nuevoEstado = $user->status === 'Activo' ? 'Inactivo' : 'Activo';
        $user->update(['status' => $nuevoEstado]);

        return redirect()->route('superadmin.index')->with('status', "Cuenta '{$user->name}' marcada como {$nuevoEstado}.");
    }
}
