<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthy Pets - Cita Agendada</title>
    <!-- Hojas de estilo -->
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/citaex.css') }}">
    <!-- Iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="app-container">
    @include('partials.sidebar', ['activo' => 'agendar'])

    <!-- Contenido Principal -->
    <main class="main-content">
        <div class="success-container">
            <div class="success-card tarjeta">

                <!-- Círculo de verificación -->
                <div class="check-circle">
                    <i class="fa-solid fa-check"></i>
                </div>

                <h1>¡Cita agendada con éxito!</h1>

                @if (session('cita_creada'))
                    <p class="mensaje-exito">{{ session('cita_creada') }}</p>
                @else
                    <p class="mensaje-exito">Estos son los datos de la cita.</p>
                @endif

                @if ($ultimaCita)
                    <dl class="resumen-cita">
                        <div>
                            <dt><i class="fa-solid fa-paw"></i> Paciente</dt>
                            <dd>{{ $ultimaCita->mascota_nombre }} ({{ $ultimaCita->especie }})</dd>
                        </div>
                        @if ($ultimaCita->dueno_nombre)
                            <div>
                                <dt><i class="fa-regular fa-user"></i> Dueño</dt>
                                <dd>
                                    @if ($ultimaCita->id_cliente)<span class="cliente-id-chico">{{ \App\Models\Cliente::folio($ultimaCita->id_cliente) }}</span>@endif
                                    {{ $ultimaCita->dueno_nombre }} {{ $ultimaCita->dueno_apellidos }}@if ($ultimaCita->dueno_telefono) · {{ $ultimaCita->dueno_telefono }}@endif
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt><i class="fa-solid fa-notes-medical"></i> Servicio</dt>
                            <dd>{{ $ultimaCita->nombre_servicio }}</dd>
                        </div>
                        <div>
                            <dt><i class="fa-solid fa-user-doctor"></i> Veterinario</dt>
                            <dd>Dr(a). {{ $ultimaCita->vet_nombre }} {{ $ultimaCita->vet_apellidos }}</dd>
                        </div>
                        <div>
                            <dt><i class="fa-regular fa-calendar"></i> Fecha y hora</dt>
                            <dd>{{ \Carbon\Carbon::parse($ultimaCita->fecha_hora)->format('d/m/Y h:i A') }}</dd>
                        </div>
                        <div>
                            <dt><i class="fa-regular fa-circle-dot"></i> Estado</dt>
                            <dd><span class="insignia insignia-ambar">{{ \App\Models\Cita::ESTADOS[$ultimaCita->estado] ?? ucfirst($ultimaCita->estado) }}</span></dd>
                        </div>
                    </dl>
                @endif

                @if ($ultimaCita)
                    <!-- Recordatorio por WhatsApp y comprobante -->
                    <div class="acciones-extra-cita">
                        @if ($whatsapp)
                            <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-whatsapp">
                                <i class="fa-brands fa-whatsapp"></i> Mandar confirmación por WhatsApp
                            </a>
                        @else
                            <span class="sin-telefono"><i class="fa-brands fa-whatsapp"></i> Sin teléfono del dueño para mandar recordatorio</span>
                        @endif
                        <a href="{{ route('citas.comprobante', $ultimaCita->id_cita) }}" target="_blank" class="btn btn-secundario">
                            <i class="fa-solid fa-print"></i> Imprimir comprobante
                        </a>
                    </div>
                @endif

                <div class="acciones-cita">
                    <a href="{{ route('citas') }}" class="btn btn-primario">Ver mis citas</a>
                    <a href="{{ route('home') }}" class="btn btn-secundario">Agendar otra cita</a>
                    @if ($ultimaCita)
                        <a href="{{ route('pacientes.show', $ultimaCita->id_mascota) }}" class="btn btn-secundario">Ver expediente</a>
                    @else
                        <a href="{{ route('agenda') }}" class="btn btn-secundario">Ir a la agenda</a>
                    @endif
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>
