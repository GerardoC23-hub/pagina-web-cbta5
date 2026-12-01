<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login();
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../comun/archivos-panel.php';

// RESPONSABLES DEL DIRECTORIO

$responsables = [];
$errorDirectorio = false;

$resultadoPersonal = mysqli_query(
    $conexion,
    "SELECT id_personal, nombre, cargo
     FROM tblweb_personal
     WHERE autorizado = 1
     ORDER BY nombre ASC, id_personal ASC"
);

if ($resultadoPersonal) {
    $responsables = mysqli_fetch_all(
        $resultadoPersonal,
        MYSQLI_ASSOC
    );

    mysqli_free_result($resultadoPersonal);
} else {
    $errorDirectorio = true;

    error_log(
        'Error al consultar responsables: ' . mysqli_error($conexion)
    );
}

// SEGURIDAD DEL FORMULARIO

if (empty($_SESSION['csrf_actividad'])) {
    $_SESSION['csrf_actividad'] = bin2hex(random_bytes(32));
}

function actividadEscapar($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// OBTENER ACTIVIDAD EXISTENTE

function obtenerActividad(mysqli $conexion, int $id): ?array
{
    $tipo = 'Actividad';

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT
            id_actividad,
            nombre,
            descripcion,
            detalle,
            horario,
            responsable,
            fecha_evento,
            imagen,
            imagen_credito,
            visible
         FROM tblweb_actividades
         WHERE id_actividad = ?
           AND tipo = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $stmt,
        'is',
        $id,
        $tipo
    );

    mysqli_stmt_execute($stmt);

    $fila = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    ) ?: null;

    mysqli_stmt_close($stmt);

    return $fila;
}

// IDENTIFICAR SI SE CREA O EDITA

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );
}

$id = $id && $id > 0 ? $id : null;

$actividadOriginal = $id
    ? obtenerActividad($conexion, $id)
    : null;

if ($id !== null && $actividadOriginal === null) {
    http_response_code(404);
    exit('La actividad solicitada no existe.');
}

// DATOS DEL FORMULARIO

$datos = [
    'nombre' => $actividadOriginal['nombre'] ?? '',
    'descripcion' => $actividadOriginal['descripcion'] ?? '',
    'detalle' => $actividadOriginal['detalle'] ?? '',
    'horario' => $actividadOriginal['horario'] ?? '',
    'responsable' => $actividadOriginal['responsable'] ?? '',
    'fecha_evento' => $actividadOriginal['fecha_evento'] ?? '',
    'imagen' => $actividadOriginal['imagen'] ?? '',
    'imagen_credito' => $actividadOriginal['imagen_credito'] ?? '',
    'visible' => (string) ($actividadOriginal['visible'] ?? '0')
];

// RECUPERAR HORARIO AL EDITAR

$horaInicio = '';
$horaFin = '';
$responsableId = 0;

$horarioAnterior = trim(
    (string) $datos['horario']
);

if (preg_match(
    '/(?<!\d)([01]?\d|2[0-3]):([0-5]\d)\s*(?:-|–|—|a|hasta)\s*([01]?\d|2[0-3]):([0-5]\d)/iu',
    $horarioAnterior,
    $horas
)) {
    $horaInicio = sprintf(
        '%02d:%02d',
        (int) $horas[1],
        (int) $horas[2]
    );

    $horaFin = sprintf(
        '%02d:%02d',
        (int) $horas[3],
        (int) $horas[4]
    );
}

// RECUPERAR RESPONSABLE AL EDITAR

foreach ($responsables as $persona) {

    if (
        trim((string) $persona['nombre']) ===
        trim((string) $datos['responsable'])
    ) {
        $responsableId = (int) $persona['id_personal'];
        break;
    }
}

$errores = [];

