<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login(['Administrador']);

// Datos que muestra la pantalla
require __DIR__ . '/formulario-datos.php';

// Configuración de la página
$base      = '../../';
$title     = ($isEditing ? 'Editar usuario' : 'Agregar usuario') . ' · Panel de administración';
$styles    = ['pages/panel.css'];
$scripts   = ['panel-forms.js'];
$withSite  = false;
$noindex   = true;
$panelPage = 'usuarios';

$roles = ['administrador' => 'Administrador', 'editor' => 'Editor'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

      <h1 class="h3 fw-bold border-start border-4 border-danger ps-3"><?= $isEditing ? 'Editar usuario' : 'Agregar usuario' ?></h1>
      <p class="text-secondary mb-4">Los campos marcados con * son obligatorios.<?= $isEditing ? '' : ' Al guardar se crea una contraseña temporal.' ?></p>

<?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!$isEditing && !$workers): ?>
      <div class="alert alert-info" role="status">No hay trabajadores sin cuenta. Los trabajadores se dan de alta en el programa de escritorio.</div>
      <a class="btn btn-outline-primary" href="lista.php">Volver</a>
<?php else: ?>
      <form class="needs-validation" action="guardar.php" method="post" novalidate>
<?php if ($isEditing): ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
<?php endif; ?>

        <section class="card mb-4" aria-labelledby="data-title">
          <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3" id="data-title">Cuenta</h2>
            <div class="row g-3">

              <div class="col-md-6">
                <label class="form-label" for="trabajador">Trabajador *</label>
<?php if ($isEditing): ?>
                <input class="form-control" id="trabajador" type="text" value="<?= e($account['trabajador']) ?>" readonly>
<?php else: ?>
                <select class="form-select<?= isset($errors['trabajador']) ? ' is-invalid' : '' ?>" id="trabajador" name="trabajador" data-msg-required="Elige un trabajador." required>
                  <option value="">Elige un trabajador</option>
<?php foreach ($workers as $worker): ?>
                  <option value="<?= (int) $worker['id_trabajador'] ?>"<?= (string) $account['id_trabajador'] === (string) $worker['id_trabajador'] ? ' selected' : '' ?>><?= e($worker['trabajador'] . ' (' . $worker['clave_trabajador'] . ')') ?></option>
<?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['trabajador'] ?? 'Elige un trabajador.') ?></div>
<?php endif; ?>
              </div>

              <div class="col-md-6">
                <label class="form-label" for="usuario">Usuario *</label>
                <input class="form-control<?= isset($errors['usuario']) ? ' is-invalid' : '' ?>" id="usuario" name="usuario" type="text" minlength="4" maxlength="30" pattern="[a-z0-9._]{4,30}" data-msg-required="Escribe el usuario." data-msg-min="El usuario tiene al menos 4 caracteres." data-msg-pattern="Solo minúsculas, números, punto y guion bajo." value="<?= e($account['nombre_usuario']) ?>" required>
                <div class="invalid-feedback"><?= e($errors['usuario'] ?? 'Usuario: de 4 a 30, minúsculas, números, punto y guion bajo.') ?></div>
              </div>

              <div class="col-md-6">
                <label class="form-label" for="rol">Rol *</label>
                <select class="form-select<?= isset($errors['rol']) ? ' is-invalid' : '' ?>" id="rol" name="rol"<?= $isSelf ? ' disabled' : ' required' ?>>
<?php foreach ($roles as $value => $label): ?>
                  <option value="<?= $value ?>"<?= $account['perfil'] === $value ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach; ?>
                </select>
<?php if ($isSelf): ?>
                <div class="form-text">No puedes cambiar tu propio rol.</div>
<?php endif; ?>
                <div class="invalid-feedback"><?= e($errors['rol'] ?? 'Elige un rol.') ?></div>
              </div>

            </div>
          </div>
        </section>

        <div class="d-flex flex-wrap gap-2">
          <button class="btn btn-primary" type="submit">Guardar</button>
          <a class="btn btn-outline-primary" href="lista.php">Cancelar</a>
        </div>
      </form>
<?php endif; ?>

<?php require __DIR__ . '/../../comun/panel-fin.php'; ?>
