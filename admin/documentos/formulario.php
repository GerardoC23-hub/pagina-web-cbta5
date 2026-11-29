
<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login();
require_once __DIR__ . '/../../config/conexion.php';

function docFormEsc($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_documento'])) {
    $_SESSION['csrf_documento'] = bin2hex(random_bytes(32));
}

// IDENTIFICAR SI SE REGISTRA O EDITA

$id = filter_input(
    $_SERVER['REQUEST_METHOD'] === 'POST' ? INPUT_POST : INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$id = $id && $id > 0 ? (int)$id : 0;

$actual = null;

if ($id > 0) {
    $stmt = mysqli_prepare(
        $conexion,
        'SELECT * FROM tblweb_documentos
         WHERE id_documento = ? LIMIT 1'
    );

    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    $actual = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    ) ?: null;

    mysqli_stmt_close($stmt);

    if (!$actual) {
        http_response_code(404);
        exit('No se encontró el documento.');
    }
}

// DETERMINAR LA SECCIÓN

$grupoInicial = 'oficiales';

if ($actual) {
    $grupoInicial = (int)$actual['solo_alumnos'] === 1
        ? 'alumnos'
        : (
            $actual['categoria'] === 'Material educativo'
            ? 'materiales'
            : 'oficiales'
        );
}

$datos = [
    'titulo' => $actual['titulo'] ?? '',
    'descripcion' => $actual['descripcion'] ?? '',
    'categoria' => $actual['categoria'] ?? 'Convocatoria',
    'grupo' => $grupoInicial,
    'fecha' => $actual['fecha'] ?? date('Y-m-d'),
    'visible' => (string)($actual['visible'] ?? 0)
];

$errores = [];

$categorias = [
    'Convocatoria',
    'Calendario',
    'Reglamento',
    'Formato',
    'Material educativo'
];

$grupos = [
    'oficiales' => 'Oficiales',
    'materiales' => 'Materiales educativos',
    'alumnos' => 'Exclusivos de alumnos'
];

