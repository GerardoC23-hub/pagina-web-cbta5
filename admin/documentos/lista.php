
<?php
require_once __DIR__ . '/../../comun/paginacion.php';
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login();

require_once __DIR__ . '/../../config/conexion.php';

function docEscapar($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// DESCARGAR ARCHIVO DESDE EL PANEL

if (isset($_GET['descargar'])) {

    $idDescarga = filter_input(
        INPUT_GET,
        'descargar',
        FILTER_VALIDATE_INT
    );

    if (!$idDescarga || $idDescarga < 1) {
        http_response_code(400);
        exit('Documento no válido.');
    }

    $stmt = mysqli_prepare(
        $conexion,
        "SELECT titulo, archivo
         FROM tblweb_documentos
         WHERE id_documento = ?"
    );

    mysqli_stmt_bind_param($stmt, 'i', $idDescarga);
    mysqli_stmt_execute($stmt);

    $documento = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$documento || empty($documento['archivo'])) {
        http_response_code(404);
        exit('Archivo no disponible.');
    }

    $raiz = realpath(__DIR__ . '/../..');
    $ruta = realpath(
        $raiz . '/' . ltrim($documento['archivo'], '/\\')
    );

    $permitido = false;

    foreach (['uploads', 'storage'] as $carpeta) {

        $basePermitida = realpath(
            $raiz . '/' . $carpeta
        );

        if (
            $ruta &&
            $basePermitida &&
            strncmp(
                $ruta,
                $basePermitida . DIRECTORY_SEPARATOR,
                strlen($basePermitida . DIRECTORY_SEPARATOR)
            ) === 0
        ) {
            $permitido = true;
            break;
        }
    }

    if (
        !$permitido ||
        !is_file($ruta) ||
        !is_readable($ruta)
    ) {
        http_response_code(404);
        exit('No se encontró el archivo.');
    }

    $nombreDescarga = basename($ruta);
    $nombreDescarga = str_replace(
        ['"', "\r", "\n"],
        '',
        $nombreDescarga
    );

    header('Content-Type: application/octet-stream');
    header(
        'Content-Disposition: attachment; filename="' .
        $nombreDescarga . '"'
    );
    header('Content-Length: ' . filesize($ruta));
    header('X-Content-Type-Options: nosniff');

    readfile($ruta);
    exit;
}

// PESTAÑAS

$grupos = [
    'oficiales' => 'Oficiales',
    'materiales' => 'Materiales educativos',
    'alumnos' => 'Exclusivos de alumnos'
];

$grupo = $_GET['grupo'] ?? 'oficiales';

if (!array_key_exists($grupo, $grupos)) {
    $grupo = 'oficiales';
}

$buscar = trim((string) ($_GET['buscar'] ?? ''));
$estado = (string) ($_GET['estado'] ?? 'todos');

if (!in_array($estado, ['todos', '1', '0'], true)) {
    $estado = 'todos';
}

$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = 6;

// CLASIFICACIÓN DE DOCUMENTOS

switch ($grupo) {

    case 'materiales':
        $condicionGrupo =
            "solo_alumnos = 0
             AND categoria = 'Material educativo'";
        break;

    case 'alumnos':
        $condicionGrupo = "solo_alumnos = 1";
        break;

    default:
        $condicionGrupo =
            "solo_alumnos = 0
             AND categoria <> 'Material educativo'";
}

$busqueda = '%' . $buscar . '%';
$visible = $estado === '1' ? 1 : 0;

$condicion = "
    $condicionGrupo
    AND (? = '' OR titulo LIKE ? OR descripcion LIKE ?)
    AND (? = 'todos' OR visible = ?)
";

// CONTAR REGISTROS

$sqlTotal = "
    SELECT COUNT(*) AS total
    FROM tblweb_documentos
    WHERE $condicion
";

$stmt = mysqli_prepare($conexion, $sqlTotal);

mysqli_stmt_bind_param(
    $stmt,
    'ssssi',
    $buscar,
    $busqueda,
    $busqueda,
    $estado,
    $visible
);

mysqli_stmt_execute($stmt);

