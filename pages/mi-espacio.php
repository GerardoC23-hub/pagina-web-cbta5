<?php
// Datos que muestra la página (también exige sesión de alumno)
require __DIR__ . '/../backend/publico/mi-espacio-datos.php';

// Configuración de la página
$base        = '../';
$pagina      = 'acceso';
$title       = 'Mi espacio · CBTa No. 5';
$description = 'Avisos, materiales y solicitudes para alumnos del CBTa No. 5.';
$styles      = ['pages/student-access.css'];
$scripts     = ['toast-show.js'];
$noindex     = true;

require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/header.php';
?>

<main id="principal">

<?php if ($notice): ?>
  <div class="toast-container position-fixed top-0 end-0 p-3 mt-5">
    <div class="toast toast-student bg-success-subtle text-success-emphasis" role="status" aria-live="polite" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body">
          <strong class="d-block"><?= h($notice['title']) ?></strong>
          <?= h($notice['text']) ?>
        </div>
        <button class="btn-close me-2 m-auto" type="button" data-bs-dismiss="toast" aria-label="Cerrar aviso"></button>
      </div>
    </div>
  </div>
<?php endif; ?>

  <div class="container py-4 py-lg-5">

    <!-- Bienvenida -->
    <section class="bg-green-dark text-white rounded-4 p-4 p-md-5 d-flex flex-wrap align-items-center justify-content-between gap-3" aria-labelledby="welcome-title">
      <div>
        <h1 class="mb-2" id="welcome-title">Hola, <?= h($studentName) ?></h1>
        <p class="fs-5 mb-3 text-gold-light">Aquí está el contenido exclusivo para alumnos.</p>
        <span class="badge rounded-pill text-bg-light fw-normal">Sesión segura · matrícula <?= h($studentId) ?></span>
      </div>
      <a class="btn btn-outline-light" href="../backend/publico/salir.php">Cerrar sesión</a>
    </section>

    <!-- Resumen -->
    <ul class="list-unstyled row g-3 mt-1 mb-0">
      <li class="col-md-4">
        <div class="card card-body flex-row align-items-center gap-3">
          <span class="fs-2 fw-bold lh-1"><?= $newNotices ?></span>
          <span class="text-body-secondary">Avisos nuevos</span>
        </div>
      </li>
      <li class="col-md-4">
        <div class="card card-body flex-row align-items-center gap-3">
          <span class="fs-2 fw-bold lh-1"><?= count($materials) ?></span>
          <span class="text-body-secondary">Materiales de estudio</span>
        </div>
      </li>
      <li class="col-md-4">
        <div class="card card-body flex-row align-items-center gap-3">
          <span class="fs-2 fw-bold lh-1"><?= $openRequests ?></span>
          <span class="text-body-secondary">Solicitudes en trámite</span>
        </div>
      </li>
    </ul>

    <div class="row g-4 mt-3">

      <!-- Avisos -->
      <section class="col-lg-6" aria-labelledby="notices-title">
        <h2 class="h3 mb-3" id="notices-title">Avisos exclusivos</h2>
<?php if ($notices): ?>
        <ul class="list-unstyled d-grid gap-3 mb-0">
<?php foreach ($notices as $item): ?>
          <li class="card card-body">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
              <small class="text-body-secondary"><?= h(formatDateEs($item['fecha_publicacion'])) ?></small>
<?php if ($item['is_new']): ?>
              <span class="badge rounded-pill bg-info-subtle text-info-emphasis">Nuevo</span>
<?php endif; ?>
            </div>
            <p class="fw-semibold mb-0"><?= h($item['titulo']) ?></p>
          </li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
        <p class="text-body-secondary mb-0">Aún no hay avisos.</p>
<?php endif; ?>
      </section>

      <!-- Materiales -->
      <section class="col-lg-6" aria-labelledby="materials-title">
        <h2 class="h3 mb-3" id="materials-title">Materiales de estudio</h2>
<?php if ($materials): ?>
        <ul class="list-unstyled d-grid gap-3 mb-0">
<?php foreach ($materials as $material): ?>
          <li class="card card-body flex-row flex-wrap align-items-center gap-3">
            <div class="flex-grow-1">
              <strong class="d-block"><?= h($material['titulo']) ?></strong>
              <span class="badge bg-success-subtle text-success-emphasis my-1">Exclusivo para alumnos</span>
              <small class="d-block text-body-secondary"><?= h(strtoupper($material['tipo_archivo'])) ?> · <?= h($material['size']) ?> · Publicado el <?= h(formatDateEs($material['fecha'])) ?></small>
            </div>
            <a class="btn btn-outline-primary" href="<?= h(siteFile($material['archivo'], $base)) ?>" download>Descargar</a>
          </li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
        <p class="text-body-secondary mb-0">Aún no hay materiales.</p>
<?php endif; ?>
      </section>

    </div>

    <!-- Solicitudes -->
    <section class="mt-5" aria-labelledby="requests-title">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h2 class="h3 mb-0" id="requests-title">Mis solicitudes</h2>
        <a class="btn btn-primary" href="solicitudes.php">Nueva solicitud</a>
      </div>

<?php if ($requests): ?>
      <div class="card table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th scope="col">Folio</th>
              <th scope="col">Trámite</th>
              <th scope="col">Recibida</th>
              <th scope="col">Estado</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($requests as $request): ?>
            <tr>
              <th scope="row"><?= h($request['folio']) ?></th>
              <td><?= h($request['tipo']) ?></td>
              <td class="text-body-secondary"><?= h(formatDateEs($request['recibida_en'])) ?></td>
              <td><span class="badge rounded-pill <?= $statusColors[$request['estado']] ?? 'bg-secondary-subtle text-secondary-emphasis' ?>"><?= h($request['estado']) ?></span></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php else: ?>
      <p class="text-body-secondary mb-0">Aún no tienes solicitudes.</p>
<?php endif; ?>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
