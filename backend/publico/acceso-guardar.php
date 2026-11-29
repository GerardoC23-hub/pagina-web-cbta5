<?php
session_start();
require __DIR__ . '/../../config/conexion.php';

$loginPage = '../../pages/acceso.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $loginPage);
    exit;
}

$studentId = trim($_POST['student_id'] ?? '');
$password  = $_POST['password'] ?? '';
$error     = '';
$goTo      = $loginPage;

if (!preg_match('/^\d{8}$/', $studentId)) {
    $error = 'La matrícula tiene 8 números.';
} elseif ($password === '') {
    $error = 'Escribe tu contraseña.';
} else {
    try {
        $sql  = "SELECT id_alumno, nombre, contrasena, cambiar_contrasena, estado, bloqueado_hasta,
                        (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS locked
                 FROM tblweb_alumnos WHERE matricula = ?";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "s", $studentId);
        mysqli_stmt_execute($stmt);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($student && (int) $student['locked'] === 1) {
            $error = 'Acceso bloqueado 15 minutos.';
        } else {
            // Si el bloqueo ya venció, se reinician los intentos
            if ($student && $student['bloqueado_hasta'] !== null) {
                $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_alumno = ?");
                mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            $valid = $student && $student['estado'] === 'Activa' && password_verify($password, $student['contrasena']);

            if (!$valid) {
                $error = 'Matrícula o contraseña incorrectas.';

                // Cuenta el intento fallido; al quinto bloquea 15 minutos
                if ($student && $student['estado'] === 'Activa') {
                    $sql  = "UPDATE tblweb_alumnos
                             SET intentos_fallidos = intentos_fallidos + 1,
                                 bloqueado_hasta = IF(intentos_fallidos >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), bloqueado_hasta)
                             WHERE id_alumno = ?";
                    $stmt = mysqli_prepare($conexion, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare($conexion, "UPDATE tblweb_alumnos SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW() WHERE id_alumno = ?");
                mysqli_stmt_bind_param($stmt, "i", $student['id_alumno']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                session_regenerate_id(true);
                $_SESSION['student']             = ['id' => (int) $student['id_alumno'], 'matricula' => $studentId, 'name' => $student['nombre']];
                $_SESSION['student_last_seen']   = time();
                $_SESSION['student_must_change'] = (int) $student['cambiar_contrasena'] === 1;
                $_SESSION['student_notice']      = ['title' => 'Sesión iniciada', 'text' => 'Bienvenido, ' . $student['nombre'] . '.'];

                $goTo = $_SESSION['student_must_change']
                    ? '../../pages/primer-acceso.php'
                    : '../../pages/mi-espacio.php';
            }
        }
    } catch (mysqli_sql_exception $exception) {
        error_log('acceso alumnos: ' . $exception->getMessage());
        $error = 'No se pudo entrar. Intenta de nuevo.';
    }
}

if ($error !== '') {
    $_SESSION['student_error']  = $error;
    $_SESSION['student_old_id'] = $studentId;
}

header('Location: ' . $goTo);
exit;
