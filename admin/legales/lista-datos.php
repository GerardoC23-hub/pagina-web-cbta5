<?php
// Datos de la lista de textos legales (privacidad, términos y accesibilidad).
// Deja: $legals

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$sql    = "SELECT clave, titulo, CHAR_LENGTH(contenido) AS largo, actualizado_en
           FROM tblweb_secciones WHERE grupo = 'Legal' ORDER BY orden, id_seccion";
$legals = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);

// Página pública de cada texto (relativa a la raíz del sitio)
$legalPages = [
  'legal_privacidad'    => 'publico/legales/privacidad.php',
  'legal_terminos'      => 'publico/legales/terminos.php',
  'legal_accesibilidad' => 'publico/legales/accesibilidad.php',
];
