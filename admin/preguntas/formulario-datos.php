<?php
// Datos del formulario de Preguntas frecuentes: con ?id se edita una pregunta; sin id se agrega una nueva.
// Deja: $id, $isEditing, $faq, $topics, $errors, $error

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$id        = $_GET['id'] ?? null;
$isEditing = $id !== null && ctype_digit((string) $id);

$faq = ['pregunta' => '', 'tema' => '', 'respuesta' => '', 'orden' => 0, 'visible' => 1];

// Si la tabla aún no tiene la columna tema, el formulario no lo pide
$hasTopic = mysqli_num_rows(mysqli_query($conexion, "SHOW COLUMNS FROM tblweb_preguntas LIKE 'tema'")) > 0;
$topicCol = $hasTopic ? 'tema' : "''";

// 1. Al editar, leer la pregunta de la base
if ($isEditing) {
  $stmt = mysqli_prepare($conexion, "SELECT pregunta, $topicCol AS tema, respuesta, orden, visible FROM tblweb_preguntas WHERE id_pregunta = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$found) {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
    header('Location: lista.php');
    exit;
  }
  $faq = $found;
}

// 2. Temas que ya existen (se ofrecen al escribir el tema)
$topics = [];
if ($hasTopic) {
  $topics = array_column(mysqli_fetch_all(mysqli_query($conexion, "SELECT DISTINCT tema FROM tblweb_preguntas ORDER BY tema"), MYSQLI_ASSOC), 'tema');
}

// 3. Si el guardado falló, recuperar lo que escribió y sus errores (se usan una sola vez)
$errors = $_SESSION['form_errors'] ?? [];
$error  = $_SESSION['form_error'] ?? '';
$old    = $_SESSION['form_old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_error'], $_SESSION['form_old']);

foreach ($old as $key => $value) {
  if (array_key_exists($key, $faq)) {
    $faq[$key] = $value;
  }
}
