<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
}

// Datos que muestra la página
require __DIR__ . '/acceso-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'acceso';
$title       = 'Acceso alumnos · CBTa No. 5';
$description = 'Entra con tu matrícula y tu contraseña para ver contenido exclusivo para alumnos.';
$styles      = ['pages/student-access.css'];
$scripts     = ['password-toggle.js'];
$noindex     = true;

// Panel verde
$sideIcon   = 'M4 11h16v10H4z M8 11V7a4 4 0 0 1 8 0v4';
$sideTitle  = 'Tu espacio en el CBTa No. 5';
$sideText   = 'Consulta avisos, descarga materiales y da seguimiento a tus solicitudes desde un solo lugar.';
$sidePoints = ['Avisos exclusivos para alumnos', 'Materiales de estudio en PDF', 'Seguimiento de tus solicitudes con folio'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="auth-main flex-grow-1 d-flex">
  <div class="row g-0 flex-grow-1 w-100">

<?php require __DIR__ . '/../../comun/acceso-lateral.php'; ?>

    <section class="col-lg-7 d-flex align-items-center justify-content-center px-3 py-5" aria-labelledby="login-title">
      <div class="auth-form w-100">
        <p class="text-uppercase fw-bold small text-danger mb-2">Acceso alumnos</p>
        <h1 class="mb-2" id="login-title">Bienvenido de nuevo</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Entra con tu matrícula y tu contraseña.</p>

        <div class="card shadow-sm">
          <div class="card-body p-4">

<?php if ($success !== ''): ?>
            <div class="alert alert-success" role="status"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

            <form action="acceso-guardar.php" method="post">
              <p class="form-text mt-0 mb-3">Los campos marcados con * son obligatorios.</p>

              <div class="mb-3">
                <label class="form-label" for="student-id">Matrícula *</label>
                <input class="form-control" id="student-id" name="student_id" type="text" inputmode="numeric" pattern="\d{8}" maxlength="8" placeholder="Ej. 20260001" autocomplete="username" value="<?= h($oldId) ?>" required>
                <div class="form-text">Son 8 números.</div>
              </div>

              <div class="mb-4">
                <label class="form-label" for="student-password">Contraseña *</label>
                <div class="input-group">
                  <input class="form-control" id="student-password" name="password" type="password" autocomplete="current-password" required>
                  <button class="btn btn-outline-primary" type="button" data-toggle-password="student-password" aria-pressed="false">Mostrar</button>
                </div>
              </div>

              <button class="btn btn-primary w-100" type="submit">Entrar</button>
            </form>

            <p class="text-center mt-3 mb-0"><a class="fw-semibold" href="recuperar.php">¿Olvidaste tu contraseña?</a></p>
          </div>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">En tu primer acceso deberás cambiar tu contraseña. Tras 5 intentos fallidos se bloquea el acceso por 15 minutos y la sesión se cierra a los 30 minutos sin actividad.</p>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
