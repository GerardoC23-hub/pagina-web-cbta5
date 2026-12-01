<?php
// Elimina un documento (solo por POST, desde la ventana de confirmación) y borra su archivo PDF.

require __DIR__ . '/../../comun/sesion-panel.php';
require __DIR__ . '/../../comun/archivos-panel.php';
require_once __DIR__ . '/../../config/conexion.php';

panel_require_login();

$id = $_POST['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && ctype_digit((string) $id)) {

  // 1. Buscar el registro antes de borrar
  $stmt = mysqli_prepare($conexion, "SELECT titulo AS nombre, archivo FROM tblweb_documentos WHERE id_documento = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  if ($item) {
    // 2. Borrar el registro, dejar la bitácora y después borrar los archivos
    $stmt = mysqli_prepare($conexion, "DELETE FROM tblweb_documentos WHERE id_documento = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok    = mysqli_stmt_execute($stmt);
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    if ($ok) {
      panel_log($conexion, 'Baja', 'tblweb_documentos', (int) $id, $item['nombre']);
      // El PDF puede estar en uploads/documentos o en la carpeta privada fuera del sitio
      $archivo = (string) $item['archivo'];

      if (preg_match('~^(uploads/documentos|\.\./cbta_documentos_privados)/[a-f0-9]{32}\.pdf$~', $archivo)) {
        $fisico = realpath(__DIR__ . '/../../' . $archivo);

        if ($fisico && is_file($fisico)) {
          unlink($fisico);
        }
      }

      $_SESSION['flash'] = ['type' => 'success', 'text' => 'Documento eliminado.'];
    } else {
      error_log('documentos-eliminar: ' . $error);
      $_SESSION['flash'] = ['type' => 'danger', 'text' => 'No se pudo eliminar. Intenta de nuevo.'];
    }
  } else {
    $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Ya no existe.'];
  }
}

header('Location: lista.php');
exit;
