
<?php
require __DIR__ . '/../../includes/panel-auth.php';
panel_require_login();
require_once __DIR__ . '/../../config/conexion.php';

$base = '../../';
$styles = ['pages/panel.css'];
$withSite = false;
$noindex = true;
$panelPage = 'oferta';

function carreraHtml($texto): string {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// SUBIDA DE FOTOGRAFÍAS Y DOCUMENTOS

function guardarArchivoCarrera(string $campo, string $tipo, array &$creados): ?array {

    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $archivo = $_FILES[$campo];

    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('No se pudo recibir el archivo ' . $campo . '.');
    }

    if ($archivo['size'] < 1 || $archivo['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Cada archivo debe pesar como máximo 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);

    if ($tipo === 'imagen') {

        $permitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($permitidos[$mime]) || getimagesize($archivo['tmp_name']) === false) {
            throw new RuntimeException('La fotografía debe ser JPG, PNG o WEBP.');
        }

    } else {

        $permitidos = ['application/pdf' => 'pdf'];

        $fp = fopen($archivo['tmp_name'], 'rb');
        $cabecera = $fp ? fread($fp, 5) : '';
        if ($fp) fclose($fp);

        if ($mime !== 'application/pdf' || $cabecera !== '%PDF-') {
            throw new RuntimeException('El documento debe ser un PDF válido.');
        }
    }

    $carpeta = __DIR__ . '/../../uploads/carreras';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
        throw new RuntimeException('No se pudo crear la carpeta de archivos.');
    }

    $nombre = ($tipo === 'imagen' ? 'carrera-' : 'plan-')
        . bin2hex(random_bytes(12))
        . '.' . $permitidos[$mime];

    $destino = $carpeta . '/' . $nombre;

    if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
        throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
    }

    $creados[] = $destino;

    return [
        'ruta' => 'uploads/carreras/' . $nombre,
        'kb' => (int)ceil($archivo['size'] / 1024)
    ];
}

// IDENTIFICAR SI ES REGISTRO O EDICIÓN

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_GET['id']) && !$id) {
    http_response_code(400);
    exit('Identificador de carrera no válido.');
}

$id = (int)$id;

$datos = [
    'nombre' => '',
    'descripcion' => '',
    'perfil_ingreso' => '',
    'perfil_egreso' => '',
    'campo_trabajo' => '',
    'plan_semestre' => '',
    'documento' => '',
    'documento_kb' => 0,
    'imagen' => '',
    'imagen_credito' => '',
    'orden' => 0,
    'activa' => 1
];

// CARGAR INFORMACIÓN PARA EDITAR

if ($id > 0) {

    $stmt = mysqli_prepare(
        $conexion,
        'SELECT * FROM tblweb_carreras WHERE id_carrera = ? LIMIT 1'
    );

    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    $existente = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$existente) {
        http_response_code(404);
        exit('La carrera no existe.');
    }

    $datos = array_merge($datos, $existente);
}

// PROTECCIÓN DEL FORMULARIO

if (empty($_SESSION['csrf_carrera'])) {
    $_SESSION['csrf_carrera'] = bin2hex(random_bytes(32));
}

$errores = [];

