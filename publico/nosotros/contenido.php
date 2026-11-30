<?php
// Vista compartida de las páginas de Nosotros (misión, visión, valores e historia).
// Cada página define antes: $base, $pagina (la clave del texto) y $aboutClass (línea de color de la tarjeta).

// Datos que muestra la pantalla
require __DIR__ . '/pagina-datos.php';

$aboutKey    = $pagina;
$section     = $about[$aboutKey] ?? null;
$title       = ($section['titulo'] ?? 'Nosotros') . ' · CBTa No. 5';
$description = $section ? shortText($section['contenido'], 150) : '';
$styles      = ['pages/about.css'];

// Páginas de Nosotros en el orden del menú
$aboutPages = ['mision', 'vision', 'valores', 'historia'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal">

  <!-- Encabezado de la página -->
  <section class="bg-brand text-white border-bottom border-4 border-gold" aria-labelledby="about-title">
    <div class="container py-5">
      <h1 class="text-white mb-0" id="about-title"><?= h($section['titulo'] ?? 'Página no disponible') ?></h1>
    </div>
  </section>

  <!-- Navegación entre las páginas de Nosotros -->
  <nav class="container pt-4" aria-label="Nosotros">
    <ul class="nav nav-pills gap-2">
<?php foreach ($aboutPages as $key): ?>
<?php if (isset($about[$key])): ?>
      <li class="nav-item">
        <a class="nav-link border<?= $key === $aboutKey ? ' active' : '' ?>"<?= $key === $aboutKey ? ' aria-current="page"' : '' ?> href="<?= h($key) ?>.php"><?= h($about[$key]['titulo']) ?></a>
      </li>
<?php endif; ?>
<?php endforeach; ?>
    </ul>
  </nav>

  <!-- Texto -->
  <section class="section" aria-label="<?= h($section['titulo'] ?? 'Contenido') ?>">
    <div class="container">
<?php if ($section === null): ?>
      <div class="alert alert-info mb-0">Este contenido todavía no está publicado.</div>
<?php else: ?>
      <div class="row g-4 g-lg-5">

        <div class="col-lg-7">
          <article class="card <?= h($aboutClass) ?> p-4">
            <p class="mb-0"><?= nl2br(h($section['contenido'])) ?></p>
          </article>
        </div>

<?php if ($aboutKey === 'historia' && (isset($about['nombre_oficial']) || isset($about['lema']))): ?>
        <!-- Datos del plantel -->
        <div class="col-lg-5">
          <dl class="bg-success-subtle rounded p-4 mb-0">
<?php if (isset($about['nombre_oficial'])): ?>
            <dt class="small text-uppercase text-success"><?= h($about['nombre_oficial']['titulo']) ?></dt>
            <dd class="fw-medium"><?= h($about['nombre_oficial']['contenido']) ?></dd>
<?php endif; ?>
<?php if (isset($about['lema'])): ?>
            <dt class="small text-uppercase text-success"><?= h($about['lema']['titulo']) ?></dt>
            <dd class="fw-medium mb-0"><?= h($about['lema']['contenido']) ?></dd>
<?php endif; ?>
          </dl>
        </div>
<?php endif; ?>

      </div>
<?php endif; ?>
    </div>
  </section>

  <!-- Enlace al directorio -->
  <section class="pb-5" aria-label="Personal y directorio">
    <div class="container">
      <div class="card p-4 flex-row flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h2 class="h4 mb-1">Personal y directorio</h2>
          <p class="text-body-secondary mb-0">Directivos, docentes y departamentos del plantel.</p>
        </div>
        <a class="btn btn-outline-primary" href="../personal/pagina.php">Ver directorio</a>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
