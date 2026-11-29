
<?php
require_once __DIR__ . '/../config/conexion.php';

// CONFIGURACIÓN GENERAL

$base = '../';
$pagina = 'oferta';

function ofertaPublicaHtml($valor): string
{
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// COMPROBAR ARCHIVOS PÚBLICOS

function archivoOferta($ruta, array $extensiones): ?string
{
    $ruta = str_replace('\\', '/', trim((string)$ruta));

    if (
        $ruta === '' ||
        strpos($ruta, '..') !== false ||
        !preg_match(
            '#^(?:uploads|assets/img)/[a-zA-Z0-9/_\.-]+$#',
            $ruta
        )
    ) {
        return null;
    }

    $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));

    if (!in_array($extension, $extensiones, true)) {
        return null;
    }

    if (!is_file(__DIR__ . '/../' . $ruta)) {
        return null;
    }

    return '../' . $ruta;
}

// DETERMINAR QUÉ PANTALLA MOSTRAR

$verDetalle = isset($_GET['id']);
$carrera = null;
$carreras = [];
$error = false;

$buscar = mb_substr(
    trim((string)($_GET['buscar'] ?? '')),
    0,
    100
);

$paginaActual = max(
    1,
    (int)filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT)
);

$porPagina = 12;
$total = 0;
$totalPaginas = 1;

