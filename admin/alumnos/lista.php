<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login(['Administrador']);

// Datos que muestra la pantalla
require __DIR__ . '/lista-datos.php';

// Configuración de la página
$base      = '../../';
$title     = 'Cuentas de alumnos · Panel de administración';
$styles    = ['pages/panel.css'];
$scripts   = ['panel-forms.js'];
$withSite  = false;
$noindex   = true;
$panelPage = 'alumnos';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

      <h1 class="h3 fw-bold border-start border-4 border-danger ps-3">Cuentas de alumnos</h1>
      <p class="text-secondary mb-4">Crea cuentas, restablece contraseñas y da de baja a los alumnos. La contraseña temporal se muestra una sola vez.</p>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <form class="d-flex gap-2" action="lista.php" method="get" role="search">
          <label class="visually-hidden" for="buscar">Buscar alumno</label>
          <input class="form-control" id="buscar" name="buscar" type="search" maxlength="100" placeholder="Matrícula o nombre" value="<?= e($search) ?>">
          <button class="btn btn-outline-primary" type="submit">Buscar</button>
        </form>
        <a class="btn btn-primary" href="formulario.php">+ Agregar alumno</a>
      </div>

      <p class="text-secondary small"><?= $total ?> <?= $total === 1 ? 'registro' : 'registros' ?></p>

<?php if ($total > 0): ?>
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Lista de cuentas de alumnos</caption>
            <thead class="table-light">
              <tr>
                <th scope="col">Matrícula</th>
                <th scope="col">Alumno</th>
                <th scope="col">Estado</th>
                <th scope="col">Último acceso</th>
                <th class="text-end" scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
<?php foreach ($students as $student): ?>
<?php $record = e(json_encode(['id' => $student['id_alumno'], 'name' => $student['nombre']], JSON_UNESCAPED_UNICODE)); ?>
              <tr>
                <td class="fw-bold"><?= e($student['matricula']) ?></td>
                <th scope="row">
                  <?= e($student['nombre']) ?>
                  <span class="d-block small fw-normal text-secondary"><?= e($student['correo']) ?></span>
                </th>
                <td>
<?php if ($student['estado'] === 'Activa'): ?>
                  <span class="badge rounded-pill text-bg-success">Activa</span>
<?php else: ?>
                  <span class="badge rounded-pill text-bg-secondary">Baja</span>
<?php endif; ?>
<?php if ($student['cambiar_contrasena']): ?>
                  <span class="badge rounded-pill text-bg-warning">Contraseña temporal</span>
<?php endif; ?>
                </td>
                <td><?= $student['ultimo_acceso'] ? e(date('d/m/Y H:i', strtotime($student['ultimo_acceso']))) : 'Nunca' ?></td>
                <td class="text-nowrap">
                  <div class="d-flex flex-nowrap justify-content-end gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="formulario.php?id=<?= (int) $student['id_alumno'] ?>">Editar</a>
<?php if ($student['estado'] === 'Activa'): ?>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#reset-modal" data-record="<?= $record ?>">Restablecer contraseña</button>
                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#status-modal" data-record="<?= $record ?>" data-modal-title="¿Dar de baja?">Dar de baja</button>
<?php else: ?>
                    <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="modal" data-bs-target="#status-modal" data-record="<?= $record ?>" data-modal-title="¿Reactivar cuenta?">Reactivar</button>
<?php endif; ?>
                  </div>
                </td>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
<?php showPager($page, $totalPages); ?>
      </div>
<?php else: ?>
      <div class="alert alert-info" role="status"><?= $search !== '' ? 'No hay alumnos con esa búsqueda.' : 'Todavía no hay alumnos. Usa «Agregar alumno» para crear el primero.' ?></div>
<?php endif; ?>

      <!-- Ventana: restablecer contraseña -->
      <div class="modal fade" id="reset-modal" tabindex="-1" aria-labelledby="reset-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <form class="modal-content" action="restablecer.php" method="post">
            <input type="hidden" name="id">
            <div class="modal-header">
              <h2 class="modal-title h5 fw-bold" id="reset-modal-title">¿Restablecer contraseña?</h2>
              <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Se creará una contraseña temporal para «<strong data-fill="name"></strong>». Tendrá que cambiarla al entrar.</p>
            </div>
            <div class="modal-footer">
              <button class="btn btn-outline-primary" type="button" data-bs-dismiss="modal">Cancelar</button>
              <button class="btn btn-primary" type="submit">Sí, restablecer</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Ventana: dar de baja o reactivar -->
      <div class="modal fade" id="status-modal" tabindex="-1" aria-labelledby="status-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <form class="modal-content" action="estado.php" method="post">
            <input type="hidden" name="id">
            <div class="modal-header">
              <h2 class="modal-title h5 fw-bold" id="status-modal-title">¿Cambiar estado?</h2>
              <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Cuenta de «<strong data-fill="name"></strong>». La baja no borra nada; la cuenta solo deja de poder entrar.</p>
            </div>
            <div class="modal-footer">
              <button class="btn btn-outline-primary" type="button" data-bs-dismiss="modal">Cancelar</button>
              <button class="btn btn-primary" type="submit">Sí, continuar</button>
            </div>
          </form>
        </div>
      </div>

<?php require __DIR__ . '/../../comun/panel-fin.php'; ?>
