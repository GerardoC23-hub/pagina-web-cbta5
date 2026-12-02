<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
}

// Datos que muestra la página (paso 1: correo)
$step = 1;
require __DIR__ . '/recuperar-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'acceso';
$title       = 'Recuperar contraseña · CBTa No. 5';
$description = 'Recupera tu contraseña de alumno con un código que te enviamos al correo.';
$styles      = ['pages/student-access.css'];
$noindex     = true;

// Panel verde
$sideIcon   = 'M3 5h18v14H3z M3 7l9 6 9-6';
$sideTitle  = 'Recupera tu acceso';
$sideText   = 'Te enviamos un código de 6 números a tu correo.';
$sidePoints = ['Escribe el correo registrado', 'Escribe el código que te llega', 'Crea tu nueva contraseña'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="auth-main flex-grow-1 d-flex">
  <div class="row g-0 flex-grow-1 w-100">

<?php require __DIR__ . '/../../comun/acceso-lateral.php'; ?>

    <section class="col-lg-7 d-flex align-items-center justify-content-center px-3 py-5" aria-labelledby="recover-title">
      <div class="auth-form w-100">
        <a class="d-inline-block fw-semibold text-decoration-none mb-2" href="recuperar-cancelar.php">← Volver a Acceso alumnos</a>
        <p class="text-uppercase fw-bold small text-danger mb-2">Paso 1 de 3</p>
        <h1 class="mb-2" id="recover-title">Recuperar contraseña</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Te enviaremos un código por correo.</p>

        <div class="card shadow-sm">
          <div class="card-body p-4">

<?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

            <form action="recuperar-guardar.php" method="post">
              <p class="form-text mt-0 mb-3">Los campos marcados con * son obligatorios.</p>

              <div class="mb-4">
                <label class="form-label" for="email">Correo electrónico *</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="120" placeholder="nombre@correo.com" autocomplete="email" required>
              </div>

              <button class="btn btn-primary w-100" type="submit">Enviar código</button>
            </form>

            <p class="bg-tertiary rounded small p-3 mt-4 mb-0">Si el correo está registrado, recibirás un código de 6 números que vence en 10 minutos.</p>
          </div>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">¿No tienes correo registrado? Pide a Servicios Escolares que restablezcan tu cuenta.</p>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
