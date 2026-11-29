
<?php
require __DIR__ . '/../../includes/panel-auth.php';
panel_require_login();

require_once __DIR__ . '/../../config/conexion.php';

// CONFIGURACIÓN

$base = '../../';
$title = 'Formulario de club | CBTa No. 5';
$styles = ['pages/panel.css'];
$withSite = false;
$noindex = true;
$panelPage = 'clubes';

// ESCAPAR TEXTO PARA HTML

function clubH($valor): string
{
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// PROTECCIÓN DEL FORMULARIO

if (empty($_SESSION['csrf_club'])) {
    $_SESSION['csrf_club'] = bin2hex(random_bytes(32));
}

// OBTENER RESPONSABLES DEL DIRECTORIO

$responsables = [];
$errorPersonal = false;

try {

    $resultado = mysqli_query(
        $conexion,
        "SELECT id_personal, nombre, cargo
         FROM tblweb_personal
         WHERE autorizado = 1
         ORDER BY nombre ASC"
    );

    $responsables = mysqli_fetch_all(
        $resultado,
        MYSQLI_ASSOC
    );

} catch (Throwable $e) {

    error_log(
        'Personal para clubes: ' . $e->getMessage()
    );

    $errorPersonal = true;
}

// IDENTIFICAR REGISTRO O EDICIÓN

$idTexto = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (string)($_POST['id'] ?? '0')
    : (string)($_GET['id'] ?? '0');

$id = filter_var(
    $idTexto,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0]]
);

if ($id === false) {
    http_response_code(400);
    exit('Identificador de club no válido.');
}

$id = (int)$id;

// DATOS DEL CLUB

$club = [
    'nombre' => '',
    'descripcion' => '',
    'detalle' => '',
    'horario' => '',
    'responsable' => '',
    'imagen' => '',
    'imagen_credito' => '',
    'visible' => 0
];

$errores = [];
$seleccionadoId = 0;

// CARGAR CLUB EXISTENTE

if ($id > 0) {

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT
            nombre,
            descripcion,
            detalle,
            horario,
            responsable,
            imagen,
            imagen_credito,
            visible
         FROM tblweb_actividades
         WHERE id_actividad = ?
           AND tipo = 'Club'
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $stmt,
        'i',
        $id
    );

    mysqli_stmt_execute($stmt);

    $existente = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$existente) {
        http_response_code(404);
        exit('El club solicitado no existe.');
    }

    $club = array_merge($club, $existente);

    // IDENTIFICAR RESPONSABLE ACTUAL

    foreach ($responsables as $persona) {

        if ($persona['nombre'] === $club['responsable']) {

            $seleccionadoId = (int)$persona['id_personal'];
            break;
        }
    }
}

// HORARIO ESTRUCTURADO - CLUB
$diasValidos = [
    'Lunes', 'Martes', 'Miércoles',
    'Jueves', 'Viernes', 'Sábado', 'Domingo'
];

$diasElegidos = [];
$horaInicio = '';
$horaFin = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recibidos = $_POST['dias'] ?? [];

    if (is_array($recibidos)) {
        $diasElegidos = array_values(
            array_intersect($diasValidos, $recibidos)
        );
    }

    $horaInicio = trim((string)($_POST['hora_inicio'] ?? ''));
    $horaFin = trim((string)($_POST['hora_fin'] ?? ''));

} elseif (strpos((string)$club['horario'], ' | ') !== false) {

    [$textoDias, $textoHoras] = explode(
        ' | ', $club['horario'], 2
    );

    $diasElegidos = array_values(
        array_intersect(
            $diasValidos,
            array_map('trim', explode(',', $textoDias))
        )
    );

    if (preg_match(
        '/^(\d{2}:\d{2})-(\d{2}:\d{2})$/',
        $textoHoras,
        $coincidencias
    )) {
        $horaInicio = $coincidencias[1];
        $horaFin = $coincidencias[2];
    }
}

