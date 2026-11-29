<?php
// Panel verde de las pantallas de acceso.
// La página define antes: $sideIcon, $sideTitle, $sideText y $sidePoints.
require_once __DIR__ . '/datos-sitio.php';
?>
<aside class="col-lg-5 auth-side text-white p-4 p-lg-5 d-flex flex-column gap-5">
  <div>
    <span class="auth-side-icon d-inline-flex align-items-center justify-content-center rounded-4 bg-primary mb-4">
      <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#e6d194" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $sideIcon ?>"/></svg>
    </span>
    <h2 class="h1 fw-bold mb-3"><?= h($sideTitle) ?></h2>
    <p class="auth-side-text fs-5 mb-0"><?= h($sideText) ?></p>
  </div>

  <ul class="list-unstyled d-grid gap-3 mb-0">
<?php foreach ($sidePoints as $point): ?>
    <li class="d-flex align-items-start gap-3">
      <span class="auth-side-check rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
      </span>
      <?= h($point) ?>
    </li>
<?php endforeach; ?>
  </ul>
</aside>
