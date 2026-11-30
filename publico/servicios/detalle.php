<?php
$base   = '../../';
$pagina = 'servicios';
$styles = [];

// Datos que muestra la pantalla
require __DIR__ . '/detalle-datos.php';
require_once __DIR__ . '/../../comun/detalle-texto.php';

if ($item === null) {
    http_response_code(404);
    $title = 'Servicio no encontrado · CBTa No. 5';
} else {
    $title       = $item['nombre'] . ' · CBTa No. 5';
    $description = (string) $item['descripcion'];
}

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal">
  <div class="container">

    <nav class="pt-4" aria-label="Ruta de navegación">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="../../index.php">Inicio</a></li>
        <li class="breadcrumb-item"><a href="lista.php">Servicios</a></li>
<?php if ($item !== null): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= h($item['nombre']) ?></li>
<?php endif; ?>
      </ol>
    </nav>

<?php if ($item === null): ?>
    <h1>Servicio no encontrado</h1>
    <p class="lead text-body-secondary">El servicio que buscas no existe o ya no está disponible.</p>
    <a class="btn btn-outline-primary" href="lista.php">← Volver a servicios</a>
<?php else: ?>
    <div class="row">
      <div class="col-lg-7">

        <span class="badge rounded-pill bg-info-subtle text-info-emphasis d-inline-flex align-items-center gap-1">
          <img src="<?= $base ?>assets/img/icons/calendar.svg" width="14" height="14" alt="">Servicio
        </span>
        <h1 class="mt-2 mb-4"><?= h($item['nombre']) ?></h1>

        <img class="photo mb-4" src="<?= h(siteFile($item['imagen'], $base)) ?>" width="640" height="360" alt="<?= h($item['nombre']) ?>">
<?php if ($item['imagen'] && $item['imagen_credito']): ?>
        <p class="small text-body-secondary mt-n3 mb-4">Foto: <?= h($item['imagen_credito']) ?></p>
<?php endif; ?>
        <p class="fs-5 text-body-secondary mb-4"><?= h($item['descripcion']) ?></p>

<?php if ($item['detalle']): ?>
<?php showDetailText($item['detalle']); ?>
<?php endif; ?>

<?php if ($item['horario'] || $item['responsable']): ?>
        <section class="card p-4 my-4" aria-labelledby="schedule-title">
          <h2 class="h6 fw-bold mb-2" id="schedule-title">Atención</h2>
<?php if ($item['horario']): ?>
          <p class="text-body-secondary mb-1"><strong>Horario:</strong> <?= h($item['horario']) ?></p>
<?php endif; ?>
<?php if ($item['responsable']): ?>
          <p class="text-body-secondary mb-0"><strong>Responsable:</strong> <?= h($item['responsable']) ?></p>
<?php endif; ?>
        </section>
<?php endif; ?>

        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-primary" href="../solicitudes/pagina.php">Hacer una solicitud en línea →</a>
          <a class="btn btn-outline-primary" href="../contacto/pagina.php">Contactar al plantel</a>
          <a class="btn btn-outline-primary" href="lista.php">← Volver a servicios</a>
        </div>

      </div>
    </div>

<?php if ($others): ?>
    <section class="section" aria-labelledby="related-title">
      <h2 class="mb-4" id="related-title">También te puede interesar</h2>
      <ul class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 list-unstyled mb-0">
<?php foreach ($others as $service): ?>
        <li class="col">
<?php require __DIR__ . '/../../comun/tarjeta-servicio.php'; ?>
        </li>
<?php endforeach; ?>
      </ul>
    </section>
<?php endif; ?>
<?php endif; ?>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
