<?php
// Datos de la lista de Usuarios del panel: quién tiene acceso, con rol, estado y bloqueo.
// Deja: $users, $total, $search, $page, $totalPages

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$search = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);
$like   = '%' . $search . '%';

$sql  = "SELECT u.id_usuario, u.nombre_usuario, u.perfil, u.ultimo_acceso,
                t.nombre, t.a_paterno, t.a_materno, t.clave_trabajador,
                p.estado, p.cambiar_contrasena,
                (p.bloqueado_hasta IS NOT NULL AND p.bloqueado_hasta > NOW()) AS bloqueado
         FROM tblweb_panel_usuarios p
         JOIN tblusuarios u ON u.id_usuario = p.id_usuario
         JOIN tbltrabajador t ON t.id_trabajador = u.id_trabajador
         WHERE u.nombre_usuario LIKE ? OR t.nombre LIKE ? OR t.a_paterno LIKE ?
         ORDER BY t.nombre ASC, t.a_paterno ASC";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$users = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$total = count($users);

require_once __DIR__ . '/../../comun/paginacion.php';
[$users, $page, $totalPages] = paginateRows($users);
