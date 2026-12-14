<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar Sesión - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <!-- Iconos -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-body">

  <div class="auth-wrapper">
    <!-- Lado Izquierdo: marca y logo -->
    <div class="auth-marca">
      <i class="fa-solid fa-paw huella huella-1"></i>
      <i class="fa-solid fa-paw huella huella-2"></i>
      <i class="fa-solid fa-paw huella huella-3"></i>

      <div class="auth-marca-contenido">
        <div class="marco-logo">
          <img src="{{ asset('logo-V.png') }}" alt="Healthy Pets Clínica Veterinaria" width="312" height="220">
        </div>
        <h1>Cuidamos a quien más quieres</h1>
        <p>Organiza las citas, los doctores y la agenda de tu clínica en un solo lugar.</p>
      </div>
    </div>

    <!-- Lado Derecho: formulario -->
    <div class="auth-main">
      <div class="auth-card">
        <div class="auth-encabezado">
          <span class="paw-icon-top"><i class="fa-solid fa-paw"></i></span>
          <h2>Iniciar sesión</h2>
          <p class="auth-subtitle">¡Bienvenido de nuevo! Escribe tus datos para entrar.</p>
        </div>

        @if (session('success'))
          <div class="alerta alerta-exito">
            <i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span>
          </div>
        @endif

        @if ($errors->any())
          <div class="alerta alerta-error">
            <i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="auth-form">
          @csrf

          <div class="campo">
            <label for="email">Correo electrónico</label>
            <div class="input-icon-group">
              <i class="fa-regular fa-envelope"></i>
              <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="tucorreo@ejemplo.com" required autofocus>
            </div>
          </div>

          <div class="campo">
            <label for="password">Contraseña</label>
            <div class="input-icon-group">
              <i class="fa-solid fa-lock"></i>
              <input type="password" id="password" name="password" placeholder="Tu contraseña" required>
              <button type="button" class="toggle-password" id="toggle-password" title="Mostrar contraseña">
                <i class="fa-regular fa-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primario btn-bloque">Iniciar sesión</button>
        </form>
      </div>
    </div>
  </div>

  <script>
    // Mostrar u ocultar la contraseña con el ojito
    const botonOjo = document.getElementById('toggle-password');
    const campoPassword = document.getElementById('password');

    botonOjo.addEventListener('click', () => {
      const estaOculta = campoPassword.type === 'password';
      campoPassword.type = estaOculta ? 'text' : 'password';
      botonOjo.innerHTML = estaOculta ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
      botonOjo.title = estaOculta ? 'Ocultar contraseña' : 'Mostrar contraseña';
    });
  </script>
</body>
</html>
