<?php
// Datos del formulario de Cuentas de alumnos: con ?id se edita un alumno; sin id se crea uno nuevo.
// Deja: $id, $isEditing, $student, $errors, $error

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/catalogos.php';

$id        = $_GET['id'] ?? null;
$isEditing = $id !== null && ctype_digit((string) $id);

$student = ['matricula' => '', 'nombre' => '', 'correo' => '', 'id_carrera' => '', 'id_grado' => '', 'id_grupo' => ''];

// 1. Al editar, leer el alumno de la base
if ($isEditing) {
  $stmt = mysqli_prepare($conexion, "SELECT matricula, nombre, correo, id_carrera, id_grado, id_grupo FROM tblweb_alumnos WHERE id_alumno = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$found) {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
    header('Location: lista.php');
    exit;
  }
  $student = array_map(fn($value) => $value ?? '', $found);
}

// 2. Si el guardado falló, recuperar lo que escribió y sus errores (se usan una sola vez)
$errors = $_SESSION['form_errors'] ?? [];
$error  = $_SESSION['form_error'] ?? '';
$old    = $_SESSION['form_old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_error'], $_SESSION['form_old']);

foreach ($old as $key => $value) {
  if (array_key_exists($key, $student)) {
    $student[$key] = $value;
  }
}
