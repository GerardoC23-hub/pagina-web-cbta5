<?php
// Datos del formulario de Usuarios del panel: con ?id se edita una cuenta; sin id se da de alta una nueva.
// Deja: $id, $isEditing, $isSelf, $workers, $account, $errors, $error

// Solo se usa desde su vista (que ya pidió iniciar sesión)
if (!function_exists('panel_require_login')) {
  http_response_code(403);
  exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$id        = $_GET['id'] ?? null;
$isEditing = $id !== null && ctype_digit((string) $id);
$isSelf    = $isEditing && (int) $id === (int) $_SESSION['panel_user']['id'];

$account = ['id_trabajador' => '', 'nombre_usuario' => '', 'perfil' => 'editor', 'trabajador' => ''];
$workers = [];

if ($isEditing) {
  // 1. Al editar, leer la cuenta
  $sql  = "SELECT u.nombre_usuario, u.perfil, u.id_trabajador,
                  CONCAT_WS(' ', t.nombre, t.a_paterno, t.a_materno) AS trabajador
           FROM tblweb_panel_usuarios p
           JOIN tblusuarios u ON u.id_usuario = p.id_usuario
           JOIN tbltrabajador t ON t.id_trabajador = u.id_trabajador
           WHERE p.id_usuario = ?";
  $stmt = mysqli_prepare($conexion, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$found) {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
    header('Location: lista.php');
    exit;
  }
  $account = $found;
} else {
  // 2. En el alta, trabajadores activos que todavía no tienen cuenta
  $sql     = "SELECT t.id_trabajador, t.clave_trabajador, CONCAT_WS(' ', t.nombre, t.a_paterno, t.a_materno) AS trabajador
              FROM tbltrabajador t
              LEFT JOIN tblusuarios u ON u.id_trabajador = t.id_trabajador
              WHERE u.id_usuario IS NULL AND t.estatus = 'activo'
              ORDER BY t.nombre ASC, t.a_paterno ASC";
  $workers = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);
}

// 3. Si el guardado falló, recuperar lo que escribió y sus errores (se usan una sola vez)
$errors = $_SESSION['form_errors'] ?? [];
$error  = $_SESSION['form_error'] ?? '';
$old    = $_SESSION['form_old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_error'], $_SESSION['form_old']);

foreach ($old as $key => $value) {
  if (array_key_exists($key, $account)) {
    $account[$key] = $value;
  }
}
