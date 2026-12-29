<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function updateSettings(Request $request): JsonResponse
    {
        $this->authorizeModule('configuracion');

        $validated = $request->validate([
            'schoolName' => ['required', 'string', 'max:120'],
            'contactEmail' => ['required', 'email', 'max:160'],
            'contactPhone' => ['required', 'string', 'max:40'],
            'cutoffDay' => ['required', 'string', 'max:60'],
            'receiptPrefix' => ['required', 'string', 'max:20'],
            'lateFee' => ['required', 'string', 'max:120'],
        ]);

        $settings = SchoolSetting::firstOrFail();
        $settings->update([
            'school_name' => trim($validated['schoolName']),
            'contact_email' => trim($validated['contactEmail']),
            'contact_phone' => trim($validated['contactPhone']),
            'cutoff_day' => trim($validated['cutoffDay']),
            'receipt_prefix' => trim($validated['receiptPrefix']),
            'late_fee_policy' => trim($validated['lateFee']),
        ]);

        return response()->json([
            'message' => 'Las reglas operativas de la escuela han sido guardadas en MySQL.',
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $this->authorizeModule('configuracion');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'roleId' => ['required', 'integer', Rule::exists('roles', 'id')->where(fn ($q) => $q->where('slug', '!=', 'super_admin'))],
            'status' => ['required', 'in:Activo,Inactivo'],
        ], [
            'email.unique' => 'Ya existe una cuenta registrada con ese correo.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        $user = User::create([
            'sucursal_id' => Auth::user()->sucursal_id,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'password' => $validated['password'],
            'role_id' => $validated['roleId'],
            'status' => $validated['status'],
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'message' => "Cuenta creada para {$user->name}. Ya puede iniciar sesión.",
        ], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $this->authorizeModule('configuracion');

        if ((int) $user->sucursal_id !== (int) Auth::user()->sucursal_id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'roleId' => ['required', 'integer', Rule::exists('roles', 'id')->where(fn ($q) => $q->where('slug', '!=', 'super_admin'))],
            'status' => ['required', 'in:Activo,Inactivo'],
        ]);

        if ($user->id === Auth::id() && $validated['status'] !== 'Activo') {
            return response()->json([
                'message' => 'No puedes desactivar tu propia cuenta mientras tienes sesión iniciada.',
            ], 422);
        }

        $directorRole = Role::where('slug', 'director')->first();
        if ($directorRole && $user->role_id === $directorRole->id) {
            $changingRoleOrStatus = ((int) $validated['roleId'] !== $directorRole->id) || $validated['status'] !== 'Activo';
            $activeDirectors = User::where('sucursal_id', Auth::user()->sucursal_id)
                ->where('role_id', $directorRole->id)
                ->where('status', 'Activo')
                ->where('id', '!=', $user->id)
                ->count();

            if ($changingRoleOrStatus && $activeDirectors === 0) {
                return response()->json([
                    'message' => 'Debe permanecer al menos un usuario activo en Dirección General en esta sucursal.',
                ], 422);
            }
        }

        $data = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'role_id' => $validated['roleId'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $user->update($data);

        return response()->json([
            'message' => "Se actualizó la cuenta de {$user->name}.",
        ]);
    }

    public function destroyUser(User $user): JsonResponse
    {
        $this->authorizeModule('configuracion');

        if ((int) $user->sucursal_id !== (int) Auth::user()->sucursal_id) {
            abort(404);
        }

        if ($user->id === Auth::id()) {
            return response()->json([
                'message' => 'No puedes eliminar tu propia cuenta activa.',
            ], 422);
        }

        $directorRole = Role::where('slug', 'director')->first();
        if ($directorRole && $user->role_id === $directorRole->id) {
            $otherDirectors = User::where('sucursal_id', Auth::user()->sucursal_id)
                ->where('role_id', $directorRole->id)
                ->where('status', 'Activo')
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherDirectors === 0) {
                return response()->json([
                    'message' => 'Debe permanecer al menos un administrador activo en esta sucursal.',
                ], 422);
            }
        }

        $name = $user->name;
        $user->delete();

        return response()->json([
            'message' => "La cuenta de {$name} fue eliminada.",
        ]);
    }

    public function updatePermissions(Request $request): JsonResponse
    {
        $this->authorizeModule('configuracion');

        $validated = $request->validate([
            'matrix' => ['required', 'array'],
            'matrix.*.permissionId' => ['required', 'integer', 'exists:permissions,id'],
            'matrix.*.roles' => ['required', 'array'],
        ]);

        DB::transaction(function () use ($validated) {
            $rolesBySlug = Role::where('slug', '!=', 'super_admin')->get()->keyBy('slug');
            $configPerm = Permission::where('module_key', 'configuracion')->first();

            foreach ($validated['matrix'] as $row) {
                $permissionId = (int) $row['permissionId'];
                foreach ($row['roles'] as $slug => $allowed) {
                    $role = $rolesBySlug->get($slug);
                    if (! $role) {
                        continue;
                    }

                    $isAllowed = (bool) $allowed;
                    if ($slug === 'director' && $configPerm && $permissionId === $configPerm->id) {
                        $isAllowed = true;
                    }

                    DB::table('permission_role')->updateOrInsert(
                        ['role_id' => $role->id, 'permission_id' => $permissionId],
                        ['allowed' => $isAllowed, 'updated_at' => now()]
                    );
                }
            }
        });

        return response()->json([
            'message' => 'La matriz de privilegios por rol se guardó en la base de datos.',
        ]);
    }
}
