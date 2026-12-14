<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    /**
     * GET /clientes/buscar?q=HP-0001 (o teléfono, dueño o mascota)
     * Lo usa el formulario de agendar para encontrar al cliente antes de darlo de alta otra vez.
     */
    public function buscar(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json([
            'clientes' => Cliente::buscar((string) $request->query('q', ''))->values(),
        ]);
    }
}
