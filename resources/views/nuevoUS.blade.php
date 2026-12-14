<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registro - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="{{ asset('css/nuevoUS.css') }}">
  <!-- Iconos -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-body">

  <div class="auth-wrapper registro">
    <!-- Lado Izquierdo: marca y logo -->
    <div class="auth-marca">
      <i class="fa-solid fa-paw huella huella-1"></i>
      <i class="fa-solid fa-paw huella huella-2"></i>
      <i class="fa-solid fa-paw huella huella-3"></i>

      <div class="auth-marca-contenido">
        <div class="marco-logo">
          <img src="{{ asset('logo-V.png') }}" alt="Healthy Pets Clínica Veterinaria" width="312" height="220">
        </div>
        <h1>Únete al equipo</h1>
        <p>Registra a un nuevo veterinario o empleado de la clínica. Si es doctor, marca los días y el horario en que atiende.</p>
      </div>
    </div>

    <!-- Lado Derecho: formulario de registro -->
    <div class="auth-main">
      <div class="auth-card">
        <div class="auth-encabezado">
          <h2>Registro</h2>
          <p class="auth-subtitle">Crea la cuenta para acceder al sistema.</p>
        </div>

        @if ($errors->any())
          <div class="alerta alerta-error">
            <i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span>
          </div>
        @endif

        @if (session('success'))
          <div class="alerta alerta-exito">
            <i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span>
          </div>
        @endif

        <form action="{{ route('registro.store') }}" method="POST" class="auth-form">
          @csrf

          <div class="campos-dobles">
            <div class="input-icon-group">
              <i class="fa-regular fa-user"></i>
              <input type="text" name="nombre" value="{{ old('nombre') }}" placeholder="Nombre" required>
            </div>

            <div class="input-icon-group">
              <i class="fa-regular fa-user"></i>
              <input type="text" name="apellidos" value="{{ old('apellidos') }}" placeholder="Apellidos" required>
            </div>
          </div>

          <div class="campos-dobles">
            <div class="input-icon-group">
              <i class="fa-solid fa-stethoscope"></i>
              <input type="text" name="especialidad" value="{{ old('especialidad') }}" placeholder="Especialidad" required>
            </div>

            <div class="input-icon-group">
              <i class="fa-solid fa-phone"></i>
              <input type="tel" name="telefono" value="{{ old('telefono') }}" placeholder="Teléfono (10 dígitos)"
                     inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10"
                     title="El teléfono debe tener exactamente 10 dígitos"
                     oninput="this.value = this.value.replace(/\D/g, '').slice(0, 10)" required>
            </div>
          </div>

          <div class="input-icon-group">
            <i class="fa-regular fa-envelope"></i>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Correo electrónico" required>
          </div>

          <div class="campos-dobles">
            <div class="input-icon-group">
              <i class="fa-solid fa-lock"></i>
              <input type="password" name="password" placeholder="Contraseña" required>
            </div>

            <div class="input-icon-group">
              <i class="fa-solid fa-lock"></i>
              <input type="password" name="password_confirmation" placeholder="Confirmar contraseña" required>
            </div>
          </div>

          <!-- Solo para doctores: días y horario en que atiende (si se deja vacío es una cuenta de empleado) -->
          <fieldset class="horario-doctor">
            <legend>Si es doctor: días y horario en que atiende</legend>
            <div class="dias-semana">
              @foreach (\App\Models\Veterinario::DIAS as $numero => $dia)
                <label>
                  <input type="checkbox" name="dias_trabajo[]" value="{{ $numero }}" {{ in_array($numero, old('dias_trabajo', [])) ? 'checked' : '' }}>
                  <span>{{ mb_substr($dia, 0, 3) }}</span>
                </label>
              @endforeach
            </div>
            <div class="horas-doctor">
              <label>Entrada <input type="time" name="hora_entrada" value="{{ old('hora_entrada') }}" step="1800"></label>
              <label>Salida <input type="time" name="hora_salida" value="{{ old('hora_salida') }}" step="1800"></label>
            </div>
          </fieldset>

          <button type="submit" class="btn btn-primario btn-bloque">Crear cuenta</button>
        </form>

        <p class="auth-footer">¿Ya tienes cuenta? <a href="{{ route('login') }}">Iniciar sesión</a></p>
      </div>
    </div>
  </div>

</body>
</html>
