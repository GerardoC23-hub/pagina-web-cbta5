
<?php
// CBTa No. 5
// Pantalla pública: Detalle de actividad
// Diseño estático con Bootstrap 5

$base = '../../';
$pagina = 'clubes';
$title = 'Desfile de cuadrillas del Xantolo | CBTa No. 5';
$description = 'Detalle de actividad cultural del CBTa No. 5.';

require __DIR__ . '/../../comun/cabecera-html.php';
require __DIR__ . '/../../comun/encabezado.php';
?>

<main id="principal" class="bg-body-tertiary">

    <!-- ENCABEZADO -->
    <section class="bg-success-subtle py-5">
        <div class="container">

            <!-- RUTA DE NAVEGACIÓN -->
            <nav aria-label="Ruta de navegación">
                <ol class="breadcrumb mb-4">

                    <li class="breadcrumb-item">
                        <a href="../../index.php" class="link-success">
                            Inicio
                        </a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="../clubes/lista.php" class="link-success">
                            Clubes y actividades
                        </a>
                    </li>

                    <li class="breadcrumb-item active"
                        aria-current="page">
                        Detalle de actividad
                    </li>

                </ol>
            </nav>

            <span class="badge bg-success mb-3">
                Actividad cultural
            </span>

            <h1 class="display-5 fw-bold mb-3">
                Desfile de cuadrillas del Xantolo
            </h1>

            <p class="lead text-secondary mb-0">
                Conoce más sobre esta actividad cultural
                y su importancia para preservar las
                tradiciones de la región Huasteca.
            </p>

        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="container py-5">

        <div class="row g-4">

            <!-- COLUMNA IZQUIERDA -->
            <div class="col-lg-8">

                <!-- ACERCA DE LA ACTIVIDAD -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Acerca de esta actividad
                        </h2>

                        <p class="text-secondary">
                            El Xantolo es una de las celebraciones
                            culturales más representativas de la
                            región Huasteca y forma parte de
                            las tradiciones de Día de Muertos.
                        </p>

                        <p class="text-secondary mb-0">
                            Mediante el desfile de cuadrillas,
                            los estudiantes pueden participar
                            en actividades relacionadas con
                            la música, la danza y las costumbres
                            que caracterizan a nuestra región.
                        </p>

                    </div>
                </section>

                <!-- DESCRIPCIÓN -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Descripción de la actividad
                        </h2>

                        <p class="text-secondary">
                            El desfile de cuadrillas del Xantolo
                            permite a los estudiantes conocer
                            y compartir distintas expresiones
                            de la cultura huasteca.
                        </p>

                        <p class="text-secondary mb-0">
                            Durante este tipo de actividades,
                            los participantes pueden realizar
                            presentaciones culturales y colaborar
                            con otros compañeros en la organización
                            y representación de las tradiciones
                            de la comunidad.
                        </p>

                    </div>
                </section>

                <!-- OBJETIVO -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Objetivo de la actividad
                        </h2>

                        <p class="text-secondary mb-0">
                            Promover entre los estudiantes
                            el conocimiento, el respeto
                            y la conservación de las tradiciones
                            culturales de la Huasteca,
                            fortaleciendo la identidad regional
                            y la convivencia escolar.
                        </p>

                    </div>
                </section>

                <!-- ACTIVIDADES QUE SE REALIZAN -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            ¿Qué se realiza durante el evento?
                        </h2>

                        <p class="text-secondary">
                            Algunas de las actividades
                            que pueden formar parte del evento son:
                        </p>

                        <ul class="list-group list-group-flush">

                            <li class="list-group-item px-0 py-3">
                                Participación en el desfile
                                de cuadrillas.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Presentaciones de danzas
                                tradicionales de la región.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Uso de vestimenta y elementos
                                característicos del Xantolo.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Actividades de convivencia
                                entre estudiantes.
                            </li>

                            <li class="list-group-item px-0 py-3">
                                Promoción y difusión
                                de las tradiciones culturales.
                            </li>

                        </ul>

                    </div>
                </section>

                <!-- PARTICIPACIÓN -->
                <section class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h2 class="h4 fw-bold mb-3">
                            Participación estudiantil
                        </h2>

                        <p class="text-secondary">
                            Los estudiantes interesados
                            en participar pueden solicitar
                            información a los responsables
                            de las actividades culturales
                            de la institución.
                        </p>

                        <p class="text-secondary mb-0">
                            Las fechas, requisitos y formas
                            de participación deberán ser
                            confirmadas por el personal
                            del plantel.
                        </p>

                    </div>
                </section>

                <!-- BOTÓN REGRESAR -->
                <div class="mt-4">

                    <a href="../clubes/lista.php"
                       class="btn btn-outline-primary">
                        ← Volver a clubes y actividades
                    </a>

                </div>

            </div>

            <!-- COLUMNA DERECHA -->
            <div class="col-lg-4">

                <!-- INFORMACIÓN GENERAL -->
                <aside class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-primary text-white p-4">

                        <h2 class="h5 fw-bold mb-0">
                            Información de la actividad
                        </h2>

                    </div>

                    <div class="card-body p-4">

                        <!-- NOMBRE -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Nombre
                            </p>

                            <p class="mb-0">
                                Desfile de cuadrillas del Xantolo
                            </p>

                        </div>

                        <!-- TIPO -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Tipo de actividad
                            </p>

                            <p class="mb-0">
                                Cultural
                            </p>

                        </div>

                        <!-- FECHA -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Fecha
                            </p>

                            <p class="mb-0">
                                Por confirmar
                            </p>

                            <small class="text-secondary">
                                Actividad relacionada con Xantolo
                            </small>

                        </div>

                        <!-- HORARIO -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Horario
                            </p>

                            <p class="mb-0">
                                Por confirmar
                            </p>

                        </div>

                        <!-- UBICACIÓN -->
                        <div class="mb-3 pb-3 border-bottom">

                            <p class="small text-secondary fw-bold mb-1">
                                Lugar
                            </p>

                            <p class="mb-0">
                                Según la sede que establezcan
                                los organizadores.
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

                        <!-- ESTADO -->
                        <div>

                            <p class="small text-secondary fw-bold mb-1">
                                Información de participación
                            </p>

                            <p class="mb-0">
                                Consultar con el personal escolar.
                            </p>

                        </div>

                    </div>

                </aside>

                <!-- TARJETA DE INFORMACIÓN -->
                <section class="card border-0 bg-success-subtle">

                    <div class="card-body p-4">

                        <h2 class="h5 fw-bold mb-3">
                            ¿Quieres participar?
                        </h2>

                        <p class="text-secondary">
                            Consulta con el personal
                            de la institución los requisitos,
                            horarios y fechas de participación.
                        </p>

                        <!-- BOTÓN SOLO VISUAL -->
                        <span class="btn btn-primary">
                            Solicitar información
                        </span>

                    </div>

                </section>

            </div>

        </div>

        <!-- OTRAS ACTIVIDADES -->
        <section class="mt-5 pt-4">

            <h2 class="h3 fw-bold mb-4">
                También te puede interesar
            </h2>

            <div class="row g-4">

                <!-- CLUB DE REFORESTACIÓN -->
                <div class="col-md-6 col-xl-4">

                    <article class="card h-100 shadow-sm border-0">

                        <div class="card-body p-4">

                            <span class="badge bg-success-subtle
                                         text-success mb-3">
                                Club escolar
                            </span>

                            <h3 class="h5 fw-bold">
                                Club de reforestación
                            </h3>

                            <p class="text-secondary">
                                Participa en actividades
                                relacionadas con el cuidado
                                de las áreas verdes
                                y la conservación del medio ambiente.
                            </p>

                        </div>

                        <div class="card-footer bg-white border-0 p-4 pt-0">

                            <a href="../clubes/detalle.php"
                               class="btn btn-primary">
                                Ver detalle
                            </a>

                        </div>

                    </article>

                </div>

                <!-- FERIA DIDÁCTICA -->
                <div class="col-md-6 col-xl-4">

                    <article class="card h-100 shadow-sm border-0">

                        <div class="card-body p-4">

                            <span class="badge bg-warning-subtle
                                         text-warning-emphasis mb-3">
                                Académica
                            </span>

                            <h3 class="h5 fw-bold">
                                Feria Didáctica de Educación Normal
                            </h3>

                            <p class="text-secondary">
                                Espacio académico para
                                conocer proyectos,
                                experiencias y propuestas educativas.
                            </p>

                        </div>

                        <div class="card-footer bg-white border-0 p-4 pt-0">

                            <!-- BOTÓN VISUAL -->
                            <span class="btn btn-outline-primary">
                                Ver detalle
                            </span>

                        </div>

                    </article>

                </div>

                <!-- CONFERENCIAS -->
                <div class="col-md-6 col-xl-4">

                    <article class="card h-100 shadow-sm border-0">

                        <div class="card-body p-4">

                            <span class="badge bg-warning-subtle
                                         text-warning-emphasis mb-3">
                                Orientación
                            </span>

                            <h3 class="h5 fw-bold">
                                Conferencias para madres y padres
                            </h3>

                            <p class="text-secondary">
                                Charlas informativas
                                sobre convivencia y
                                acompañamiento estudiantil.
                            </p>

                        </div>

                        <div class="card-footer bg-white border-0 p-4 pt-0">

                            <!-- BOTÓN VISUAL -->
                            <span class="btn btn-outline-primary">
                                Ver detalle
                            </span>

                        </div>

                    </article>

                </div>

            </div>

        </section>

        <!-- NOTA -->
        <p class="text-secondary small mt-5">
            Nota: los datos de fechas, horarios,
            participación y responsables son ejemplos
            para el prototipo académico.
        </p>

    </div>

</main>

<!-- PIE DE PÁGINA ORIGINAL -->
<?php
require __DIR__ . '/../../comun/pie.php';
?>
