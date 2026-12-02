<?php
require __DIR__ . '/../../comun/sesion-panel.php';
panel_require_login(['Administrador']);

// Datos que muestra la pantalla
require __DIR__ . '/formulario-datos.php';

// Configuración de la página
$base      = '../../';
$title     = ($isEditing ? 'Editar alumno' : 'Agregar alumno') . ' · Panel de administración';
$styles    = ['pages/panel.css'];
$scripts   = ['panel-forms.js'];
$withSite  = false;
$noindex   = true;
$panelPage = 'alumnos';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/panel-inicio.php';
?>

      <h1 class="h3 fw-bold border-start border-4 border-danger ps-3"><?= $isEditing ? 'Editar alumno' : 'Agregar alumno' ?></h1>
      <p class="text-secondary mb-4">Los campos marcados con * son obligatorios.<?= $isEditing ? '' : ' Al guardar se crea una contraseña temporal.' ?></p>

<?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

      <form class="needs-validation" action="guardar.php" method="post" novalidate>
<?php if ($isEditing): ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
<?php endif; ?>

        <section class="card mb-4" aria-labelledby="data-title">
          <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3" id="data-title">Datos</h2>
            <div class="row g-3">

              <div class="col-md-4">
                <label class="form-label" for="matricula">Matrícula *</label>
                <input class="form-control<?= isset($errors['matricula']) ? ' is-invalid' : '' ?>" id="matricula" name="matricula" type="text" inputmode="numeric" pattern="\d{8}" maxlength="8" data-msg-required="Escribe la matrícula." data-msg-pattern="La matrícula tiene 8 números." value="<?= e($student['matricula']) ?>"<?= $isEditing ? ' readonly' : ' required' ?>>
                <div class="invalid-feedback"><?= e($errors['matricula'] ?? 'La matrícula tiene 8 números.') ?></div>
              </div>

              <div class="col-md-8">
                <label class="form-label" for="nombre">Nombre *</label>
                <input class="form-control<?= isset($errors['nombre']) ? ' is-invalid' : '' ?>" id="nombre" name="nombre" type="text" minlength="3" maxlength="120" pattern="[\p{L}][\p{L}\s.'’\-]*" data-msg-required="Escribe el nombre." data-msg-min="El nombre debe tener al menos 3 caracteres." data-msg-pattern="El nombre solo lleva letras, espacios, puntos y guiones." value="<?= e($student['nombre']) ?>" required>
                <div class="invalid-feedback"><?= e($errors['nombre'] ?? 'Nombre: de 3 a 120 caracteres.') ?></div>
              </div>

              <div class="col-12">
                <label class="form-label" for="correo">Correo *</label>
                <input class="form-control<?= isset($errors['correo']) ? ' is-invalid' : '' ?>" id="correo" name="correo" type="email" maxlength="120" data-msg-required="Escribe el correo." data-msg-type="Escribe un correo completo, por ejemplo nombre@correo.com." value="<?= e($student['correo']) ?>" required>
                <div class="form-text">Ahí le llega el código para recuperar su contraseña.</div>
                <div class="invalid-feedback"><?= e($errors['correo'] ?? 'Correo no válido.') ?></div>
              </div>

              <div class="col-12">
                <label class="form-label" for="id_carrera">Carrera *</label>
                <select class="form-select<?= isset($errors['id_carrera']) ? ' is-invalid' : '' ?>" id="id_carrera" name="id_carrera" data-msg-required="Elige la carrera." required>
                  <option value="">Elige una carrera</option>
<?php showOptions($careers, 'id_carrera', 'nombre', $student['id_carrera']); ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['id_carrera'] ?? 'Elige la carrera.') ?></div>
              </div>

              <div class="col-md-6">
                <label class="form-label" for="id_grado">Grado *</label>
                <select class="form-select<?= isset($errors['id_grado']) ? ' is-invalid' : '' ?>" id="id_grado" name="id_grado" data-msg-required="Elige el grado." required>
                  <option value="">Elige</option>
<?php showOptions($grades, 'id_grado', 'nombre', $student['id_grado']); ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['id_grado'] ?? 'Elige el grado.') ?></div>
              </div>

              <div class="col-md-6">
                <label class="form-label" for="id_grupo">Grupo *</label>
                <select class="form-select<?= isset($errors['id_grupo']) ? ' is-invalid' : '' ?>" id="id_grupo" name="id_grupo" data-msg-required="Elige el grupo." required>
                  <option value="">Elige</option>
<?php showOptions($groups, 'id_grupo', 'nombre', $student['id_grupo']); ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['id_grupo'] ?? 'Elige el grupo.') ?></div>
              </div>

            </div>
          </div>
        </section>

        <div class="d-flex flex-wrap gap-2">
          <button class="btn btn-primary" type="submit">Guardar</button>
          <a class="btn btn-outline-primary" href="lista.php">Cancelar</a>
        </div>
      </form>

<?php require __DIR__ . '/../../comun/panel-fin.php'; ?>
