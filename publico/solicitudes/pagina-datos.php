<?php
// Datos de la página de solicitudes en línea: deja las variables listas para la vista.
// Deja: $procedures, $student, $errors, $error, $data, $sentFolio
// Requiere que la sesión ya esté iniciada.

require_once __DIR__ . '/../../comun/datos-sitio.php';

// 1. Trámites que se pueden pedir: vienen de la base de datos
$result     = mysqli_query($conexion, "SELECT nombre FROM tblweb_tramites WHERE visible = 1 ORDER BY orden ASC, nombre ASC");
$procedures = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'nombre');

// 2. Alumno con sesión: se rellenan su nombre y su matrícula
$student = $_SESSION['student'] ?? null;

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

unset($_SESSION['request_errors'], $_SESSION['request_error'], $_SESSION['request_old'], $_SESSION['request_folio']);
