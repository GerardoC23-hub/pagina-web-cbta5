<?php
// Guarda una solicitud en línea: valida, guarda los archivos en storage/solicitudes y registra todo con un folio.
require_once __DIR__ . '/../../comun/sesion-segura.php';
require_once __DIR__ . '/../../comun/datos-sitio.php';

if (session_status() === PHP_SESSION_NONE) {
  startSecureSession();
}

$returnTo = 'pagina.php#formulario';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . $returnTo);
  exit;
}

// Trámites válidos y tipos de archivo permitidos
$result     = mysqli_query($conexion, "SELECT nombre FROM tblweb_tramites WHERE visible = 1");
$procedures = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'nombre');
$allowed    = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
$maxFiles   = 3;
$maxBytes   = 2 * 1024 * 1024;

// 1. Recibir y limpiar los datos
$data = [];

foreach (['name', 'email', 'student_id', 'type', 'description'] as $field) {
  $data[$field] = trim($_POST[$field] ?? '');
}
$data['notice'] = isset($_POST['notice']) ? '1' : '';

// Alumno con sesión: su id sale de la sesión y sus datos de su cuenta, no del formulario
$student   = $_SESSION['student'] ?? null;
$studentId = $student ? (int) $student['id'] : null;

if ($student) {
  $stmt = mysqli_prepare($conexion, "SELECT nombre, correo, matricula FROM tblweb_alumnos WHERE id_alumno = ?");
  mysqli_stmt_bind_param($stmt, "i", $studentId);
  mysqli_stmt_execute($stmt);
  $profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  $data['name']       = $profile['nombre'];
  $data['email']      = $profile['correo'];
  $data['student_id'] = $profile['matricula'];
}

// Archivos: se ignoran las casillas sin archivo
$uploads = [];

foreach ($_FILES['files']['name'] ?? [] as $i => $originalName) {
  if ($_FILES['files']['error'][$i] === UPLOAD_ERR_NO_FILE) {
    continue;
  }
  $uploads[] = [
    'name'  => $originalName,
    'tmp'   => $_FILES['files']['tmp_name'][$i],
    'size'  => $_FILES['files']['size'][$i],
    'error' => $_FILES['files']['error'][$i],
    'ext'   => '',
  ];
}

// 2. Validar
$errors = [];

if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 100) {
  $errors['name'] = 'Nombre: de 3 a 100 caracteres.';
}
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 120) {
  $errors['email'] = 'Correo no válido.';
}
if ($data['student_id'] !== '' && !preg_match('/^[0-9]{8}$/', $data['student_id'])) {
  $errors['student_id'] = 'La matrícula tiene 8 dígitos.';
}
if (!in_array($data['type'], $procedures, true)) {
  $errors['type'] = 'Elige un trámite.';
}
if (mb_strlen($data['description']) < 10 || mb_strlen($data['description']) > 600) {
  $errors['description'] = 'Detalle: de 10 a 600 caracteres.';
}
if ($data['notice'] === '') {
  $errors['notice'] = 'Debes aceptar el aviso de privacidad.';
}

if (count($uploads) > $maxFiles) {
  $errors['files'] = 'Máximo 3 archivos.';
} else {
  $finfo = finfo_open(FILEINFO_MIME_TYPE);

  foreach ($uploads as $i => $upload) {
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > $maxBytes) {
      $errors['files'] = 'Cada archivo pesa máximo 2 MB.';
      break;
    }
    // El tipo se revisa por el contenido, no por el nombre
    $mime = finfo_file($finfo, $upload['tmp']);

    if (!isset($allowed[$mime])) {
      $errors['files'] = 'Solo PDF, JPG o PNG.';
      break;
    }
    $uploads[$i]['ext'] = $allowed[$mime];
  }
  finfo_close($finfo);
}

// Con errores: se regresa con lo que escribió y los mensajes
if ($errors) {
  $_SESSION['request_errors'] = $errors;
  $_SESSION['request_old']    = $data;
  header('Location: ' . $returnTo);
  exit;
}

// 3. Guardar la solicitud y sus archivos (todo o nada)
$folderPath = dirname(__DIR__, 2) . '/storage/solicitudes/';
$savedFiles = [];
$folio      = '';

try {
  mysqli_begin_transaction($conexion);

  // Solicitud con folio (si el folio ya existe, se genera otro)
  $sql       = "INSERT INTO tblweb_solicitudes (folio, tipo, nombre, correo, matricula, descripcion, id_alumno) VALUES (?, ?, ?, ?, ?, ?, ?)";
  $matricula = $data['student_id'] !== '' ? $data['student_id'] : null;
  $requestId = 0;

  for ($attempt = 0; $attempt < 3 && $requestId === 0; $attempt++) {
    $folio = 'SOL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $stmt  = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssi", $folio, $data['type'], $data['name'], $data['email'], $matricula, $data['description'], $studentId);

    try {
      mysqli_stmt_execute($stmt);
      $requestId = mysqli_insert_id($conexion);
    } catch (mysqli_sql_exception $exception) {
      if ($exception->getCode() !== 1062) {
        throw $exception;
      }
    }
    mysqli_stmt_close($stmt);
  }

  if ($requestId === 0) {
    throw new RuntimeException('No se generó un folio único.');
  }

  // Archivos: nombre aleatorio en storage/solicitudes y un registro por archivo
  $sql = "INSERT INTO tblweb_solicitud_archivos (id_solicitud, nombre_original, ruta, tipo_archivo, peso_kb) VALUES (?, ?, ?, ?, ?)";

  foreach ($uploads as $upload) {
    $storedName = bin2hex(random_bytes(8)) . '.' . $upload['ext'];

    if (!move_uploaded_file($upload['tmp'], $folderPath . $storedName)) {
      throw new RuntimeException('No se pudo guardar el archivo.');
    }
    $savedFiles[] = $folderPath . $storedName;

    $originalName = mb_substr(basename($upload['name']), 0, 150);
    $path         = 'storage/solicitudes/' . $storedName;
    $sizeKb       = max(1, (int) ceil($upload['size'] / 1024));

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "isssi", $requestId, $originalName, $path, $upload['ext'], $sizeKb);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }

  mysqli_commit($conexion);
  $_SESSION['request_folio'] = $folio;
} catch (Throwable $exception) {
  mysqli_rollback($conexion);

  // Si algo falló, no se queda ningún archivo suelto
  foreach ($savedFiles as $file) {
    if (is_file($file)) {
      unlink($file);
    }
  }
  error_log('solicitudes: ' . $exception->getMessage());

  $_SESSION['request_error'] = 'No se pudo enviar. Intenta de nuevo.';
  $_SESSION['request_old']   = $data;
}

// 4. Volver a la página (PRG)
header('Location: ' . $returnTo);
exit;
