{{-- Pantalla de error con el estilo de Healthy Pets. Recibe $codigo, $titulo, $mensaje e $icono --}}
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $titulo }} - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="error-body">
  <main class="error-caja">
    <i class="fa-solid fa-paw huella huella-1"></i>
    <i class="fa-solid fa-paw huella huella-2"></i>
    <span class="error-icono"><i class="fa-solid {{ $icono }}"></i></span>
    <span class="error-codigo">Error {{ $codigo }}</span>
    <h1>{{ $titulo }}</h1>
    <p>{{ $mensaje }}</p>
    <div class="error-botones">
      {{-- si el error fue de la base de datos la sesión puede fallar, por eso se revisa con rescue --}}
      <a href="{{ rescue(fn () => session()->has('veterinario_id'), false, false) ? url('/dashboard') : url('/') }}" class="btn btn-primario">
        <i class="fa-solid fa-house"></i> Ir al inicio
      </a>
      <button type="button" class="btn btn-secundario" onclick="history.back()"><i class="fa-solid fa-arrow-left"></i> Regresar</button>
    </div>
  </main>
</body>
</html>
