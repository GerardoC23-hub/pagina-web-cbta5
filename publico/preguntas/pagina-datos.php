<?php
// Datos de Preguntas frecuentes: lee la base y deja las variables listas para la vista.
// Deja: $faqs, $topics, $topic

require_once __DIR__ . '/../../comun/datos-sitio.php';

// Si la tabla aún no tiene la columna tema, la página funciona sin el filtro
$hasTopic = mysqli_num_rows(mysqli_query($conexion, "SHOW COLUMNS FROM tblweb_preguntas LIKE 'tema'")) > 0;
$topicCol = $hasTopic ? 'tema' : "''";

// 1. Temas que tienen preguntas visibles y el tema elegido en el filtro
$topics = [];
if ($hasTopic) {
    $sql    = "SELECT DISTINCT tema FROM tblweb_preguntas WHERE visible = 1 ORDER BY tema ASC";
    $topics = array_column(mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC), 'tema');
}
$topic  = in_array($_GET['topic'] ?? '', $topics, true) ? $_GET['topic'] : '';

// 2. Preguntas visibles (del tema elegido, si hay uno)
$sql  = "SELECT pregunta, $topicCol AS tema, respuesta FROM tblweb_preguntas
         WHERE visible = 1 AND (? = '' OR $topicCol = ?)
         ORDER BY orden ASC, id_pregunta ASC";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "ss", $topic, $topic);
mysqli_stmt_execute($stmt);
$faqs = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
