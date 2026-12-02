<?php
// Datos de recuperar contraseña (paso 1 correo, 2 código, 3 contraseña nueva)
$step = $step ?? 1;

// El código solo se pide si ya se escribió el correo
if ($step >= 2 && empty($_SESSION['student_recovery_email'])) {
    header('Location: recuperar.php');
    exit;
}

// La contraseña nueva solo se pide si el código ya se verificó (y no ha vencido)
if ($step >= 3) {
    $verified = $_SESSION['student_recovery_verified'] ?? null;

    if (!$verified || $verified['until'] < time()) {
        unset($_SESSION['student_recovery_verified']);
        header('Location: verificar-codigo.php');
        exit;
    }
}

$error = $_SESSION['student_error'] ?? '';
unset($_SESSION['student_error']);
