<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
}

// Datos que muestra la página (también exige sesión de alumno)
require __DIR__ . '/primer-acceso-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'acceso';
$title       = 'Cambia tu contraseña · CBTa No. 5';
$description = 'Crea tu contraseña nueva para continuar.';
$styles      = ['pages/student-access.css'];
$scripts     = ['password-toggle.js', 'password-rules.js'];
$noindex     = true;

// Panel verde
$sideIcon   = 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4';
$sideTitle  = 'Es tu primer acceso';
$sideText   = 'La contraseña que te dio Servicios Escolares es temporal. Crea la tuya para continuar.';
$sidePoints = ['Solo tú la conocerás', 'Mínimo 8 caracteres', 'Podrás cambiarla cuando quieras'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="auth-main flex-grow-1 d-flex">
  <div class="row g-0 flex-grow-1 w-100">

<?php require __DIR__ . '/../../comun/acceso-lateral.php'; ?>

    <section class="col-lg-7 d-flex align-items-center justify-content-center px-3 py-5" aria-labelledby="first-title">
      <div class="auth-form w-100">
<?php if ($studentId !== ''): ?>
        <span class="badge text-bg-warning mb-3">Matrícula <?= h($studentId) ?></span>
<?php endif; ?>
        <h1 class="mb-2" id="first-title">Cambia tu contraseña</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Es tu primer acceso. Por seguridad, crea una contraseña nueva para continuar.</p>

        <div class="card shadow-sm">
          <div class="card-body p-4">

<?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

            <form action="primer-acceso-guardar.php" method="post">
              <p class="form-text mt-0 mb-3">Los campos marcados con * son obligatorios.</p>

<?php require __DIR__ . '/../../comun/campos-contrasena.php'; ?>

              <button class="btn btn-primary w-100" type="submit">Guardar contraseña</button>
            </form>
          </div>
        </div>

        <p class="small mt-3 mb-0"><a class="fw-semibold" href="salir.php">Salir sin cambiarla</a></p>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
