<?php
// Recibe el correo, crea un enlace de un solo uso 30 minutos y lo manda por correo

use PHPMailer\PHPMailer\PHPMailer;

session_start();
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';

$returnTo = '../../pages/recuperar.php';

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

try {
    // Buscar al alumno solo cuentas activas con ese correo
    $stmt = mysqli_prepare($conexion, "SELECT id_alumno, nombre FROM tblweb_alumnos WHERE correo = ? AND estado = 'Activa'");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($student) {
        // No se manda otro enlace si ya se pidió uno hace menos de 1 minuto
        $stmt = mysqli_prepare($conexion, "SELECT id_recuperacion FROM tblweb_recuperaciones WHERE id_alumno = ? AND creado_en > DATE_SUB(NOW(), INTERVAL 1 MINUTE)");
        mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
        mysqli_stmt_execute($stmt);
        $recent = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$recent) {
            // 3. Guardar: solo vale el último enlace
            $token = bin2hex(random_bytes(32));
            $hash  = hash('sha256', $token);

            $stmt = mysqli_prepare($conexion, "DELETE FROM tblweb_recuperaciones WHERE id_alumno = ?");
            mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conexion, "INSERT INTO tblweb_recuperaciones (id_alumno, token_hash, expira_en) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))");
            mysqli_stmt_bind_param($stmt, "is", $student['id_alumno'], $hash);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Enlace al sitio 
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $folder = dirname($_SERVER['SCRIPT_NAME'], 3);
            $link   = $scheme . '://' . $_SERVER['HTTP_HOST'] . $folder . '/pages/restablecer.php?token=' . $token;

            // 5. Enviar el correo
            $mailConfig = require __DIR__ . '/../../config/correo.php';
            $mail       = new PHPMailer(true);

            try {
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
                $mail->Subject = 'Recupera tu contraseña de Mi espacio';
                $mail->Body    = "Hola " . $student['nombre'] . ",\n\n"
                               . "Entra a este enlace para crear una contraseña nueva:\n" . $link . "\n\n"
                               . "Sirve una sola vez y vence en 30 minutos. Si no lo solicitaste, ignora este correo.";
                $mail->send();
            } catch (\PHPMailer\PHPMailer\Exception $exception) {
                error_log('No se pudo enviar el correo de recuperación: ' . $mail->ErrorInfo);
                $_SESSION['student_error'] = 'No se pudo enviar el correo. Intenta más tarde.';
                header('Location: ' . $returnTo);
                exit;
            }
        }
    }
} catch (mysqli_sql_exception $exception) {
    error_log('recuperar alumnos: ' . $exception->getMessage());
    $_SESSION['student_error'] = 'No se pudo procesar. Intenta de nuevo.';
    header('Location: ' . $returnTo);
    exit;
}

// La respuesta es la misma exista o no el correo, para no revelar quién tiene cuenta
header('Location: ' . $returnTo . '?enviado=1');
exit;
