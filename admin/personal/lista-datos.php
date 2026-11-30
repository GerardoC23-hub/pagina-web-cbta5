<?php
// Datos de la lista de Personal: lee la base y deja las variables listas para la vista.
// Deja: $people, $total

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$sql    = "SELECT id_personal, nombre, cargo, tipo, foto, orden, autorizado
           FROM tblweb_personal
           ORDER BY orden ASC, nombre ASC";
$people = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);
$total  = count($people);

require_once __DIR__ . '/../../comun/paginacion.php';
[$people, $page, $totalPages] = paginateRows($people);
