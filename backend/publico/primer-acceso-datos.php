<?php
// Datos de primer acceso solo entra quien debe cambiar su contraseña.
require_once __DIR__ . '/../../includes/student-auth.php';
student_require_login(true);

if (empty($_SESSION['student_must_change'])) {
    header('Location: mi-espacio.php');
    exit;
}

$studentId = $_SESSION['student']['matricula'] ?? '';
$error     = $_SESSION['student_error'] ?? '';
unset($_SESSION['student_error']);
