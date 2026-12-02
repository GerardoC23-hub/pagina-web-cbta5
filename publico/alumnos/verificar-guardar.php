<?php
// Paso 2: recibe el código del correo y lo revisa. Si es correcto, deja pasar a la contraseña nueva.
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
require_once __DIR__ . '/../../config/conexion.php';

$returnTo = 'verificar-codigo.php';
$nextPage = 'restablecer.php';
$email    = $_SESSION['student_recovery_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $email === '') {
    header('Location: recuperar.php');
    exit;
}

// Regresa al formulario con un mensaje
function backToCode(string $returnTo, string $message): void
{
    $_SESSION['student_error'] = $message;
    header('Location: ' . $returnTo);
    exit;
}

// 1. Recibir y validar
$code = trim($_POST['code'] ?? '');

if (!preg_match('/^[0-9]{6}$/', $code)) {
    backToCode($returnTo, 'El código tiene 6 números.');
}

// 2. Buscar el último código vigente de ese correo
$sql  = "SELECT r.id_recuperacion, r.id_alumno, r.codigo, r.intentos
         FROM tblweb_alumnos a
         JOIN tblweb_recuperacion_alumnos r ON r.id_alumno = a.id_alumno
         WHERE a.correo = ? AND a.estado = 'Activa' AND r.usado = 0 AND r.expira > NOW()
         ORDER BY r.id_recuperacion DESC LIMIT 1";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    backToCode($returnTo, 'Código incorrecto o vencido.');
}

// 3. Con 5 intentos fallidos el código se cierra
if ($row['intentos'] >= 5) {
    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_recuperacion_alumnos SET usado = 1 WHERE id_recuperacion = ?");
    mysqli_stmt_bind_param($stmt, "i", $row['id_recuperacion']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    backToCode($returnTo, 'Demasiados intentos. Pide un código nuevo.');
}

// 4. Comparar el código
if (!hash_equals($row['codigo'], $code)) {
    $stmt = mysqli_prepare($conexion, "UPDATE tblweb_recuperacion_alumnos SET intentos = intentos + 1 WHERE id_recuperacion = ?");
    mysqli_stmt_bind_param($stmt, "i", $row['id_recuperacion']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    backToCode($returnTo, 'Código incorrecto.');
}

// 5. Código correcto: tiene 10 minutos para escribir la contraseña nueva
$_SESSION['student_recovery_verified'] = [
    'id_recuperacion' => (int) $row['id_recuperacion'],
    'id_alumno'       => (int) $row['id_alumno'],
    'until'           => time() + 600,
];
header('Location: ' . $nextPage);
exit;