// PROCESAR FORMULARIO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // VALIDAR TOKEN

    if (!hash_equals(
        $_SESSION['csrf_club'],
        (string)($_POST['csrf'] ?? '')
    )) {

        $errores[] = 'La sesión del formulario caducó. Actualiza la página.';
    }

    // RECIBIR INFORMACIÓN GENERAL

    foreach (
        [
            'nombre',
            'descripcion',
            'detalle',
            'horario',
            'imagen_credito'
        ] as $campo
    ) {

        $club[$campo] = trim(
            (string)($_POST[$campo] ?? '')
        );
    }

    $club['visible'] =
        (string)($_POST['visible'] ?? '0') === '1'
        ? 1
        : 0;

    // VALIDAR RESPONSABLE SELECCIONADO

    $seleccionadoId = filter_var(
        $_POST['responsable_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) ?: 0;

    $club['responsable'] = '';

    if ($errorPersonal || $seleccionadoId === 0) {

        $errores[] = 'Selecciona una persona responsable del directorio.';

    } else {

        $stmt = mysqli_prepare(
            $conexion,
            "SELECT nombre
             FROM tblweb_personal
             WHERE id_personal = ?
               AND autorizado = 1
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'i',
            $seleccionadoId
        );

        mysqli_stmt_execute($stmt);

        $personaValida = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$personaValida) {

            $errores[] = 'El responsable seleccionado no está disponible.';

        } else {

            // LA TABLA ACTUAL GUARDA EL NOMBRE

            $club['responsable'] = $personaValida['nombre'];
        }
    }

    // VALIDAR DATOS

    if (
        $club['nombre'] === '' ||
        $club['descripcion'] === ''
    ) {

        $errores[] = 'El nombre y la descripción del club son obligatorios.';
    }

    $limites = [
        'nombre' => 120,
        'descripcion' => 255,
        'horario' => 100,
        'responsable' => 100,
        'imagen_credito' => 120
    ];

    foreach ($limites as $campo => $maximo) {

        if (mb_strlen($club[$campo]) > $maximo) {

            $errores[] = 'El campo ' .
                str_replace('_', ' ', $campo) .
                ' es demasiado largo.';
        }
    }

    if (mb_strlen($club['detalle']) > 30000) {

        $errores[] = 'La descripción completa es demasiado larga.';
    }

    // VALIDAR DÍAS Y HORAS

if (!$diasElegidos) {
    $errores[] = 'Selecciona al menos un día de reunión.';
}

$patronHora = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';

if (
    !preg_match($patronHora, $horaInicio) ||
    !preg_match($patronHora, $horaFin)
) {
    $errores[] = 'Selecciona horas válidas.';
} elseif ($horaInicio >= $horaFin) {
    $errores[] = 'La hora final debe ser posterior a la inicial.';
}

$club['horario'] = implode(', ', $diasElegidos)
    . ' | ' . $horaInicio . '-' . $horaFin;

// COMPROBAR FOTOGRAFÍA

    $foto = $_FILES['imagen'] ?? null;

    $subirFoto = is_array($foto) &&
        ($foto['error'] ?? UPLOAD_ERR_NO_FILE)
        !== UPLOAD_ERR_NO_FILE;

    if (
        $subirFoto &&
        ($foto['error'] ?? UPLOAD_ERR_NO_FILE)
        !== UPLOAD_ERR_OK
    ) {

        $errores[] = 'No se pudo recibir la fotografía.';
    }

    if (
        ($subirFoto || $club['imagen'] !== '') &&
        $club['imagen_credito'] === ''
    ) {

        $errores[] = 'Indica el crédito de la fotografía.';
    }

    $extension = '';

    if ($subirFoto && !$errores) {

        if (
            !is_uploaded_file($foto['tmp_name']) ||
            $foto['size'] < 1 ||
            $foto['size'] > 2 * 1024 * 1024
        ) {

            $errores[] = 'La fotografía debe pesar como máximo 2 MB.';

        } else {

            $mime = (
                new finfo(FILEINFO_MIME_TYPE)
            )->file($foto['tmp_name']);

            $tipos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset($tipos[$mime]) ||
                getimagesize($foto['tmp_name']) === false
            ) {

                $errores[] = 'El archivo debe ser una imagen JPG, PNG o WEBP.';

            } else {

                $extension = $tipos[$mime];
            }
        }
    }

    // GUARDAR CLUB EN MYSQL

    if (!$errores) {

        $fotoCreada = null;

        try {

            // SUBIR FOTOGRAFÍA

            if ($subirFoto) {

                $directorio =
                    __DIR__ . '/../../uploads/actividades';

                if (
                    !is_dir($directorio) &&
                    !mkdir($directorio, 0755, true) &&
                    !is_dir($directorio)
                ) {

                    throw new RuntimeException(
                        'No se pudo crear la carpeta de fotografías.'
                    );
                }

                $nombreFoto =
                    'club-' .
                    bin2hex(random_bytes(12)) .
                    '.' .
                    $extension;

                $fotoCreada =
                    $directorio . '/' . $nombreFoto;

                if (!move_uploaded_file(
                    $foto['tmp_name'],
                    $fotoCreada
                )) {

                    throw new RuntimeException(
                        'No se pudo guardar la fotografía.'
                    );
                }

                $club['imagen'] =
                    'uploads/actividades/' . $nombreFoto;
            }

            // PREPARAR VARIABLES

            $nombre = $club['nombre'];
            $descripcion = $club['descripcion'];
            $detalle = $club['detalle'];
            $horario = $club['horario'];
            $responsable = $club['responsable'];

            $imagen = $club['imagen'] !== ''
                ? $club['imagen']
                : null;

            $imagenCredito = $club['imagen_credito'];
            $visible = (int)$club['visible'];

            if ($id > 0) {

                // ACTUALIZAR CLUB

                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE tblweb_actividades
                     SET
                        nombre = ?,
                        descripcion = ?,
                        detalle = ?,
                        horario = ?,
                        responsable = ?,
                        imagen = ?,
                        imagen_credito = ?,
                        visible = ?
                     WHERE id_actividad = ?
                       AND tipo = 'Club'"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssssii',
                    $nombre,
                    $descripcion,
                    $detalle,
                    $horario,
                    $responsable,
                    $imagen,
                    $imagenCredito,
                    $visible,
                    $id
                );

            } else {

                // CALCULAR ORDEN

                $ordenRes = mysqli_query(
                    $conexion,
                    "SELECT
                        COALESCE(MAX(orden), 0) + 1
                        AS siguiente
                     FROM tblweb_actividades
                     WHERE tipo = 'Club'"
                );

                $orden = (int)mysqli_fetch_assoc(
                    $ordenRes
                )['siguiente'];

                $tipo = 'Club';

                // REGISTRAR CLUB NUEVO

                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO tblweb_actividades
                    (
                        nombre,
                        tipo,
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
                    VALUES
                    (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssssssii',
                    $nombre,
                    $tipo,
                    $descripcion,
                    $detalle,
                    $horario,
                    $responsable,
                    $imagen,
                    $imagenCredito,
                    $orden,
                    $visible
                );
            }

            if (!mysqli_stmt_execute($stmt)) {

                throw new RuntimeException(
                    'No se pudieron guardar los datos.'
                );
            }

            mysqli_stmt_close($stmt);

            $_SESSION['flash'] = [
                'type' => 'success',
                'text' => $id > 0
                    ? 'Club actualizado correctamente.'
                    : 'Club registrado correctamente.'
            ];

            header('Location: clubes.php');
            exit;

        } catch (Throwable $e) {

            if (
                $fotoCreada !== null &&
                is_file($fotoCreada)
            ) {

                unlink($fotoCreada);
            }

            error_log(
                'Guardar club: ' . $e->getMessage()
            );

            $errores[] =
                'No se pudo guardar el club. Revisa los datos o contacta con el administrador.';
        }
    }
}

