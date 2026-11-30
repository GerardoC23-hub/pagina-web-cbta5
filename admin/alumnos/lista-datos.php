<?php
// Datos de la lista de Cuentas de alumnos: lee la base (con buscador) y deja las variables listas para la vista.
// Deja: $students, $total, $search, $page, $totalPages

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$search = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);
$like   = '%' . $search . '%';

$sql  = "SELECT id_alumno, matricula, nombre, correo, estado, cambiar_contrasena, ultimo_acceso
         FROM tblweb_alumnos
         WHERE matricula LIKE ? OR nombre LIKE ?
         ORDER BY matricula DESC";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "ss", $like, $like);
mysqli_stmt_execute($stmt);
$students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$total = count($students);

require_once __DIR__ . '/../../comun/paginacion.php';
[$students, $page, $totalPages] = paginateRows($students);
