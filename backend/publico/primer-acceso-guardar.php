<?php
session_start();
require __DIR__ . '/../../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['student'])) {
    header('Location: ../../pages/acceso.php');
    exit;
}

$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$error    = '';
$goTo     = '../../pages/primer-acceso.php';

// Regla 8 caracteres, una mayúscula y un número
if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
    $error = 'Mínimo 8 caracteres, una mayúscula y un número.';
} elseif ($password !== $confirm) {
    $error = 'Las contraseñas no coinciden.';
} else {
    try {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET contrasena = ?, cambiar_contrasena = 0 WHERE id_alumno = ?");
        mysqli_stmt_bind_param($stmt, "si", $hash, $_SESSION['student']['id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['student_must_change'] = false;
        $goTo = '../../pages/mi-espacio.php';
    } catch (mysqli_sql_exception $exception) {
        error_log('primer acceso: ' . $exception->getMessage());
        $error = 'No se pudo guardar. Intenta de nuevo.';
    }
}

if ($error !== '') {
    $_SESSION['student_error'] = $error;
}

header('Location: ' . $goTo);
exit;
