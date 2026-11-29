
<?php
require_once __DIR__ . '/config/conexion.php';

$base = '';
$pagina = 'actividades';
$title = 'Actividades escolares | CBTa No. 5';
$description = 'Conoce las actividades escolares del CBTa No. 5.';

function escaparActividad($texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// BUSCADOR Y PAGINACIÓN

$buscar = trim((string)($_GET['buscar'] ?? ''));
$buscar = mb_substr($buscar, 0, 120);

$paginaActual = filter_input(
    INPUT_GET,
    'pagina',
    FILTER_VALIDATE_INT
);

$paginaActual = max(1, (int)$paginaActual);

$porPagina = 6;
$total = 0;
$totalPaginas = 1;
$actividades = [];
$errorCarga = false;

$patron = '%' . $buscar . '%';

try {

    // CONTAR ACTIVIDADES PUBLICADAS

    $sqlTotal = "
        SELECT COUNT(*) AS total
        FROM tblweb_actividades
        WHERE tipo = 'Actividad'
          AND visible = 1
          AND (
              nombre LIKE ?
              OR descripcion LIKE ?
          )
    ";

    $stmt = mysqli_prepare($conexion, $sqlTotal);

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

    $totalPaginas = max(
        1,
        (int)ceil($total / $porPagina)
    );

    $paginaActual = min(
        $paginaActual,
        $totalPaginas
    );

    $offset = ($paginaActual - 1) * $porPagina;

    // CONSULTAR ACTIVIDADES

    $sql = "
        SELECT
            id_actividad,
            nombre,
            descripcion,
            horario,
            responsable,
            fecha_evento,
            imagen,
            imagen_credito
        FROM tblweb_actividades
        WHERE tipo = 'Actividad'
          AND visible = 1
          AND (
              nombre LIKE ?
              OR descripcion LIKE ?
          )
        ORDER BY
            orden ASC,
            id_actividad DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        'ssii',
        $patron,
        $patron,
        $porPagina,
        $offset
    );

    mysqli_stmt_execute($stmt);

    $actividades = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt),
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    error_log(
        'Error al consultar actividades: ' .
        $e->getMessage()
    );

    $errorCarga = true;
}

// ENLACES DE PAGINACIÓN

function enlacePaginaActividad(int $numero, string $buscar): string
{
    return 'actividades.php?' . http_build_query([
        'buscar' => $buscar,
        'pagina' => $numero
    ]);
}

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>

