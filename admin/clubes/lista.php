<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login();

require_once __DIR__ . '/../../config/conexion.php';

// Buscar clubes en la base de datos
$buscar = trim($_GET['buscar'] ?? '');
$estado = $_GET['estado'] ?? 'todos';

if (!in_array($estado, ['todos', '1', '0'], true)) {
    $estado = 'todos';
}

$tipo = 'Club';
$busqueda = '%' . $buscar . '%';
$visible = ($estado === '1') ? 1 : 0;

$sql = "SELECT id_actividad, nombre, horario,
               responsable, imagen, imagen_credito, visible
        FROM tblweb_actividades
        WHERE tipo = ?
        AND nombre LIKE ?
        AND (? = 'todos' OR visible = ?)
        ORDER BY orden ASC, id_actividad DESC";

$stmt = mysqli_prepare($conexion, $sql);

mysqli_stmt_bind_param(
    $stmt,
    'sssi',
    $tipo,
    $busqueda,
    $estado,
    $visible
);

mysqli_stmt_execute($stmt);

$clubes = mysqli_fetch_all(
    mysqli_stmt_get_result($stmt),
    MYSQLI_ASSOC
);

mysqli_stmt_close($stmt);

$total = count($clubes);

require_once __DIR__ . '/../../comun/paginacion.php';
[$clubes, $page, $totalPages] = paginateRows($clubes);

$base      = '../../';
$title     = 'Clubes · Panel de administración';
$styles    = ['pages/panel.css'];
$withSite  = false;
$noindex   = true;
$panelPage = 'clubes';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

<div class="d-flex flex-wrap justify-content-between
            align-items-center gap-3 mb-4">

    <div>
        <h1 class="h3 fw-bold border-start border-4
                   border-danger ps-3 mb-2">
            Administración de clubes
        </h1>

        <p class="text-secondary mb-0">
            Gestión de clubes escolares del CBTa No. 5.
        </p>
    </div>

    <a href="formulario.php" class="btn btn-primary">
        + Nuevo club
    </a>
</div>

<!-- BUSCADOR -->

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">

        <h2 class="h6 fw-bold mb-3">
            Buscar clubes
        </h2>

        <form method="GET" action="lista.php">

            <div class="row g-3 align-items-end">

                <div class="col-md-6">
                    <label for="buscar" class="form-label">
                        Nombre del club
                    </label>

                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        class="form-control"
                        placeholder="Buscar por nombre..."
                        value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label for="estado" class="form-label">
                        Estado
                    </label>

                    <select id="estado"
                            name="estado"
                            class="form-select">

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

<!-- TABLA DE CLUBES -->

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white p-4
                d-flex justify-content-between
                align-items-center gap-2">

        <h2 class="h5 fw-bold mb-0">
            Listado de clubes
        </h2>

        <span class="badge text-bg-success">
            <?= $total ?> clubes
        </span>

    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th scope="col" class="ps-4">#</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Horario</th>
                    <th scope="col">Responsable</th>
                    <th scope="col">Fotografía</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($clubes)): ?>

                    <tr>
                        <td colspan="7"
                            class="text-center text-secondary py-5">
                            No se encontraron clubes.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($clubes as $indice => $club): ?>

                        <tr>

                            <td class="ps-4">
                                <?= $indice + 1 ?>
                            </td>

                            <td class="fw-semibold">
                                <?= htmlspecialchars($club['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($club['horario'] ?: 'Sin horario', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($club['responsable'] ?: 'Por asignar', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?php if (!empty($club['imagen'])): ?>
                                    <span class="text-success">
                                        Disponible
                                    </span>
                                    <?php if (!empty($club['imagen_credito'])): ?>
                                        <small class="d-block text-secondary">
                                            <?= htmlspecialchars($club['imagen_credito'], ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-secondary">
                                        Sin fotografía
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ((int)$club['visible'] === 1): ?>

                                    <span class="badge text-bg-success">
                                        Publicado
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">
                                        Oculto
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    href="formulario.php?id=<?= (int)$club['id_actividad'] ?>"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    Editar
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
<?php showPager($page, $totalPages); ?>

    <div class="card-footer bg-white p-3">
        <span class="text-secondary small">
            <?= $total ?> clubes encontrados
        </span>
    </div>

</section>

<?php
require __DIR__ . '/../../comun/panel-fin.php';
?>