// GUARDAR EN MYSQL

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_carrera'], (string)($_POST['csrf'] ?? ''))) {
        $errores[] = 'La sesión del formulario ha caducado. Recarga la página.';
    }

    foreach ([
        'nombre',
        'descripcion',
        'perfil_ingreso',
        'perfil_egreso',
        'campo_trabajo',
        'plan_semestre',
        'imagen_credito'
    ] as $campo) {
        $datos[$campo] = trim((string)($_POST[$campo] ?? ''));
    }

    $datos['orden'] = trim((string)($_POST['orden'] ?? '0'));
    $datos['activa'] = isset($_POST['activa']) ? 1 : 0;

    // VALIDACIONES

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 100) {
        $errores[] = 'El nombre es obligatorio y debe tener como máximo 100 caracteres.';
    }

    if (mb_strlen($datos['descripcion']) > 255) {
        $errores[] = 'La descripción no puede superar 255 caracteres.';
    }

    if (mb_strlen($datos['imagen_credito']) > 120) {
        $errores[] = 'El crédito fotográfico no puede superar 120 caracteres.';
    }

    if (
        !preg_match('/^\d{1,5}$/', (string)$datos['orden'])
        || (int)$datos['orden'] > 30000
    ) {
        $errores[] = 'El orden debe ser un número entre 0 y 30000.';
    }

    if (
        (
            $datos['imagen'] !== ''
            || (
                !empty($_FILES['imagen'])
                && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE
            )
        )
        && $datos['imagen_credito'] === ''
    ) {
        $errores[] = 'Indica el crédito de la fotografía.';
    }

    if (!$errores) {

        $creados = [];

        try {

            $nuevaImagen = guardarArchivoCarrera(
                'imagen',
                'imagen',
                $creados
            );

            $nuevoDocumento = guardarArchivoCarrera(
                'documento',
                'pdf',
                $creados
            );

            if ($nuevaImagen) {
                $datos['imagen'] = $nuevaImagen['ruta'];
            }

            if ($nuevoDocumento) {
                $datos['documento'] = $nuevoDocumento['ruta'];
                $datos['documento_kb'] = $nuevoDocumento['kb'];
            }

            $orden = (int)$datos['orden'];
            $activa = (int)$datos['activa'];
            $documentoKb = (int)$datos['documento_kb'];

            if ($id) {

                // ACTUALIZAR CARRERA

                $sql = "
                    UPDATE tblweb_carreras
                    SET nombre = ?,
                        descripcion = ?,
                        perfil_ingreso = ?,
                        perfil_egreso = ?,
                        campo_trabajo = ?,
                        plan_semestre = ?,
                        documento = ?,
                        documento_kb = ?,
                        imagen = ?,
                        imagen_credito = ?,
                        orden = ?,
                        activa = ?
                    WHERE id_carrera = ?
                ";

                $stmt = mysqli_prepare($conexion, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssssissiii',
                    $datos['nombre'],
                    $datos['descripcion'],
                    $datos['perfil_ingreso'],
                    $datos['perfil_egreso'],
                    $datos['campo_trabajo'],
                    $datos['plan_semestre'],
                    $datos['documento'],
                    $documentoKb,
                    $datos['imagen'],
                    $datos['imagen_credito'],
                    $orden,
                    $activa,
                    $id
                );

            } else {

                // REGISTRAR NUEVA CARRERA

                $sql = "
                    INSERT INTO tblweb_carreras
                    (
                        nombre,
                        descripcion,
                        perfil_ingreso,
                        perfil_egreso,
                        campo_trabajo,
                        plan_semestre,
                        documento,
                        documento_kb,
                        imagen,
                        imagen_credito,
                        orden,
                        activa
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ";

                $stmt = mysqli_prepare($conexion, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssssissii',
                    $datos['nombre'],
                    $datos['descripcion'],
                    $datos['perfil_ingreso'],
                    $datos['perfil_egreso'],
                    $datos['campo_trabajo'],
                    $datos['plan_semestre'],
                    $datos['documento'],
                    $documentoKb,
                    $datos['imagen'],
                    $datos['imagen_credito'],
                    $orden,
                    $activa
                );
            }

            if (!$stmt || !mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('No se pudieron guardar los datos.');
            }

            mysqli_stmt_close($stmt);

            $_SESSION['flash'] = [
                'type' => 'success',
                'text' => $id
                    ? 'Carrera actualizada correctamente.'
                    : 'Carrera registrada correctamente.'
            ];

            header('Location: oferta.php');
            exit;

        } catch (Throwable $error) {

            foreach ($creados as $archivo) {
                @unlink($archivo);
            }

            error_log('Guardar carrera: ' . $error->getMessage());

            $errores[] = $error instanceof RuntimeException
                ? $error->getMessage()
                : 'Ocurrió un error al guardar la carrera.';
        }
    }
}

// PREPARAR LA VISTA

$title = ($id ? 'Editar carrera' : 'Registrar carrera') . ' · CBTa No. 5';

require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/panel-layout-start.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

    <div>
        <h1 class="h3 fw-bold border-start border-4 border-success ps-3 mb-2">
            <?= $id ? 'Editar carrera' : 'Registrar carrera' ?>
        </h1>

        <p class="text-secondary mb-0">
            Completa la información de la oferta educativa.
        </p>
    </div>

    <a href="oferta.php" class="btn btn-outline-secondary">
        Volver al listado
    </a>

</div>

