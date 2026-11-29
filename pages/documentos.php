
<?php
require_once __DIR__ . '/../config/conexion.php';

$soloMateriales = $soloMateriales ?? false;

function docEscapar($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// DESCARGA: SOLO DOCUMENTOS PUBLICADOS Y NO EXCLUSIVOS

if (isset($_GET['descargar'])) {

    $id = filter_input(INPUT_GET, 'descargar', FILTER_VALIDATE_INT);

    if (!$id || $id < 1) {
        http_response_code(404);
        exit('Documento no disponible.');
    }

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT archivo FROM tblweb_documentos
         WHERE id_documento = ?
           AND visible = 1
           AND solo_alumnos = 0
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    $registro = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    $ruta = str_replace(
        '\\',
        '/',
        trim((string)($registro['archivo'] ?? ''))
    );

    // Carpetas permitidas para documentos públicos
    $carpetasPermitidas = [
        'uploads/documentos/',
        'storage/documentos/',
        'uploads/materiales/'
    ];

    $rutaPermitida = false;

    foreach ($carpetasPermitidas as $prefijo) {
        if (str_starts_with($ruta, $prefijo)) {
            $rutaPermitida = true;
            break;
        }
    }

    $raiz = realpath(__DIR__ . '/..');

    $archivo = (
        $raiz &&
        $rutaPermitida &&
        strpos($ruta, '..') === false &&
        preg_match('/\.pdf$/i', $ruta)
    )
        ? realpath($raiz . DIRECTORY_SEPARATOR . $ruta)
        : false;

    $dentroDeCarpeta = false;

    if ($archivo) {

        foreach ($carpetasPermitidas as $carpeta) {

            $directorio = realpath(
                $raiz . DIRECTORY_SEPARATOR .
                rtrim($carpeta, '/')
            );

            if (
                $directorio &&
                str_starts_with(
                    strtolower(str_replace('\\', '/', $archivo)),
                    strtolower(
                        rtrim(
                            str_replace('\\', '/', $directorio),
                            '/'
                        ) . '/'
                    )
                )
            ) {
                $dentroDeCarpeta = true;
                break;
            }
        }
    }

    if (!$dentroDeCarpeta || !is_file($archivo)) {
        http_response_code(404);
        exit('El archivo PDF todavía no está disponible.');
    }

    header('Content-Type: application/pdf');

    header(
        'Content-Disposition: attachment; filename="documento-' .
        $id . '.pdf"'
    );

    header('Content-Length: ' . filesize($archivo));
    header('X-Content-Type-Options: nosniff');

    readfile($archivo);
    exit;
}

// CATEGORÍAS, BUSCADOR Y PAGINACIÓN

$categorias = [
    'Convocatoria',
    'Calendario',
    'Reglamento',
    'Formato',
    'Material educativo'
];

$categoria = $soloMateriales
    ? 'Material educativo'
    : trim((string)($_GET['categoria'] ?? ''));

if (!in_array($categoria, $categorias, true)) {
    $categoria = '';
}

$buscar = mb_substr(
    trim((string)($_GET['buscar'] ?? '')),
    0,
    120
);

$paginaActual = max(
    1,
    (int)filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT)
);

$porPagina = 8;
$total = 0;
$totalPaginas = 1;
$documentos = [];
$error = false;

$patron = '%' . $buscar . '%';

try {

    $consulta = "
        FROM tblweb_documentos
        WHERE visible = 1
          AND solo_alumnos = 0
          AND (? = '' OR categoria = ?)
          AND (
              titulo LIKE ?
              OR descripcion LIKE ?
          )
    ";

    // CONTAR DOCUMENTOS

    $stmt = mysqli_prepare(
        $conexion,
        'SELECT COUNT(*) AS total ' . $consulta
    );

    mysqli_stmt_bind_param(
        $stmt,
        'ssss',
        $categoria,
        $categoria,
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

    $desplazamiento = ($paginaActual - 1) * $porPagina;

    // CONSULTAR DOCUMENTOS PUBLICADOS

    $sql = "
        SELECT
            id_documento,
            titulo,
            categoria,
            descripcion,
            archivo,
            tipo_archivo,
            peso_kb,
            fecha
    " . $consulta . "
        ORDER BY fecha DESC, id_documento DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        'ssssii',
        $categoria,
        $categoria,
        $patron,
        $patron,
        $porPagina,
        $desplazamiento
    );

    mysqli_stmt_execute($stmt);

    $documentos = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt),
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    error_log(
        'Documentos públicos: ' . $e->getMessage()
    );

    $error = true;
}

