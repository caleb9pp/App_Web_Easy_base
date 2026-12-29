<?php

namespace App\Http\Controllers;

use App\Models\ContactRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactRequestController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'school' => ['required', 'string', 'max:140'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'students' => ['required', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => 'Ingresa tu nombre completo.',
            'school.required' => 'Ingresa el nombre de tu escuela.',
            'email.required' => 'Ingresa un correo electrónico válido.',
            'phone.required' => 'Ingresa un teléfono de contacto.',
            'students.required' => 'Selecciona la cantidad aproximada de alumnos.',
            'message.required' => 'Cuéntanos qué te gustaría mejorar primero.',
        ]);

        $contact = ContactRequest::create([
            'name' => trim($validated['name']),
            'school_name' => trim($validated['school']),
            'email' => trim($validated['email']),
            'phone' => trim($validated['phone']),
            'students_range' => $validated['students'],
            'message' => trim($validated['message']),
            'status' => 'Nuevo',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Solicitud guardada para {$contact->name} ({$contact->school_name}). Te contactaremos a la brevedad.",
                'contact_request' => $contact,
            ], 201);
        }

        return back()->with('contact_success', "Solicitud guardada para {$contact->name} ({$contact->school_name}).");
    }
}
