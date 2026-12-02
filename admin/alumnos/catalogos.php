<?php
// Listas de Cuentas de alumnos: carreras, grados y grupos (salen de la base).
// Deja: $careers, $grades, $groups

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

function readList(mysqli $conexion, string $sql): array
{
  return mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);
}

// Dibuja las opciones de una lista desplegable y marca la elegida
function showOptions(array $rows, string $valueKey, string $labelKey, $selected): void
{
  foreach ($rows as $row) {
    $mark = (string) $row[$valueKey] === (string) $selected ? ' selected' : '';
    echo '<option value="' . (int) $row[$valueKey] . '"' . $mark . '>' . htmlspecialchars($row[$labelKey], ENT_QUOTES, 'UTF-8') . "</option>\n";
  }
}

$careers = readList($conexion, "SELECT id_carrera, nombre FROM tblweb_carreras WHERE activa = 1 ORDER BY orden");
$grades  = readList($conexion, "SELECT id_grado, nombre FROM tblweb_grados ORDER BY id_grado");
$groups  = readList($conexion, "SELECT id_grupo, nombre FROM tblweb_grupos ORDER BY id_grupo");
