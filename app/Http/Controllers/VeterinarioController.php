<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class VeterinarioController extends Controller
{
    public function create()
    {
        return view('nuevoUS');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'especialidad' => ['required', 'string', 'max:100'],
            'telefono' => ['required', 'digits:10'],
            'email' => ['required', 'email', 'max:150', 'unique:veterinario,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'dias_trabajo' => ['nullable', 'array'],
            'dias_trabajo.*' => ['integer', 'between:1,7'],
            'hora_entrada' => ['nullable', 'required_with:dias_trabajo', 'date_format:H:i'],
            'hora_salida' => ['nullable', 'required_with:dias_trabajo', 'date_format:H:i', 'after:hora_entrada'],
        ], [
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.digits' => 'El teléfono debe tener exactamente 10 dígitos (solo números).',
            'email.unique' => 'Ya existe una cuenta con ese correo.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'hora_entrada.required_with' => 'Si es doctor, escribe su hora de entrada.',
            'hora_salida.required_with' => 'Si es doctor, escribe su hora de salida.',
            'hora_salida.after' => 'La hora de salida debe ser después de la de entrada.',
        ]);

        // si marcó días es doctor; si no, es una cuenta de empleado
        $dias = collect($data['dias_trabajo'] ?? [])->map(fn ($dia) => (int) $dia)->unique()->sort()->values();

        DB::table('veterinario')->insert([
            'nombre' => $data['nombre'],
            'apellidos' => $data['apellidos'],
            'especialidad' => $data['especialidad'],
            'telefono' => $data['telefono'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'dias_trabajo' => $dias->isNotEmpty() ? $dias->implode(',') : null,
            'hora_entrada' => $dias->isNotEmpty() ? $data['hora_entrada'].':00' : null,
            'hora_salida' => $dias->isNotEmpty() ? $data['hora_salida'].':00' : null,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Veterinario registrado correctamente. Ya puedes iniciar sesión.');
    }
}
