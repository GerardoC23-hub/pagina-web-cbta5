
<?php
require __DIR__ . '/../../includes/panel-auth.php';
panel_require_login();

require_once __DIR__ . '/../../config/conexion.php';

$buscar = trim($_GET['buscar'] ?? '');
$estado = $_GET['estado'] ?? 'todos';

if (!in_array($estado, ['todos', '1', '0'], true)) {
    $estado = 'todos';
}

$busqueda = '%' . $buscar . '%';

$sql = "SELECT id_actividad, nombre, descripcion,
               fecha_evento, horario, responsable,
               imagen, imagen_credito, visible
        FROM tblweb_actividades
        WHERE tipo = 'Actividad'
        AND nombre LIKE ?";

if ($estado !== 'todos') {
    $sql .= " AND visible = ?";
}

$sql .= " ORDER BY fecha_evento DESC, id_actividad DESC";

$stmt = mysqli_prepare($conexion, $sql);

if ($estado === 'todos') {
    mysqli_stmt_bind_param($stmt, 's', $busqueda);
} else {
    $visible = (int) $estado;
    mysqli_stmt_bind_param($stmt, 'si', $busqueda, $visible);
}

mysqli_stmt_execute($stmt);
$actividades = mysqli_fetch_all(
    mysqli_stmt_get_result($stmt),
    MYSQLI_ASSOC
);
mysqli_stmt_close($stmt);

$total = count($actividades);

$base      = '../../';
$title     = 'Actividades · Panel de administración';
$styles    = ['pages/panel.css'];
$withSite  = false;
$noindex   = true;
$panelPage = 'actividades';

require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/panel-layout-start.php';
?>

<div class="d-flex flex-wrap justify-content-between
            align-items-center gap-3 mb-4">

    <div>
        <h1 class="h3 fw-bold border-start
                   border-4 border-danger ps-3 mb-2">
            Administración de actividades
        </h1>

        <p class="text-secondary mb-0">
            Gestión de actividades escolares del CBTa No. 5.
        </p>
    </div>

    <a href="formulario-actividad.php"
       class="btn btn-primary">
        + Nueva actividad
    </a>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">

        <h2 class="h6 fw-bold mb-3">
            Buscar actividades
        </h2>

        <form method="GET" action="actividades.php">
            <div class="row g-3 align-items-end">

                <div class="col-md-6">
                    <label for="buscar" class="form-label">
                        Nombre de la actividad
                    </label>

                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        class="form-control"
                        placeholder="Buscar actividad..."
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
                            Publicadas
                        </option>

                        <option value="0"
                            <?= $estado === '0' ? 'selected' : '' ?>>
                            Ocultas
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

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white p-4
                d-flex justify-content-between
                align-items-center gap-2">

        <h2 class="h5 fw-bold mb-0">
            Listado de actividades
        </h2>

        <span class="badge text-bg-success">
            <?= $total ?> actividades
        </span>
    </div>

    <div class="table-responsive">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th class="ps-4">#</th>
                    <th>Nombre</th>
                    <th>Fecha</th>
                    <th>Horario</th>
                    <th>Responsable</th>
                    <th>Fotografía</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($actividades)): ?>

                    <tr>
                        <td colspan="8"
                            class="text-center text-secondary py-5">
                            No se encontraron actividades.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($actividades as $indice => $actividad): ?>

                        <tr>

                            <td class="ps-4">
                                <?= $indice + 1 ?>
                            </td>

                            <td class="fw-semibold">
                                <?= htmlspecialchars($actividad['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($actividad['fecha_evento'])
                                    ? date('d/m/Y', strtotime($actividad['fecha_evento']))
                                    : 'Sin fecha';
                                ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($actividad['horario'] ?: 'Por definir', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($actividad['responsable'] ?: 'Por asignar', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?php if (!empty($actividad['imagen'])): ?>

                                    <span class="text-success">
                                        Disponible
                                    </span>

                                    <?php if (!empty($actividad['imagen_credito'])): ?>
                                        <small class="d-block text-secondary">
                                            <?= htmlspecialchars($actividad['imagen_credito'], ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    <?php endif; ?>

                                <?php else: ?>

                                    <span class="text-secondary">
                                        Sin fotografía
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ((int) $actividad['visible'] === 1): ?>

                                    <span class="badge text-bg-success">
                                        Publicada
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">
                                        Oculta
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    href="formulario-actividad.php?id=<?= (int) $actividad['id_actividad'] ?>"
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

    <div class="card-footer bg-white p-3">
        <span class="text-secondary small">
            <?= $total ?> actividades encontradas
        </span>
    </div>

</section>

<?php
require __DIR__ . '/../../includes/panel-layout-end.php';
?>
