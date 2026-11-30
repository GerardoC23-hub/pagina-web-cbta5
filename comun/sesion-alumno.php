<?php
// Sesión de alumnos: exige haber entrado y cierra la sesión a los 30 minutos sin actividad.
// Se llama desde las páginas de publico/alumnos/ (por eso redirige a acceso.php sin ruta).
require_once __DIR__ . '/sesion-segura.php';


function student_require_login(bool $allowFirstAccess = false): void
{
  if (session_status() === PHP_SESSION_NONE) {
    startSecureSession();
  }

  $inactive = isset($_SESSION['student_last_seen']) && time() - $_SESSION['student_last_seen'] > 1800;

  if (!isset($_SESSION['student']) || $inactive) {
    if ($inactive) {
      unset($_SESSION['student'], $_SESSION['student_last_seen'], $_SESSION['student_must_change']);
      $_SESSION['student_error'] = 'Tu sesión se cerró por inactividad.';
    }
    header('Location: acceso.php');
    exit;
  }

  $_SESSION['student_last_seen'] = time();

  // En el primer acceso solo puede cambiar su contraseña
  if (!empty($_SESSION['student_must_change']) && !$allowFirstAccess) {
    header('Location: primer-acceso.php');
    exit;
  }
}
