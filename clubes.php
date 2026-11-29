
<?php
require_once __DIR__ . '/config/conexion.php';

$base = '';
$pagina = 'clubes';
$title = 'Clubes escolares | CBTa No. 5';
$description = 'Conoce los clubes escolares del CBTa No. 5 en Huejutla de Reyes.';

function escaparClub($texto): string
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
$clubes = [];
$errorCarga = false;

$patron = '%' . $buscar . '%';

try {

    // CONTAR SOLAMENTE CLUBES PUBLICADOS

    $sqlTotal = "
        SELECT COUNT(*) AS total
        FROM tblweb_actividades
        WHERE tipo = 'Club'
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

    // CONSULTAR LOS CLUBES DE ESTA PÁGINA

    $sql = "
        SELECT
            id_actividad,
            nombre,
            descripcion,
            horario,
            responsable,
            imagen,
            imagen_credito
        FROM tblweb_actividades
        WHERE tipo = 'Club'
          AND visible = 1
          AND (
              nombre LIKE ?
              OR descripcion LIKE ?
          )
        ORDER BY orden ASC, id_actividad DESC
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

    $clubes = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt),
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    error_log(
        'Error al consultar clubes: ' . $e->getMessage()
    );

    $errorCarga = true;
}

// CONSERVAR EL BUSCADOR AL CAMBIAR DE PÁGINA

function enlacePaginaClub(int $numero, string $buscar): string
{
    return 'clubes.php?' . http_build_query([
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
                        <a href="index.php"
                           class="text-success">
                            Inicio
                        </a>
                    </li>

                    <li class="breadcrumb-item active"
                        aria-current="page">
                        Clubes escolares
                    </li>

                </ol>

            </nav>

            <span class="badge bg-success mb-3">
                Vida estudiantil
            </span>

            <h1 class="display-5 fw-bold mb-3">
                Clubes escolares
            </h1>

            <p class="lead text-secondary mb-0">
                Descubre los clubes del CBTa No. 5
                y participa en actividades que
                complementan tu formación.
            </p>

        </div>

    </section>

    <!-- NAVEGACIÓN ENTRE SECCIONES -->

    <section class="bg-white border-bottom">

        <div class="container">

            <nav class="nav nav-pills gap-3 py-3"
                 aria-label="Secciones de vida estudiantil">

                <a href="clubes.php"
                   class="nav-link active"
                   aria-current="page">
                    Clubes
                </a>

                <a href="actividades.php"
                   class="nav-link text-success">
                    Actividades
                </a>

            </nav>

        </div>

    </section>

    <!-- BUSCADOR -->

    <section class="container py-5">

        <div class="d-flex flex-wrap
                    justify-content-between
                    align-items-center gap-3 mb-4">

            <div>

                <h2 class="h3 fw-bold mb-2">
                    Nuestros clubes
                </h2>

                <p class="text-secondary mb-0">
                    Conoce los espacios de participación
                    que ofrece el plantel.
                </p>

            </div>

            <span class="badge text-bg-success">
                <?= $total ?> clubes
            </span>

        </div>

        <form method="get"
              action="clubes.php"
              class="card border-0 shadow-sm p-4 mb-4">

            <div class="row g-3 align-items-end">

                <div class="col-md-9">

                    <label for="buscar"
                           class="form-label fw-semibold">
                        Buscar club
                    </label>

                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        class="form-control"
                        placeholder="Escribe el nombre de un club..."
                        value="<?= escaparClub($buscar) ?>"
                    >

                </div>

                <div class="col-md-3">

                    <button type="submit"
                            class="btn btn-primary w-100">
                        Buscar
                    </button>

                </div>

            </div>

        </form>

        <!-- TARJETAS -->

        <?php if ($errorCarga): ?>

            <div class="alert alert-warning">
                No fue posible cargar los clubes
                en este momento.
            </div>

        <?php elseif (empty($clubes)): ?>

            <div class="card border-0 shadow-sm">

                <div class="card-body text-center py-5">

                    <h3 class="h5">
                        No se encontraron clubes
                    </h3>

                    <p class="text-secondary mb-3">
                        Prueba con otra búsqueda.
                    </p>

                    <a href="clubes.php"
                       class="btn btn-outline-success">
                        Ver todos
                    </a>

                </div>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($clubes as $club): ?>

                    <?php
                    $imagen = trim(
                        (string)($club['imagen'] ?? '')
                    );

                    $imagenValida =
                        strpos($imagen, '..') === false &&
                        preg_match(
                            '~^(?:uploads|assets/img)/[a-zA-Z0-9/_\.-]+\.(?:jpg|jpeg|png|webp)$~i',
                            $imagen
                        );
                    ?>

                    <div class="col-md-6 col-lg-4">

                        <article class="card border-0
                                        shadow-sm h-100">

                            <?php if ($imagenValida): ?>

                                <img
                                    src="<?= escaparClub($imagen) ?>"
                                    alt="<?= escaparClub($club['nombre']) ?>"
                                    class="card-img-top"
                                    style="height:210px;object-fit:cover"
                                    loading="lazy"
                                >

                                <?php if (!empty($club['imagen_credito'])): ?>

                                    <div class="px-3 pt-2">

                                        <small class="text-secondary">
                                            Foto:
                                            <?= escaparClub($club['imagen_credito']) ?>
                                        </small>

                                    </div>

                                <?php endif; ?>

                            <?php endif; ?>

                            <div class="card-body p-4
                                        d-flex flex-column">

                                <span class="badge
                                             bg-success-subtle
                                             text-success
                                             align-self-start mb-3">
                                    Club escolar
                                </span>

                                <h3 class="h5 fw-bold mb-3">

                                    <?= escaparClub($club['nombre']) ?>

                                </h3>

                                <?php if (!empty($club['descripcion'])): ?>

                                    <p class="text-secondary">

                                        <?= escaparClub($club['descripcion']) ?>

                                    </p>

                                <?php endif; ?>

                                <div class="border-top pt-3 mt-auto">

                                    <p class="small mb-2">

                                        <strong>Horario:</strong>

                                        <?= escaparClub(
                                            $club['horario']
                                            ?: 'Por confirmar'
                                        ) ?>

                                    </p>

                                    <?php if (!empty($club['responsable'])): ?>

                                        <p class="small mb-3">

                                            <strong>Responsable:</strong>

                                            <?= escaparClub($club['responsable']) ?>

                                        </p>

                                    <?php endif; ?>

                                    <a
                                        href="detalle-club.php?id=<?= (int)$club['id_actividad'] ?>"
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

            <!-- PAGINACIÓN EXCLUSIVA DE CLUBES -->

            <?php if ($totalPaginas > 1): ?>

                <nav class="mt-5"
                     aria-label="Paginación de clubes">

                    <ul class="pagination
                               justify-content-center
                               align-items-center gap-2">

                        <li class="page-item
                            <?= $paginaActual === 1 ? 'disabled' : '' ?>">

                            <a
                                class="page-link"
                                href="<?= escaparClub(
                                    enlacePaginaClub(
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
                                href="<?= escaparClub(
                                    enlacePaginaClub(
                                        min($totalPaginas, $paginaActual + 1),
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
