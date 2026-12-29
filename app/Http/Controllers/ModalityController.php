<?php

namespace App\Http\Controllers;

use App\Models\Modality;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ModalityController extends Controller
{
    private function ensureCanManage(): void
    {
        $user = Auth::user();
        $user?->loadMissing('role.permissions');
        if (! $user || (! $user->hasPermission('niveles') && ! $user->hasPermission('alumnos'))) {
            abort(403, 'No tienes privilegios para gestionar modalidades.');
        }
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureCanManage();

        $sucursalId = Auth::user()?->sucursal_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('modalities', 'name')->where('sucursal_id', $sucursalId)],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Ingresa el nombre de la modalidad.',
            'name.unique' => 'Ya existe una modalidad con ese nombre.',
        ]);

        $modality = Modality::create([
            'name' => trim($validated['name']),
            'description' => trim($validated['description'] ?? '') ?: null,
        ]);

        return response()->json([
            'message' => "Modalidad '{$modality->name}' agregada correctamente.",
            'modality' => $modality,
        ], 201);
    }

    public function update(Request $request, Modality $modality): JsonResponse
    {
        $this->ensureCanManage();

        $sucursalId = Auth::user()?->sucursal_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('modalities', 'name')->where('sucursal_id', $sucursalId)->ignore($modality->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.unique' => 'Ya existe otra modalidad con ese nombre.',
        ]);

        $modality->update([
            'name' => trim($validated['name']),
            'description' => trim($validated['description'] ?? '') ?: null,
        ]);

        return response()->json([
            'message' => "Modalidad '{$modality->name}' actualizada.",
        ]);
    }

    public function destroy(Modality $modality): JsonResponse
    {
        $this->ensureCanManage();

        if ($modality->students()->exists()) {
            return response()->json([
                'message' => "No se puede eliminar '{$modality->name}' porque tiene alumnos asignados.",
            ], 422);
        }

        $name = $modality->name;
        $modality->delete();

        return response()->json([
            'message' => "Modalidad '{$name}' eliminada.",
        ]);
    }
}
