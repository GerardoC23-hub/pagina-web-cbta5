<?php
// Datos de nueva contraseña revisa que el enlace siga sirviendo
require_once __DIR__ . '/../../config/conexion.php';

$token = $_GET['token'] ?? '';
$error = $_SESSION['student_error'] ?? '';
unset($_SESSION['student_error']);

$validLink = false;

if (preg_match('/^[0-9a-f]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $stmt = mysqli_prepare($conexion, "SELECT id_recuperacion FROM tblweb_recuperaciones WHERE token_hash = ? AND usado = 0 AND expira_en > NOW()");
    mysqli_stmt_bind_param($stmt, "s", $hash);
    mysqli_stmt_execute($stmt);
    $validLink = (bool) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}
