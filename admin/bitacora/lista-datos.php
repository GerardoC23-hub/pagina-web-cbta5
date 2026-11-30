<?php
// Datos de la Bitácora: lee el registro de acciones con búsqueda, filtros y paginación.
// Deja: $entries, $total, $page, $totalPages, $actions, $search, $action, $from, $to

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../comun/datos-sitio.php';
require_once __DIR__ . '/../../comun/validaciones.php';

$perPage = 6;
$actions = enumValues($conexion, 'tblweb_bitacora', 'accion');

// 1. Filtros que llegan por la dirección
$search = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);
$action = in_array($_GET['accion'] ?? '', $actions, true) ? $_GET['accion'] : '';
$from   = validDate($_GET['desde'] ?? '') ? $_GET['desde'] : '';
$to     = validDate($_GET['hasta'] ?? '') ? $_GET['hasta'] : '';

$where  = ['1 = 1'];
$params = [];
$types  = '';

if ($search !== '') {
  $where[]  = '(usuario LIKE ? OR detalle LIKE ? OR tabla LIKE ?)';
  $like     = '%' . $search . '%';
  array_push($params, $like, $like, $like);
  $types   .= 'sss';
}
if ($action !== '') {
  $where[]  = 'accion = ?';
  $params[] = $action;
  $types   .= 's';
}
if ($from !== '') {
  $where[]  = 'fecha >= ?';
  $params[] = $from . ' 00:00:00';
  $types   .= 's';
}
if ($to !== '') {
  $where[]  = 'fecha <= ?';
  $params[] = $to . ' 23:59:59';
  $types   .= 's';
}
$condition = implode(' AND ', $where);

// 2. Cuántos registros hay con esos filtros
$stmt = mysqli_prepare($conexion, "SELECT COUNT(*) FROM tblweb_bitacora WHERE $condition");
if ($params) {
  mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total = (int) mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
mysqli_stmt_close($stmt);

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$offset     = ($page - 1) * $perPage;

// 3. Los registros de esta página, del más reciente al más antiguo
$sql  = "SELECT fecha, usuario, accion, tabla, detalle, ip
         FROM tblweb_bitacora
         WHERE $condition
         ORDER BY fecha DESC, id_bitacora DESC
         LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, $types . 'ii', ...[...$params, $perPage, $offset]);
mysqli_stmt_execute($stmt);
$entries = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
