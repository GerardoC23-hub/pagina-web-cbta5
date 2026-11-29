<?php
require __DIR__ . '/../../comun/sesion-panel.php';

// Datos que muestra la pantalla (paso 2: código)
$step = 2;
require __DIR__ . '/recuperar-datos.php';

// Configuración de la página
$base      = '../../';
$title     = 'Verificar código · Panel de administración';
$styles    = ['pages/panel.css'];
$withSite  = false;
$noindex   = true;
$cardTitle = 'Verificar código';
$cardText  = 'Escribe el código de 6 números que enviamos a tu correo.';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/tarjeta-acceso-inicio.php';
?>
    <form action="verificar-guardar.php" method="post" novalidate>

      <div class="mb-3">
        <label class="form-label" for="code">Código del correo *</label>
        <input class="form-control<?= isset($errors['code']) ? ' is-invalid' : '' ?>" id="code" name="code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" aria-describedby="code-error" required>
        <div class="invalid-feedback fw-semibold" id="code-error"><?= h($errors['code'] ?? 'El código tiene 6 números.') ?></div>
      </div>

      <div class="d-grid gap-2">
        <button class="btn btn-primary" type="submit">Verificar código</button>
        <a class="btn btn-outline-primary" href="recuperar-cancelar.php">Cancelar</a>
      </div>
    </form>

    <p class="small text-body-secondary mt-3 mb-0">El código vence en 10 minutos. Si venció, <a href="recuperar.php">pide uno nuevo</a>.</p>
<?php require __DIR__ . '/../../comun/tarjeta-acceso-fin.php'; ?>

</body>
</html>
