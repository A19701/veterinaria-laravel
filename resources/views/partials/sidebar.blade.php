{{-- Barra lateral de todas las vistas con sesión. Recibe $activo: inicio, agendar, citas, agenda, pacientes o reportes --}}
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="paw-icon-top"><i class="fa-solid fa-paw"></i></div>
    <div>
      <h2>Healthy Pets</h2>
      <span>Clínica Veterinaria</span>
    </div>
  </div>

  <p class="sidebar-titulo">Menú</p>
  <nav class="sidebar-nav">
    <a href="{{ route('dashboard') }}" class="nav-item {{ $activo === 'inicio' ? 'active' : '' }}">
      <i class="fa-solid fa-house"></i> <span>Inicio</span>
    </a>
    <a href="{{ route('home') }}" class="nav-item {{ $activo === 'agendar' ? 'active' : '' }}">
      <i class="fa-regular fa-calendar-plus"></i> <span>Agendar cita</span>
    </a>
    <a href="{{ route('citas') }}" class="nav-item {{ $activo === 'citas' ? 'active' : '' }}">
      <i class="fa-solid fa-list-check"></i> <span>Mis citas</span>
    </a>
    <a href="{{ route('agenda') }}" class="nav-item {{ $activo === 'agenda' ? 'active' : '' }}">
      <i class="fa-regular fa-calendar"></i> <span>Agenda</span>
    </a>
    <a href="{{ route('pacientes') }}" class="nav-item {{ $activo === 'pacientes' ? 'active' : '' }}">
      <i class="fa-solid fa-dog"></i> <span>Pacientes</span>
    </a>
    <a href="{{ route('reportes') }}" class="nav-item {{ $activo === 'reportes' ? 'active' : '' }}">
      <i class="fa-solid fa-chart-column"></i> <span>Reportes</span>
    </a>
  </nav>

  {{-- Usuario que inició sesión y botón para salir --}}
  <div class="sidebar-usuario">
    <span class="avatar">{{ mb_strtoupper(mb_substr(session('veterinario_nombre', 'U'), 0, 1)) }}</span>
    <div class="sidebar-usuario-datos">
      <strong>{{ session('veterinario_nombre', 'Usuario') }}</strong>
      <small>Sesión iniciada</small>
    </div>
    <form action="{{ route('logout') }}" method="POST">
      @csrf
      <button type="submit" class="btn-salir" title="Cerrar sesión">
        <i class="fa-solid fa-arrow-right-from-bracket"></i>
      </button>
    </form>
  </div>
</aside>

@include('partials.avisos')