$total = (int) mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['total'];

mysqli_stmt_close($stmt);

$totalPaginas = max(
    1,
    (int) ceil($total / $porPagina)
);

$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

// CONSULTAR DOCUMENTOS

$sql = "
    SELECT
        id_documento,
        titulo,
        categoria,
        descripcion,
        archivo,
        tipo_archivo,
        peso_kb,
        fecha,
        solo_alumnos,
        visible
    FROM tblweb_documentos
    WHERE $condicion
    ORDER BY fecha DESC, id_documento DESC
    LIMIT ? OFFSET ?
";

$stmt = mysqli_prepare($conexion, $sql);

mysqli_stmt_bind_param(
    $stmt,
    'ssssiii',
    $buscar,
    $busqueda,
    $busqueda,
    $estado,
    $visible,
    $porPagina,
    $offset
);

mysqli_stmt_execute($stmt);

$documentos = mysqli_fetch_all(
    mysqli_stmt_get_result($stmt),
    MYSQLI_ASSOC
);

mysqli_stmt_close($stmt);

// CONTADORES DE LAS TRES PESTAÑAS

$conteo = mysqli_fetch_assoc(
    mysqli_query(
        $conexion,
        "SELECT
            SUM(
                CASE WHEN solo_alumnos = 0
                 AND categoria <> 'Material educativo'
                THEN 1 ELSE 0 END
            ) AS oficiales,

            SUM(
                CASE WHEN solo_alumnos = 0
                 AND categoria = 'Material educativo'
                THEN 1 ELSE 0 END
            ) AS materiales,

            SUM(
                CASE WHEN solo_alumnos = 1
                THEN 1 ELSE 0 END
            ) AS alumnos
         FROM tblweb_documentos"
    )
);

// CONFIGURACIÓN DEL PANEL

$base = '../../';
$title = 'Documentos y materiales · Panel de administración';
$styles = ['pages/panel.css'];
$scripts = ['panel-forms.js'];
$withSite = false;
$noindex = true;
$panelPage = 'documentos';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

<div class="d-flex flex-wrap justify-content-between
            align-items-center gap-3 mb-4">

    <div>
        <h1 class="h3 fw-bold border-start border-4
                   border-danger ps-3 mb-2">
            Documentos y materiales
        </h1>

        <p class="text-secondary mb-0">
            Administración de documentos del CBTa No. 5.
        </p>
    </div>

    <a href="formulario.php"
       class="btn btn-primary">
        + Nuevo documento
    </a>

</div>

<!-- TRES PESTAÑAS -->

<ul class="nav nav-tabs mb-4">

    <?php foreach ($grupos as $clave => $tituloGrupo): ?>

        <li class="nav-item">

            <a
                class="nav-link <?= $grupo === $clave ? 'active fw-bold' : '' ?>"
                href="?grupo=<?= urlencode($clave) ?>"
            >
                <?= docEscapar($tituloGrupo) ?>

                <span class="badge text-bg-secondary ms-1">
                    <?= (int) ($conteo[$clave] ?? 0) ?>
                </span>
            </a>

        </li>

    <?php endforeach; ?>

</ul>

<!-- FILTROS -->

<section class="card border-0 shadow-sm mb-4">

    <div class="card-body p-4">

        <h2 class="h6 fw-bold mb-3">
            Buscar documentos
        </h2>

        <form method="get" action="lista.php">

            <input
                type="hidden"
                name="grupo"
                value="<?= docEscapar($grupo) ?>"
            >

            <div class="row g-3 align-items-end">

                <div class="col-md-6">

                    <label for="buscar" class="form-label">
                        Título o descripción
                    </label>

                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        class="form-control"
                        placeholder="Buscar documento..."
                        value="<?= docEscapar($buscar) ?>"
                    >

                </div>

                <div class="col-md-3">

                    <label for="estado" class="form-label">
                        Estado
                    </label>

                    <select
                        id="estado"
                        name="estado"
                        class="form-select"
                    >

                        <option value="todos"
                            <?= $estado === 'todos' ? 'selected' : '' ?>>
                            Todos
                        </option>

                        <option value="1"
                            <?= $estado === '1' ? 'selected' : '' ?>>
                            Publicados
                        </option>

                        <option value="0"
                            <?= $estado === '0' ? 'selected' : '' ?>>
                            Ocultos
                        </option>

                    </select>

                </div>

                <div class="col-md-3">

                    <button type="submit"
                            class="btn btn-primary w-100">
                        Buscar
                    </button>

                </div>

            </div>

        </form>

    </div>

