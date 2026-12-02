<?php
// Datos de la página de solicitudes en línea: deja las variables listas para la vista.
// Deja: $procedures, $student, $errors, $error, $data, $sentFolio
// Requiere que la sesión ya esté iniciada.

require_once __DIR__ . '/../../comun/datos-sitio.php';

// 1. Trámites que se pueden pedir: vienen de la base de datos
$result     = mysqli_query($conexion, "SELECT nombre FROM tblweb_tramites WHERE visible = 1 ORDER BY orden ASC, nombre ASC");
$procedures = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'nombre');

// 2. Alumno con sesión: sus datos salen de su cuenta
$student = $_SESSION['student'] ?? null;
$profile = null;

if ($student) {
  $stmt = mysqli_prepare($conexion, "SELECT nombre, correo, matricula FROM tblweb_alumnos WHERE id_alumno = ?");
  mysqli_stmt_bind_param($stmt, "i", $student['id']);
  mysqli_stmt_execute($stmt);
  $profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
}

// 3. Resultado del envío anterior (se usa una sola vez): errores, lo que escribió o el folio
$errors    = $_SESSION['request_errors'] ?? [];
$error     = $_SESSION['request_error'] ?? '';
$data      = $_SESSION['request_old'] ?? [
  'name'        => $student['name'] ?? '',
  'email'       => '',
  'student_id'  => $student['matricula'] ?? '',
  'type'        => '',
  'description' => '',
  'notice'      => '',
];
$sentFolio = $_SESSION['request_folio'] ?? '';

// Con sesión, nombre, correo y matrícula son siempre los de su cuenta
if ($profile) {
  $data['name']       = $profile['nombre'];
  $data['email']      = $profile['correo'];
  $data['student_id'] = $profile['matricula'];
}

unset($_SESSION['request_errors'], $_SESSION['request_error'], $_SESSION['request_old'], $_SESSION['request_folio']);
