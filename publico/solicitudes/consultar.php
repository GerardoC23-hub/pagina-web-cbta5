<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
  startSecureSession();
}

// Datos que muestra la página
require __DIR__ . '/consultar-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'solicitudes';
$title       = 'Consulta tu solicitud · CBTa No. 5';
$description = 'Escribe tu folio para ver en qué estado está tu solicitud en línea del CBTa No. 5.';
$styles      = [];

$badges = ['Nuevo' => 'text-bg-danger', 'En revisión' => 'text-bg-warning', 'Atendido' => 'text-bg-success'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal">
  <div class="container">

    <div class="pt-4">
      <h1 class="mb-0">Consulta tu solicitud</h1>
      <p class="lead fs-5 fw-normal text-body-secondary mt-2 mb-0">Escribe el folio que recibiste al enviarla.</p>
    </div>

    <section class="section" aria-label="Consulta por folio">
      <div class="card">
        <div class="p-4 p-lg-5">

          <form class="row g-2 align-items-end" action="consultar.php" method="get">
            <div class="col-md-8">
              <label class="form-label" for="folio">Folio *</label>
              <input class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>" id="folio" name="folio" type="text" maxlength="20" placeholder="SOL-251130-A1B2C3" value="<?= h($folio) ?>" required>
              <div class="invalid-feedback"><?= h($error) ?></div>
            </div>
            <div class="col-md-4 d-grid">
              <button class="btn btn-primary" type="submit">Consultar</button>
            </div>
          </form>

<?php if ($request): ?>
          <dl class="row mt-4 mb-0">
            <dt class="col-sm-3">Folio</dt>
            <dd class="col-sm-9"><?= h($request['folio']) ?></dd>
            <dt class="col-sm-3">Trámite</dt>
            <dd class="col-sm-9"><?= h($request['tipo']) ?></dd>
            <dt class="col-sm-3">Estado</dt>
            <dd class="col-sm-9"><span class="badge rounded-pill <?= $badges[$request['estado']] ?? 'text-bg-secondary' ?>"><?= h($request['estado']) ?></span></dd>
            <dt class="col-sm-3">Recibida</dt>
            <dd class="col-sm-9"><?= h(date('d/m/Y H:i', strtotime($request['recibida_en']))) ?></dd>
<?php if ($request['atendida_en']): ?>
            <dt class="col-sm-3">Atendida</dt>
            <dd class="col-sm-9"><?= h(date('d/m/Y H:i', strtotime($request['atendida_en']))) ?></dd>
<?php endif; ?>
          </dl>
<?php endif; ?>

          <p class="mt-4 mb-0 small"><a href="pagina.php">Hacer una solicitud nueva</a></p>
        </div>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
