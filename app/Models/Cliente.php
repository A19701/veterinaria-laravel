<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Cliente extends Model
{
    protected $table = 'cliente';

    protected $primaryKey = 'id_cliente';

    public $timestamps = false;

    /**
     * Letras con las que empieza el ID de cliente (HP-0001).
     */
    public const PREFIJO = 'HP-';

    protected $fillable = [
        'nombre',
        'apellidos',
        'telefono',
    ];

    public function mascotas(): HasMany
    {
        return $this->hasMany(MascotaPaciente::class, 'id_cliente', 'id_cliente');
    }

    /**
     * ID que ve la clínica y el cliente: 7 => "HP-0007".
     */
    public static function folio(?int $idCliente): ?string
    {
        return $idCliente ? self::PREFIJO.str_pad((string) $idCliente, 4, '0', STR_PAD_LEFT) : null;
    }

    /**
     * Si el texto es un ID de cliente ("HP-0007", "hp7", "HP 07") regresa el número, si no null.
     */
    public static function idDesdeFolio(string $texto): ?int
    {
        if (preg_match('/^\s*hp[\s\-]*0*(\d+)\s*$/i', $texto, $partes)) {
            return (int) $partes[1];
        }

        return null;
    }

    /**
     * Deja solo los dígitos del teléfono; si no son 10 regresa null.
     */
    public static function limpiarTelefono(?string $telefono): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $telefono);

        return strlen($digitos) === 10 ? $digitos : null;
    }

    /**
     * Busca clientes por ID (HP-0001), teléfono, nombre del dueño o nombre de una de sus mascotas.
     *
     * @return Collection<int, array{id: int, folio: string, nombre: string, telefono: string|null, mascotas: array<int, array{id: int, nombre: string, especie: string, raza: string|null}>}>
     */
    public static function buscar(string $texto, int $limite = 8): Collection
    {
        $texto = trim($texto);
        if ($texto === '') {
            return collect();
        }

        $consulta = DB::table('cliente')->select('cliente.*');
        $idCliente = self::idDesdeFolio($texto);
        $digitos = preg_replace('/\D/', '', $texto);

        if ($idCliente) {
            $consulta->where('cliente.id_cliente', $idCliente);
        } elseif (strlen($digitos) >= 4 && strlen($digitos) === strlen(preg_replace('/[\s\-()]/', '', $texto))) {
            $consulta->where('cliente.telefono', 'like', '%'.$digitos.'%');
        } else {
            $patron = '%'.mb_strtolower($texto).'%';
            $consulta->where(function ($busqueda) use ($patron) {
                $busqueda->whereRaw("LOWER(cliente.nombre || ' ' || cliente.apellidos) LIKE ?", [$patron])
                    ->orWhereExists(function ($mascotas) use ($patron) {
                        $mascotas->select(DB::raw(1))
                            ->from('mascota_paciente')
                            ->whereColumn('mascota_paciente.id_cliente', 'cliente.id_cliente')
                            ->whereRaw('LOWER(mascota_paciente.nombre) LIKE ?', [$patron]);
                    });
            });
        }

        $clientes = $consulta->orderBy('cliente.nombre')->limit($limite)->get();

        return $clientes->map(fn ($cliente) => self::paraMostrar($cliente));
    }

    /**
     * Un cliente con sus mascotas, en el formato que usa el formulario de agendar.
     *
     * @return array{id: int, folio: string, nombre: string, telefono: string|null, mascotas: array<int, array{id: int, nombre: string, especie: string, raza: string|null}>}|null
     */
    public static function paraMostrar(object|int|null $cliente): ?array
    {
        if (is_int($cliente)) {
            $cliente = DB::table('cliente')->where('id_cliente', $cliente)->first();
        }

        if (! $cliente) {
            return null;
        }

        $mascotas = DB::table('mascota_paciente')
            ->where('id_cliente', $cliente->id_cliente)
            ->orderBy('nombre')
            ->get(['id_mascota', 'nombre', 'especie', 'raza'])
            ->map(fn ($mascota) => [
                'id' => (int) $mascota->id_mascota,
                'nombre' => $mascota->nombre,
                'especie' => $mascota->especie,
                'raza' => $mascota->raza,
            ])
            ->all();

        return [
            'id' => (int) $cliente->id_cliente,
            'folio' => self::folio((int) $cliente->id_cliente),
            'nombre' => trim($cliente->nombre.' '.$cliente->apellidos),
            'telefono' => $cliente->telefono,
            'mascotas' => $mascotas,
        ];
    }

    /**
     * Regresa el cliente que ya existe con ese teléfono, o lo da de alta.
     * Sin teléfono, se reutiliza un cliente con el mismo nombre completo solo si ya tiene esa mascota
     * (así no se duplica, pero tampoco se juntan dos personas distintas que se llaman igual).
     */
    public static function encontrarOCrear(string $nombreCompleto, ?string $telefono, string $nombreMascota, string $especie): int
    {
        $telefono = self::limpiarTelefono($telefono);

        if ($telefono) {
            $existente = DB::table('cliente')->where('telefono', $telefono)->value('id_cliente');
            if ($existente) {
                return (int) $existente;
            }
        } else {
            $existente = DB::table('cliente')
                ->whereRaw("LOWER(TRIM(cliente.nombre || ' ' || cliente.apellidos)) = ?", [mb_strtolower(self::normalizarEspacios($nombreCompleto))])
                ->whereExists(function ($mascotas) use ($nombreMascota, $especie) {
                    $mascotas->select(DB::raw(1))
                        ->from('mascota_paciente')
                        ->whereColumn('mascota_paciente.id_cliente', 'cliente.id_cliente')
                        ->whereRaw('LOWER(mascota_paciente.nombre) = ?', [mb_strtolower(trim($nombreMascota))])
                        ->whereRaw('LOWER(mascota_paciente.especie) = ?', [mb_strtolower(trim($especie))]);
                })
                ->value('id_cliente');

            if ($existente) {
                return (int) $existente;
            }
        }

        $partes = explode(' ', self::normalizarEspacios($nombreCompleto), 2);

        return DB::table('cliente')->insertGetId([
            'nombre' => $partes[0],
            'apellidos' => $partes[1] ?? '',
            'telefono' => $telefono,
        ], 'id_cliente');
    }

    /**
     * Mascota del cliente con ese nombre y especie, o null si no la tiene.
     */
    public static function mascotaExistente(int $idCliente, string $nombreMascota, string $especie): ?int
    {
        $idMascota = DB::table('mascota_paciente')
            ->where('id_cliente', $idCliente)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower(trim($nombreMascota))])
            ->whereRaw('LOWER(especie) = ?', [mb_strtolower(trim($especie))])
            ->orderBy('id_mascota')
            ->value('id_mascota');

        return $idMascota ? (int) $idMascota : null;
    }

    private static function normalizarEspacios(string $texto): string
    {
        return preg_replace('/\s+/', ' ', trim($texto));
    }
}
