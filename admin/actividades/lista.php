<?php
require __DIR__ . '/../../comun/sesion-panel.php';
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

require_once __DIR__ . '/../../comun/paginacion.php';
[$actividades, $page, $totalPages] = paginateRows($actividades);

$base      = '../../';
$title     = 'Actividades · Panel de administración';
$styles    = ['pages/panel.css'];
$scripts   = ['panel-forms.js'];
$withSite  = false;
$noindex   = true;
$panelPage = 'actividades';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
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

  <a href="formulario.php"
    class="btn btn-primary">
    + Nueva actividad
  </a>
</div>

<section class="card border-0 shadow-sm mb-4">
  <div class="card-body p-4">

    <h2 class="h6 fw-bold mb-3">
      Buscar actividades
    </h2>

    <form method="GET" action="lista.php">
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
            value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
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

              <td class="text-nowrap">
                <div class="d-flex flex-nowrap justify-content-end gap-2">
                  <a
                    href="formulario.php?id=<?= (int) $actividad['id_actividad'] ?>"
                    class="btn btn-sm btn-outline-primary">
                    Editar
                  </a>
                  <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#delete-modal" data-record="<?= e(json_encode(['id' => $actividad['id_actividad'], 'name' => $actividad['nombre']], JSON_UNESCAPED_UNICODE)) ?>">Eliminar</button>
                </div>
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
      <?= $total ?> actividades encontradas
    </span>
  </div>

</section>

<!-- Ventana: confirmar eliminar -->
<div class="modal fade" id="delete-modal" tabindex="-1" aria-labelledby="delete-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="eliminar.php" method="post">
      <input type="hidden" name="id">
      <div class="modal-header">
        <h2 class="modal-title h5 fw-bold" id="delete-modal-title">¿Eliminar actividad?</h2>
        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">Vas a eliminar «<strong data-fill="name"></strong>» y su fotografía. Esta acción no se puede deshacer.</p>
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