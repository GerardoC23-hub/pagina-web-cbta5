<?php
// Datos de la consulta por folio: busca la solicitud y deja solo lo que se puede mostrar.
// Deja: $folio, $request, $error
// Requiere que la sesión ya esté iniciada.

require_once __DIR__ . '/../../comun/datos-sitio.php';

$folio   = strtoupper(trim($_GET['folio'] ?? ''));
$request = null;
$error   = '';

if ($folio !== '') {
  // Máximo 10 intentos fallidos cada 15 minutos por visitante
  $now                     = time();
  $_SESSION['folio_tries'] = array_filter($_SESSION['folio_tries'] ?? [], fn($time) => $now - $time < 900);

  if (count($_SESSION['folio_tries']) >= 10) {
    $error = 'Demasiados intentos. Espera unos minutos.';
  } elseif (!preg_match('/^SOL-[0-9]{6}-[0-9A-F]{6}$/', $folio)) {
    $error = 'Folio no válido.';
    $_SESSION['folio_tries'][] = $now;
  } else {
    // Solo se leen folio, trámite, estado y fechas: nada de datos personales ni notas internas
    $stmt = mysqli_prepare($conexion, "SELECT folio, tipo, estado, recibida_en, atendida_en FROM tblweb_solicitudes WHERE folio = ?");
    mysqli_stmt_bind_param($stmt, "s", $folio);
    mysqli_stmt_execute($stmt);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$request) {
      $error = 'No encontramos ese folio.';
      $_SESSION['folio_tries'][] = $now;
    }
  }
}
