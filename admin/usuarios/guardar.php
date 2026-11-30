<?php
// Guarda un usuario del panel: valida y da de alta la cuenta (con contraseña temporal) o cambia su usuario y rol.

require __DIR__ . '/../../comun/sesion-panel.php';
require __DIR__ . '/contrasena-temporal.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login(['Administrador']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: lista.php');
  exit;
}

$id        = $_POST['id'] ?? null;
$isEditing = $id !== null && ctype_digit((string) $id);
$isSelf    = $isEditing && (int) $id === (int) $_SESSION['panel_user']['id'];
$formPage  = 'formulario.php' . ($isEditing ? '?id=' . (int) $id : '');
$roles     = ['administrador', 'editor'];

// 1. Recibir lo que escribió el administrador
$account = [
  'id_trabajador'  => trim($_POST['trabajador'] ?? ''),
  'nombre_usuario' => trim($_POST['usuario'] ?? ''),
  'perfil'         => trim($_POST['rol'] ?? ''),
];

// 2. Al editar, buscar la cuenta (el rol actual sirve para cuidar el propio)
if ($isEditing) {
  $stmt = mysqli_prepare($conexion, "SELECT u.perfil FROM tblweb_panel_usuarios p JOIN tblusuarios u ON u.id_usuario = p.id_usuario WHERE p.id_usuario = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $current = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$current) {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
    header('Location: lista.php');
    exit;
  }
}

// 3. Validar
$errors = [];

if (!preg_match('/^[a-z0-9._]{4,30}$/', $account['nombre_usuario'])) {
  $errors['usuario'] = 'Usuario: de 4 a 30, minúsculas, números, punto y guion bajo.';
}

if ($isSelf) {
  // El administrador no se cambia su propio rol (el campo viene deshabilitado)
  if ($account['perfil'] !== '' && $account['perfil'] !== $current['perfil']) {
    $errors['rol'] = 'No puedes cambiar tu propio rol.';
  }
  $account['perfil'] = $current['perfil'];
} elseif (!in_array($account['perfil'], $roles, true)) {
  $errors['rol'] = 'Elige un rol.';
}

// El usuario no puede estar en otra cuenta
if (!isset($errors['usuario'])) {
  $currentId = $isEditing ? (int) $id : 0;
  $stmt      = mysqli_prepare($conexion, "SELECT id_usuario FROM tblusuarios WHERE nombre_usuario = ? AND id_usuario <> ?");
  mysqli_stmt_bind_param($stmt, "si", $account['nombre_usuario'], $currentId);
  mysqli_stmt_execute($stmt);
  $repeated = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if ($repeated) {
    $errors['usuario'] = 'Ese usuario ya existe.';
  }
}

// En el alta: el trabajador debe estar activo y sin cuenta
if (!$isEditing) {
  $workerId = ctype_digit($account['id_trabajador']) ? (int) $account['id_trabajador'] : 0;
  $sql      = "SELECT t.id_trabajador FROM tbltrabajador t
               LEFT JOIN tblusuarios u ON u.id_trabajador = t.id_trabajador
               WHERE t.id_trabajador = ? AND t.estatus = 'activo' AND u.id_usuario IS NULL";
  $stmt     = mysqli_prepare($conexion, $sql);
  mysqli_stmt_bind_param($stmt, "i", $workerId);
  mysqli_stmt_execute($stmt);
  $worker = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$worker) {
    $errors['trabajador'] = 'Elige un trabajador.';
  }
}

// Con errores: se regresa al formulario con lo que escribió y los mensajes
if ($errors) {
  $_SESSION['form_errors'] = $errors;
  $_SESSION['form_old']    = $account;
  header('Location: ' . $formPage);
  exit;
}

// 4. Guardar (todo o nada)
try {
  mysqli_begin_transaction($conexion);

  if ($isEditing) {
    $stmt = mysqli_prepare($conexion, "UPDATE tblusuarios SET nombre_usuario = ?, perfil = ? WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $account['nombre_usuario'], $account['perfil'], $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $savedId = (int) $id;
  } else {
    $password = panelTempPassword();
    $hash     = md5($password);

    $stmt = mysqli_prepare($conexion, "INSERT INTO tblusuarios (nombre_usuario, password, perfil, id_trabajador) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssi", $account['nombre_usuario'], $hash, $account['perfil'], $workerId);
    mysqli_stmt_execute($stmt);
    $savedId = mysqli_insert_id($conexion);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conexion, "INSERT INTO tblweb_panel_usuarios (id_usuario, estado, cambiar_contrasena, intentos_fallidos, creado_en) VALUES (?, 'Activo', 1, 0, NOW())");
    mysqli_stmt_bind_param($stmt, "i", $savedId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }

  mysqli_commit($conexion);
} catch (mysqli_sql_exception $exception) {
  mysqli_rollback($conexion);
  error_log('usuarios-panel: ' . $exception->getMessage());

  $_SESSION['form_error'] = 'No se pudo guardar. Intenta de nuevo.';
  $_SESSION['form_old']   = $account;
  header('Location: ' . $formPage);
  exit;
}

panel_log($conexion, $isEditing ? 'Cambio' : 'Alta', 'tblusuarios', $savedId, $account['nombre_usuario'] . ' (' . $account['perfil'] . ')');

$_SESSION['flash'] = ['type' => 'success', 'text' => $isEditing
  ? 'Cambios guardados.'
  : 'Usuario creado: ' . $account['nombre_usuario'] . ', contraseña temporal: ' . $password . ' (cópiala ahora, no se vuelve a mostrar).'];
header('Location: lista.php');
exit;
