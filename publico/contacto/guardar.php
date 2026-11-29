<?php
// Guarda el mensaje del formulario de contacto: recibe, valida, inserta con folio y regresa a la página.
require_once __DIR__ . '/../../comun/sesion-segura.php';


require_once __DIR__ . '/../../comun/datos-sitio.php';

if (session_status() === PHP_SESSION_NONE) {
  startSecureSession();
}

$returnTo = 'pagina.php#formulario';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . $returnTo);
  exit;
}

// Asuntos válidos: los valores del ENUM de la columna asunto
$subjects = enumValues($conexion, 'tblweb_mensajes', 'asunto');

// 1. Recibir y limpiar los datos
$data = [];

foreach (['name', 'email', 'subject', 'message'] as $field) {
  $data[$field] = trim($_POST[$field] ?? '');
}
$data['notice'] = isset($_POST['notice']) ? '1' : '';

// 2. Validar
$errors = [];

if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 100) {
  $errors['name'] = 'Nombre: de 3 a 100 caracteres.';
}
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 120) {
  $errors['email'] = 'Correo no válido.';
}
if (!in_array($data['subject'], $subjects, true)) {
  $errors['subject'] = 'Elige un asunto.';
}
if (mb_strlen($data['message']) < 10 || mb_strlen($data['message']) > 600) {
  $errors['message'] = 'Mensaje: de 10 a 600 caracteres.';
}
if ($data['notice'] === '') {
  $errors['notice'] = 'Debes aceptar el aviso de privacidad.';
}

// Con errores: se regresa con lo que escribió y los mensajes
if ($errors) {
  $_SESSION['contact_errors'] = $errors;
  $_SESSION['contact_old']    = $data;
  header('Location: ' . $returnTo);
  exit;
}

// 3. Guardar el mensaje con un folio de seguimiento
$sql = "INSERT INTO tblweb_mensajes (folio, nombre, correo, asunto, mensaje, aviso_aceptado) VALUES (?, ?, ?, ?, ?, 1)";

$saved = false;
$error = '';

for ($attempt = 0; $attempt < 3 && !$saved; $attempt++) {
  $folio = 'MSG-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

  $stmt = mysqli_prepare($conexion, $sql);
  mysqli_stmt_bind_param($stmt, "sssss", $folio, $data['name'], $data['email'], $data['subject'], $data['message']);
  $saved     = mysqli_stmt_execute($stmt);
  $errorCode = mysqli_stmt_errno($stmt);
  $error     = mysqli_stmt_error($stmt);
  mysqli_stmt_close($stmt);

  // 1062 = el folio ya existe: se genera otro. Cualquier otro error se deja de intentar
  if (!$saved && $errorCode !== 1062) {
    break;
  }
}

if ($saved) {
  $_SESSION['contact_folio'] = $folio;
} else {
  error_log('contacto: ' . $error);

  $_SESSION['contact_error'] = 'No se pudo enviar. Intenta de nuevo.';
  $_SESSION['contact_old']   = $data;
}

// 4. Volver a la página (PRG)
header('Location: ' . $returnTo);
exit;
