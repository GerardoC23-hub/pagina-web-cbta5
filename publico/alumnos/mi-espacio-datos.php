<?php
// Datos de Mi espacio avisos y materiales solo para alumnos, y las solicitudes de este alumno.

require_once __DIR__ . '/../../comun/datos-sitio.php';
require_once __DIR__ . '/../../comun/sesion-alumno.php';
student_require_login();

$studentName = $_SESSION['student']['name'];
$studentId   = $_SESSION['student']['matricula'];

// Aviso de sesión iniciada+
$notice = $_SESSION['student_notice'] ?? null;
unset($_SESSION['student_notice']);

$sql = "SELECT titulo, fecha_publicacion,
               (fecha_publicacion >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) AS is_new
        FROM tblweb_publicaciones
        WHERE estado = 'Publicada' AND solo_alumnos = 1 AND fecha_publicacion <= CURDATE()
        ORDER BY fecha_publicacion DESC, id_publicacion DESC
        LIMIT 10";
$notices = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);

// Materiales solo para alumnos
$sql = "SELECT titulo, archivo, tipo_archivo, peso_kb, fecha
        FROM tblweb_documentos
        WHERE visible = 1 AND solo_alumnos = 1
        ORDER BY fecha DESC, id_documento DESC";
$materials = mysqli_fetch_all(mysqli_query($conexion, $sql), MYSQLI_ASSOC);

foreach ($materials as $index => $material) {
    $kb = (int) $material['peso_kb'];
    $materials[$index]['size'] = $kb >= 1024 ? round($kb / 1024, 1) . ' MB' : $kb . ' KB';
}

// Solicitudes de este alumno
$sql  = "SELECT folio, tipo, estado, recibida_en
         FROM tblweb_solicitudes
         WHERE id_alumno = ?
         ORDER BY recibida_en DESC";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['student']['id']);
mysqli_stmt_execute($stmt);
$requests = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Contadores
$newNotices   = 0;
$openRequests = 0;

foreach ($notices as $notice) {
  if ($notice['is_new']) {
    $newNotices++;
  }
}
foreach ($requests as $request) {
  if ($request['estado'] !== 'Atendido') {
    $openRequests++;
  }
}

// Color de la etiqueta de cada estado (diseño)
$statusColors = [
  'Nuevo'       => 'bg-info-subtle text-info-emphasis',
  'En revisión' => 'bg-warning-subtle text-warning-emphasis',
  'Atendido'    => 'bg-success-subtle text-success-emphasis',
];
