<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
}

// Datos que muestra la página (paso 3: solo si el código ya se verificó)
$step = 3;
require __DIR__ . '/recuperar-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'acceso';
$title       = 'Nueva contraseña · CBTa No. 5';
$description = 'Crea una contraseña nueva para tu cuenta de alumno.';
$styles      = ['pages/student-access.css'];
$scripts     = ['password-toggle.js', 'password-rules.js'];
$noindex     = true;

// Panel verde
$sideIcon   = 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4';
$sideTitle  = 'Crea una contraseña segura';
$sideText   = 'Elige una contraseña que solo tú conozcas y no uses en otros sitios.';
$sidePoints = ['Mínimo 8 caracteres', 'Una letra mayúscula', 'Un número', 'Un símbolo'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="auth-main flex-grow-1 d-flex">
  <div class="row g-0 flex-grow-1 w-100">

<?php require __DIR__ . '/../../comun/acceso-lateral.php'; ?>

    <section class="col-lg-7 d-flex align-items-center justify-content-center px-3 py-5" aria-labelledby="reset-title">
      <div class="auth-form w-100">
        <p class="text-uppercase fw-bold small text-danger mb-2">Paso 3 de 3</p>
        <h1 class="mb-2" id="reset-title">Nueva contraseña</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Escribe la contraseña que usarás de ahora en adelante.</p>

        <div class="card shadow-sm">
          <div class="card-body p-4">

<?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

            <form action="restablecer-guardar.php" method="post">
              <p class="form-text mt-0 mb-3">Los campos marcados con * son obligatorios.</p>

<?php require __DIR__ . '/../../comun/campos-contrasena.php'; ?>

              <button class="btn btn-primary w-100" type="submit">Guardar contraseña</button>
            </form>
          </div>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">Si el código venció, <a class="fw-semibold" href="recuperar.php">pide uno nuevo</a>.</p>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
