<?php
// Guarda una pregunta frecuente: recibe el formulario, valida, guarda en la base y regresa a la lista.

require __DIR__ . '/../../comun/sesion-panel.php';
require __DIR__ . '/../../comun/validaciones.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: lista.php');
  exit;
}

$id        = $_POST['id'] ?? null;
$isEditing = $id !== null && ctype_digit((string) $id);
$formPage  = 'formulario.php' . ($isEditing ? '?id=' . (int) $id : '');

// Si la tabla aún no tiene la columna tema, se guarda sin ella
$hasTopic = mysqli_num_rows(mysqli_query($conexion, "SHOW COLUMNS FROM tblweb_preguntas LIKE 'tema'")) > 0;

// 1. Recibir lo que escribió la persona
$faq = [];
foreach (['pregunta', 'tema', 'respuesta', 'orden'] as $field) {
  $faq[$field] = trim($_POST[$field] ?? '');
}
$faq['visible'] = isset($_POST['visible']) ? 1 : 0;

// 2. Validar
$errors = [];

if (($message = textError($faq['pregunta'], 'la pregunta', 10, 200)) !== '') {
  $errors['pregunta'] = $message;
}
if ($hasTopic && ($message = textError($faq['tema'], 'el tema', 3, 60)) !== '') {
  $errors['tema'] = $message;
}
if (($message = textError($faq['respuesta'], 'la respuesta', 10, 1000)) !== '') {
  $errors['respuesta'] = $message;
}
if (($message = orderError($faq['orden'])) !== '') {
  $errors['orden'] = $message;
}

// Con errores: se regresa al formulario con lo que escribió y los mensajes
if ($errors) {
  $_SESSION['form_errors'] = $errors;
  $_SESSION['form_old']    = $faq;
  header('Location: ' . $formPage);
  exit;
}

// 3. Guardar
$order = (int) $faq['orden'];

if (!$hasTopic) {
  if ($isEditing) {
    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_preguntas SET pregunta = ?, respuesta = ?, orden = ?, visible = ? WHERE id_pregunta = ?");
    mysqli_stmt_bind_param($stmt, "ssiii", $faq['pregunta'], $faq['respuesta'], $order, $faq['visible'], $id);
  } else {
    $stmt = mysqli_prepare($conexion, "INSERT INTO tblweb_preguntas (pregunta, respuesta, orden, visible) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssii", $faq['pregunta'], $faq['respuesta'], $order, $faq['visible']);
  }
} elseif ($isEditing) {
  $stmt = mysqli_prepare($conexion, "UPDATE tblweb_preguntas SET pregunta = ?, tema = ?, respuesta = ?, orden = ?, visible = ? WHERE id_pregunta = ?");
  mysqli_stmt_bind_param($stmt, "sssiii", $faq['pregunta'], $faq['tema'], $faq['respuesta'], $order, $faq['visible'], $id);
} else {
  $stmt = mysqli_prepare($conexion, "INSERT INTO tblweb_preguntas (pregunta, tema, respuesta, orden, visible) VALUES (?, ?, ?, ?, ?)");
  mysqli_stmt_bind_param($stmt, "sssii", $faq['pregunta'], $faq['tema'], $faq['respuesta'], $order, $faq['visible']);
}
$ok    = mysqli_stmt_execute($stmt);
$error = mysqli_stmt_error($stmt);
$savedId = $isEditing ? (int) $id : mysqli_insert_id($conexion);
mysqli_stmt_close($stmt);

if ($ok) {
  panel_log($conexion, $isEditing ? 'Cambio' : 'Alta', 'tblweb_preguntas', $savedId, $faq['pregunta']);
  $_SESSION['flash'] = ['type' => 'success', 'text' => $isEditing ? 'Cambios guardados.' : 'Pregunta agregada.'];
  header('Location: lista.php');
  exit;
} else {
  error_log('preguntas: ' . $error);
  $_SESSION['form_error'] = 'No se pudo guardar. Intenta de nuevo.';
  $_SESSION['form_old']   = $faq;
  header('Location: ' . $formPage);
  exit;
}