// PROCESAR FORMULARIO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VERIFICAR TOKEN

    if (!hash_equals(
        $_SESSION['csrf_actividad'],
        (string) ($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(403);

        exit(
            'La sesión del formulario ha caducado. Actualiza la página.'
        );
    }

    // RECIBIR INFORMACIÓN

    foreach ([
        'nombre',
        'descripcion',
        'detalle',
        'fecha_evento',
        'imagen_credito'
    ] as $campo) {

        $datos[$campo] = trim(
            (string) ($_POST[$campo] ?? '')
        );
    }

    $datos['visible'] = (string) (
        $_POST['visible'] ?? '0'
    );

    // VALIDAR HORARIO

    $horaInicio = trim(
        (string) ($_POST['hora_inicio'] ?? '')
    );

    $horaFin = trim(
        (string) ($_POST['hora_fin'] ?? '')
    );

    $patronHora =
        '/^(?:[01]\d|2[0-3]):[0-5]\d$/';

    $datos['horario'] = '';

    if (
        !preg_match($patronHora, $horaInicio) ||
        !preg_match($patronHora, $horaFin)
    ) {
        $errores[] =
            'Selecciona una hora de inicio y una hora de finalización válidas.';

    } elseif ($horaInicio >= $horaFin) {

        $errores[] =
            'La hora de finalización debe ser posterior a la de inicio.';

    } else {

        $datos['horario'] =
            $horaInicio . '-' . $horaFin;
    }

    // VALIDAR RESPONSABLE

    $responsableId = filter_var(
        $_POST['responsable_id'] ?? null,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    ) ?: 0;

    $datos['responsable'] = '';

    if ($errorDirectorio) {

        $errores[] =
            'No se pudo consultar el directorio de responsables.';

    } elseif ($responsableId <= 0) {

        $errores[] =
            'Selecciona un responsable del directorio.';

    } else {

        foreach ($responsables as $persona) {

            if (
                (int) $persona['id_personal'] ===
                (int) $responsableId
            ) {
                $datos['responsable'] =
                    (string) $persona['nombre'];

                break;
            }
        }

        if ($datos['responsable'] === '') {

            $errores[] =
                'El responsable seleccionado no está autorizado o ya no existe.';
        }
    }

    // VALIDAR NOMBRE

    if (
        $datos['nombre'] === '' ||
        mb_strlen($datos['nombre']) > 120
    ) {
        $errores[] =
            'Escribe el nombre de la actividad (máximo 120 caracteres).';
    }

    // VALIDAR LONGITUDES

    foreach ([
        'descripcion' => 255,
        'horario' => 100,
        'responsable' => 100,
        'imagen_credito' => 120
    ] as $campo => $limite) {

        if (mb_strlen($datos[$campo]) > $limite) {

            $errores[] =
                'El campo ' .
                str_replace('_', ' ', $campo) .
                ' supera el límite de ' .
                $limite . ' caracteres.';
        }
    }

    // VALIDAR ESTADO

    if (
        !in_array(
            $datos['visible'],
            ['0', '1'],
            true
        )
    ) {
        $errores[] =
            'Selecciona un estado válido.';
    }

    // VALIDAR FECHA

    if ($datos['fecha_evento'] !== '') {

        if (
            !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $datos['fecha_evento'], $partesFecha) ||
            !checkdate((int)$partesFecha[2], (int)$partesFecha[3], (int)$partesFecha[1])
        ) {
            $errores[] =
                'Selecciona una fecha válida.';
        }
    }

    // VALIDAR FOTOGRAFÍA

    $nuevoArchivo = null;

    $archivoRecibido =
        $_FILES['imagen'] ?? null;

    if (
        $archivoRecibido &&
        (int) $archivoRecibido['error'] !==
        UPLOAD_ERR_NO_FILE
    ) {

        if (
            (int) $archivoRecibido['error'] !==
            UPLOAD_ERR_OK
        ) {

            $errores[] =
                'No se pudo recibir la fotografía. Comprueba su tamaño.';

        } elseif (
            (int) $archivoRecibido['size'] >
            2 * 1024 * 1024
        ) {

            $errores[] =
                'La fotografía no debe superar los 2 MB.';

        } elseif (
            !is_uploaded_file(
                $archivoRecibido['tmp_name']
            )
        ) {

            $errores[] =
                'No se recibió un archivo válido.';

        } else {

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $archivoRecibido['tmp_name']);
            finfo_close($finfo);

            $formatos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset($formatos[$mime]) ||
                @getimagesize(
                    $archivoRecibido['tmp_name']
                ) === false
            ) {

                $errores[] =
                    'La fotografía debe ser JPG, PNG o WEBP.';

            } else {

                $carpeta =
                    __DIR__ . '/../../uploads/actividades';

                if (
                    !is_dir($carpeta) &&
                    !mkdir($carpeta, 0775, true) &&
                    !is_dir($carpeta)
                ) {

                    $errores[] =
                        'No se pudo preparar la carpeta de fotografías.';

                } else {

                    $nuevoArchivo =
                        'uploads/actividades/' .
                        bin2hex(random_bytes(16)) .
                        '.' .
                        $formatos[$mime];
                }
            }
        }
    }

    // GUARDAR EN MYSQL

    if (!$errores) {

        $rutaFisicaNueva = null;
        $guardado        = true;

        // GUARDAR FOTOGRAFÍA

        if ($nuevoArchivo !== null) {

            $rutaFisicaNueva =
                __DIR__ . '/../../' .
                $nuevoArchivo;

            if (!move_uploaded_file(
                $archivoRecibido['tmp_name'],
                $rutaFisicaNueva
            )) {

                $guardado = false;

                error_log(
                    'Error al guardar actividad: no fue posible guardar la fotografía.'
                );

            } else {

                $datos['imagen'] = $nuevoArchivo;
            }
        }

        if ($guardado) {

            // PREPARAR VALORES

            $nombre =
                $datos['nombre'];

            $descripcion =
                $datos['descripcion'];

            $detalle =
                $datos['detalle'];

            $horario =
                $datos['horario'];

            $responsable =
                $datos['responsable'];

            $fechaEvento =
                $datos['fecha_evento'] !== ''
                    ? $datos['fecha_evento']
                    : null;

            $imagen =
                $datos['imagen'] !== ''
                    ? $datos['imagen']
                    : null;

            $imagenCredito =
                $datos['imagen_credito'];

            $visible =
                (int) $datos['visible'];

            // ACTUALIZAR ACTIVIDAD

            if ($id !== null) {

                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE tblweb_actividades
                     SET nombre = ?,
                         descripcion = ?,
                         detalle = ?,
                         horario = ?,
                         responsable = ?,
                         fecha_evento = ?,
                         imagen = ?,
                         imagen_credito = ?,
                         visible = ?
                     WHERE id_actividad = ?
                       AND tipo = 'Actividad'"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssssssii',
                    $nombre,
                    $descripcion,
                    $detalle,
                    $horario,
                    $responsable,
                    $fechaEvento,
                    $imagen,
                    $imagenCredito,
                    $visible,
                    $id
                );

            } else {

                // REGISTRAR NUEVA ACTIVIDAD

                $ordenResultado = mysqli_query(
                    $conexion,
                    "SELECT
                        COALESCE(MAX(orden), 0) + 1
                        AS siguiente
                     FROM tblweb_actividades"
                );

                $orden = (int) mysqli_fetch_assoc(
                    $ordenResultado
                )['siguiente'];

                $tipo = 'Actividad';

                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO tblweb_actividades
                    (
                        tipo,
                        nombre,
                        descripcion,
                        detalle,
                        horario,
                        responsable,
                        fecha_evento,
                        imagen,
                        imagen_credito,
                        orden,
                        visible
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssssssii',
                    $tipo,
                    $nombre,
                    $descripcion,
                    $detalle,
                    $horario,
                    $responsable,
                    $fechaEvento,
                    $imagen,
                    $imagenCredito,
                    $orden,
                    $visible
                );
            }

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // Si se subió otra foto, la anterior se borra para no dejar archivos sin usar
                $imagenAnterior = (string) ($actividadOriginal['imagen'] ?? '');

                if ($nuevoArchivo !== null && $imagenAnterior !== '' && $imagenAnterior !== $datos['imagen']) {
                    deleteImage($imagenAnterior);
                }

                header(
                    'Location: lista.php'
                );

                exit;
            }

            error_log(
                'Error al guardar actividad: ' .
                mysqli_stmt_error($stmt)
            );
        }

        // No se pudo guardar: se borra la foto que ya se había subido

        if (
            $rutaFisicaNueva !== null &&
            is_file($rutaFisicaNueva)
        ) {
            @unlink($rutaFisicaNueva);
        }

        $errores[] =
            'No se pudieron guardar los cambios. Inténtalo de nuevo.';
    }
}

