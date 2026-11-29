
<?php
require __DIR__ . '/../../includes/panel-auth.php';
panel_require_login();

require_once __DIR__ . '/../../config/conexion.php';

// CONFIGURACIÓN DEL PANEL

$base = '../../';
$title = 'Nuevo ingreso | Panel CBTa No. 5';
$styles = ['pages/panel.css'];
$withSite = false;
$noindex = true;
$panelPage = 'oferta';

function ingresoH($valor): string
{
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// PROTECCIÓN DEL FORMULARIO

if (empty($_SESSION['csrf_nuevo_ingreso'])) {
    $_SESSION['csrf_nuevo_ingreso'] = bin2hex(random_bytes(32));
}

// CAMPOS DE LA BASE DE DATOS

$claves = [
    'ingreso_anio',
    'ingreso_estado',
    'ingreso_nota',
    'ingreso_proceso',
    'ingreso_requisitos'
];

$datos = array_fill_keys($claves, '');
$fechas = [];
$errores = [];
$errorCarga = false;

$estados = [
    'Próximamente',
    'Abierta',
    'Cerrada',
    'Suspendida'
];

// CARGAR INFORMACIÓN EXISTENTE

try {

    $resultado = mysqli_query(
        $conexion,
        "SELECT clave, contenido
         FROM tblweb_secciones
         WHERE clave IN (
            'ingreso_anio',
            'ingreso_estado',
            'ingreso_nota',
            'ingreso_proceso',
            'ingreso_requisitos'
         )"
    );

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $datos[$fila['clave']] = (string)$fila['contenido'];
    }

    $resultado = mysqli_query(
        $conexion,
        "SELECT id_fecha, tramite, fecha_texto, orden
         FROM tblweb_fechas_ingreso
         ORDER BY orden, id_fecha"
    );

    $fechas = mysqli_fetch_all(
        $resultado,
        MYSQLI_ASSOC
    );

} catch (Throwable $e) {

    error_log(
        'Carga de nuevo ingreso: ' . $e->getMessage()
    );

    $errorCarga = true;
}

// PROCESAR FORMULARIOS

