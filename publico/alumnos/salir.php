<?php
// Cierra solo la sesión del alumno 
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
unset($_SESSION['student'], $_SESSION['student_last_seen'], $_SESSION['student_must_change'], $_SESSION['student_notice']);
session_regenerate_id(true);

header('Location: acceso.php');
exit;
