<?php
// Campos de contraseña nueva con reglas. Se usa en restablecer.php y primer-acceso.php.
?>
<div class="mb-2">
  <label class="form-label" for="new-password">Nueva contraseña *</label>
  <div class="input-group">
    <input class="form-control" id="new-password" name="password" type="password" minlength="8" autocomplete="new-password" required>
    <button class="btn btn-outline-primary" type="button" data-toggle-password="new-password" aria-pressed="false">Mostrar</button>
  </div>
</div>

<ul class="password-rules row row-cols-1 row-cols-sm-2 g-2 list-unstyled bg-tertiary rounded small mx-0 p-3 mb-3" id="password-rules">
  <li class="col" data-rule="length">Mínimo 8 caracteres</li>
  <li class="col" data-rule="upper">Una letra mayúscula</li>
  <li class="col" data-rule="number">Un número</li>
  <li class="col" data-rule="symbol">Un símbolo (# * ! @)</li>
</ul>

<div class="mb-4">
  <label class="form-label" for="confirm-password">Confirmar contraseña *</label>
  <div class="input-group">
    <input class="form-control" id="confirm-password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
    <button class="btn btn-outline-primary" type="button" data-toggle-password="confirm-password" aria-pressed="false">Mostrar</button>
  </div>
</div>