if (!$errorCarga && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = (string)($_POST['csrf'] ?? '');

    if (!hash_equals(
        $_SESSION['csrf_nuevo_ingreso'],
        $token
    )) {
        $errores[] = 'La sesión del formulario ha caducado. Actualiza la página.';
    }

    $accion = (string)($_POST['accion'] ?? '');

    // GUARDAR CONVOCATORIA Y FECHAS

    if ($accion === 'guardar') {

        foreach ($claves as $clave) {
            $datos[$clave] = trim(
                (string)($_POST[$clave] ?? '')
            );
        }

        // VALIDACIONES

        if (!preg_match('/^20\d{2}$/', $datos['ingreso_anio'])) {
            $errores[] = 'El año debe estar entre 2000 y 2099.';
        }

        if (!in_array(
            $datos['ingreso_estado'],
            $estados,
            true
        )) {
            $errores[] = 'Selecciona un estado válido de convocatoria.';
        }

        if (
            mb_strlen($datos['ingreso_nota']) > 2000 ||
            mb_strlen($datos['ingreso_proceso']) > 10000 ||
            mb_strlen($datos['ingreso_requisitos']) > 10000
        ) {
            $errores[] = 'Alguno de los textos supera la longitud permitida.';
        }

        if (
            $datos['ingreso_proceso'] === '' ||
            $datos['ingreso_requisitos'] === ''
        ) {
            $errores[] = 'Los pasos y los requisitos no pueden estar vacíos.';
        }

        foreach (
            preg_split(
                '/\R/u',
                $datos['ingreso_proceso'],
                -1,
                PREG_SPLIT_NO_EMPTY
            ) as $paso
        ) {
            if (strpos($paso, ':') === false) {
                $errores[] = 'Cada paso debe seguir el formato «Título: explicación».';
                break;
            }
        }

        // VALIDAR LAS FECHAS EXISTENTES

        $entradas = $_POST['fechas'] ?? [];

        if (!is_array($entradas)) {
            $entradas = [];
        }

        foreach ($fechas as &$fila) {

            $id = (int)$fila['id_fecha'];

            if (
                !isset($entradas[$id]) ||
                !is_array($entradas[$id])
            ) {
                $errores[] = 'Faltan datos de una fecha registrada.';
                continue;
            }

            $entrada = $entradas[$id];

            $fila['tramite'] = trim(
                (string)($entrada['tramite'] ?? '')
            );

            $fila['fecha_texto'] = trim(
                (string)($entrada['fecha_texto'] ?? '')
            );

            $fila['orden'] = trim(
                (string)($entrada['orden'] ?? '0')
            );

            if (
                $fila['tramite'] === '' ||
                mb_strlen($fila['tramite']) > 120 ||
                $fila['fecha_texto'] === '' ||
                mb_strlen($fila['fecha_texto']) > 80
            ) {
                $errores[] = 'Completa el trámite y la fecha correctamente.';
            }

            if (
                !preg_match('/^\d{1,5}$/', (string)$fila['orden']) ||
                (int)$fila['orden'] > 30000
            ) {
                $errores[] = 'El orden debe estar entre 0 y 30000.';
            }
        }

        unset($fila);

        // GUARDAR EN MYSQL

        if (!$errores) {

            try {

                mysqli_begin_transaction($conexion);

                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE tblweb_secciones
                     SET contenido = ?
                     WHERE clave = ?"
                );

                foreach ($claves as $clave) {

                    $valor = $datos[$clave];

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ss',
                        $valor,
                        $clave
                    );

                    mysqli_stmt_execute($stmt);
                }

                mysqli_stmt_close($stmt);

                // ACTUALIZAR FECHAS

                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE tblweb_fechas_ingreso
                     SET tramite = ?,
                         fecha_texto = ?,
                         orden = ?
                     WHERE id_fecha = ?"
                );

                foreach ($fechas as $fila) {

                    $tramite = $fila['tramite'];
                    $fechaTexto = $fila['fecha_texto'];
                    $orden = (int)$fila['orden'];
                    $id = (int)$fila['id_fecha'];

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssii',
                        $tramite,
                        $fechaTexto,
                        $orden,
                        $id
                    );

                    mysqli_stmt_execute($stmt);
                }

                mysqli_stmt_close($stmt);

                panel_log(
                    $conexion,
                    'Cambio',
                    'tblweb_secciones',
                    null,
                    'Actualización de convocatoria y fechas de nuevo ingreso'
                );

                mysqli_commit($conexion);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'text' => 'Información de nuevo ingreso actualizada.'
                ];

                header('Location: nuevo-ingreso.php');
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conexion);

                error_log(
                    'Guardar nuevo ingreso: ' . $e->getMessage()
                );

                $errores[] = 'No fue posible guardar los cambios.';
            }
        }

    // AGREGAR NUEVA FECHA

    } elseif ($accion === 'agregar') {

        $tramite = trim(
            (string)($_POST['nuevo_tramite'] ?? '')
        );

        $fechaTexto = trim(
            (string)($_POST['nueva_fecha'] ?? '')
        );

        $ordenTexto = trim(
            (string)($_POST['nuevo_orden'] ?? '0')
        );

        if (
            $tramite === '' ||
            mb_strlen($tramite) > 120 ||
            $fechaTexto === '' ||
            mb_strlen($fechaTexto) > 80 ||
            !preg_match('/^\d{1,5}$/', $ordenTexto) ||
            (int)$ordenTexto > 30000
        ) {
            $errores[] = 'Completa el trámite, la fecha y un orden válido.';
        }

        if (!$errores) {

            try {

                $orden = (int)$ordenTexto;

                mysqli_begin_transaction($conexion);

                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO tblweb_fechas_ingreso
                     (tramite, fecha_texto, orden)
                     VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssi',
                    $tramite,
                    $fechaTexto,
                    $orden
                );

                mysqli_stmt_execute($stmt);

                $nuevoId = mysqli_insert_id($conexion);

                mysqli_stmt_close($stmt);

                panel_log(
                    $conexion,
                    'Alta',
                    'tblweb_fechas_ingreso',
                    $nuevoId,
                    'Fecha de nuevo ingreso'
                );

                mysqli_commit($conexion);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'text' => 'Fecha agregada correctamente.'
                ];

                header('Location: nuevo-ingreso.php#fechas');
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conexion);

                error_log(
                    'Agregar fecha: ' . $e->getMessage()
                );

                $errores[] = 'No se pudo agregar la fecha.';
            }
        }

    // ELIMINAR FECHA

    } elseif ($accion === 'eliminar') {

        $idEliminar = filter_var(
            $_POST['id_fecha'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$idEliminar) {
            $errores[] = 'La fecha seleccionada no es válida.';
        }

        if (!$errores) {

            try {

                mysqli_begin_transaction($conexion);

                $stmt = mysqli_prepare(
                    $conexion,
                    "DELETE FROM tblweb_fechas_ingreso
                     WHERE id_fecha = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'i',
                    $idEliminar
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) !== 1) {
                    throw new RuntimeException('Fecha no encontrada.');
                }

                mysqli_stmt_close($stmt);

                panel_log(
                    $conexion,
                    'Baja',
                    'tblweb_fechas_ingreso',
                    $idEliminar,
                    'Fecha de nuevo ingreso'
                );

                mysqli_commit($conexion);

                $_SESSION['flash'] = [
                    'type' => 'success',
                    'text' => 'Fecha eliminada correctamente.'
                ];

                header('Location: nuevo-ingreso.php#fechas');
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conexion);

                error_log(
                    'Eliminar fecha: ' . $e->getMessage()
                );

                $errores[] = 'No se pudo eliminar la fecha.';
            }
        }

    } else {
        $errores[] = 'Acción no reconocida.';
    }
}

