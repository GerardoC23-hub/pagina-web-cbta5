<?php
// Datos de la lista de Servicios del panel: lee la base y deja las variables listas para la vista.
// Deja: $services, $total

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../comun/datos-sitio.php';

// Solo los servicios (la tabla también guarda clubes y actividades)
$sql      = "SELECT id_actividad, nombre, descripcion, horario
             FROM tblweb_actividades
             WHERE tipo = 'Servicio'
             ORDER BY orden ASC, id_actividad ASC";
$services = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);

$total = count($services);

require_once __DIR__ . '/../../comun/paginacion.php';
[$services, $page, $totalPages] = paginateRows($services);
