<?php
// Barra superior de Mi espacio: logo, nombre del alumno y cerrar sesión, sin el menú del sitio.
$base        = $base ?? '';
$studentName = $studentName ?? '';
?>
<a class="skip-link visually-hidden-focusable" href="#principal">Saltar al contenido principal</a>

<header class="bg-brand border-bottom border-4 border-gold">
  <div class="container d-flex align-items-center gap-3 py-2">
    <img class="bg-white rounded p-1" height="40" src="<?= $base ?>assets/img/logos/logo-cbta5.png" alt="Escudo del CBTa No. 5">
    <span class="text-white">
      <strong>CBTa No. 5</strong>
      <span class="text-gold-light">· Mi espacio</span>
    </span>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-white d-none d-sm-inline">Alumno: <?= h($studentName) ?></span>
      <a class="btn btn-gold btn-sm fw-semibold" href="<?= $base ?>publico/alumnos/salir.php">Cerrar sesión</a>
    </div>
  </div>
</header>
