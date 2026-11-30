<?php
$base   = '../../';
$pagina = 'clubes';
$styles = [];

// Datos que muestra la pantalla
require __DIR__ . '/detalle-datos.php';
require_once __DIR__ . '/../../comun/detalle-texto.php';

if ($item === null) {
    http_response_code(404);
    $title = 'Actividad no encontrada · CBTa No. 5';
} else {
    $title       = $item['nombre'] . ' · CBTa No. 5';
    $description = (string) $item['descripcion'];
}

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="bg-body-tertiary">
  <div class="container py-4">

    <nav aria-label="Ruta de navegación">
      <ol class="breadcrumb small mb-3">
        <li class="breadcrumb-item"><a href="../../index.php" class="link-success">Inicio</a></li>
        <li class="breadcrumb-item"><a href="lista.php" class="link-success">Actividades</a></li>
<?php if ($item !== null): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= h($item['nombre']) ?></li>
<?php endif; ?>
      </ol>
    </nav>

<?php if ($item === null): ?>
    <h1 class="h2">Actividad no encontrada</h1>
    <p class="lead text-body-secondary">La actividad no existe o ya no está disponible.</p>
    <a class="btn btn-outline-success" href="lista.php">← Volver a actividades</a>
<?php else: ?>
    <div class="row g-4">

      <div class="col-lg-8">
        <span class="badge bg-success mb-2">Actividad</span>
        <h1 class="h2 fw-bold mb-3"><?= h($item['nombre']) ?></h1>

<?php if ($item['imagen']): ?>
        <img class="photo mb-2" src="<?= h(siteFile($item['imagen'], $base)) ?>" width="640" height="360" alt="<?= h($item['nombre']) ?>">
<?php if ($item['imagen_credito']): ?>
        <p class="small text-body-secondary mb-3">Foto: <?= h($item['imagen_credito']) ?></p>
<?php endif; ?>
<?php endif; ?>

        <p class="fs-5 text-body-secondary"><?= h($item['descripcion']) ?></p>
<?php if ($item['detalle']): ?>
        <?php showDetailText($item['detalle']); ?>
<?php endif; ?>

        <a class="btn btn-outline-success" href="lista.php">← Volver a actividades</a>
      </div>

      <div class="col-lg-4">
        <aside class="card p-3" aria-label="Datos de actividad">
<?php if ($item['fecha_evento']): ?>
          <p class="small text-secondary fw-bold mb-1">Fecha</p>
          <p class="mb-3"><?= h(date('d/m/Y', strtotime($item['fecha_evento']))) ?></p>
<?php endif; ?>
<?php if ($item['horario']): ?>
          <p class="small text-secondary fw-bold mb-1">Horario</p>
          <p class="mb-3"><?= h($item['horario']) ?></p>
<?php endif; ?>
<?php if ($item['responsable']): ?>
          <p class="small text-secondary fw-bold mb-1">Responsable</p>
          <p class="mb-0"><?= h($item['responsable']) ?></p>
<?php endif; ?>
        </aside>
      </div>

    </div>

<?php if ($others): ?>
    <section class="mt-5" aria-labelledby="related-title">
      <h2 class="h4 mb-3" id="related-title">Otras actividades</h2>
      <ul class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 list-unstyled mb-0">
<?php foreach ($others as $other): ?>
        <li class="col">
          <article class="card card-hover h-100 p-3">
            <h3 class="h6 fw-bold mb-2"><a class="stretched-link text-reset text-decoration-none" href="detalle.php?id=<?= (int) $other['id_actividad'] ?>"><?= h($other['nombre']) ?></a></h3>
            <p class="small text-body-secondary mb-0"><?= h(shortText($other['descripcion'])) ?></p>
          </article>
        </li>
<?php endforeach; ?>
      </ul>
    </section>
<?php endif; ?>
<?php endif; ?>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