try {

    if ($verDetalle) {

        // PANTALLA DE DETALLE

        $id = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id) {

            $stmt = mysqli_prepare(
                $conexion,
                "SELECT *
                 FROM tblweb_carreras
                 WHERE id_carrera = ?
                   AND activa = 1
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);

            $carrera = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            ) ?: null;

            mysqli_stmt_close($stmt);
        }

        if (!$carrera) {
            http_response_code(404);
        }

    } else {

        // PANTALLA DE CATÁLOGO

        $patron = '%' . $buscar . '%';

        $stmt = mysqli_prepare(
            $conexion,
            "SELECT COUNT(*) AS total
             FROM tblweb_carreras
             WHERE activa = 1
               AND (
                   nombre LIKE ?
                   OR descripcion LIKE ?
               )"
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

        $totalPaginas = max(
            1,
            (int)ceil($total / $porPagina)
        );

        $paginaActual = min(
            $paginaActual,
            $totalPaginas
        );

        $offset = ($paginaActual - 1) * $porPagina;

        $stmt = mysqli_prepare(
            $conexion,
            "SELECT
                id_carrera,
                nombre,
                descripcion,
                imagen,
                imagen_credito
             FROM tblweb_carreras
             WHERE activa = 1
               AND (
                   nombre LIKE ?
                   OR descripcion LIKE ?
               )
             ORDER BY orden ASC, nombre ASC
             LIMIT ? OFFSET ?"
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
    }

} catch (Throwable $e) {

    error_log(
        'Error en oferta educativa pública: ' .
        $e->getMessage()
    );

    $error = true;
}

// TÍTULO DE LA PÁGINA

$title = ($verDetalle && $carrera)
    ? $carrera['nombre'] . ' | CBTa No. 5'
    : 'Oferta educativa | CBTa No. 5';

$description = 'Conoce las carreras técnicas del CBTa No. 5.';

require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/header.php';
?>

<main id="principal" class="flex-grow-1 bg-body-tertiary">

    <!-- ENCABEZADO -->

    <section class="bg-success-subtle py-5">

        <div class="container">

            <nav aria-label="Ruta de navegación">

                <ol class="breadcrumb mb-4">

                    <li class="breadcrumb-item">
                        <a href="../index.php" class="text-success">
                            Inicio
                        </a>
                    </li>

                    <?php if ($verDetalle): ?>

                        <li class="breadcrumb-item">

                            <a href="oferta.php" class="text-success">
                                Oferta educativa
                            </a>

                        </li>

                        <li class="breadcrumb-item active"
                            aria-current="page">
                            Detalle de carrera
                        </li>

                    <?php else: ?>

                        <li class="breadcrumb-item active"
                            aria-current="page">
                            Oferta educativa
                        </li>

                    <?php endif; ?>

                </ol>

            </nav>

            <span class="badge bg-success mb-3">
                Formación académica
            </span>

            <h1 class="display-5 fw-bold mb-3">

                <?php if ($verDetalle && $carrera): ?>

                    <?= ofertaPublicaHtml($carrera['nombre']) ?>

                <?php else: ?>

                    Oferta educativa

                <?php endif; ?>

            </h1>

            <p class="lead text-secondary mb-0">

                <?= $verDetalle
                    ? 'Información académica de la carrera técnica.'
                    : 'Descubre las carreras técnicas que ofrece el CBTa No. 5.' ?>

            </p>

        </div>

    </section>

    <div class="container py-5">

        <?php if ($error): ?>

            <div class="alert alert-warning">
                No fue posible cargar la oferta educativa.
            </div>

        <?php elseif ($verDetalle): ?>

            <!-- ================================= -->
            <!-- PANTALLA DE DETALLE DE UNA CARRERA -->
            <!-- ================================= -->

            <?php if (!$carrera): ?>

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-5 text-center">

                        <h2 class="h4">
                            Carrera no disponible
                        </h2>

                        <p class="text-secondary">
                            La carrera solicitada no está disponible.
                        </p>

                        <a href="oferta.php"
                           class="btn btn-success">
                            Ver oferta educativa
                        </a>

                    </div>

                </div>

            <?php else: ?>

                <?php
                $imagen = archivoOferta(
                    $carrera['imagen'] ?? '',
                    ['jpg', 'jpeg', 'png', 'webp']
                );

                $documento = archivoOferta(
                    $carrera['documento'] ?? '',
                    ['pdf']
                );
                ?>

                <div class="row g-4">

                    <div class="col-lg-8">

                        <article class="card border-0 shadow-sm">

                            <?php if ($imagen): ?>

                                <img
                                    src="<?= ofertaPublicaHtml($imagen) ?>"
                                    class="card-img-top"
                                    style="height:350px;object-fit:cover"
                                    alt="<?= ofertaPublicaHtml($carrera['nombre']) ?>"
                                >

                                <?php if (!empty($carrera['imagen_credito'])): ?>

                                    <div class="px-4 pt-2 small text-secondary">
                                        Fotografía:
                                        <?= ofertaPublicaHtml(
                                            $carrera['imagen_credito']
                                        ) ?>
                                    </div>

                                <?php endif; ?>

                            <?php endif; ?>

                            <div class="card-body p-4 p-lg-5">

                                <h2 class="h4 fw-bold mb-3">
                                    Acerca de la carrera
                                </h2>

                                <p class="text-secondary">

                                    <?= ofertaPublicaHtml(
                                        $carrera['descripcion']
                                        ?: 'Consulta la información académica de esta carrera.'
                                    ) ?>

                                </p>

                                <hr class="my-4">

                                <?php
                                $apartados = [
                                    'perfil_ingreso' => 'Perfil de ingreso',
                                    'perfil_egreso' => 'Perfil de egreso',
                                    'campo_trabajo' => 'Campo de trabajo',
                                    'plan_semestre' => 'Plan de estudios'
                                ];
                                ?>

                                <?php foreach ($apartados as $campo => $tituloApartado): ?>

                                    <?php if (!empty($carrera[$campo])): ?>

                                        <section class="mb-4">

                                            <h3 class="h5 fw-bold text-success mb-3">
                                                <?= ofertaPublicaHtml($tituloApartado) ?>
                                            </h3>

                                            <div class="text-secondary">

                                                <?= nl2br(
                                                    ofertaPublicaHtml(
                                                        $carrera[$campo]
                                                    )
                                                ) ?>

                                            </div>

                                        </section>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </div>

                        </article>

                    </div>

                    <!-- INFORMACIÓN LATERAL -->

                    <div class="col-lg-4">

                        <aside class="card border-0 shadow-sm">

                            <div class="card-body p-4">

                                <h2 class="h5 fw-bold mb-3">
                                    Información de la carrera
                                </h2>

                                <p class="text-secondary">
                                    CBTa No. 5
                                    <br>
                                    Huejutla de Reyes, Hidalgo.
                                </p>

                                <?php if ($documento): ?>

                                    <a
                                        href="<?= ofertaPublicaHtml($documento) ?>"
                                        class="btn btn-success w-100 mb-3"
                                        download
                                    >
                                        Descargar plan de estudios
                                    </a>

                                <?php endif; ?>

                                <a
                                    href="oferta.php"
                                    class="btn btn-outline-success w-100"
                                >
                                    Ver todas las carreras
                                </a>

                            </div>

                        </aside>

                    </div>

                </div>

            <?php endif; ?>

        <?php else: ?>

            <!-- ======================= -->
            <!-- PANTALLA DE LAS CARRERAS -->
            <!-- ======================= -->

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-3 mb-4">

                <div>

                    <h2 class="h3 fw-bold mb-2">
                        Nuestras carreras técnicas
                    </h2>

                    <p class="text-secondary mb-0">
                        Explora las opciones de formación académica.
                    </p>

                </div>

                <span class="badge text-bg-success">
                    <?= $total ?> carreras
                </span>

            </div>

            <!-- BUSCADOR -->

            <form
                action="oferta.php"
                method="get"
                class="card border-0 shadow-sm p-4 mb-4"
            >

                <div class="row g-3 align-items-end">

                    <div class="col-md-9">

                        <label for="buscar"
                               class="form-label fw-semibold">
                            Buscar carrera
                        </label>

                        <input
                            type="search"
                            name="buscar"
                            id="buscar"
                            class="form-control"
                            maxlength="100"
                            placeholder="Escribe el nombre de una carrera..."
                            value="<?= ofertaPublicaHtml($buscar) ?>"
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

            <!-- TARJETAS DE CARRERAS -->

            <?php if (!$carreras): ?>

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-5 text-center">

                        <h3 class="h5">
                            No se encontraron carreras
                        </h3>

                        <a
                            href="oferta.php"
                            class="btn btn-outline-success mt-3"
                        >
                            Ver todas
                        </a>

                    </div>

                </div>

            <?php else: ?>

                <div class="row g-4">

                    <?php foreach ($carreras as $item): ?>

                        <?php
                        $imagen = archivoOferta(
                            $item['imagen'] ?? '',
                            ['jpg', 'jpeg', 'png', 'webp']
                        );
                        ?>

                        <div class="col-md-6 col-lg-4">

                            <article class="card border-0 shadow-sm h-100">

                                <?php if ($imagen): ?>

                                    <img
                                        src="<?= ofertaPublicaHtml($imagen) ?>"
                                        class="card-img-top"
                                        style="height:210px;object-fit:cover"
                                        loading="lazy"
                                        alt="<?= ofertaPublicaHtml($item['nombre']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="bg-success-subtle d-flex
                                                align-items-center justify-content-center"
                                         style="height:180px">

                                        <img
                                            src="../assets/img/logos/logo-cbta5.png"
                                            height="100"
                                            alt="Escudo del CBTa No. 5"
                                        >

                                    </div>

                                <?php endif; ?>

                                <div class="card-body p-4 d-flex flex-column">

                                    <span class="badge bg-success-subtle
                                                 text-success
                                                 align-self-start mb-3">
                                        Carrera técnica
                                    </span>

                                    <h3 class="h5 fw-bold mb-3">

                                        <?= ofertaPublicaHtml($item['nombre']) ?>

                                    </h3>

                                    <?php if (!empty($item['descripcion'])): ?>

                                        <p class="text-secondary">

                                            <?= ofertaPublicaHtml(
                                                $item['descripcion']
                                            ) ?>

                                        </p>

                                    <?php endif; ?>

                                    <a
                                        href="oferta.php?id=<?= (int)$item['id_carrera'] ?>"
                                        class="btn btn-outline-success mt-auto"
                                    >
                                        Ver detalle
                                    </a>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

                <!-- PAGINACIÓN -->

                <?php if ($totalPaginas > 1): ?>

                    <nav class="mt-5"
                         aria-label="Paginación de carreras">

                        <ul class="pagination justify-content-center gap-2">

                            <li class="page-item <?= $paginaActual <= 1 ? 'disabled' : '' ?>">

                                <a
                                    class="page-link"
                                    href="<?= ofertaPublicaHtml(
                                        'oferta.php?' . http_build_query([
                                            'buscar' => $buscar,
                                            'pagina' => max(1, $paginaActual - 1)
                                        ])
                                    ) ?>"
                                >
                                    Anterior
                                </a>

                            </li>

                            <li class="page-item disabled">

                                <span class="page-link">
                                    Página <?= $paginaActual ?>
                                    de <?= $totalPaginas ?>
                                </span>

                            </li>

                            <li class="page-item <?= $paginaActual >= $totalPaginas ? 'disabled' : '' ?>">

                                <a
                                    class="page-link"
                                    href="<?= ofertaPublicaHtml(
                                        'oferta.php?' . http_build_query([
                                            'buscar' => $buscar,
                                            'pagina' => min($totalPaginas, $paginaActual + 1)
                                        ])
                                    ) ?>"
                                >
                                    Siguiente
                                </a>

                            </li>

                        </ul>

                    </nav>

                <?php endif; ?>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</main>

<?php
require __DIR__ . '/../includes/footer.php';
?>
