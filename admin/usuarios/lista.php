<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login(['Administrador']);

// Datos que muestra la pantalla
require __DIR__ . '/lista-datos.php';

// Configuración de la página
$base      = '../../';
$title     = 'Usuarios del panel · Panel de administración';
$styles    = ['pages/panel.css'];
$scripts   = ['panel-forms.js'];
$withSite  = false;
$noindex   = true;
$panelPage = 'usuarios';

$roles  = ['administrador' => 'Administrador', 'editor' => 'Editor'];
$selfId = (int) $_SESSION['panel_user']['id'];

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

      <h1 class="h3 fw-bold border-start border-4 border-danger ps-3">Usuarios del panel</h1>
      <p class="text-secondary mb-4">Quién puede entrar al panel y con qué rol. La contraseña temporal se muestra una sola vez.</p>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <form class="d-flex gap-2" action="lista.php" method="get" role="search">
          <label class="visually-hidden" for="buscar">Buscar usuario</label>
          <input class="form-control" id="buscar" name="buscar" type="search" maxlength="100" placeholder="Nombre o usuario" value="<?= e($search) ?>">
          <button class="btn btn-outline-primary" type="submit">Buscar</button>
        </form>
        <a class="btn btn-primary" href="formulario.php">+ Agregar usuario</a>
      </div>

      <p class="text-secondary small"><?= $total ?> <?= $total === 1 ? 'registro' : 'registros' ?></p>

<?php if ($total > 0): ?>
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Lista de usuarios del panel</caption>
            <thead class="table-light">
              <tr>
                <th scope="col">Usuario</th>
                <th scope="col">Rol</th>
                <th scope="col">Estado</th>
                <th scope="col">Último acceso</th>
                <th class="text-end" scope="col">Acciones</th>
              </tr>
            </thead>
            <tbody>
<?php foreach ($users as $user): ?>
<?php $record = e(json_encode(['id' => $user['id_usuario'], 'name' => $user['nombre_usuario']], JSON_UNESCAPED_UNICODE)); ?>
<?php $isSelf = (int) $user['id_usuario'] === $selfId; ?>
              <tr>
                <th scope="row">
                  <?= e($user['nombre'] . ' ' . $user['a_paterno'] . ' ' . $user['a_materno']) ?>
                  <span class="d-block small fw-normal text-secondary"><?= e($user['nombre_usuario']) ?> · <?= e($user['clave_trabajador']) ?></span>
                </th>
                <td><?= e($roles[$user['perfil']] ?? $user['perfil']) ?></td>
                <td>
<?php if ($user['estado'] === 'Activo'): ?>
                  <span class="badge rounded-pill text-bg-success">Activo</span>
<?php else: ?>
                  <span class="badge rounded-pill text-bg-secondary">Inactivo</span>
<?php endif; ?>
<?php if ($user['bloqueado']): ?>
                  <span class="badge rounded-pill text-bg-danger">Bloqueado</span>
<?php endif; ?>
<?php if ($user['cambiar_contrasena']): ?>
                  <span class="badge rounded-pill text-bg-warning">Contraseña temporal</span>
<?php endif; ?>
                </td>
                <td><?= $user['ultimo_acceso'] ? e(date('d/m/Y H:i', strtotime($user['ultimo_acceso']))) : 'Nunca' ?></td>
                <td class="text-nowrap">
                  <div class="d-flex flex-nowrap justify-content-end gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="formulario.php?id=<?= (int) $user['id_usuario'] ?>">Editar</a>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#reset-modal" data-record="<?= $record ?>">Restablecer contraseña</button>
<?php if ($user['estado'] === 'Activo' && !$isSelf): ?>
                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#status-modal" data-record="<?= $record ?>" data-modal-title="¿Dar de baja?">Dar de baja</button>
<?php elseif ($user['estado'] !== 'Activo'): ?>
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
      <div class="alert alert-info" role="status"><?= $search !== '' ? 'No hay usuarios con esa búsqueda.' : 'Todavía no hay usuarios. Usa «Agregar usuario» para crear el primero.' ?></div>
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
              <p class="mb-0">Se creará una contraseña temporal para «<strong data-fill="name"></strong>» y se quitará el bloqueo. Tendrá que cambiarla al entrar.</p>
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
              <p class="mb-0">Usuario «<strong data-fill="name"></strong>». La baja no borra la cuenta; solo deja de poder entrar al panel.</p>
            </div>
            <div class="modal-footer">
              <button class="btn btn-outline-primary" type="button" data-bs-dismiss="modal">Cancelar</button>
              <button class="btn btn-primary" type="submit">Sí, continuar</button>
            </div>
          </form>
        </div>
      </div>

<?php require __DIR__ . '/../../comun/panel-fin.php'; ?>
