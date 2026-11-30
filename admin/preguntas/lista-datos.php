<?php
// Datos de la lista de Preguntas frecuentes: lee la base y deja las variables listas para la vista.
// Deja: $faqs, $total

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$sql   = "SELECT id_pregunta, pregunta, tema, respuesta, orden, visible FROM tblweb_preguntas ORDER BY orden, id_pregunta";
$faqs  = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);
$total = count($faqs);

require_once __DIR__ . '/../../comun/paginacion.php';
[$faqs, $page, $totalPages] = paginateRows($faqs);
