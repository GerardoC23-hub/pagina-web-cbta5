<?php
// Guarda un alumno: recibe el formulario, valida y crea la cuenta (con contraseña temporal) o cambia nombre y correo.

require __DIR__ . '/../../comun/sesion-panel.php';
require __DIR__ . '/../../comun/validaciones.php';
require __DIR__ . '/contrasena-temporal.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/catalogos.php';

panel_require_login(['Administrador']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: lista.php');
  exit;
}

$id        = $_POST['id'] ?? null;
$isEditing = $id !== null && ctype_digit((string) $id);
$formPage  = 'formulario.php' . ($isEditing ? '?id=' . (int) $id : '');

// 1. Recibir lo que escribió el administrador
$student = [];
foreach (['matricula', 'nombre', 'correo', 'id_carrera', 'id_grado', 'id_grupo'] as $field) {
  $student[$field] = trim($_POST[$field] ?? '');
}

// 2. Al editar, la matrícula no cambia: se toma la que ya tiene
if ($isEditing) {
  $stmt = mysqli_prepare($conexion, "SELECT matricula FROM tblweb_alumnos WHERE id_alumno = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$found) {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
    header('Location: lista.php');
    exit;
  }
  $student['matricula'] = $found['matricula'];
}

// 3. Validar
$errors = [];

if (!preg_match('/^\d{8}$/', $student['matricula'])) {
  $errors['matricula'] = 'La matrícula tiene 8 números.';
}
if (($message = nameError($student['nombre'])) !== '') {
  $errors['nombre'] = $message;
}
if (!filter_var($student['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($student['correo']) > 120) {
  $errors['correo'] = 'Correo no válido.';
}

// Carrera, grado y grupo: deben ser una opción que sí existe
$choices = [
  'id_carrera'  => [$careers, 'id_carrera',  'Elige la carrera.'],
  'id_grado'    => [$grades,  'id_grado',    'Elige el grado.'],
  'id_grupo'    => [$groups,  'id_grupo',    'Elige el grupo.'],
];
foreach ($choices as $field => [$list, $key, $message]) {
  if (!ctype_digit($student[$field]) || !in_array((int) $student[$field], array_map('intval', array_column($list, $key)), true)) {
    $errors[$field] = $message;
  }
}

// La matrícula y el correo no pueden estar en otra cuenta
if (!$errors) {
  $currentId = $isEditing ? (int) $id : 0;
  $stmt      = mysqli_prepare($conexion, "SELECT matricula, correo FROM tblweb_alumnos WHERE (matricula = ? OR correo = ?) AND id_alumno <> ?");
  mysqli_stmt_bind_param($stmt, "ssi", $student['matricula'], $student['correo'], $currentId);
  mysqli_stmt_execute($stmt);
  $repeated = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if ($repeated && $repeated['matricula'] === $student['matricula']) {
    $errors['matricula'] = 'Esa matrícula ya existe.';
  } elseif ($repeated) {
    $errors['correo'] = 'Ese correo ya está en otra cuenta.';
  }
}

// Con errores: se regresa al formulario con lo que escribió y los mensajes
if ($errors) {
  $_SESSION['form_errors'] = $errors;
  $_SESSION['form_old']    = $student;
  header('Location: ' . $formPage);
  exit;
}

// 4. Guardar
if ($isEditing) {
  $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET nombre = ?, correo = ?, id_carrera = ?, id_grado = ?, id_grupo = ? WHERE id_alumno = ?");
  mysqli_stmt_bind_param($stmt, "ssiiii", $student['nombre'], $student['correo'], $student['id_carrera'], $student['id_grado'], $student['id_grupo'], $id);
} else {
  $password = tempPassword();
  $hash     = password_hash($password, PASSWORD_DEFAULT);
  $stmt     = mysqli_prepare($conexion, "INSERT INTO tblweb_alumnos (matricula, nombre, correo, contrasena, cambiar_contrasena, estado, id_carrera, id_grado, id_grupo) VALUES (?, ?, ?, ?, 1, 'Activa', ?, ?, ?)");
  mysqli_stmt_bind_param($stmt, "ssssiii", $student['matricula'], $student['nombre'], $student['correo'], $hash, $student['id_carrera'], $student['id_grado'], $student['id_grupo']);
}
$ok      = mysqli_stmt_execute($stmt);
$error   = mysqli_stmt_error($stmt);
$savedId = $isEditing ? (int) $id : mysqli_insert_id($conexion);
mysqli_stmt_close($stmt);

if ($ok) {
  panel_log($conexion, $isEditing ? 'Cambio' : 'Alta', 'tblweb_alumnos', $savedId, $student['matricula'] . ' ' . $student['nombre']);

  $_SESSION['flash'] = ['type' => 'success', 'text' => $isEditing
    ? 'Cambios guardados.'
    : 'Cuenta creada. Matrícula ' . $student['matricula'] . ', contraseña temporal: ' . $password . ' (cópiala ahora, no se vuelve a mostrar).'];
  header('Location: lista.php');
  exit;
}

error_log('alumnos: ' . $error);

$_SESSION['form_error'] = 'No se pudo guardar. Intenta de nuevo.';
$_SESSION['form_old']   = $student;
header('Location: ' . $formPage);
exit;