// MOSTRAR EL PANEL

require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/panel-layout-start.php';
?>

<!-- ENCABEZADO -->

<div class="d-flex justify-content-between
            align-items-center flex-wrap gap-3 mb-4">

    <div>

        <h1 class="h3 fw-bold border-start
                   border-4 border-success ps-3 mb-2">
            Nuevo ingreso
        </h1>

        <p class="text-secondary mb-0">
            Convocatoria, pasos, requisitos y fechas para aspirantes.
        </p>

    </div>

    <a href="oferta.php" class="btn btn-outline-secondary">
        Volver a Oferta educativa
    </a>

</div>

<!-- ERRORES -->

<?php if ($errores): ?>

    <div class="alert alert-danger" role="alert">

        <strong>Revisa los datos:</strong>

        <ul class="mb-0 mt-2">

            <?php foreach ($errores as $mensaje): ?>
                <li><?= ingresoH($mensaje) ?></li>
            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>

<?php if ($errorCarga): ?>

    <div class="alert alert-warning">
        No fue posible cargar la información de Nuevo ingreso.
    </div>

<?php else: ?>

<!-- FORMULARIO PRINCIPAL -->

<form
    method="post"
    action="nuevo-ingreso.php"
    class="card border-0 shadow-sm mb-4"
>

    <input
        type="hidden"
        name="csrf"
        value="<?= ingresoH($_SESSION['csrf_nuevo_ingreso']) ?>"
    >

    <input type="hidden" name="accion" value="guardar">

    <div class="card-body p-4 p-lg-5">

        <!-- CONVOCATORIA -->

        <h2 class="h5 fw-bold text-success mb-4">
            Convocatoria
        </h2>

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <label for="anio" class="form-label fw-semibold">
                    Año de la convocatoria
                </label>

                <input
                    type="number"
                    class="form-control"
                    name="ingreso_anio"
                    id="anio"
                    min="2000"
                    max="2099"
                    required
                    value="<?= ingresoH($datos['ingreso_anio']) ?>"
                >

            </div>

            <div class="col-md-8">

                <label for="estado" class="form-label fw-semibold">
                    Estado de la convocatoria
                </label>

                <select
                    class="form-select"
                    name="ingreso_estado"
                    id="estado"
                    required
                >

                    <?php foreach ($estados as $estado): ?>

                        <option
                            value="<?= ingresoH($estado) ?>"
                            <?= $datos['ingreso_estado'] === $estado
                                ? 'selected'
                                : '' ?>
                        >
                            <?= ingresoH($estado) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-12">

                <label for="nota" class="form-label fw-semibold">
                    Nota para aspirantes
                </label>

                <textarea
                    class="form-control"
                    name="ingreso_nota"
                    id="nota"
                    rows="3"
                    maxlength="2000"
                ><?= ingresoH($datos['ingreso_nota']) ?></textarea>

            </div>

        </div>

        <!-- PASOS -->

        <h2 class="h5 fw-bold text-success mb-3">
            Proceso de inscripción
        </h2>

        <p class="text-secondary small">
            Escribe un paso por línea, utilizando
            el formato <strong>Título: explicación</strong>.
        </p>

        <textarea
            class="form-control mb-4"
            name="ingreso_proceso"
            rows="6"
            maxlength="10000"
            required
        ><?= ingresoH($datos['ingreso_proceso']) ?></textarea>

        <!-- REQUISITOS -->

        <h2 class="h5 fw-bold text-success mb-3">
            Requisitos
        </h2>

        <p class="text-secondary small">
            Escribe un requisito por línea.
        </p>

        <textarea
            class="form-control mb-4"
            name="ingreso_requisitos"
            rows="8"
            maxlength="10000"
            required
        ><?= ingresoH($datos['ingreso_requisitos']) ?></textarea>

        <!-- FECHAS -->

        <h2 class="h5 fw-bold text-success mb-3" id="fechas">
            Fechas del proceso
        </h2>

        <p class="text-secondary small">
            Puedes indicar una fecha exacta o un periodo,
            tal como se publicará para los aspirantes.
        </p>

        <?php foreach ($fechas as $fila): ?>

            <div class="row g-3 align-items-end
                        border rounded-3 p-3 mb-3">

                <div class="col-lg-5">

                    <label
                        class="form-label fw-semibold"
                        for="tramite-<?= (int)$fila['id_fecha'] ?>"
                    >
                        Trámite
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        maxlength="120"
                        required
                        id="tramite-<?= (int)$fila['id_fecha'] ?>"
                        name="fechas[<?= (int)$fila['id_fecha'] ?>][tramite]"
                        value="<?= ingresoH($fila['tramite']) ?>"
                    >

                </div>

                <div class="col-lg-5">

                    <label
                        class="form-label fw-semibold"
                        for="fecha-<?= (int)$fila['id_fecha'] ?>"
                    >
                        Fecha o periodo
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        maxlength="80"
                        required
                        id="fecha-<?= (int)$fila['id_fecha'] ?>"
                        name="fechas[<?= (int)$fila['id_fecha'] ?>][fecha_texto]"
                        value="<?= ingresoH($fila['fecha_texto']) ?>"
                    >

                </div>

                <div class="col-lg-2">

                    <label
                        class="form-label fw-semibold"
                        for="orden-<?= (int)$fila['id_fecha'] ?>"
                    >
                        Orden
                    </label>

                    <input
                        class="form-control"
                        type="number"
                        min="0"
                        max="30000"
                        required
                        id="orden-<?= (int)$fila['id_fecha'] ?>"
                        name="fechas[<?= (int)$fila['id_fecha'] ?>][orden]"
                        value="<?= ingresoH($fila['orden']) ?>"
                    >

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <div class="card-footer bg-white p-4 d-flex
                justify-content-end">

        <button type="submit" class="btn btn-success">
            Guardar cambios
        </button>

    </div>