<main id="principal" class="flex-grow-1 bg-body-tertiary">

    <!-- ENCABEZADO -->

    <section class="bg-success-subtle py-5">

        <div class="container">

            <nav aria-label="Ruta de navegación">

                <ol class="breadcrumb mb-4">

                    <li class="breadcrumb-item">
                        <a href="index.php" class="text-success">
                            Inicio
                        </a>
                    </li>

                    <li class="breadcrumb-item active"
                        aria-current="page">
                        Actividades escolares
                    </li>

                </ol>

            </nav>

            <span class="badge bg-success mb-3">
                Vida estudiantil
            </span>

            <h1 class="display-5 fw-bold mb-3">
                Actividades escolares
            </h1>

            <p class="lead text-secondary mb-0">
                Conoce los eventos y actividades que
                se realizan en el CBTa No. 5.
            </p>

        </div>

    </section>

    <!-- NAVEGACIÓN INDEPENDIENTE -->

    <section class="bg-white border-bottom">

        <div class="container">

            <nav class="nav nav-pills gap-3 py-3"
                 aria-label="Secciones de vida estudiantil">

                <a href="clubes.php"
                   class="nav-link text-success">
                    Clubes
                </a>

                <a href="actividades.php"
                   class="nav-link bg-success text-white active"
                   aria-current="page">
                    Actividades
                </a>

            </nav>

        </div>

    </section>

    <!-- CONTENIDO -->

    <section class="container py-5">

        <div class="d-flex flex-wrap
                    justify-content-between
                    align-items-center gap-3 mb-4">

            <div>

                <h2 class="h3 fw-bold mb-2">
                    Nuestras actividades
                </h2>

                <p class="text-secondary mb-0">
                    Descubre los eventos y experiencias
                    que organiza nuestro plantel.
                </p>

            </div>

            <span class="badge text-bg-success">
                <?= $total ?> actividades
            </span>

        </div>

        <!-- BUSCADOR -->

        <form method="get"
              action="actividades.php"
              class="card border-0 shadow-sm p-4 mb-4">

            <div class="row g-3 align-items-end">

                <div class="col-md-9">

                    <label for="buscar"
                           class="form-label fw-semibold">
                        Buscar actividad
                    </label>

                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        class="form-control"
                        placeholder="Escribe el nombre de una actividad..."
                        value="<?= escaparActividad($buscar) ?>"
                    >

                </div>

                <div class="col-md-3">

                    <button type="submit"
                            class="btn btn-success w-100">
                        Buscar
                    </button>

                </div>

            </div>

        </form>

        <!-- ACTIVIDADES -->

        <?php if ($errorCarga): ?>

            <div class="alert alert-warning">
                No fue posible cargar las actividades
                en este momento.
            </div>

        <?php elseif (empty($actividades)): ?>

            <div class="card border-0 shadow-sm">

                <div class="card-body text-center py-5">

                    <h3 class="h5">
                        No se encontraron actividades
                    </h3>

                    <p class="text-secondary mb-3">
                        Prueba con otra búsqueda.
                    </p>

                    <a href="actividades.php"
                       class="btn btn-outline-success">
                        Ver todas
                    </a>

                </div>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($actividades as $actividad): ?>

                    <?php
                    $imagen = trim(
                        (string)($actividad['imagen'] ?? '')
                    );

                    $imagenValida =
                        strpos($imagen, '..') === false &&
                        preg_match(
                            '~^(?:uploads|assets/img)/[a-zA-Z0-9/_\.-]+\.(?:jpg|jpeg|png|webp)$~i',
                            $imagen
                        );
                    ?>

                    <div class="col-md-6 col-lg-4">

                        <article class="card border-0 shadow-sm h-100">

                            <?php if ($imagenValida): ?>

                                <img
                                    src="<?= escaparActividad($imagen) ?>"
                                    alt="<?= escaparActividad($actividad['nombre']) ?>"
                                    class="card-img-top"
                                    style="height:210px;object-fit:cover"
                                    loading="lazy"
                                >

                                <?php if (!empty($actividad['imagen_credito'])): ?>

                                    <small class="text-secondary px-3 pt-2">

                                        Foto:
                                        <?= escaparActividad(
                                            $actividad['imagen_credito']
                                        ) ?>

                                    </small>

                                <?php endif; ?>

                            <?php endif; ?>

                            <div class="card-body p-4 d-flex flex-column">

                                <span class="badge
                                             bg-success-subtle
                                             text-success
                                             align-self-start mb-3">
                                    Actividad escolar
                                </span>

                                <h3 class="h5 fw-bold mb-3">

                                    <?= escaparActividad(
                                        $actividad['nombre']
                                    ) ?>

                                </h3>

                                <?php if (!empty($actividad['descripcion'])): ?>

                                    <p class="text-secondary">

                                        <?= escaparActividad(
                                            $actividad['descripcion']
                                        ) ?>

                                    </p>

                                <?php endif; ?>

                                <div class="border-top pt-3 mt-auto">

                                    <?php if (!empty($actividad['fecha_evento'])): ?>

                                        <p class="small mb-2">

                                            <strong>Fecha:</strong>

                                            <?= date(
                                                'd/m/Y',
                                                strtotime(
                                                    $actividad['fecha_evento']
                                                )
                                            ) ?>

                                        </p>

                                    <?php endif; ?>

                                    <p class="small mb-2">

                                        <strong>Horario:</strong>

                                        <?= escaparActividad(
                                            $actividad['horario']
                                            ?: 'Por confirmar'
                                        ) ?>

                                    </p>

                                    <?php if (!empty($actividad['responsable'])): ?>

                                        <p class="small mb-3">

                                            <strong>Responsable:</strong>

                                            <?= escaparActividad(
                                                $actividad['responsable']
                                            ) ?>

                                        </p>

                                    <?php endif; ?>

                                    <a
                                        href="detalle-actividad.php?id=<?= (int)$actividad['id_actividad'] ?>"
                                        class="btn btn-outline-success mt-2"
                                    >
                                        Ver detalle
                                    </a>

                                </div>

                            </div>

                        </article>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- PAGINACIÓN DE ACTIVIDADES -->

            <?php if ($totalPaginas > 1): ?>

                <nav class="mt-5"
                     aria-label="Paginación de actividades">

                    <ul class="pagination justify-content-center gap-2">

                        <li class="page-item
                            <?= $paginaActual === 1 ? 'disabled' : '' ?>">

                            <a
                                class="page-link"
                                href="<?= escaparActividad(
                                    enlacePaginaActividad(
                                        max(1, $paginaActual - 1),
                                        $buscar
                                    )
                                ) ?>"
                            >
                                Anterior
                            </a>

                        </li>

                        <li class="page-item disabled">

                            <span class="page-link">
                                Página
                                <?= $paginaActual ?>
                                de
                                <?= $totalPaginas ?>
                            </span>

                        </li>

                        <li class="page-item
                            <?= $paginaActual >= $totalPaginas ? 'disabled' : '' ?>">

                            <a
                                class="page-link"
                                href="<?= escaparActividad(
                                    enlacePaginaActividad(
                                        min(
                                            $totalPaginas,
                                            $paginaActual + 1
                                        ),
                                        $buscar
                                    )
                                ) ?>"
                            >
                                Siguiente
                            </a>

                        </li>

                    </ul>

                </nav>

            <?php endif; ?>

        <?php endif; ?>

    </section>

</main>

<?php
require __DIR__ . '/includes/footer.php';
?>
