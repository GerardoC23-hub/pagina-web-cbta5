<?php
// Da de baja o reactiva la cuenta de un alumno (solo por POST, desde la ventana de confirmación).

require __DIR__ . '/../../comun/sesion-panel.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login(['Administrador']);

$id = $_POST['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && ctype_digit((string) $id)) {

  // 1. Buscar el alumno y ver cómo está ahora
  $stmt = mysqli_prepare($conexion, "SELECT matricula, nombre, estado FROM tblweb_alumnos WHERE id_alumno = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if ($student) {
    // 2. Cambiar al estado contrario y dejar la bitácora
    $status = $student['estado'] === 'Activa' ? 'Baja' : 'Activa';

    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET estado = ? WHERE id_alumno = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $id);
    $ok    = mysqli_stmt_execute($stmt);
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    if ($ok) {
      panel_log($conexion, $status === 'Baja' ? 'Baja' : 'Cambio', 'tblweb_alumnos', (int) $id, ($status === 'Baja' ? 'Baja: ' : 'Reactivada: ') . $student['matricula']);

      $_SESSION['flash'] = ['type' => 'success', 'text' => $status === 'Baja' ? 'Cuenta dada de baja.' : 'Cuenta reactivada.'];
    } else {
      error_log('alumnos-estado: ' . $error);
      $_SESSION['flash'] = ['type' => 'danger', 'text' => 'No se pudo cambiar. Intenta de nuevo.'];
    }
  } else {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
  }
}

header('Location: lista.php');
exit;
