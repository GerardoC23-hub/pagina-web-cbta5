
<?php
require __DIR__ . '/../../includes/panel-auth.php';
panel_require_login();

require_once __DIR__ . '/../../config/conexion.php';

// CONFIGURACIÓN DEL PANEL

$base = '../../';
$title = 'Oferta educativa | Panel CBTa No. 5';
$styles = ['pages/panel.css'];
$withSite = false;
$noindex = true;
$panelPage = 'oferta';

// FUNCIÓN PARA MOSTRAR TEXTO SEGURO

function ofertaHtml($texto): string
{
    return htmlspecialchars(
        (string)$texto,
        ENT_QUOTES,
        'UTF-8'
    );
}

// BUSCADOR Y FILTROS

$buscar = trim((string)($_GET['buscar'] ?? ''));
$buscar = mb_substr($buscar, 0, 100);

$estado = (string)($_GET['estado'] ?? 'todas');

if (!in_array(
    $estado,
    ['todas', 'activas', 'inactivas'],
    true
)) {
    $estado = 'todas';
}

// PAGINACIÓN

$paginaActual = filter_input(
    INPUT_GET,
    'pagina',
    FILTER_VALIDATE_INT
);

$paginaActual = max(1, (int)$paginaActual);

$porPagina = 10;
$total = 0;
$totalPaginas = 1;

$carreras = [];
$errorConsulta = false;

$patron = '%' . $buscar . '%';

// CONSULTAR LAS CARRERAS EN MYSQL

try {

    $condiciones = "
        WHERE (
            nombre LIKE ?
            OR descripcion LIKE ?
        )
    ";

    // FILTRAR POR ESTADO

    if ($estado === 'activas') {
        $condiciones .= " AND activa = 1";
    }

    if ($estado === 'inactivas') {
        $condiciones .= " AND activa = 0";
    }

    // CONTAR CARRERAS

    $sqlTotal = "
        SELECT COUNT(*) AS total
        FROM tblweb_carreras
        $condiciones
    ";

    $stmt = mysqli_prepare(
        $conexion,
        $sqlTotal
    );

    mysqli_stmt_bind_param(
        $stmt,
        'ss',
        $patron,
        $patron
    );

    mysqli_stmt_execute($stmt);

    $fila = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    $total = (int)($fila['total'] ?? 0);

    mysqli_stmt_close($stmt);

    // CALCULAR PÁGINAS

    $totalPaginas = max(
        1,
        (int)ceil($total / $porPagina)
    );

    $paginaActual = min(
        $paginaActual,
        $totalPaginas
    );

    $offset = ($paginaActual - 1) * $porPagina;

    // CONSULTAR REGISTROS

    $sql = "
        SELECT
            id_carrera,
            nombre,
            descripcion,
            imagen,
            imagen_credito,
            orden,
            activa
        FROM tblweb_carreras
        $condiciones
        ORDER BY orden ASC, nombre ASC
        LIMIT ? OFFSET ?
    ";

    $stmt = mysqli_prepare(
        $conexion,
        $sql
    );

    mysqli_stmt_bind_param(
        $stmt,
        'ssii',
        $patron,
        $patron,
        $porPagina,
        $offset
    );

    mysqli_stmt_execute($stmt);

    $carreras = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt),
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    error_log(
        'Error en oferta educativa: ' .
        $e->getMessage()
    );

    $errorConsulta = true;
}

// ENLACES DE PAGINACIÓN

function enlaceOferta(
    int $numero,
    string $buscar,
    string $estado
): string {

    return 'oferta.php?' . http_build_query([
        'pagina' => $numero,
        'buscar' => $buscar,
        'estado' => $estado
    ]);
}

// CARGAR ESTRUCTURA DEL PANEL

require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/panel-layout-start.php';
?>

<!-- ENCABEZADO -->

<div class="d-flex flex-wrap
            justify-content-between
            align-items-center
            gap-3 mb-4">

    <div>

        <h1 class="h3 fw-bold border-start
                   border-4 border-success
                   ps-3 mb-2">
            Oferta educativa
        </h1>

        <p class="text-secondary mb-0">
            Administración de las carreras
            disponibles en el CBTa No. 5.
        </p>

    </div>


    <!-- CONTADOR Y BOTONES -->

    <div class="d-flex align-items-center flex-wrap gap-2">

        <span class="badge text-bg-success">
            <?= $total ?> carreras
        </span>

        <a href="formulario-carrera.php"
        class="btn btn-success">
            + Nueva carrera
        </a>

        <a href="nuevo-ingreso.php"
        class="btn btn-outline-success">
            Administrar nuevo ingreso
        </a>

    </div>


</div>

<!-- BUSCADOR Y FILTROS -->

