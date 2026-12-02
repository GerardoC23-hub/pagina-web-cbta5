<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
}

// Datos que muestra la página (paso 2: código)
$step = 2;
require __DIR__ . '/recuperar-datos.php';

// Configuración de la página
$base        = '../../';
$pagina      = 'acceso';
$title       = 'Verificar código · CBTa No. 5';
$description = 'Escribe el código que enviamos a tu correo.';
$styles      = ['pages/student-access.css'];
$noindex     = true;

// Panel verde
$sideIcon   = 'M3 5h18v14H3z M3 7l9 6 9-6';
$sideTitle  = 'Revisa tu correo';
$sideText   = 'Si la cuenta existe, el código ya va en camino.';
$sidePoints = ['El código tiene 6 números', 'Vence en 10 minutos', 'Revisa también la carpeta de spam'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="auth-main flex-grow-1 d-flex">
  <div class="row g-0 flex-grow-1 w-100">

<?php require __DIR__ . '/../../comun/acceso-lateral.php'; ?>

    <section class="col-lg-7 d-flex align-items-center justify-content-center px-3 py-5" aria-labelledby="code-title">
      <div class="auth-form w-100">
        <a class="d-inline-block fw-semibold text-decoration-none mb-2" href="recuperar-cancelar.php">← Cancelar</a>
        <p class="text-uppercase fw-bold small text-danger mb-2">Paso 2 de 3</p>
        <h1 class="mb-2" id="code-title">Verificar código</h1>
        <p class="lead fs-5 fw-normal text-body-secondary mb-4">Escribe el código de 6 números que enviamos a tu correo.</p>

        <div class="card shadow-sm">
          <div class="card-body p-4">

<?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

            <form action="verificar-guardar.php" method="post">
              <div class="mb-4">
                <label class="form-label" for="code">Código del correo *</label>
                <input class="form-control" id="code" name="code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required>
              </div>

              <button class="btn btn-primary w-100" type="submit">Verificar código</button>
            </form>
          </div>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">¿No llegó o venció? <a class="fw-semibold" href="recuperar.php">Pide uno nuevo</a>.</p>
      </div>
    </section>

  </div>
</main>

<?php require __DIR__ . '/../../comun/pie.php'; ?>
