<?php
// Datos de una página legal (privacidad, términos, accesibilidad): lee el texto de la base
// y lo deja dividido en secciones, listo para la vista.
// Antes de incluirlo la página define $legalKey (por ejemplo 'legal_privacidad') y $base.
// Deja: $legal (o null si no existe), $sections, $updated
//
// Formato del texto guardado:
//   ## Título            abre una sección
//   - texto              punto de una lista
//   línea en blanco      separa párrafos
//   [texto](enlace)      enlace (si no empieza con http, se toma desde la raíz del sitio)

require_once __DIR__ . '/../../comun/datos-sitio.php';

// Texto → HTML seguro, con los enlaces [texto](enlace)
function legalInline(string $text, string $base): string
{
  $safe = h($text);
  preg_match_all('/\[([^\]]+)\]\(([^)\s]+)\)/', $safe, $links, PREG_SET_ORDER);

  foreach ($links as $link) {
    $url  = preg_match('#^https?://#i', $link[2]) ? $link[2] : $base . ltrim($link[2], '/');
    $safe = str_replace($link[0], '<a href="' . $url . '">' . $link[1] . '</a>', $safe);
  }
  return $safe;
}

// Cierra el párrafo que se estaba armando y lo guarda en la sección actual
function legalCloseParagraph(array &$sections, int $current, array &$paragraph): void
{
  if ($paragraph) {
    $sections[$current]['blocks'][] = ['type' => 'p', 'text' => implode(' ', $paragraph)];
    $paragraph = [];
  }
}

// Texto guardado → lista de secciones, cada una con sus bloques (párrafos y listas)
function legalSections(string $text): array
{
  $sections = [['title' => '', 'id' => '', 'blocks' => []]];
  $current  = 0;
  $paragraph = [];

  foreach (preg_split('/\R/', trim($text)) as $line) {
    $line = trim($line);

    if (strpos($line, '## ') === 0) {
      legalCloseParagraph($sections, $current, $paragraph);
      $title      = trim(substr($line, 3));
      $sections[] = ['title' => $title, 'id' => slugify($title, 'seccion'), 'blocks' => []];
      $current    = count($sections) - 1;
    } elseif (strpos($line, '- ') === 0) {
      legalCloseParagraph($sections, $current, $paragraph);
      $last = count($sections[$current]['blocks']) - 1;

      if ($last >= 0 && $sections[$current]['blocks'][$last]['type'] === 'ul') {
        $sections[$current]['blocks'][$last]['items'][] = substr($line, 2);
      } else {
        $sections[$current]['blocks'][] = ['type' => 'ul', 'items' => [substr($line, 2)]];
      }
    } elseif ($line === '') {
      legalCloseParagraph($sections, $current, $paragraph);
    } else {
      $paragraph[] = $line;
    }
  }
  legalCloseParagraph($sections, $current, $paragraph);

  return $sections;
}

$stmt = mysqli_prepare($conexion, "SELECT titulo, contenido, actualizado_en FROM tblweb_secciones WHERE clave = ? AND grupo = 'Legal' AND visible = 1");
mysqli_stmt_bind_param($stmt, "s", $legalKey);
mysqli_stmt_execute($stmt);
$legal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
mysqli_stmt_close($stmt);

$sections = $legal ? legalSections((string) $legal['contenido']) : [];
$updated  = $legal ? formatDateEs($legal['actualizado_en']) : '';