// CONFIGURACIÓN DEL PANEL

$base = '../../';

$title = (
    $id
        ? 'Editar actividad'
        : 'Registrar actividad'
) . ' · Panel de administración';

$styles = ['pages/panel.css'];
$withSite = false;
$noindex = true;
$panelPage = 'actividades';

require __DIR__ . '/../../comun/cabecera-html.php';

require __DIR__ . '/../../comun/panel-inicio.php';
?>

<!-- ENCABEZADO -->

<div class="mb-4">

    <a
        href="lista.php"
        class="text-decoration-none text-success"
    >
        &larr; Volver a actividades
    </a>

    <h1
        class="h3 fw-bold border-start border-4 border-danger ps-3 mt-4 mb-2"
    >
        <?= $id
            ? 'Editar actividad'
            : 'Registrar nueva actividad' ?>
    </h1>

    <p class="text-secondary mb-0">
        Información de la actividad escolar.
    </p>

</div>

<!-- ERRORES -->

<?php if ($errores): ?>

    <div
        class="alert alert-danger"
        role="alert"
    >
        <ul class="mb-0">

            <?php foreach ($errores as $error): ?>

                <li>
                    <?= actividadEscapar($error) ?>
                </li>

            <?php endforeach; ?>

        </ul>
    </div>