// MOSTRAR FORMULARIO

$title = ($id > 0 ? 'Editar club' : 'Registrar club')
    . ' | Panel CBTa No. 5';

require __DIR__ . '/../../includes/head.php';

require __DIR__ . '/../../includes/panel-layout-start.php';
?>

<!-- ENCABEZADO -->

<div class="d-flex flex-wrap
            justify-content-between
            align-items-center
            gap-3 mb-4">

    <div>

        <h1 class="h3 fw-bold
                   border-start border-4
                   border-success ps-3 mb-2">

            <?= $id > 0
                ? 'Editar club'
                : 'Registrar club' ?>

        </h1>

        <p class="text-secondary mb-0">
            Información del club, responsable,
            reuniones y fotografía.
        </p>

    </div>

    <a href="clubes.php"
       class="btn btn-outline-secondary">
        Volver al listado
    </a>

</div>

<!-- MENSAJES DE ERROR -->

<?php if ($errores): ?>

    <div class="alert alert-danger" role="alert">

        <strong>Revisa los siguientes datos:</strong>

        <ul class="mb-0 mt-2">

            <?php foreach ($errores as $error): ?>

                <li><?= clubH($error) ?></li>

            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>

<!-- DISPONIBILIDAD DEL DIRECTORIO -->

<?php if ($errorPersonal): ?>

    <div class="alert alert-warning" role="alert">
        No se pudo consultar el directorio de responsables.
    </div>

