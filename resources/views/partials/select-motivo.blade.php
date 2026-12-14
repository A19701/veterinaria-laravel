{{-- Lista de motivos de la consulta del formulario de agendar --}}
<select id="motivo" name="motivo" required>
  <option value="" disabled {{ old('motivo') ? '' : 'selected' }}>Selecciona el motivo</option>
  <option value="urgencia" {{ old('motivo') == 'urgencia' ? 'selected' : '' }}>Urgencia</option>
  <option value="general" {{ old('motivo') == 'general' ? 'selected' : '' }}>General</option>
  <option value="vacunacion" {{ old('motivo') == 'vacunacion' ? 'selected' : '' }}>Vacunación</option>
</select>
