<?php
// Datos de la lista del carrusel: deja las variables listas para la vista.
// Deja: $slides, $total, $today, $maxVisible

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../comun/datos-sitio.php';

$limits     = require __DIR__ . '/limites.php';
$maxVisible = $limits['maxVisible'];

// 1. Leer todos los slides, en su orden
$sql    = "SELECT * FROM tblweb_carrusel ORDER BY orden ASC, id_carrusel DESC";
$slides = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);

// 2. Datos para mostrar la lista
$total = count($slides);

require_once __DIR__ . '/../../comun/paginacion.php';
[$slides, $page, $totalPages] = paginateRows($slides);
$today = date('Y-m-d');