// PROCESAR EL FORMULARIO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_documento'],
        (string)($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(403);
        exit('La sesión ha caducado. Actualiza el formulario.');
    }

    foreach ([
        'titulo',
        'descripcion',
        'categoria',
        'grupo',
        'fecha',
        'visible'
    ] as $campo) {
        $datos[$campo] = trim(
            (string)($_POST[$campo] ?? '')
        );
    }

    // VALIDACIONES

    if (
        $datos['titulo'] === '' ||
        mb_strlen($datos['titulo']) > 150
    ) {
        $errores[] =
            'Escribe un título de máximo 150 caracteres.';
    }

    if (mb_strlen($datos['descripcion']) > 255) {
        $errores[] =
            'La descripción no puede superar 255 caracteres.';
    }

    if (!isset($grupos[$datos['grupo']])) {
        $errores[] = 'Selecciona una sección válida.';
    }

    if (!in_array(
        $datos['categoria'],
        $categorias,
        true
    )) {
        $errores[] =
            'Selecciona un tipo de documento válido.';
    }

    if ($datos['grupo'] === 'materiales') {
        $datos['categoria'] = 'Material educativo';
    } elseif (
        $datos['grupo'] === 'oficiales' &&
        $datos['categoria'] === 'Material educativo'
    ) {
        $errores[] =
            'Para documentos oficiales, selecciona otro tipo.';
    }

    if (!in_array(
        $datos['visible'],
        ['0', '1'],
        true
    )) {
        $errores[] = 'Selecciona un estado válido.';
    }

    if (
        !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $datos['fecha'], $partesFecha) ||
        !checkdate((int)$partesFecha[2], (int)$partesFecha[3], (int)$partesFecha[1])
    ) {
        $errores[] = 'Selecciona una fecha válida.';
    }

    $soloAlumnos =
        $datos['grupo'] === 'alumnos' ? 1 : 0;

    // ARCHIVO PDF

    $subido = $_FILES['archivo'] ?? null;

    $haySubida = $subido &&
        (int)$subido['error'] !== UPLOAD_ERR_NO_FILE;

    if (!$actual && !$haySubida) {
        $errores[] =
            'Selecciona el archivo PDF del documento.';
    }

    if (
        $actual &&
        (int)$actual['solo_alumnos'] !== $soloAlumnos &&
        !empty($actual['archivo'])
    ) {
        if (!$haySubida) {
            $errores[] =
                'Para cambiar el acceso, vuelve a seleccionar un PDF.';
        } elseif (
            $soloAlumnos === 1 &&
            (int)$actual['solo_alumnos'] === 0 &&
            !preg_match(
                '~^uploads/documentos/[a-f0-9]{32}\.pdf$~',
                (string)$actual['archivo']
            )
        ) {
            $errores[] =
                'No se puede cambiar el acceso de este archivo antiguo sin revisar su ubicación pública.';
        }
    }

    if ($haySubida) {

        if (
            (int)$subido['error'] !== UPLOAD_ERR_OK
        ) {
            $errores[] =
                'No fue posible recibir el archivo PDF.';

        } elseif (
            (int)$subido['size'] < 1 ||
            (int)$subido['size'] > 2 * 1024 * 1024
        ) {
            $errores[] =
                'El PDF debe pesar como máximo 2 MB.';

        } elseif (
            !is_uploaded_file($subido['tmp_name'])
        ) {
            $errores[] =
                'El archivo recibido no es válido.';

        } else {

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $subido['tmp_name']);
            finfo_close($finfo);

            $archivoEntrada = fopen(
                $subido['tmp_name'],
                'rb'
            );

            $firma = $archivoEntrada
                ? fread($archivoEntrada, 5)
                : '';

            if ($archivoEntrada) {
                fclose($archivoEntrada);
            }

            if (
                $firma !== '%PDF-' ||
                !in_array(
                    $mime,
                    [
                        'application/pdf',
                        'application/octet-stream'
                    ],
                    true
                )
            ) {
                $errores[] =
                    'El archivo debe ser un PDF válido.';
            }
        }
    }

    // GUARDAR EN MYSQL

    if (!$errores) {

        $raiz = dirname(__DIR__, 2);
        $nuevoFisico = null;

        $ruta = (string)(
            $actual['archivo'] ?? ''
        );

        $pesoKb = (int)(
            $actual['peso_kb'] ?? 0
        );

        $tipoArchivo =
            $actual['tipo_archivo'] ?? 'PDF';

        $errorGuardar = '';

        // Un documento nuevo necesita una sesión válida (para saber quién lo registró)

        $idUsuario = (int)(
            $_SESSION['panel_user']['id'] ?? 0
        );

        if ($id < 1 && $idUsuario < 1) {
            $errorGuardar = 'Sesión no válida.';
        }

        if ($errorGuardar === '' && $haySubida) {

            // Archivos exclusivos fuera de la carpeta pública

            $carpeta = $soloAlumnos
                ? dirname($raiz) .
                    '/cbta_documentos_privados'
                : $raiz .
                    '/uploads/documentos';

            if (
                !is_dir($carpeta) &&
                !mkdir($carpeta, 0770, true) &&
                !is_dir($carpeta)
            ) {
                $errorGuardar = 'No se pudo preparar la carpeta de archivos.';

            } else {

                $nombreArchivo =
                    bin2hex(random_bytes(16)) . '.pdf';

                $nuevoFisico =
                    $carpeta . '/' . $nombreArchivo;

                if (!move_uploaded_file(
                    $subido['tmp_name'],
                    $nuevoFisico
                )) {
                    $errorGuardar = 'No se pudo guardar el PDF.';

                } else {

                    $ruta = $soloAlumnos
                        ? '../cbta_documentos_privados/' .
                            $nombreArchivo
                        : 'uploads/documentos/' .
                            $nombreArchivo;

                    $pesoKb = (int)ceil(
                        filesize($nuevoFisico) / 1024
                    );

                    $tipoArchivo = 'PDF';
                }
            }
        }

        if ($errorGuardar === '') {

            $titulo = $datos['titulo'];
            $categoria = $datos['categoria'];
            $descripcion = $datos['descripcion'];
            $fecha = $datos['fecha'];

            $visible = (int)$datos['visible'];

            // EDITAR DOCUMENTO

            if ($id > 0) {

                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE tblweb_documentos
                     SET titulo = ?,
                         categoria = ?,
                         descripcion = ?,
                         archivo = ?,
                         tipo_archivo = ?,
                         peso_kb = ?,
                         fecha = ?,
                         solo_alumnos = ?,
                         visible = ?
                     WHERE id_documento = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssisiii',
                    $titulo,
                    $categoria,
                    $descripcion,
                    $ruta,
                    $tipoArchivo,
                    $pesoKb,
                    $fecha,
                    $soloAlumnos,
                    $visible,
                    $id
                );

            } else {

                // REGISTRAR DOCUMENTO

                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO tblweb_documentos
                    (
                        titulo,
                        categoria,
                        descripcion,
                        archivo,
                        tipo_archivo,
                        peso_kb,
                        fecha,
                        solo_alumnos,
                        visible,
                        id_usuario,
                        creado_en
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssisiii',
                    $titulo,
                    $categoria,
                    $descripcion,
                    $ruta,
                    $tipoArchivo,
                    $pesoKb,
                    $fecha,
                    $soloAlumnos,
                    $visible,
                    $idUsuario
                );
            }

            if (!mysqli_stmt_execute($stmt)) {

                $errorGuardar = mysqli_stmt_error($stmt);

            } else {

                mysqli_stmt_close($stmt);

                // RETIRAR PDF ANTERIOR SI SE REEMPLAZÓ

                if (
                    $haySubida &&
                    $actual &&
                    !empty($actual['archivo'])
                ) {
                    $anterior = (string)$actual['archivo'];

                    if (preg_match(
                        '~^(uploads/documentos|\.\./cbta_documentos_privados)/[a-f0-9]{32}\.pdf$~',
                        $anterior
                    )) {

                        $viejoFisico = realpath(
                            $raiz . '/' . $anterior
                        );

                        if (
                            $viejoFisico &&
                            is_file($viejoFisico)
                        ) {
                            @unlink($viejoFisico);
                        }
                    }
                }

                header(
                    'Location: lista.php?grupo=' .
                    urlencode($datos['grupo'])
                );

                exit;
            }
        }

        // No se pudo guardar: se borra el PDF que ya se había subido

        if (
            $nuevoFisico &&
            is_file($nuevoFisico)
        ) {
            @unlink($nuevoFisico);
        }

        error_log(
            'Error al guardar documento: ' .
            $errorGuardar
        );

        $errores[] =
            'No se pudo guardar el documento. Revisa los datos y vuelve a intentarlo.';
    }
}

