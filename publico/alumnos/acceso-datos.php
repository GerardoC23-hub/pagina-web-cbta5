<?php
// Datos de la página de acceso mensaje de error y matrícula escrita.

// Si ya tiene sesión, va directo a Mi espacio
if (isset($_SESSION['student'])) {
    header('Location: mi-espacio.php');
    exit;
}

$error = $_SESSION['student_error'] ?? '';
$oldId = $_SESSION['student_old_id'] ?? '';
unset($_SESSION['student_error'], $_SESSION['student_old_id']);
$success = $_SESSION['student_success'] ?? '';
unset($_SESSION['student_success']);
