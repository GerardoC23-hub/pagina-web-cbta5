
<?php
// NUEVO INGRESO - PÁGINA PÚBLICA
// CBTa No. 5

require_once __DIR__ . '/../config/conexion.php';

// CONFIGURACIÓN DE LA PÁGINA

$base = '../';
$pagina = 'nuevo-ingreso';

$title = 'Nuevo ingreso | CBTa No. 5';

$description = 'Consulta el proceso de nuevo ingreso, requisitos y fechas del CBTa No. 5.';

// FUNCIÓN PARA MOSTRAR DATOS SEGUROS

function ingresoPublicoH($valor): string
{
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

// VARIABLES

$informacion = [
    'ingreso_anio' => '',
    'ingreso_estado' => '',
    'ingreso_nota' => '',
    'ingreso_proceso' => '',
    'ingreso_requisitos' => ''
];

$pasos = [];
$requisitos = [];
$fechas = [];
$errorConsulta = false;

// CONSULTAR MYSQL

try {

    // INFORMACIÓN GENERAL

    $sql = "
        SELECT clave, contenido
        FROM tblweb_secciones
        WHERE clave IN (
            'ingreso_anio',
            'ingreso_estado',
            'ingreso_nota',
            'ingreso_proceso',
            'ingreso_requisitos'
        )
    ";

    $resultado = mysqli_query($conexion, $sql);

    while ($fila = mysqli_fetch_assoc($resultado)) {

        $informacion[$fila['clave']] =
            (string)$fila['contenido'];
    }

    // FECHAS DEL PROCESO

    $sqlFechas = "
        SELECT
            id_fecha,
            tramite,
            fecha_texto,
            orden
        FROM tblweb_fechas_ingreso
        ORDER BY orden ASC, id_fecha ASC
    ";

    $resultadoFechas = mysqli_query(
        $conexion,
        $sqlFechas
    );

    $fechas = mysqli_fetch_all(
        $resultadoFechas,
        MYSQLI_ASSOC
    );

    // SEPARAR LOS PASOS DEL PROCESO

    $lineasProceso = preg_split(
        '/\R/u',
        $informacion['ingreso_proceso'],
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    foreach ($lineasProceso as $linea) {

        $partes = explode(':', $linea, 2);

        $tituloPaso = trim($partes[0]);

        $descripcionPaso = trim(
            $partes[1] ?? ''
        );

        if ($tituloPaso !== '') {

            $pasos[] = [
                'titulo' => $tituloPaso,
                'descripcion' => $descripcionPaso
            ];
        }
    }

    // SEPARAR LOS REQUISITOS

    $lineasRequisitos = preg_split(
        '/\R/u',
        $informacion['ingreso_requisitos'],
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    foreach ($lineasRequisitos as $requisito) {

        $requisito = trim($requisito);

        if ($requisito !== '') {
            $requisitos[] = $requisito;
        }
    }

} catch (Throwable $e) {

    error_log(
        'Error en nuevo ingreso público: ' .
        $e->getMessage()
    );

    $errorConsulta = true;
}

// ESTADO DE LA CONVOCATORIA

$estado = trim(
    $informacion['ingreso_estado']
);

$colorEstado = 'bg-secondary';

switch (mb_strtolower($estado)) {

    case 'abierta':
        $colorEstado = 'bg-success';
        break;

    case 'cerrada':
        $colorEstado = 'bg-danger';
        break;

    case 'próximamente':
    case 'proximamente':
        $colorEstado = 'bg-warning text-dark';
        break;

    case 'suspendida':
        $colorEstado = 'bg-secondary';
        break;
}

// CARGAR ESTRUCTURA DEL SITIO

require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/header.php';
?>

<main id="principal" class="flex-grow-1 bg-body-tertiary">

    <!-- ENCABEZADO -->

    <section class="bg-success-subtle py-5">

        <div class="container">

            <nav aria-label="Ruta de navegación">

                <ol class="breadcrumb mb-4">

                    <li class="breadcrumb-item">

                        <a
                            href="../index.php"
                            class="text-success"
                        >
                            Inicio
                        </a>

                    </li>

                    <li
                        class="breadcrumb-item active"
                        aria-current="page"
                    >
                        Nuevo ingreso
                    </li>

                </ol>

            </nav>

            <span class="badge bg-success mb-3">
                Aspirantes
            </span>

            <h1 class="display-5 fw-bold mb-3">
                Nuevo ingreso
            </h1>

            <p class="lead text-secondary mb-0">
                Conoce el proceso de inscripción,
                los requisitos y las fechas importantes
                para ingresar al CBTa No. 5.
            </p>

        </div>

    </section>

    <!-- CONTENIDO PRINCIPAL -->

    <div class="container py-5">

        <?php if ($errorConsulta): ?>

            <div class="alert alert-warning" role="alert">

                No fue posible consultar la información
                de nuevo ingreso en este momento.

            </div>

        <?php else: ?>

            <!-- ESTADO DE LA CONVOCATORIA -->

            <section class="card border-0 shadow-sm mb-5">

                <div class="card-body p-4 p-lg-5">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-start
                                gap-3 mb-4">

                        <div>

                            <h2 class="h3 fw-bold mb-2">
                                Convocatoria de nuevo ingreso
                            </h2>

                            <?php if ($informacion['ingreso_anio'] !== ''): ?>

                                <p class="text-secondary mb-0">

                                    Año:
                                    <strong>
                                        <?= ingresoPublicoH(
                                            $informacion['ingreso_anio']
                                        ) ?>
                                    </strong>

                                </p>

                            <?php endif; ?>

                        </div>

                        <?php if ($estado !== ''): ?>

                            <span class="badge rounded-pill
                                         <?= $colorEstado ?>
                                         fs-6 px-3 py-2">

                                <?= ingresoPublicoH($estado) ?>

                            </span>

                        <?php endif; ?>

                    </div>

                    <?php if ($informacion['ingreso_nota'] !== ''): ?>

                        <div class="bg-body-tertiary
                                    rounded-3 p-4">

                            <h3 class="h6 fw-bold mb-2">
                                Información para aspirantes
                            </h3>

                            <p class="text-secondary mb-0"
                               style="white-space:pre-line"
                            ><?= ingresoPublicoH(
                                $informacion['ingreso_nota']
                            ) ?></p>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <!-- PASOS DEL PROCESO -->

            <section class="mb-5"
                     aria-labelledby="titulo-proceso">

                <div class="mb-4">

                    <h2 id="titulo-proceso"
                        class="h3 fw-bold">

                        Proceso de inscripción

                    </h2>

                    <p class="text-secondary">
                        Sigue las indicaciones del plantel
                        para completar tu ingreso.
                    </p>

                </div>

                <?php if ($pasos): ?>

                    <div class="row g-4">

                        <?php foreach ($pasos as $indice => $paso): ?>

                            <div class="col-md-6">

                                <article class="card
                                                border-0
                                                shadow-sm
                                                h-100">

                                    <div class="card-body p-4">

                                        <div class="d-flex
                                                    align-items-start
                                                    gap-3">

                                            <span
                                                class="bg-success
                                                       text-white
                                                       rounded-circle
                                                       d-flex
                                                       align-items-center
                                                       justify-content-center
                                                       fw-bold
                                                       flex-shrink-0"
                                                style="width:44px;height:44px"
                                            >
                                                <?= $indice + 1 ?>
                                            </span>

                                            <div>

                                                <h3 class="h5 fw-bold mb-2">

                                                    <?= ingresoPublicoH(
                                                        $paso['titulo']
                                                    ) ?>

                                                </h3>

                                                <?php if ($paso['descripcion'] !== ''): ?>

                                                    <p class="text-secondary mb-0">

                                                        <?= ingresoPublicoH(
                                                            $paso['descripcion']
                                                        ) ?>

                                                    </p>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    </div>

                                </article>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="text-secondary">
                        El proceso de inscripción
                        se publicará próximamente.
                    </p>

                <?php endif; ?>

            </section>

            <!-- REQUISITOS -->

            <section class="mb-5"
                     aria-labelledby="titulo-requisitos">

                <div class="row g-4">

                    <div class="col-lg-8">

                        <div class="card border-0 shadow-sm h-100">

                            <div class="card-body p-4 p-lg-5">

                                <h2
                                    id="titulo-requisitos"
                                    class="h3 fw-bold mb-3"
                                >
                                    Requisitos de ingreso
                                </h2>

                                <p class="text-secondary mb-4">
                                    Consulta los documentos
                                    y requisitos indicados por
                                    el plantel.
                                </p>

                                <?php if ($requisitos): ?>

                                    <ul class="list-group
                                               list-group-flush">

                                        <?php foreach ($requisitos as $requisito): ?>

                                            <li class="list-group-item
                                                       px-0 py-3">

                                                <div class="d-flex gap-3">

                                                    <span class="text-success
                                                                 fw-bold"
                                                          aria-hidden="true">
                                                        ✓
                                                    </span>

                                                    <span>

                                                        <?= ingresoPublicoH(
                                                            $requisito
                                                        ) ?>

                                                    </span>

                                                </div>

                                            </li>

                                        <?php endforeach; ?>

                                    </ul>

                                <?php else: ?>

                                    <p class="text-secondary mb-0">
                                        Los requisitos todavía
                                        no están disponibles.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                    <!-- INFORMACIÓN ADICIONAL -->

                    <div class="col-lg-4">

                        <aside class="card border-0 shadow-sm h-100">

                            <div class="card-body p-4">

                                <h2 class="h5 fw-bold mb-3">
                                    Consulta los documentos
                                </h2>

                                <p class="text-secondary">
                                    Revisa las convocatorias
                                    y otros documentos publicados
                                    por el plantel.
                                </p>

                                <a
                                    href="documentos.php"
                                    class="btn btn-outline-success w-100"
                                >
                                    Ver documentos
                                </a>

                            </div>

                        </aside>

                    </div>

                </div>

            </section>

            <!-- FECHAS IMPORTANTES -->

            <section class="mb-5"
                     aria-labelledby="titulo-fechas">

                <div class="mb-4">

                    <h2 id="titulo-fechas"
                        class="h3 fw-bold">
                        Fechas importantes
                    </h2>

                    <p class="text-secondary">
                        Consulta el calendario del proceso
                        de nuevo ingreso.
                    </p>

                </div>

                <?php if ($fechas): ?>

                    <div class="card border-0 shadow-sm">

                        <div class="table-responsive">

                            <table class="table
                                          table-hover
                                          align-middle mb-0">

                                <thead class="table-light">

                                    <tr>

                                        <th class="ps-4"
                                            scope="col">
                                            Trámite
                                        </th>

                                        <th scope="col">
                                            Fecha o periodo
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($fechas as $fecha): ?>

                                        <tr>

                                            <td class="ps-4 py-3">

                                                <strong>

                                                    <?= ingresoPublicoH(
                                                        $fecha['tramite']
                                                    ) ?>

                                                </strong>

                                            </td>

                                            <td class="py-3">

                                                <?= ingresoPublicoH(
                                                    $fecha['fecha_texto']
                                                ) ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                <?php else: ?>

                    <div class="card border-0 shadow-sm">

                        <div class="card-body p-4">

                            <p class="text-secondary mb-0">
                                Las fechas del proceso
                                todavía no están disponibles.
                            </p>

                        </div>

                    </div>

                <?php endif; ?>

            </section>

            <!-- ENLACES FINALES -->

            <section class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <div class="d-flex
                                flex-wrap
                                justify-content-between
                                align-items-center
                                gap-3">

                        <div>

                            <h2 class="h5 fw-bold mb-2">
                                ¿Necesitas más información?
                            </h2>

                            <p class="text-secondary mb-0">
                                Consulta los medios de contacto
                                oficiales del CBTa No. 5.
                            </p>

                        </div>

                        <a
                            href="contacto.php"
                            class="btn btn-success"
                        >
                            Contacto
                        </a>

                    </div>

                </div>

            </section>

        <?php endif; ?>

    </div>

</main>

<?php
require __DIR__ . '/../includes/footer.php';
?>
