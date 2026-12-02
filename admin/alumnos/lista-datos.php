<?php
// Datos de la lista de Cuentas de alumnos: lee la base (con buscador y filtros) y deja las variables listas para la vista.
// Deja: $students, $total, $search, $filtered, $page, $totalPages, y las listas de catalogos.php

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/catalogos.php';

$search = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);
$like   = '%' . $search . '%';

$where  = ["(a.matricula LIKE ? OR a.nombre LIKE ?)"];
$types  = 'ss';
$params = [$like, $like];

// Estado
$status = $_GET['estado'] ?? '';
if (in_array($status, ['Activa', 'Baja'], true)) {
  $where[]  = 'a.estado = ?';
  $types   .= 's';
  $params[] = $status;
}

// Carrera, grado y grupo (solo números)
foreach (['carrera' => 'id_carrera', 'grado' => 'id_grado', 'grupo' => 'id_grupo'] as $name => $column) {
  $value = $_GET[$name] ?? '';
  if ($value !== '' && ctype_digit($value)) {
    $where[]  = "a.$column = ?";
    $types   .= 'i';
    $params[] = (int) $value;
  }
}

$filtered = count($where) > 1 || $search !== '';

$sql  = "SELECT a.id_alumno, a.matricula, a.nombre, a.correo, a.estado, a.cambiar_contrasena, a.ultimo_acceso,
                c.nombre AS carrera, g.nombre AS grado, p.nombre AS grupo
         FROM tblweb_alumnos a
         LEFT JOIN tblweb_carreras c ON c.id_carrera  = a.id_carrera
         LEFT JOIN tblweb_grados   g ON g.id_grado    = a.id_grado
         LEFT JOIN tblweb_grupos   p ON p.id_grupo    = a.id_grupo
         WHERE " . implode(' AND ', $where) . "
         ORDER BY a.matricula DESC";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$total = count($students);

require_once __DIR__ . '/../../comun/paginacion.php';
[$students, $page, $totalPages] = paginateRows($students);