<section class="card border-0 shadow-sm mb-4">

    <div class="card-body p-4">

        <form method="get" action="oferta.php">

            <div class="row g-3 align-items-end">

                <!-- BUSCAR POR NOMBRE -->

                <div class="col-md-6">

                    <label
                        for="buscar"
                        class="form-label fw-semibold"
                    >
                        Buscar carrera
                    </label>

                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        class="form-control"
                        maxlength="100"
                        placeholder="Nombre de la carrera..."
                        value="<?= ofertaHtml($buscar) ?>"
                    >

                </div>

                <!-- FILTRO POR ESTADO -->

                <div class="col-md-4">

                    <label
                        for="estado"
                        class="form-label fw-semibold"
                    >
                        Estado
                    </label>

                    <select
                        name="estado"
                        id="estado"
                        class="form-select"
                    >

                        <option
                            value="todas"
                            <?= $estado === 'todas'
                                ? 'selected'
                                : '' ?>
                        >
                            Todas
                        </option>

                        <option
                            value="activas"
                            <?= $estado === 'activas'
                                ? 'selected'
                                : '' ?>
                        >
                            Publicadas
                        </option>

                        <option
                            value="inactivas"
                            <?= $estado === 'inactivas'
                                ? 'selected'
                                : '' ?>
                        >
                            No publicadas
                        </option>

                    </select>

                </div>

                <!-- BOTÓN BUSCAR -->

                <div class="col-md-2">

                    <button
                        type="submit"
                        class="btn btn-success w-100"
                    >
                        Buscar
                    </button>

                </div>

            </div>

        </form>

    </div>

</section>

<!-- TABLA DE CARRERAS -->

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">

        <h2 class="h5 fw-bold mb-0">
            Carreras registradas
        </h2>

    </div>

    <div class="card-body p-0">

        <?php if ($errorConsulta): ?>

            <div class="alert alert-warning m-4">
                No fue posible consultar las carreras
                en este momento.
            </div>

        <?php elseif (empty($carreras)): ?>

            <!-- SIN RESULTADOS -->

            <div class="text-center p-5">

                <h3 class="h5">
                    No se encontraron carreras
                </h3>

                <p class="text-secondary mb-3">
                    No hay registros que coincidan
                    con los filtros seleccionados.
                </p>

                <a
                    href="oferta.php"
                    class="btn btn-outline-success"
                >
                    Ver todas
                </a>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th scope="col" class="ps-4">
                                Carrera
                            </th>

                            <th scope="col">
                                Descripción
                            </th>

                            <th scope="col">
                                Orden
                            </th>

                            <th scope="col">
                                Estado
                            </th>

                            <th scope="col" class="text-center">
                                Acciones
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($carreras as $carrera): ?>

                            <tr>

                                <!-- NOMBRE -->

                                <td class="ps-4">

                                    <strong>

                                        <?= ofertaHtml(
                                            $carrera['nombre']
                                        ) ?>

                                    </strong>

                                    <div class="small text-secondary">

                                        ID:
                                        <?= (int)$carrera['id_carrera'] ?>

                                    </div>

                                </td>

                                <!-- DESCRIPCIÓN -->

                                <td>

                                    <span class="text-secondary">

                                        <?= ofertaHtml(
                                            $carrera['descripcion']
                                            ?: 'Sin descripción'
                                        ) ?>

                                    </span>

                                </td>

                                <!-- ORDEN -->

                                <td>

                                    <?= (int)$carrera['orden'] ?>

                                </td>

                                <!-- ESTADO -->

                                <td>

                                    <?php if ((int)$carrera['activa'] === 1): ?>

                                        <span class="badge bg-success">
                                            Publicada
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            No publicada
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- BOTÓN EDITAR -->

                                <td class="text-center">

                                    <a
                                        href="formulario-carrera.php?id=<?= (int)$carrera['id_carrera'] ?>"
                                        class="btn btn-outline-success btn-sm"
                                    >
                                        Editar
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</section>

<!-- PAGINACIÓN -->

<?php if (!$errorConsulta && $totalPaginas > 1): ?>

    <nav
        class="mt-4"
        aria-label="Paginación de carreras"
    >

        <ul class="pagination justify-content-center">

            <!-- ANTERIOR -->

            <li class="page-item
                <?= $paginaActual <= 1
                    ? 'disabled'
                    : '' ?>">

                <a
                    class="page-link"
                    href="<?= ofertaHtml(
                        enlaceOferta(
                            max(1, $paginaActual - 1),
                            $buscar,
                            $estado
                        )
                    ) ?>"
                >
                    Anterior
                </a>

            </li>

            <!-- NÚMERO DE PÁGINA -->

            <li class="page-item disabled">

                <span class="page-link">

                    Página
                    <?= $paginaActual ?>
                    de
                    <?= $totalPaginas ?>

                </span>

            </li>

            <!-- SIGUIENTE -->

            <li class="page-item
                <?= $paginaActual >= $totalPaginas
                    ? 'disabled'
                    : '' ?>">

                <a
                    class="page-link"
                    href="<?= ofertaHtml(
                        enlaceOferta(
                            min(
                                $totalPaginas,
                                $paginaActual + 1
                            ),
                            $buscar,
                            $estado
                        )
                    ) ?>"
                >
                    Siguiente
                </a>

            </li>

        </ul>

    </nav>

<?php endif; ?>

<?php
require __DIR__ . '/../../includes/panel-layout-end.php';
?>
