<?php
// Datos de Servicios (lista pública): lee la base y deja las variables listas para la vista.
// Deja: $services (los de la página actual), $page, $totalPages

require_once __DIR__ . '/../../comun/datos-sitio.php';

$perPage = 6;

// 1. Cuántos servicios hay y en qué página estamos
$total      = (int) mysqli_fetch_row(mysqli_query($conexion, "SELECT COUNT(*) FROM tblweb_actividades WHERE tipo = 'Servicio' AND visible = 1"))[0];
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$offset     = ($page - 1) * $perPage;

// 2. Los servicios de esa página
$sql  = "SELECT id_actividad, nombre, descripcion, horario, responsable, imagen
         FROM tblweb_actividades
         WHERE tipo = 'Servicio' AND visible = 1
         ORDER BY orden ASC, id_actividad ASC
         LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "ii", $perPage, $offset);
mysqli_stmt_execute($stmt);
$services = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
