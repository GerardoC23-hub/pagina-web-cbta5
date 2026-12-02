<?php
// Paso 3: recibe la contraseña nueva (solo si el código ya se verificó) y la guarda.
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
require_once __DIR__ . '/../../config/conexion.php';

$verified = $_SESSION['student_recovery_verified'] ?? null;

// Sin código verificado no se cambia nada
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$verified || $verified['until'] < time()) {
    unset($_SESSION['student_recovery_verified']);
    header('Location: verificar-codigo.php');
    exit;
}

$returnTo = 'restablecer.php';
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$error    = '';

// Regla: 8 caracteres, una mayúscula, un número y un símbolo
if (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
    $error = 'Mínimo 8 caracteres, una mayúscula, un número y un símbolo.';
} elseif ($password !== $confirm) {
    $error = 'Las contraseñas no coinciden.';
}

if ($error === '') {
    // El código debe seguir vigente y sin usar
    $stmt = mysqli_prepare($conexion, "SELECT id_recuperacion FROM tblweb_recuperacion_alumnos WHERE id_recuperacion = ? AND id_alumno = ? AND usado = 0 AND expira > NOW()");
    mysqli_stmt_bind_param($stmt, "ii", $verified['id_recuperacion'], $verified['id_alumno']);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        unset($_SESSION['student_recovery_verified']);
        $_SESSION['student_error'] = 'El código venció. Pide uno nuevo.';
        header('Location: recuperar.php');
        exit;
    }

    // Guardar: todo o nada (transacción)
    $ok           = true;
    $errorGuardar = '';
    mysqli_begin_transaction($conexion);

    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET contrasena = ?, cambiar_contrasena = 0, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_alumno = ?");
    mysqli_stmt_bind_param($stmt, "si", $newHash, $verified['id_alumno']);
    $ok           = $ok && mysqli_stmt_execute($stmt);
    $errorGuardar = $errorGuardar ?: mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_recuperacion_alumnos SET usado = 1 WHERE id_recuperacion = ?");
    mysqli_stmt_bind_param($stmt, "i", $row['id_recuperacion']);
    $ok           = $ok && mysqli_stmt_execute($stmt);
    $errorGuardar = $errorGuardar ?: mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    if ($ok) {
        mysqli_commit($conexion);

        unset($_SESSION['student_recovery_email'], $_SESSION['student_recovery_verified']);
        $_SESSION['student_success'] = 'Contraseña actualizada. Ya puedes entrar.';
        header('Location: acceso.php');
        exit;
    }

    mysqli_rollback($conexion);
    error_log('restablecer alumnos: ' . $errorGuardar);
    $error = 'No se pudo guardar. Intenta de nuevo.';
}

$_SESSION['student_error'] = $error;
header('Location: ' . $returnTo);
exit;