<?php if ($errores): ?>

    <div class="alert alert-danger" role="alert">
        <strong>Revisa la información:</strong>

        <ul class="mb-0 mt-2">
            <?php foreach ($errores as $error): ?>
                <li><?= carreraHtml($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

<?php endif; ?>

<form
    action="formulario-carrera.php<?= $id ? '?id=' . $id : '' ?>"
    method="post"
    enctype="multipart/form-data"
    class="card border-0 shadow-sm"
>

    <input
        type="hidden"
        name="csrf"
        value="<?= carreraHtml($_SESSION['csrf_carrera']) ?>"
    >

    <div class="card-body p-4 p-lg-5">

        <!-- INFORMACIÓN GENERAL -->

        <h2 class="h5 fw-bold text-success mb-4">
            Información general
        </h2>

        <div class="row g-3">

            <div class="col-12">
                <label class="form-label fw-semibold" for="nombre">
                    Nombre de la carrera *
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="100"
                    required
                    value="<?= carreraHtml($datos['nombre']) ?>"
                    placeholder="Nombre oficial de la carrera"
                >
            </div>

            <div class="col-12">

                <label class="form-label fw-semibold" for="descripcion">
                    Descripción breve
                </label>

                <textarea
                    class="form-control"
                    id="descripcion"
                    name="descripcion"
                    rows="3"
                    maxlength="255"
                ><?= carreraHtml($datos['descripcion']) ?></textarea>

                <div class="form-text">
                    Máximo 255 caracteres.
                </div>

            </div>

            <div class="col-md-6">

                <label class="form-label fw-semibold" for="orden">
                    Orden de aparición
                </label>

                <input
                    class="form-control"
                    type="number"
                    id="orden"
                    name="orden"
                    min="0"
                    max="30000"
                    step="1"
                    required
                    value="<?= carreraHtml($datos['orden']) ?>"
                >

            </div>

            <div class="col-md-6 d-flex align-items-end">

                <div class="form-check form-switch mb-2">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="activa"
                        name="activa"
                        value="1"
                        <?= (int)$datos['activa'] === 1 ? 'checked' : '' ?>
                    >

                    <label class="form-check-label fw-semibold" for="activa">
                        Publicar carrera
                    </label>

                </div>

            </div>

        </div>

        <hr class="my-4">

        <!-- INFORMACIÓN ACADÉMICA -->

        <h2 class="h5 fw-bold text-success mb-4">
            Información académica
        </h2>

        <?php
        $campos = [
            'perfil_ingreso' => 'Perfil de ingreso',
            'perfil_egreso' => 'Perfil de egreso',
            'campo_trabajo' => 'Campo laboral',
            'plan_semestre' => 'Plan de estudios por semestre'
        ];
        ?>

        <?php foreach ($campos as $campo => $etiqueta): ?>

            <div class="mb-3">

                <label class="form-label fw-semibold" for="<?= $campo ?>">
                    <?= $etiqueta ?>
                </label>

                <textarea
                    class="form-control"
                    id="<?= $campo ?>"
                    name="<?= $campo ?>"
                    rows="4"
                ><?= carreraHtml($datos[$campo]) ?></textarea>

            </div>

        <?php endforeach; ?>

        <hr class="my-4">

        <!-- FOTOGRAFÍA Y DOCUMENTO -->

        <h2 class="h5 fw-bold text-success mb-4">
            Fotografía y documento
        </h2>

        <div class="row g-3">

            <div class="col-md-6">

                <label class="form-label fw-semibold" for="imagen">
                    Fotografía de la carrera
                </label>

                <input
                    class="form-control"
                    type="file"
                    id="imagen"
                    name="imagen"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <div class="form-text">
                    JPG, PNG o WEBP. Máximo 2 MB.
                </div>

                <?php if ($id && $datos['imagen']): ?>

                    <div class="small text-secondary mt-2">
                        Ya hay una fotografía guardada.
                        Selecciona otra solo si deseas reemplazarla.
                    </div>

                <?php endif; ?>

            </div>

            <div class="col-md-6">

                <label class="form-label fw-semibold" for="imagen_credito">
                    Crédito de fotografía
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="imagen_credito"
                    name="imagen_credito"
                    maxlength="120"
                    value="<?= carreraHtml($datos['imagen_credito']) ?>"
                    placeholder="Fotógrafo o institución responsable"
                >

            </div>

            <div class="col-12">

                <label class="form-label fw-semibold" for="documento">
                    Documento del plan de estudios (PDF)
                </label>

                <input
                    class="form-control"
                    type="file"
                    id="documento"
                    name="documento"
                    accept=".pdf,application/pdf"
                >

                <div class="form-text">
                    PDF de hasta 2 MB.
                </div>

                <?php if ($id && $datos['documento']): ?>

                    <div class="small text-secondary mt-2">
                        Ya hay un documento guardado.
                        Selecciona otro solo si deseas reemplazarlo.
                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <div class="card-footer bg-white border-top p-4 d-flex justify-content-end gap-2">

        <a href="oferta.php" class="btn btn-outline-secondary">
            Cancelar
        </a>

        <button class="btn btn-success" type="submit">
            <?= $id ? 'Guardar cambios' : 'Registrar carrera' ?>
        </button>

    </div>

</form>

<?php
require __DIR__ . '/../../includes/panel-layout-end.php';
?>