// CONFIGURACIÓN DEL SITIO

$base = '../';
$pagina = 'documentos';

$title = $soloMateriales
    ? 'Materiales educativos | CBTa No. 5'
    : 'Documentos | CBTa No. 5';

$description = $soloMateriales
    ? 'Materiales educativos del CBTa No. 5.'
    : 'Consulta documentos públicos del CBTa No. 5.';

$rutaPagina = $soloMateriales
    ? 'materiales.php'
    : 'documentos.php';

function enlaceDocumentos(
    string $ruta,
    int $pagina,
    string $buscar,
    string $categoria
): string {

    return $ruta . '?' . http_build_query([
        'pagina' => $pagina,
        'buscar' => $buscar,
        'categoria' => $categoria
    ]);
}

require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/header.php';
?>

<main id="principal" class="flex-grow-1 bg-body-tertiary">

    <!-- ENCABEZADO -->

    <section class="bg-success-subtle py-5">

        <div class="container">

            <nav aria-label="Ruta de navegación">

                <ol class="breadcrumb">

                    <li class="breadcrumb-item">

                        <a class="text-success" href="../index.php">
                            Inicio
                        </a>

                    </li>

                    <li class="breadcrumb-item active"
                        aria-current="page">

                        <?= $soloMateriales
                            ? 'Materiales educativos'
                            : 'Documentos' ?>

                    </li>

                </ol>

            </nav>

            <span class="badge bg-success mb-3">
                Información escolar
            </span>

            <h1 class="display-5 fw-bold">

                <?= $soloMateriales
                    ? 'Materiales educativos'
                    : 'Documentos y descargas' ?>

            </h1>

            <p class="lead text-secondary mb-0">

                <?= $soloMateriales
                    ? 'Consulta los materiales educativos publicados por el plantel.'
                    : 'Consulta y descarga documentos oficiales del CBTa No. 5.' ?>

            </p>

        </div>

    </section>

    <!-- CONTENIDO PRINCIPAL -->

    <div class="container py-5">

        <!-- SECCIONES -->

        <nav class="nav nav-pills gap-2 mb-4"
             aria-label="Secciones de documentos">

            <a
                class="nav-link <?= !$soloMateriales
                    ? 'active bg-success'
                    : 'text-success' ?>"
                href="documentos.php"
            >
                Documentos
            </a>

            <a
                class="nav-link <?= $soloMateriales
                    ? 'active bg-success'
                    : 'text-success' ?>"
                href="materiales.php"
            >
                Materiales educativos
            </a>

        </nav>

        <!-- FILTROS -->

        <form
            action="<?= docEscapar($rutaPagina) ?>"
            method="get"
            class="card border-0 shadow-sm p-4 mb-4"
        >

            <div class="row g-3 align-items-end">

                <div class="col-md-<?= $soloMateriales ? '9' : '5' ?>">

                    <label for="buscar" class="form-label fw-semibold">
                        Buscar documento
                    </label>

                    <input
                        type="search"
                        class="form-control"
                        name="buscar"
                        id="buscar"
                        maxlength="120"
                        placeholder="Escribe un título..."
                        value="<?= docEscapar($buscar) ?>"
                    >

                </div>

                <?php if (!$soloMateriales): ?>

                    <div class="col-md-4">

                        <label for="categoria"
                               class="form-label fw-semibold">
                            Tipo
                        </label>

                        <select
                            name="categoria"
                            id="categoria"
                            class="form-select"
                        >

                            <option value="">
                                Todos los tipos
                            </option>

                            <?php foreach ($categorias as $opcion): ?>

                                <option
                                    value="<?= docEscapar($opcion) ?>"
                                    <?= $categoria === $opcion
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= docEscapar($opcion) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php endif; ?>

                <div class="col-md-3">

                    <button
                        type="submit"
                        class="btn btn-success w-100"
                    >
                        Buscar
                    </button>

                </div>

            </div>

        </form>

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-2 mb-3">

            <h2 class="h4 fw-bold mb-0">

                <?= $soloMateriales
                    ? 'Materiales disponibles'
                    : 'Documentos disponibles' ?>

            </h2>

            <span class="badge text-bg-success">
                <?= $total ?> publicados
            </span>

        </div>

        <!-- RESULTADOS -->

        <?php if ($error): ?>

            <div class="alert alert-warning">
                No fue posible cargar los documentos
                en este momento.
            </div>

        <?php elseif (!$documentos): ?>

            <div class="card border-0 shadow-sm">

                <div class="card-body text-center py-5">

                    <h3 class="h5">
                        No se encontraron documentos disponibles
                    </h3>

                    <p class="text-secondary mb-0">
                        Consulta más adelante o prueba con otra búsqueda.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <div class="row g-3">

                <?php foreach ($documentos as $doc): ?>

                    <?php
                    $fecha = !empty($doc['fecha'])
                        ? strtotime($doc['fecha'])
                        : false;

                    $kb = (int)($doc['peso_kb'] ?? 0);

                    $tamano = $kb > 0
                        ? (
                            $kb >= 1024
                            ? number_format($kb / 1024, 1) . ' MB'
                            : $kb . ' KB'
                        )
                        : 'No disponible';
                    ?>

                    <div class="col-12 col-lg-6">

                        <article class="card border-0 shadow-sm h-100">

                            <div class="card-body p-4 d-flex flex-column">

                                <span class="badge bg-success-subtle
                                             text-success
                                             align-self-start mb-3">

                                    <?= docEscapar($doc['categoria']) ?>

                                </span>

                                <h3 class="h5 fw-bold">

                                    <?= docEscapar($doc['titulo']) ?>

                                </h3>

                                <?php if (!empty($doc['descripcion'])): ?>

                                    <p class="text-secondary">

                                        <?= docEscapar($doc['descripcion']) ?>

                                    </p>

                                <?php endif; ?>

                                <div class="small text-secondary mt-auto pt-2">

                                    <span class="me-3">

                                        <strong>Fecha:</strong>

                                        <?= $fecha
                                            ? date('d/m/Y', $fecha)
                                            : 'No indicada' ?>

                                    </span>

                                    <span>

                                        <strong>Tamaño:</strong>

                                        <?= docEscapar($tamano) ?>

                                    </span>

                                </div>

                                <?php if (!empty($doc['archivo'])): ?>

                                    <a
                                        class="btn btn-outline-success
                                               mt-3 align-self-start"
                                        href="<?= docEscapar($rutaPagina) ?>?descargar=<?= (int)$doc['id_documento'] ?>"
                                    >
                                        Descargar PDF
                                    </a>

                                <?php endif; ?>

                            </div>

                        </article>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- PAGINACIÓN -->

            <?php if ($totalPaginas > 1): ?>

                <nav class="mt-4"
                     aria-label="Páginas de documentos">

                    <ul class="pagination justify-content-center gap-2">

                        <li class="page-item
                            <?= $paginaActual <= 1 ? 'disabled' : '' ?>">

                            <a
                                class="page-link"
                                href="<?= docEscapar(
                                    enlaceDocumentos(
                                        $rutaPagina,
                                        max(1, $paginaActual - 1),
                                        $buscar,
                                        $categoria
                                    )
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

                        <li class="page-item
                            <?= $paginaActual >= $totalPaginas
                                ? 'disabled'
                                : '' ?>">

                            <a
                                class="page-link"
                                href="<?= docEscapar(
                                    enlaceDocumentos(
                                        $rutaPagina,
                                        min(
                                            $totalPaginas,
                                            $paginaActual + 1
                                        ),
                                        $buscar,
                                        $categoria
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

    </div>

</main>

<?php
require __DIR__ . '/../includes/footer.php';
?>
