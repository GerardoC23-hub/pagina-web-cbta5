<?php
// Restablece la contraseña de un alumno (solo por POST, desde la ventana de confirmación): crea una temporal.

require __DIR__ . '/../../comun/sesion-panel.php';
require __DIR__ . '/contrasena-temporal.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login(['Administrador']);

$id = $_POST['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && ctype_digit((string) $id)) {

  // 1. Buscar el alumno
  $stmt = mysqli_prepare($conexion, "SELECT matricula, nombre FROM tblweb_alumnos WHERE id_alumno = ? AND estado = 'Activa'");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if ($student) {
    // 2. Contraseña nueva, sin bloqueos, y se anulan los códigos de recuperación que tenía
    $password = tempPassword();
    $hash     = password_hash($password, PASSWORD_DEFAULT);

    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET contrasena = ?, cambiar_contrasena = 1, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_alumno = ?");
    mysqli_stmt_bind_param($stmt, "si", $hash, $id);
    $ok    = mysqli_stmt_execute($stmt);
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    if ($ok) {
      $stmt = mysqli_prepare($conexion, "DELETE FROM tblweb_recuperacion_alumnos WHERE id_alumno = ?");
      mysqli_stmt_bind_param($stmt, "i", $id);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_close($stmt);

      panel_log($conexion, 'Cambio', 'tblweb_alumnos', (int) $id, 'Contraseña restablecida: ' . $student['matricula']);

      $_SESSION['flash'] = ['type' => 'success', 'text' => 'Contraseña de ' . $student['nombre'] . ' restablecida. Temporal: ' . $password . ' (cópiala ahora, no se vuelve a mostrar).'];
    } else {
      error_log('alumnos-restablecer: ' . $error);
      $_SESSION['flash'] = ['type' => 'danger', 'text' => 'No se pudo restablecer. Intenta de nuevo.'];
    }
  } else {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe o está de baja.'];
  }
}

header('Location: lista.php');
exit;
