<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
}

// Datos que muestra la página (paso 1 o paso 2)
require __DIR__ . '/recuperar-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'acceso';
$title       = 'Recuperar contraseña · CBTa No. 5';
$description = 'Recupera tu contraseña de alumno con un enlace que te enviamos al correo.';
$styles      = ['pages/student-access.css'];
$noindex     = true;

// Panel verde
if ($sent) {
    $sideIcon   = 'M3 5h18v14H3z M3 7l9 6 9-6';
    $sideTitle  = 'Revisa tu correo';
    $sideText   = 'Si la cuenta existe, el enlace ya va en camino.';
    $sidePoints = ['El enlace sirve una sola vez', 'Vence en 30 minutos', 'Revisa también la carpeta de spam'];
} else {
    $sideIcon   = 'M3 5h18v14H3z M3 7l9 6 9-6';
    $sideTitle  = 'Recupera tu acceso';
    $sideText   = 'Te enviamos un enlace a tu correo para que crees una contraseña nueva.';
    $sidePoints = ['Escribe el correo registrado', 'Abre el enlace que te llega', 'Crea tu nueva contraseña'];
}

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="auth-main flex-grow-1 d-flex">
  <div class="row g-0 flex-grow-1 w-100">

<?php require __DIR__ . '/../../comun/acceso-lateral.php'; ?>

    <section class="col-lg-7 d-flex align-items-center justify-content-center px-3 py-5" aria-labelledby="recover-title">
      <div class="auth-form w-100">

<?php if (!$sent): ?>
        <a class="d-inline-block fw-semibold text-decoration-none mb-2" href="acceso.php">← Volver a Acceso alumnos</a>
        <p class="text-uppercase fw-bold small text-danger mb-2">Paso 1 de 3</p>
        <h1 class="mb-2" id="recover-title">Recuperar contraseña</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Te enviaremos un enlace por correo.</p>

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

              <button class="btn btn-primary w-100" type="submit">Enviar enlace</button>
            </form>

            <p class="bg-tertiary rounded small p-3 mt-4 mb-0">Si el correo está registrado, recibirás un enlace para crear una nueva contraseña. Sirve una sola vez y vence en 30 minutos. Por seguridad, el mensaje es el mismo aunque el correo no exista.</p>
          </div>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">¿No tienes correo registrado? Pide a Servicios Escolares que restablezcan tu cuenta.</p>

<?php else: ?>
        <p class="text-uppercase fw-bold small text-danger mb-2">Paso 2 de 3</p>
        <h1 class="mb-2" id="recover-title">Enlace enviado</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Revisa tu bandeja de entrada.</p>

        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="alert alert-success" role="status">Si el correo está registrado, te enviamos un enlace para crear una nueva contraseña.</div>

            <ul class="list-unstyled d-grid gap-2 mb-4">
              <li>El enlace vence en 30 minutos.</li>
              <li>Sirve una sola vez.</li>
              <li>Si no lo ves, revisa la carpeta de spam.</li>
            </ul>

            <a class="btn btn-outline-primary w-100" href="acceso.php">Volver a Acceso alumnos</a>
          </div>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">¿No llegó? <a class="fw-semibold" href="recuperar.php">Pide un enlace nuevo</a>.</p>
<?php endif; ?>

      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
