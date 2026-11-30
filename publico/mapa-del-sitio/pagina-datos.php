<?php
// Datos del Mapa del sitio: lee de la base los nombres de las páginas de texto y las últimas noticias.
// Deja: $aboutTitles (clave => título), $legalTitles (clave => título), $latestNews

require_once __DIR__ . '/../../comun/datos-sitio.php';

// 1. Títulos de las páginas de Nosotros y de las páginas legales
$aboutTitles = [];
$legalTitles = [];
$result      = mysqli_query($conexion, "SELECT clave, titulo, grupo FROM tblweb_secciones WHERE visible = 1 AND grupo IN ('Institucional', 'Legal')");

while ($row = mysqli_fetch_assoc($result)) {
  if ($row['grupo'] === 'Legal') {
    $legalTitles[$row['clave']] = $row['titulo'];
  } else {
    $aboutTitles[$row['clave']] = $row['titulo'];
  }
}

// 2. Últimas noticias públicas
$sql        = "SELECT id_publicacion, titulo FROM tblweb_publicaciones
               WHERE estado = 'Publicada' AND solo_alumnos = 0 AND fecha_publicacion <= CURDATE()
               ORDER BY fecha_publicacion DESC, id_publicacion DESC LIMIT 5";
$latestNews = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);
