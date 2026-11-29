
<?php
// Pantalla pública: Detalle de club
// CBTa No. 5 - Prototipo visual

$base = '../../';
$pagina = 'clubes';
$title = 'Club de reforestación | CBTa No. 5';
$description = 'Información del club de reforestación del CBTa No. 5.';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="bg-body-tertiary">

    <!-- ENCABEZADO DE LA PÁGINA -->
    <section class="bg-success-subtle py-5">
        <div class="container">

            <nav aria-label="Ruta de navegación">
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item">
                        <a href="../../index.php" class="link-success">
                            Inicio
                        </a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="lista.php" class="link-success">
                            Clubes y actividades
                        </a>
                    </li>

                    <li class="breadcrumb-item active"
                        aria-current="page">
                        Detalle de club
                    </li>
                </ol>
            </nav>

            <span class="badge bg-success mb-3">
                Club escolar
            </span>

            <h1 class="display-5 fw-bold mb-3">
                Club de reforestación
            </h1>

            <p class="lead text-secondary mb-0">
                Conoce las actividades, objetivos y requisitos
                de participación del club de reforestación
                del CBTa No. 5.
            </p>

        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="container py-5">

        <div class="row g-4">

            <!-- INFORMACIÓN DEL CLUB -->
            <div class="col-lg-8">

                <!-- DESCRIPCIÓN -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Acerca del club
                        </h2>

                        <p class="text-secondary">
                            El club de reforestación es un espacio
                            donde los estudiantes pueden participar
                            en actividades relacionadas con el
                            cuidado del medio ambiente.
                        </p>

                        <p class="text-secondary mb-0">
                            Su propósito es promover la responsabilidad
                            ambiental, el trabajo en equipo y la
                            participación de los alumnos en proyectos
                            que contribuyan al cuidado de las
                            áreas verdes de la institución.
                        </p>

                    </div>
                </section>

                <!-- ACTIVIDADES -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Actividades del club
                        </h2>

                        <p class="text-secondary">
                            Entre las actividades que pueden
                            realizarse se encuentran:
                        </p>

                        <ul class="list-group list-group-flush">

                            <li class="list-group-item px-0 py-3">
                                Jornadas de reforestación.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Limpieza y mantenimiento
                                de áreas verdes.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Cuidado de árboles y plantas.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Actividades de educación ambiental.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Participación en proyectos ecológicos.
                            </li>

                        </ul>

                    </div>
                </section>

                <!-- OBJETIVO -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Objetivo del club
                        </h2>

                        <p class="text-secondary mb-0">
                            Fomentar en los estudiantes la importancia
                            de proteger el medio ambiente mediante
                            acciones de conservación, reforestación
                            y aprovechamiento responsable
                            de los recursos naturales.
                        </p>

                    </div>
                </section>

                <!-- REQUISITOS -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Requisitos para participar
                        </h2>

                        <p class="text-secondary">
                            Los requisitos propuestos para formar
                            parte del club son:
                        </p>

                        <ul class="list-group list-group-flush">

                            <li class="list-group-item px-0 py-3">
                                Ser estudiante del CBTa No. 5.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Tener interés por el cuidado
                                del medio ambiente.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Mostrar disposición para participar
                                en las actividades.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Respetar las indicaciones
                                de los responsables del club.
                            </li>

                        </ul>

                        <p class="small text-secondary mt-3 mb-0">
                            Requisitos de ejemplo sujetos
                            a confirmación del plantel.
                        </p>

                    </div>
                </section>

                <!-- BOTÓN PARA REGRESAR -->
                <div class="mt-4">

                    <a href="lista.php"
                       class="btn btn-outline-primary">
                        ← Volver a clubes y actividades
                    </a>

                </div>

            </div>

            <!-- PANEL LATERAL -->
            <div class="col-lg-4">

                <aside class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-primary text-white p-4">

                        <h2 class="h5 fw-bold mb-0">
                            Información del club
                        </h2>

                    </div>

                    <div class="card-body p-4">

                        <!-- NOMBRE -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Nombre
                            </p>

                            <p class="mb-0">
                                Club de reforestación
                            </p>

                        </div>

                        <!-- CATEGORÍA -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Categoría
                            </p>

                            <p class="mb-0">
                                Medio ambiente
                            </p>

                        </div>

                        <!-- HORARIO -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Horario
                            </p>

                            <p class="mb-0">
                                Lunes a viernes
                                <br>
                                14:00 a 15:30 h
                            </p>

                            <small class="text-secondary">
                                Horario de demostración
                            </small>

                        </div>

                        <!-- UBICACIÓN -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Ubicación
                            </p>

                            <p class="mb-0">
                                Instalaciones del CBTa No. 5
                            </p>

                        </div>

                        <!-- RESPONSABLE -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Responsable
                            </p>

                            <p class="mb-0">
                                Por confirmar
                            </p>

                        </div>

                        <!-- DISPONIBILIDAD -->
                        <div>

                            <p class="small text-secondary fw-bold mb-1">
                                Disponibilidad
                            </p>

                            <p class="mb-0">
                                Consultar con el personal escolar.
                            </p>

                        </div>

                    </div>
                </aside>

                <!-- TARJETA INFORMATIVA -->
                <section class="card border-0 bg-success-subtle">

                    <div class="card-body p-4">

                        <h2 class="h5 fw-bold mb-3">
                            ¿Quieres participar?
                        </h2>

                        <p class="text-secondary">
                            Si te interesa formar parte del club,
                            acércate al personal responsable
                            para conocer los horarios
                            y requisitos disponibles.
                        </p>

                        <!-- BOTÓN SOLO VISUAL -->
                        <span class="btn btn-primary">
                            Solicitar información
                        </span>

                    </div>
                </section>

            </div>

        </div>

        <p class="text-secondary small mt-5">
            Nota: los horarios, requisitos y actividades
            mostrados son datos de ejemplo para el
            prototipo académico.
        </p>

    </div>

</main>

<!-- PIE DE PÁGINA DEL REPOSITORIO -->
<?php
require __DIR__ . '/../../comun/pie.php';
?>
