<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
require __DIR__ . '/../../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['student'])) {
    header('Location: acceso.php');
    exit;
}

$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$error    = '';
$goTo     = 'primer-acceso.php';

// Regla: 8 caracteres, una mayúscula, un número y un símbolo
if (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
    $error = 'Mínimo 8 caracteres, una mayúscula, un número y un símbolo.';
} elseif ($password !== $confirm) {
    $error = 'Las contraseñas no coinciden.';
} else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET contrasena = ?, cambiar_contrasena = 0 WHERE id_alumno = ?");
      mysqli_stmt_bind_param($stmt, "si", $hash, $_SESSION['student']['id']);
      $ok    = mysqli_stmt_execute($stmt);
      $error = mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);

      if ($ok) {
        $_SESSION['student_must_change'] = false;
        $goTo = 'mi-espacio.php';
      } else {
        error_log('primer acceso: ' . $error);
        $error = 'No se pudo guardar. Intenta de nuevo.';
      }
}

if ($error !== '') {
    $_SESSION['student_error'] = $error;
}

header('Location: ' . $goTo);
exit;