<?php endif; ?>

<!-- FORMULARIO -->

<section class="card border-0 shadow-sm">

    <div class="card-body p-4 p-lg-5">

        <form
            method="post"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= actividadEscapar(
                    $_SESSION['csrf_actividad']
                ) ?>"
            >

            <?php if ($id !== null): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $id ?>"
                >

            <?php endif; ?>

            <!-- INFORMACIÓN GENERAL -->

            <h2
                class="h5 fw-bold text-success border-bottom pb-3 mb-4"
            >
                Información general
            </h2>

            <div class="row g-4">

                <!-- NOMBRE -->

                <div class="col-md-8">

                    <label
                        for="nombre"
                        class="form-label fw-semibold"
                    >
                        Nombre de la actividad *
                    </label>

                    <input
                        id="nombre"
                        name="nombre"
                        type="text"
                        class="form-control"
                        maxlength="120"
                        required
                        placeholder="Ej. Feria didáctica"
                        value="<?= actividadEscapar(
                            $datos['nombre']
                        ) ?>"
                    >

                </div>

                <!-- ESTADO -->

                <div class="col-md-4">

                    <label
                        for="visible"
                        class="form-label fw-semibold"
                    >
                        Estado
                    </label>

                    <select
                        id="visible"
                        name="visible"
                        class="form-select"
                    >

                        <option
                            value="0"
                            <?= $datos['visible'] === '0'
                                ? 'selected'
                                : '' ?>
                        >
                            Oculta
                        </option>

                        <option
                            value="1"
                            <?= $datos['visible'] === '1'
                                ? 'selected'
                                : '' ?>
                        >
                            Publicada
                        </option>

                    </select>

                </div>

                <!-- DESCRIPCIÓN BREVE -->

                <div class="col-12">

                    <label
                        for="descripcion"
                        class="form-label fw-semibold"
                    >
                        Descripción breve
                    </label>

                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="3"
                        maxlength="255"
                        class="form-control"
                        placeholder="Resumen para mostrar en la página pública"
                    ><?= actividadEscapar(
                        $datos['descripcion']
                    ) ?></textarea>

                </div>

                <!-- DESCRIPCIÓN COMPLETA -->

                <div class="col-12">

                    <label
                        for="detalle"
                        class="form-label fw-semibold"
                    >
                        Descripción completa
                    </label>

                    <textarea
                        id="detalle"
                        name="detalle"
                        rows="5"
                        class="form-control"
                        placeholder="Objetivo, actividades, periodo y otros detalles"
                    ><?= actividadEscapar(
                        $datos['detalle']
                    ) ?></textarea>

                </div>

            </div>

            <!-- FECHA Y ORGANIZACIÓN -->

            <h2
                class="h5 fw-bold text-success border-bottom pb-3 mt-5 mb-4"
            >
                Fecha y organización
            </h2>

            <div class="row g-4">

                <!-- FECHA -->

                <div class="col-md-6">

                    <label
                        for="fecha_evento"
                        class="form-label fw-semibold"
                    >
                        Fecha de la actividad
                    </label>

                    <input
                        id="fecha_evento"
                        name="fecha_evento"
                        type="date"
                        class="form-control"
                        value="<?= actividadEscapar(
                            $datos['fecha_evento']
                        ) ?>"
                    >

                </div>

                <!-- HORA DE INICIO -->

                <div class="col-md-3">

                    <label
                        for="hora_inicio"
                        class="form-label fw-semibold"
                    >
                        Hora de inicio *
                    </label>

                    <input
                        id="hora_inicio"
                        name="hora_inicio"
                        type="time"
                        class="form-control"
                        value="<?= actividadEscapar(
                            $horaInicio
                        ) ?>"
                        required
                    >

                </div>

                <!-- HORA DE FINALIZACIÓN -->

                <div class="col-md-3">

                    <label
                        for="hora_fin"
                        class="form-label fw-semibold"
                    >
                        Hora de finalización *
                    </label>

                    <input
                        id="hora_fin"
                        name="hora_fin"
                        type="time"
                        class="form-control"
                        value="<?= actividadEscapar(
                            $horaFin
                        ) ?>"
                        required
                    >

                </div>

                <!-- HORARIO ANTERIOR -->

                <?php if (
                    $id !== null &&
                    $horarioAnterior !== '' &&
                    $horaInicio === '' &&
                    $horaFin === '' &&
                    $_SERVER['REQUEST_METHOD'] !== 'POST'
                ): ?>

                    <div class="col-12">

                        <div class="form-text">

                            Horario anterior:
                            <?= actividadEscapar(
                                $horarioAnterior
                            ) ?>.

                            Selecciona las horas para actualizarlo.

                        </div>

                    </div>

                <?php endif; ?>

                <!-- RESPONSABLE -->

                <div class="col-12">

                    <label
                        for="responsable_id"
                        class="form-label fw-semibold"
                    >
                        Responsable *
                    </label>

                    <select
                        id="responsable_id"
                        name="responsable_id"
                        class="form-select"
                        required
                    >

                        <option value="">
                            Selecciona una persona registrada
                        </option>

                        <?php foreach (
                            $responsables as $persona
                        ): ?>

                            <option
                                value="<?= (int) $persona['id_personal'] ?>"
                                <?= (int) $responsableId ===
                                    (int) $persona['id_personal']
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= actividadEscapar(
                                    $persona['nombre']
                                ) ?>

                                <?php if (
                                    trim(
                                        (string) $persona['cargo']
                                    ) !== ''
                                ): ?>

                                    —
                                    <?= actividadEscapar(
                                        $persona['cargo']
                                    ) ?>

                                <?php endif; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if ($errorDirectorio): ?>

                        <div class="form-text text-danger">

                            No fue posible cargar los responsables
                            del directorio.

                        </div>

                    <?php elseif (!$responsables): ?>

                        <div class="form-text text-danger">

                            No hay personas autorizadas.
                            Registra o autoriza personal en el
                            directorio antes de guardar.

                        </div>

                    <?php elseif (
                        $id !== null &&
                        $responsableId === 0 &&
                        trim(
                            (string) $datos['responsable']
                        ) !== '' &&
                        $_SERVER['REQUEST_METHOD'] !== 'POST'
                    ): ?>

                        <div class="form-text">

                            Responsable anterior:

                            <?= actividadEscapar(
                                $datos['responsable']
                            ) ?>.

                            Selecciona una persona autorizada
                            para actualizarlo.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- FOTOGRAFÍA -->

            <h2
                class="h5 fw-bold text-success border-bottom pb-3 mt-5 mb-4"
            >
                Fotografía
            </h2>

            <div class="row g-4">

                <!-- SELECCIONAR FOTO -->

                <div class="col-md-6">

                    <label
                        for="imagen"
                        class="form-label fw-semibold"
                    >
                        Seleccionar fotografía
                    </label>

                    <input
                        id="imagen"
                        name="imagen"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="form-control"
                    >

                    <div class="form-text">
                        JPG, PNG o WEBP. Máximo 2 MB.
                    </div>

                    <?php if (
                        $id !== null &&
                        $datos['imagen']
                    ): ?>

                        <img
                            class="d-block rounded border object-fit-cover mt-3"
                            src="<?= actividadEscapar('../../' . $datos['imagen']) ?>"
                            width="192"
                            height="108"
                            alt="Fotografía actual de la actividad"
                        >

                        <div
                            class="mt-2 small text-secondary"
                        >

                            Foto actual. Selecciona otra solo para reemplazarla.

                        </div>

                    <?php endif; ?>

                </div>

                <!-- CRÉDITO DE FOTO -->

                <div class="col-md-6">

                    <label
                        for="imagen_credito"
                        class="form-label fw-semibold"
                    >
                        Crédito de la fotografía
                    </label>

                    <input
                        id="imagen_credito"
                        name="imagen_credito"
                        type="text"
                        maxlength="120"
                        class="form-control"
                        placeholder="Ej. Archivo escolar del CBTa No. 5"
                        value="<?= actividadEscapar(
                            $datos['imagen_credito']
                        ) ?>"
                    >

                </div>

            </div>

            <!-- BOTONES -->

            <div
                class="d-flex flex-wrap justify-content-end gap-3 border-top pt-4 mt-5"
            >

                <a
                    href="lista.php"
                    class="btn btn-outline-secondary"
                >
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Guardar actividad
                </button>

            </div>

        </form>

    </div>

</section>

<?php
require __DIR__ . '/../../comun/panel-fin.php';
?>