// CONFIGURACIÓN DEL PANEL

$base = '../../';

$title = (
    $id ? 'Editar documento' : 'Registrar documento'
) . ' · Panel de administración';

$styles = ['pages/panel.css'];
$withSite = false;
$noindex = true;
$panelPage = 'documentos';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

<!-- ENCABEZADO -->

<div class="mb-4">

    <a
        href="lista.php?grupo=<?= docFormEsc($datos['grupo']) ?>"
        class="text-decoration-none text-success"
    >
        &larr; Volver a documentos
    </a>

    <h1 class="h3 fw-bold border-start border-4 border-danger ps-3 mt-4 mb-2">
        <?= $id ? 'Editar documento' : 'Registrar nuevo documento' ?>
    </h1>

    <p class="text-secondary mb-0">
        Información y archivo del documento escolar.
    </p>

</div>

<!-- MENSAJES DE VALIDACIÓN -->

<?php if ($errores): ?>

    <div class="alert alert-danger" role="alert">

        <ul class="mb-0">

            <?php foreach ($errores as $error): ?>

                <li>
                    <?= docFormEsc($error) ?>
                </li>

            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>

<!-- FORMULARIO -->

<section class="card border-0 shadow-sm">

    <div class="card-body p-4 p-lg-5">

        <form method="post" enctype="multipart/form-data">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= docFormEsc($_SESSION['csrf_documento']) ?>"
            >

            <?php if ($id): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int)$id ?>"
                >

            <?php endif; ?>

            <!-- INFORMACIÓN GENERAL -->

            <h2 class="h5 fw-bold text-success border-bottom pb-3 mb-4">
                Información general
            </h2>

            <div class="row g-4">

                <div class="col-md-8">

                    <label for="titulo" class="form-label fw-semibold">
                        Título del documento *
                    </label>

                    <input
                        type="text"
                        id="titulo"
                        name="titulo"
                        maxlength="150"
                        required
                        class="form-control"
                        placeholder="Ej. Convocatoria de nuevo ingreso"
                        value="<?= docFormEsc($datos['titulo']) ?>"
                    >

                </div>

                <div class="col-md-4">

                    <label for="fecha" class="form-label fw-semibold">
                        Fecha *
                    </label>

                    <input
                        type="date"
                        id="fecha"
                        name="fecha"
                        required
                        class="form-control"
                        value="<?= docFormEsc($datos['fecha']) ?>"
                    >

                </div>

                <div class="col-md-6">

                    <label for="grupo" class="form-label fw-semibold">
                        Sección *
                    </label>

                    <select
                        name="grupo"
                        id="grupo"
                        class="form-select"
                        required
                    >

                        <?php foreach ($grupos as $clave => $nombre): ?>

                            <option
                                value="<?= docFormEsc($clave) ?>"
                                <?= $datos['grupo'] === $clave ? 'selected' : '' ?>
                            >
                                <?= docFormEsc($nombre) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-6">

                    <label for="categoria" class="form-label fw-semibold">
                        Tipo de documento *
                    </label>

                    <select
                        name="categoria"
                        id="categoria"
                        class="form-select"
                        required
                    >

                        <?php foreach ($categorias as $categoria): ?>

                            <option
                                value="<?= docFormEsc($categoria) ?>"
                                <?= $datos['categoria'] === $categoria ? 'selected' : '' ?>
                            >
                                <?= docFormEsc($categoria) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <div class="form-text">
                        En Materiales educativos, el tipo se establece automáticamente.
                    </div>

                </div>

                <div class="col-12">

                    <label for="descripcion" class="form-label fw-semibold">
                        Descripción
                    </label>

                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="4"
                        maxlength="255"
                        class="form-control"
                        placeholder="Describe brevemente el contenido del documento"
                    ><?= docFormEsc($datos['descripcion']) ?></textarea>

                </div>

            </div>

            <!-- ARCHIVO PDF -->

            <h2 class="h5 fw-bold text-success border-bottom pb-3 mt-5 mb-4">
                Archivo del documento
            </h2>

            <div class="row g-4">

                <div class="col-12">

                    <label for="archivo" class="form-label fw-semibold">
                        Archivo PDF <?= $id ? '' : '*' ?>
                    </label>

                    <input
                        type="hidden"
                        name="MAX_FILE_SIZE"
                        value="2097152"
                    >

                    <input
                        type="file"
                        id="archivo"
                        name="archivo"
                        accept="application/pdf,.pdf"
                        class="form-control"
                        <?= $id ? '' : 'required' ?>
                    >

                    <div class="form-text">
                        Formato PDF. Tamaño máximo: 2 MB.
                    </div>

                    <?php if ($actual && !empty($actual['archivo'])): ?>

                        <div class="small text-secondary mt-2">
                            Archivo actual:
                            <?= docFormEsc(basename($actual['archivo'])) ?>.
                            Si no eliges otro, se conserva.
                        </div>

                    <?php endif; ?>

                </div>

                <div class="col-md-6">

                    <label for="visible" class="form-label fw-semibold">
                        Estado de publicación
                    </label>

                    <select
                        id="visible"
                        name="visible"
                        class="form-select"
                    >

                        <option
                            value="0"
                            <?= $datos['visible'] === '0' ? 'selected' : '' ?>
                        >
                            Oculto
                        </option>

                        <option
                            value="1"
                            <?= $datos['visible'] === '1' ? 'selected' : '' ?>
                        >
                            Publicado
                        </option>

                    </select>

                </div>

            </div>

            <!-- BOTONES -->

            <div class="d-flex flex-wrap justify-content-end gap-3 border-top pt-4 mt-5">

                <a
                    href="lista.php?grupo=<?= docFormEsc($datos['grupo']) ?>"
                    class="btn btn-outline-secondary"
                >
                    Cancelar
                </a>

                <button type="submit" class="btn btn-primary">
                    Guardar documento
                </button>

            </div>

        </form>

    </div>

</section>

<?php
require __DIR__ . '/../../comun/panel-fin.php';
?>