<?php elseif (!$responsables): ?>

    <div class="alert alert-warning" role="alert">
        No hay personas autorizadas en el directorio.
        Registra o autoriza una persona antes de
        guardar el club.
    </div>

<?php endif; ?>

<!-- FORMULARIO -->

<form
    method="post"
    action="formulario-club.php<?= $id > 0 ? '?id=' . $id : '' ?>"
    enctype="multipart/form-data"
    class="card border-0 shadow-sm"
>

    <input
        type="hidden"
        name="csrf"
        value="<?= clubH($_SESSION['csrf_club']) ?>"
    >

    <input
        type="hidden"
        name="id"
        value="<?= $id ?>"
    >

    <div class="card-body p-4 p-lg-5">

        <!-- INFORMACIÓN GENERAL -->

        <h2 class="h5 fw-bold text-success
                   border-bottom pb-3 mb-4">
            Información general
        </h2>

        <div class="row g-4">

            <div class="col-12">

                <label
                    class="form-label fw-semibold"
                    for="nombre"
                >
                    Nombre del club *
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="120"
                    required
                    value="<?= clubH($club['nombre']) ?>"
                >

            </div>

            <div class="col-12">

                <label
                    class="form-label fw-semibold"
                    for="descripcion"
                >
                    Descripción breve *
                </label>

                <textarea
                    class="form-control"
                    id="descripcion"
                    name="descripcion"
                    rows="3"
                    maxlength="255"
                    required
                ><?= clubH($club['descripcion']) ?></textarea>

            </div>

            <div class="col-12">

                <label
                    class="form-label fw-semibold"
                    for="detalle"
                >
                    Descripción completa
                </label>

                <textarea
                    class="form-control"
                    id="detalle"
                    name="detalle"
                    rows="6"
                ><?= clubH($club['detalle']) ?></textarea>

            </div>

        </div>

        <!-- REUNIONES Y RESPONSABLE -->

        <h2 class="h5 fw-bold text-success
                   border-bottom pb-3 mt-5 mb-4">
            Reuniones y responsable
        </h2>

        <div class="row g-4">

            <div class="col-12">
    <label class="form-label fw-semibold">
        Días de reunión *
    </label>

    <div class="d-flex flex-wrap gap-3">
        <?php foreach ($diasValidos as $dia): ?>
            <label class="form-check">
                <input
                    class="form-check-input"
                    type="checkbox"
                    name="dias[]"
                    value="<?= clubH($dia) ?>"
                    <?= in_array($dia, $diasElegidos, true)
                        ? 'checked' : '' ?>
                >
                <span class="form-check-label">
                    <?= clubH($dia) ?>
                </span>
            </label>
        <?php endforeach; ?>
    </div>

    <?php if (
        $id > 0 &&
        $club['horario'] !== '' &&
        !$diasElegidos
    ): ?>
        <p class="small text-secondary mt-2">
            Horario anterior:
            <?= clubH($club['horario']) ?>
        </p>
    <?php endif; ?>