</form>

<!-- AGREGAR FECHA -->

<div class="card border-0 shadow-sm mb-4">

    <div class="card-body p-4">

        <h2 class="h5 fw-bold text-success mb-3">
            Agregar otra fecha o trámite
        </h2>

        <form method="post" action="nuevo-ingreso.php#fechas">

            <input
                type="hidden"
                name="csrf"
                value="<?= ingresoH($_SESSION['csrf_nuevo_ingreso']) ?>"
            >

            <input type="hidden" name="accion" value="agregar">

            <div class="row g-3 align-items-end">

                <div class="col-lg-5">

                    <label class="form-label" for="nuevo_tramite">
                        Trámite
                    </label>

                    <input
                        class="form-control"
                        id="nuevo_tramite"
                        name="nuevo_tramite"
                        maxlength="120"
                        required
                    >

                </div>

                <div class="col-lg-5">

                    <label class="form-label" for="nueva_fecha">
                        Fecha o periodo
                    </label>

                    <input
                        class="form-control"
                        id="nueva_fecha"
                        name="nueva_fecha"
                        maxlength="80"
                        required
                    >

                </div>

                <div class="col-lg-2">

                    <label class="form-label" for="nuevo_orden">
                        Orden
                    </label>

                    <input
                        class="form-control"
                        id="nuevo_orden"
                        name="nuevo_orden"
                        type="number"
                        min="0"
                        max="30000"
                        value="4"
                        required
                    >

                </div>

            </div>

            <button
                type="submit"
                class="btn btn-outline-success mt-3"
            >
                Agregar fecha
            </button>

        </form>

    </div>

</div>

<!-- ELIMINAR FECHAS -->

<?php if ($fechas): ?>

    <section class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h2 class="h5 fw-bold mb-3">
                Eliminar una fecha
            </h2>

            <p class="text-secondary small">
                Esta operación elimina el trámite del calendario.
                No se puede deshacer.
            </p>

            <?php foreach ($fechas as $fila): ?>

                <div class="d-flex justify-content-between
                            align-items-center flex-wrap gap-3
                            py-2 border-bottom">

                    <span>
                        <?= ingresoH($fila['tramite']) ?>
                        —
                        <?= ingresoH($fila['fecha_texto']) ?>
                    </span>

                    <form
                        method="post"
                        action="nuevo-ingreso.php#fechas"
                        onsubmit="return confirm('¿Eliminar esta fecha del proceso de ingreso?');"
                    >

                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= ingresoH($_SESSION['csrf_nuevo_ingreso']) ?>"
                        >

                        <input
                            type="hidden"
                            name="accion"
                            value="eliminar"
                        >

                        <input
                            type="hidden"
                            name="id_fecha"
                            value="<?= (int)$fila['id_fecha'] ?>"
                        >

                        <button
                            type="submit"
                            class="btn btn-outline-danger btn-sm"
                        >
                            Eliminar
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

<?php endif; ?>

<?php
require __DIR__ . '/../../includes/panel-layout-end.php';
?>
