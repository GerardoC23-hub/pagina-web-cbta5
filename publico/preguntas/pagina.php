<?php
$base        = '../../';
$pagina      = 'preguntas-frecuentes';
$title       = 'Preguntas frecuentes · CBTa No. 5';
$description = 'Respuestas a las dudas más comunes sobre el sitio del CBTa No. 5: acceso de alumnos, contraseña, inscripción, documentos y solicitudes.';
$styles      = ['pages/faq.css'];

// Datos que muestra la pantalla
require __DIR__ . '/pagina-datos.php';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal">
  <div class="container py-5">
    <div class="col-lg-8 mx-auto">

      <!-- Encabezado de la página -->
      <h1 class="mb-2">Preguntas frecuentes</h1>
      <p class="lead text-body-secondary mb-4">Respuestas a las dudas más comunes.</p>

      <!-- Filtro por tema -->
<?php if ($topics): ?>
      <form class="row g-3 align-items-end mb-4" method="get" action="pagina.php">
        <div class="col-sm-7">
          <label class="form-label" for="topic">Tema</label>
          <select class="form-select" id="topic" name="topic">
            <option value="">Todos los temas</option>
<?php foreach ($topics as $option): ?>
            <option value="<?= h($option) ?>"<?= $topic === $option ? ' selected' : '' ?>><?= h($option) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-5 d-flex align-items-center gap-3">
          <button class="btn btn-primary" type="submit">Filtrar</button>
          <a class="link-success fw-bold" href="pagina.php">Limpiar filtro</a>
        </div>
      </form>
<?php endif; ?>

      <p class="small text-body-secondary" role="status"><?= count($faqs) ?> <?= count($faqs) === 1 ? 'pregunta' : 'preguntas' ?></p>

      <!-- Preguntas -->
<?php if ($faqs): ?>
      <div class="accordion" id="faq-list">
<?php foreach ($faqs as $index => $faq): ?>
        <div class="accordion-item mb-3 border rounded overflow-hidden">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq-<?= $index + 1 ?>" aria-expanded="false" aria-controls="faq-<?= $index + 1 ?>">
              <?= h($faq['pregunta']) ?>
            </button>
          </h2>
          <div class="accordion-collapse collapse" id="faq-<?= $index + 1 ?>" data-bs-parent="#faq-list">
            <div class="accordion-body">
<?php if ($faq['tema'] !== ''): ?>
              <span class="badge rounded-pill bg-success-subtle text-success-emphasis mb-2"><?= h($faq['tema']) ?></span>
<?php endif; ?>
              <p class="mb-0"><?= h($faq['respuesta']) ?></p>
            </div>
          </div>
        </div>
<?php endforeach; ?>
      </div>
<?php else: ?>
      <div class="alert alert-info mb-0">No hay preguntas de ese tema.</div>
<?php endif; ?>

      <p class="text-body-secondary mt-4 mb-0">¿No encontraste tu respuesta? Usa los datos de contacto que aparecen al final de la página.</p>

    </div>
  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
