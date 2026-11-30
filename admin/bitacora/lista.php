<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login(['Administrador']);

// Datos que muestra la pantalla
require __DIR__ . '/lista-datos.php';
require_once __DIR__ . '/../../comun/paginacion.php';

// Configuración de la página
$base      = '../../';
$title     = 'Bitácora · Panel de administración';
$styles    = ['pages/panel.css'];
$withSite  = false;
$noindex   = true;
$panelPage = 'bitacora';

$badges = ['Alta' => 'text-bg-success', 'Cambio' => 'text-bg-primary', 'Baja' => 'text-bg-danger', 'Cambio de contraseña' => 'text-bg-warning'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

      <h1 class="h3 fw-bold border-start border-4 border-danger ps-3">Bitácora</h1>
      <p class="text-secondary mb-4">Registro de las acciones hechas en el panel: quién, qué y cuándo. Solo se consulta.</p>

      <form class="card card-body mb-3" action="lista.php" method="get" role="search">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label" for="buscar">Buscar</label>
            <input class="form-control" id="buscar" name="buscar" type="search" maxlength="100" placeholder="Usuario, tabla o detalle" value="<?= e($search) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="accion">Acción</label>
            <select class="form-select" id="accion" name="accion">
              <option value="">Todas</option>
<?php foreach ($actions as $item): ?>
              <option<?= $action === $item ? ' selected' : '' ?>><?= e($item) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label" for="desde">Desde</label>
            <input class="form-control" id="desde" name="desde" type="date" value="<?= e($from) ?>">
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label" for="hasta">Hasta</label>
            <input class="form-control" id="hasta" name="hasta" type="date" value="<?= e($to) ?>">
          </div>
          <div class="col-md-1 d-grid">
            <button class="btn btn-primary" type="submit">Buscar</button>
          </div>
        </div>
      </form>

      <p class="text-secondary small"><?= $total ?> <?= $total === 1 ? 'registro' : 'registros' ?><?= ($search !== '' || $action !== '' || $from !== '' || $to !== '') ? ' · <a href="lista.php">Quitar filtros</a>' : '' ?></p>

<?php if ($total > 0): ?>
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Registro de acciones del panel</caption>
            <thead class="table-light">
              <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Usuario</th>
                <th scope="col">Acción</th>
                <th scope="col">Dónde</th>
                <th scope="col">Detalle</th>
                <th scope="col">IP</th>
              </tr>
            </thead>
            <tbody>
<?php foreach ($entries as $entry): ?>
              <tr>
                <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($entry['fecha']))) ?></td>
                <th class="fw-bold" scope="row"><?= e($entry['usuario']) ?></th>
                <td><span class="badge rounded-pill <?= $badges[$entry['accion']] ?? 'text-bg-secondary' ?>"><?= e($entry['accion']) ?></span></td>
                <td><?= e($entry['tabla']) ?></td>
                <td><?= e($entry['detalle']) ?></td>
                <td class="text-nowrap"><?= e($entry['ip']) ?></td>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
<?php showPager($page, $totalPages); ?>
      </div>
<?php else: ?>
      <div class="alert alert-info" role="status">No hay registros<?= ($search !== '' || $action !== '' || $from !== '' || $to !== '') ? ' con esos filtros.' : ' todavía.' ?></div>
<?php endif; ?>

<?php require __DIR__ . '/../../comun/panel-fin.php'; ?>