</div>

<div class="col-md-3">
    <label for="hora_inicio" class="form-label fw-semibold">
        Hora de inicio *
    </label>
    <input
        class="form-control"
        type="time"
        id="hora_inicio"
        name="hora_inicio"
        value="<?= clubH($horaInicio) ?>"
        required
    >
</div>

<div class="col-md-3">
    <label for="hora_fin" class="form-label fw-semibold">
        Hora de finalización *
    </label>
    <input
        class="form-control"
        type="time"
        id="hora_fin"
        name="hora_fin"
        value="<?= clubH($horaFin) ?>"
        required
    >
</div>
<!-- SELECTOR DE RESPONSABLE -->

            <div class="col-md-6">

                <label
                    class="form-label fw-semibold"
                    for="responsable_id"
                >
                    Responsable *
                </label>

                <select
                    class="form-select"
                    id="responsable_id"
                    name="responsable_id"
                    required
                    <?= $errorPersonal || !$responsables
                        ? 'disabled'
                        : '' ?>
                >

                    <option value="">
                        Selecciona una persona registrada
                    </option>

                    <?php foreach ($responsables as $persona): ?>

                        <option
                            value="<?= (int)$persona['id_personal'] ?>"
                            <?= $seleccionadoId ===
                                (int)$persona['id_personal']
                                ? 'selected'
                                : '' ?>
                        >

                            <?= clubH($persona['nombre']) ?>

                            <?php if (!empty($persona['cargo'])): ?>

                                — <?= clubH($persona['cargo']) ?>

                            <?php endif; ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <?php if (
                    $id > 0 &&
                    $seleccionadoId === 0 &&
                    $club['responsable'] !== ''
                ): ?>

                    <p class="form-text text-warning-emphasis">

                        El responsable guardado anteriormente
                        ya no aparece como autorizado.
                        Selecciona uno del directorio.

                    </p>

                <?php endif; ?>

            </div>

        </div>

        <!-- FOTOGRAFÍA -->

        <h2 class="h5 fw-bold text-success
                   border-bottom pb-3 mt-5 mb-4">
            Fotografía
        </h2>

        <div class="row g-4">

            <div class="col-md-6">

                <label
                    class="form-label fw-semibold"
                    for="imagen"
                >
                    Fotografía del club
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

                <?php if (!empty($club['imagen'])): ?>

                    <p class="small text-success mt-2 mb-0">

                        Este club ya tiene una fotografía.
                        Selecciona otra solo para reemplazarla.

                    </p>

                <?php endif; ?>

            </div>

            <div class="col-md-6">

                <label
                    class="form-label fw-semibold"
                    for="imagen_credito"
                >
                    Crédito de la fotografía
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="imagen_credito"
                    name="imagen_credito"
                    maxlength="120"
                    placeholder="Nombre del fotógrafo o institución"
                    value="<?= clubH($club['imagen_credito']) ?>"
                >

            </div>

        </div>

        <!-- PUBLICACIÓN -->

        <div class="form-check form-switch mt-5">

            <input
                class="form-check-input"
                type="checkbox"
                id="visible"
                name="visible"
                value="1"
                <?= (int)$club['visible'] === 1
                    ? 'checked'
                    : '' ?>
            >

            <label
                class="form-check-label fw-semibold"
                for="visible"
            >
                Publicar club
            </label>

        </div>

    </div>

    <!-- BOTONES -->

    <div class="card-footer bg-white
                border-top p-4
                d-flex justify-content-end gap-2">

        <a
            href="clubes.php"
            class="btn btn-outline-secondary"
        >
            Cancelar
        </a>

        <button
            type="submit"
            class="btn btn-success"
            <?= $errorPersonal || !$responsables
                ? 'disabled'
                : '' ?>
        >

            <?= $id > 0
                ? 'Guardar cambios'
                : 'Registrar club' ?>

        </button>

    </div>

</form>

<?php
require __DIR__ . '/../../includes/panel-layout-end.php';
?>
