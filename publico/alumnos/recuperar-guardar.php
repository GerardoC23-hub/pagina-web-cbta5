<?php
// Paso 1: recibe el correo, crea un código de 6 números y lo manda por correo
require_once __DIR__ . '/../../comun/sesion-segura.php';

use PHPMailer\PHPMailer\PHPMailer;

startSecureSession();
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';

$returnTo = 'recuperar.php';
$nextPage = 'verificar-codigo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $returnTo);
    exit;
}

// 1. Recibir y validar
$email = trim($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['student_error'] = 'Correo no válido.';
    header('Location: ' . $returnTo);
    exit;
}

// 2. Buscar al alumno: solo cuentas activas con ese correo
$stmt = mysqli_prepare($conexion, "SELECT id_alumno, nombre FROM tblweb_alumnos WHERE correo = ? AND estado = 'Activa'");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($student) {
    // No se manda otro código si ya se pidió uno hace menos de 1 minuto
    $stmt = mysqli_prepare($conexion, "SELECT id_recuperacion FROM tblweb_recuperacion_alumnos WHERE id_alumno = ? AND creado > DATE_SUB(NOW(), INTERVAL 1 MINUTE) AND creado <= NOW()");
    mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
    mysqli_stmt_execute($stmt);
    $recent = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$recent) {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // 3. Guardar: solo vale el último código, se borran los anteriores
        $stmt = mysqli_prepare($conexion, "DELETE FROM tblweb_recuperacion_alumnos WHERE id_alumno = ?");
        mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conexion, "INSERT INTO tblweb_recuperacion_alumnos (id_alumno, codigo, expira) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
        mysqli_stmt_bind_param($stmt, "is", $student['id_alumno'], $code);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // 4. Enviar el correo
        $mailConfig = require __DIR__ . '/../../config/correo.php';
        $mail       = new PHPMailer(false);

        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['usuario'];
        $mail->Password   = $mailConfig['clave'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($mailConfig['usuario'], 'CBTa 5');
        $mail->addAddress($email);
        $mail->Subject = 'Código para recuperar tu contraseña de Mi espacio';
        $mail->Body    = "Hola " . $student['nombre'] . ",\n\n"
                       . "Tu código de recuperación es: " . $code . "\n\n"
                       . "Vence en 10 minutos. Si no lo solicitaste, ignora este correo.";
        $sent = $mail->send();

        if (!$sent) {
            error_log('No se pudo enviar el correo de recuperación: ' . $mail->ErrorInfo);
            $_SESSION['student_error'] = 'No se pudo enviar el correo. Intenta más tarde.';
            header('Location: ' . $returnTo);
            exit;
        }
    }
}

// 5. Siguiente paso. La respuesta es la misma exista o no el correo, para no revelar quién tiene cuenta
unset($_SESSION['student_recovery_verified']);
$_SESSION['student_recovery_email'] = $email;
header('Location: ' . $nextPage);
exit;
