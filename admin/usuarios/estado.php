<?php
// Da de baja o reactiva una cuenta del panel (solo por POST, desde la ventana de confirmación).

require __DIR__ . '/../../comun/sesion-panel.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login(['Administrador']);

$id = $_POST['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && ctype_digit((string) $id)) {

  // 1. Buscar la cuenta y ver cómo está ahora
  $sql  = "SELECT u.nombre_usuario, p.estado FROM tblweb_panel_usuarios p JOIN tblusuarios u ON u.id_usuario = p.id_usuario WHERE p.id_usuario = ?";
  $stmt = mysqli_prepare($conexion, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if (!$user) {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
  } elseif ((int) $id === (int) $_SESSION['panel_user']['id']) {
    // Nadie se da de baja a sí mismo: el panel no se queda sin administrador
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'No puedes darte de baja a ti mismo.'];
  } else {
    // 2. Cambiar al estado contrario y dejar la bitácora
    $status = $user['estado'] === 'Activo' ? 'Inactivo' : 'Activo';

    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_panel_usuarios SET estado = ? WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    panel_log($conexion, $status === 'Inactivo' ? 'Baja' : 'Cambio', 'tblusuarios', (int) $id, ($status === 'Inactivo' ? 'Baja: ' : 'Reactivada: ') . $user['nombre_usuario']);

    $_SESSION['flash'] = ['type' => 'success', 'text' => $status === 'Inactivo' ? 'Cuenta dada de baja.' : 'Cuenta reactivada.'];
  }
}

header('Location: lista.php');
exit;
