<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
  startSecureSession();
}

// Datos que muestra la página
require __DIR__ . '/pagina-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'solicitudes';
$title       = 'Solicitudes en línea · CBTa No. 5';
$description = 'Pide constancias, historial académico y otros trámites del CBTa No. 5 sin ir a la escuela. Recibes un folio de seguimiento.';
$styles      = [];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal">
  <div class="container">

    <div class="pt-4">
      <h1 class="mb-0">Solicitudes en línea</h1>
      <p class="lead fs-5 fw-normal text-body-secondary mt-2 mb-0">Pide tu trámite y recibe un folio para darle seguimiento.</p>
    </div>

    <section class="section" aria-label="Formulario de solicitud">
      <div class="card">
        <form class="p-4 p-lg-5" id="formulario" action="guardar.php" method="post" enctype="multipart/form-data">
          <h2 class="h3 mb-1">Haz tu solicitud</h2>
          <p class="form-text mb-3 mt-0">Los campos marcados con * son obligatorios.</p>

<?php if ($sentFolio !== ''): ?>
          <div class="alert alert-success" role="status">Recibimos tu solicitud. Tu folio de seguimiento es <strong><?= h($sentFolio) ?></strong>. Guárdalo por si necesitas dar seguimiento.</div>
<?php endif; ?>
<?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

          <div class="row g-3">

            <div class="col-md-6">
              <label class="form-label" for="name">Nombre completo *</label>
              <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" type="text" minlength="3" maxlength="100" placeholder="Ej. Ana Pérez López" autocomplete="name" value="<?= h($data['name']) ?>"<?= $student ? ' readonly' : '' ?> required>
              <div class="invalid-feedback"><?= h($errors['name'] ?? 'Nombre: de 3 a 100 caracteres.') ?></div>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="email">Correo electrónico *</label>
              <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" type="email" maxlength="120" placeholder="nombre@correo.com" autocomplete="email" value="<?= h($data['email']) ?>"<?= $student ? ' readonly' : '' ?> required>
              <div class="invalid-feedback"><?= h($errors['email'] ?? 'Correo no válido.') ?></div>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="student_id">Matrícula</label>
              <input class="form-control<?= isset($errors['student_id']) ? ' is-invalid' : '' ?>" id="student_id" name="student_id" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" placeholder="8 dígitos" value="<?= h($data['student_id']) ?>"<?= $student ? ' readonly' : '' ?>>
              <div class="invalid-feedback"><?= h($errors['student_id'] ?? 'La matrícula tiene 8 dígitos.') ?></div>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="type">Trámite *</label>
              <select class="form-select<?= isset($errors['type']) ? ' is-invalid' : '' ?>" id="type" name="type" required>
                <option value="">Elige un trámite</option>
<?php foreach ($procedures as $procedure): ?>
                <option<?= $data['type'] === $procedure ? ' selected' : '' ?>><?= h($procedure) ?></option>
<?php endforeach; ?>
              </select>
              <div class="invalid-feedback"><?= h($errors['type'] ?? 'Elige un trámite.') ?></div>
            </div>

            <div class="col-12">
              <label class="form-label" for="description">Detalle *</label>
              <textarea class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>" id="description" name="description" minlength="10" maxlength="600" placeholder="Cuéntanos qué necesitas…" required><?= h($data['description']) ?></textarea>
              <div class="form-text">Máximo 600 caracteres.</div>
              <div class="invalid-feedback"><?= h($errors['description'] ?? 'Detalle: de 10 a 600 caracteres.') ?></div>
            </div>

            <div class="col-12">
              <label class="form-label" for="files">Archivos (opcional)</label>
              <input class="form-control<?= isset($errors['files']) ? ' is-invalid' : '' ?>" id="files" name="files[]" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple>
              <div class="form-text">Hasta 3 archivos PDF, JPG o PNG, de máximo 2 MB cada uno.</div>
              <div class="invalid-feedback"><?= h($errors['files'] ?? 'Revisa los archivos.') ?></div>
            </div>

            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input<?= isset($errors['notice']) ? ' is-invalid' : '' ?>" id="notice" name="notice" type="checkbox"<?= $data['notice'] !== '' ? ' checked' : '' ?> required>
                <label class="form-check-label" for="notice">Acepto el aviso de privacidad *</label>
                <div class="invalid-feedback"><?= h($errors['notice'] ?? 'Debes aceptar el aviso de privacidad.') ?></div>
              </div>
            </div>

          </div>

          <button class="btn btn-primary mt-4" type="submit">Enviar solicitud</button>
          <p class="mt-3 mb-0 small">¿Ya enviaste una solicitud? <a href="consultar.php">Consulta tu folio</a>.</p>
        </form>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