</section>

<!-- LISTADO -->

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white p-4
                d-flex flex-wrap justify-content-between
                align-items-center gap-2">

        <h2 class="h5 fw-bold mb-0">
            <?= docEscapar($grupos[$grupo]) ?>
        </h2>

        <span class="badge text-bg-success">
            <?= $total ?> documentos
        </span>

    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">

                <tr>
                    <th class="ps-4">#</th>
                    <th>Título</th>
                    <th>Tipo</th>
                    <th>Fecha</th>
                    <th>Tamaño</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>

            </thead>

            <tbody>

                <?php if (empty($documentos)): ?>

                    <tr>
                        <td
                            colspan="7"
                            class="text-center text-secondary py-5"
                        >
                            No se encontraron documentos.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($documentos as $i => $documento): ?>

                        <tr>

                            <td class="ps-4">
                                <?= $offset + $i + 1 ?>
                            </td>

                            <td>

                                <strong>
                                    <?= docEscapar($documento['titulo']) ?>
                                </strong>

                                <?php if (!empty($documento['descripcion'])): ?>

                                    <small class="d-block text-secondary">
                                        <?= docEscapar($documento['descripcion']) ?>
                                    </small>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= docEscapar($documento['categoria']) ?>
                            </td>

                            <td>

                                <?= !empty($documento['fecha'])
                                    ? date('d/m/Y', strtotime($documento['fecha']))
                                    : 'Sin fecha' ?>

                            </td>

                            <td>

                                <?= $documento['peso_kb'] !== null
                                    ? number_format((int) $documento['peso_kb']) . ' KB'
                                    : 'Sin archivo' ?>

                            </td>

                            <td>

                                <?php if ((int) $documento['visible'] === 1): ?>

                                    <span class="badge text-bg-success">
                                        Publicado
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">
                                        Oculto
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td class="text-nowrap">

                                <div class="d-flex flex-nowrap justify-content-end gap-2">

                                    <a
                                        href="formulario.php?id=<?= (int) $documento['id_documento'] ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Editar
                                    </a>

                                    <?php if (!empty($documento['archivo'])): ?>

                                        <a
                                            href="?descargar=<?= (int) $documento['id_documento'] ?>"
                                            class="btn btn-sm btn-outline-secondary"
                                        >
                                            Descargar
                                        </a>

                                    <?php endif; ?>

                                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#delete-modal" data-record="<?= e(json_encode(['id' => $documento['id_documento'], 'name' => $documento['titulo']], JSON_UNESCAPED_UNICODE)) ?>">Eliminar</button>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- PAGINACIÓN -->

    <div class="card-footer bg-white p-3
                d-flex flex-wrap justify-content-between
                align-items-center gap-3">

        <span class="text-secondary small">
            <?= $total ?> documentos encontrados
        </span>

        <?php showPager($pagina, $totalPaginas, 'pagina'); ?>

    </div>

</section>

<!-- Ventana: confirmar eliminar -->
<div class="modal fade" id="delete-modal" tabindex="-1" aria-labelledby="delete-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="eliminar.php" method="post">
      <input type="hidden" name="id">
      <div class="modal-header">
        <h2 class="modal-title h5 fw-bold" id="delete-modal-title">¿Eliminar documento?</h2>
        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">Vas a eliminar «<strong data-fill="name"></strong>» y su archivo PDF. Esta acción no se puede deshacer.</p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-primary" type="button" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-danger" type="submit">Sí, eliminar</button>
      </div>
    </form>
  </div>
</div>

<?php
require __DIR__ . '/../../comun/panel-fin.php';
?>
