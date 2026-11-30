<?php
// Restablece la contraseña de una cuenta del panel (solo por POST): crea una temporal y quita el bloqueo.

require __DIR__ . '/../../comun/sesion-panel.php';
require __DIR__ . '/contrasena-temporal.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login(['Administrador']);

$id = $_POST['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && ctype_digit((string) $id)) {

  // 1. Buscar la cuenta
  $sql  = "SELECT u.nombre_usuario FROM tblweb_panel_usuarios p JOIN tblusuarios u ON u.id_usuario = p.id_usuario WHERE p.id_usuario = ?";
  $stmt = mysqli_prepare($conexion, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if ($user) {
    // 2. Contraseña nueva y sin bloqueos (todo o nada)
    $password = panelTempPassword();
    $hash     = md5($password);

    try {
      mysqli_begin_transaction($conexion);

      $stmt = mysqli_prepare($conexion, "UPDATE tblusuarios SET password = ? WHERE id_usuario = ?");
      mysqli_stmt_bind_param($stmt, "si", $hash, $id);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_close($stmt);

      $stmt = mysqli_prepare($conexion, "UPDATE tblweb_panel_usuarios SET cambiar_contrasena = 1, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?");
      mysqli_stmt_bind_param($stmt, "i", $id);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_close($stmt);

      mysqli_commit($conexion);

      panel_log($conexion, 'Cambio de contraseña', 'tblusuarios', (int) $id, 'Restablecida por el administrador: ' . $user['nombre_usuario']);

      $_SESSION['flash'] = ['type' => 'success', 'text' => 'Contraseña de ' . $user['nombre_usuario'] . ' restablecida. Temporal: ' . $password . ' (cópiala ahora, no se vuelve a mostrar).'];
    } catch (mysqli_sql_exception $exception) {
      mysqli_rollback($conexion);
      error_log('usuarios-restablecer: ' . $exception->getMessage());

      $_SESSION['flash'] = ['type' => 'danger', 'text' => 'No se pudo restablecer. Intenta de nuevo.'];
    }
  } else {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
  }
}

header('Location: lista.php');
exit;
