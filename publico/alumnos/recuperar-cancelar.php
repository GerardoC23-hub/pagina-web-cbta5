<?php
// Cancela la recuperación: borra el avance guardado y regresa al acceso de alumnos.
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
unset($_SESSION['student_recovery_email'], $_SESSION['student_recovery_verified']);

header('Location: acceso.php');
exit;
