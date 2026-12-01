<?php
// Recibe la contraseña nueva, revisa el enlace y la guarda.
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
require_once __DIR__ . '/../../config/conexion.php';

$token    = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !preg_match('/^[0-9a-f]{64}$/', $token)) {
    header('Location: recuperar.php');
    exit;
}

$returnTo = 'restablecer.php?token=' . $token;
$error    = '';

// Regla: 8 caracteres, una mayúscula, un número y un símbolo
if (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
    $error = 'Mínimo 8 caracteres, una mayúscula, un número y un símbolo.';
} elseif ($password !== $confirm) {
    $error = 'Las contraseñas no coinciden.';
}

if ($error === '') {
    // El enlace debe seguir vigente y sin usar
    $hash = hash('sha256', $token);
    $stmt = mysqli_prepare($conexion, "SELECT id_recuperacion, id_alumno FROM tblweb_recuperaciones WHERE token_hash = ? AND usado = 0 AND expira_en > NOW()");
    mysqli_stmt_bind_param($stmt, "s", $hash);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        $error = 'El enlace venció o ya se usó.';
    } else {
        // Guardar: todo o nada (transacción)
        $ok          = true;
        $errorGuardar = '';
        mysqli_begin_transaction($conexion);

        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET contrasena = ?, cambiar_contrasena = 0, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_alumno = ?");
        mysqli_stmt_bind_param($stmt, "si", $newHash, $row['id_alumno']);
        $ok           = $ok && mysqli_stmt_execute($stmt);
        $errorGuardar = $errorGuardar ?: mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conexion, "UPDATE tblweb_recuperaciones SET usado = 1 WHERE id_recuperacion = ?");
        mysqli_stmt_bind_param($stmt, "i", $row['id_recuperacion']);
        $ok           = $ok && mysqli_stmt_execute($stmt);
        $errorGuardar = $errorGuardar ?: mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            mysqli_commit($conexion);

            $_SESSION['student_success'] = 'Contraseña actualizada. Ya puedes entrar.';
            header('Location: acceso.php');
            exit;
        }

        mysqli_rollback($conexion);
        error_log('restablecer alumnos: ' . $errorGuardar);
        $error = 'No se pudo guardar. Intenta de nuevo.';
    }
}

$_SESSION['student_error'] = $error;
header('Location: ' . $returnTo);
exit;
