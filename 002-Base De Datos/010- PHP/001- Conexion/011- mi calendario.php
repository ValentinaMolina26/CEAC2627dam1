<?php

// conexion con la bases de datos

$basededatos = new SQLite3('agenda.db');

// Días de la semana

$diasdelasemana = [
    'lunes',
    'martes',
    'miércoles',
    'jueves',
    'viernes',
    'sábado',
    'domingo'
];

//  variables para los errores
$error = '';

// procesar nuevos eventos

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $dia = $_POST['diadelasemana'] ?? '';
    $inicio = filter_var($_POST['horainicio'] ?? '', FILTER_VALIDATE_INT);
    $final = filter_var($_POST['horafinal'] ?? '', FILTER_VALIDATE_INT);
    $nombre = trim($_POST['nombre'] ?? '');
    $color = $_POST['color'] ?? '';

    // validar los datos

    if (
        in_array($dia, $diasdelasemana, true) &&
        $inicio !== false &&
        $final !== false &&
        $inicio >= 0 &&
        $inicio <= 23 &&
        $final >= 1 &&
        $final <= 24 &&
        $final > $inicio &&
        $nombre !== '' &&
        preg_match('/^#[0-9a-fA-F]{6}$/', $color)
    ) {

        // Preparar la consulta

        $consulta = $basededatos->prepare("
            INSERT INTO eventos (
                diadelasemana,
                horainicio,
                horafinal,
                nombre,
                color
            )
            VALUES (
                :dia,
                :inicio,
                :final,
                :nombre,
                :color
            )
        ");

        $consulta->bindValue(':dia', $dia, SQLITE3_TEXT);
        $consulta->bindValue(':inicio', (string)$inicio, SQLITE3_TEXT);
        $consulta->bindValue(':final', (string)$final, SQLITE3_TEXT);
        $consulta->bindValue(':nombre', $nombre, SQLITE3_TEXT);
        $consulta->bindValue(':color', $color, SQLITE3_TEXT);

        $resultado = $consulta->execute();

        if ($resultado !== false) {

            $resultado->finalize();
            $consulta->close();
            $basededatos->close();

            // Evitar duplicar eventos al recargar

            header("Location: " . $_SERVER['SCRIPT_NAME']);
            exit;

        } else {

            $error = "No se ha podido guardar el evento.";

        }

    } else {

        $error = "Comprueba los datos del evento.";

    }

}

// recuperar los eventos

$eventos = [];

$resultado = $basededatos->query("SELECT * FROM eventos");

while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {

    $eventos[$fila['diadelasemana']][$fila['horainicio']][] = $fila;

}

$resultado->finalize();

?>

<!doctype html>
<html lang="es">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Mi calendario semanal</title>

    <style>

        /* DISEÑO GENERAL */

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f3efff;
            padding: 35px 20px;
            color: #39334f;
        }

        main {
            width: 100%;
            max-width: 1500px;
            min-height: 85vh;
            margin: auto;
            padding: 30px;
            background: white;
            border-radius: 22px;
            box-shadow: 0 10px 40px rgba(90, 65, 140, 0.10);
        }

        /* ENCABEZADO */

        .encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .encabezado h1 {
            margin: 0 0 8px;
            color: #57418c;
            font-size: 30px;
        }

        .encabezado p {
            margin: 0;
            color: #9990aa;
            font-size: 14px;
        }

        .etiqueta {
            background: #f0eaff;
            color: #7654b5;
            padding: 10px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: bold;
        }

        /* CALENDARIO */

        .semana {
            display: flex;
            gap: 7px;
            width: 100%;
            height: 75vh;
            min-height: 550px;
        }

        section article {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            color: #66558c;
        }

        /* NOMBRE DE LOS DÍAS */

        .nombre-dia {
            height: 38px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f3efff;
            border-radius: 9px;
            margin-bottom: 8px;
            text-transform: capitalize;
        }

        /* CELDAS Y HORAS */

        section article .celda {
            position: relative;
            flex: 1;
            min-height: 0;
            padding: 3px;
            text-align: left;
            font-size: 9px;
            font-weight: normal;
            color: #a39bb4;
            background: #fcfbff;
            border-top: 1px solid #eeeaf5;
            cursor: pointer;
            transition: background 0.2s;
        }

        section article .celda:hover {
            background: #f0eaff;
        }

        section article:nth-child(6) .celda,
        section article:nth-child(7) .celda {
            background: #faf8ff;
        }

        section article .celda:hover::after {
            content: "+";
            position: absolute;
            right: 7px;
            top: 50%;
            transform: translateY(-50%);
            color: #805acb;
            font-size: 17px;
            font-weight: bold;
        }

        /* EVENTOS */

        aside {
            position: absolute;
            top: 0;
            left: 30px;
            right: 3px;
            z-index: 1;
            padding: 4px 6px;
            border-radius: 6px;
            color: white;
            font-size: 10px;
            font-weight: bold;
            text-align: left;
            display: flex;
            align-items: center;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.08);
            transition: filter 0.2s;
            cursor: pointer;
        }

        aside:hover {
            filter: brightness(1.1);
            z-index: 2;
        }

        /* VENTANA PARA CREAR EVENTOS */

        dialog {
            border: none;
            border-radius: 18px;
            padding: 30px;
            width: 430px;
            max-width: calc(100vw - 35px);
            box-shadow: 0 20px 80px rgba(50,30,90,0.25);
            color: #39334f;
        }

        dialog::backdrop {
            background: rgba(40,25,70,0.45);
            backdrop-filter: blur(4px);
        }

        dialog h2 {
            margin: 0 0 8px;
            color: #674b9e;
            font-size: 24px;
        }

        .descripcion {
            color: #9990aa;
            font-size: 13px;
            margin-bottom: 25px;
        }

        dialog form {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        dialog label {
            font-size: 13px;
            font-weight: bold;
            margin-top: 8px;
            color: #55496e;
        }

        dialog input,
        dialog select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e3dcef;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            background: #fcfbff;
            outline: none;
        }

        dialog input:focus,
        dialog select:focus {
            border-color: #9674d0;
            box-shadow: 0 0 0 3px #f0eaff;
        }

        dialog input[type="color"] {
            height: 45px;
            padding: 4px;
            cursor: pointer;
        }

        .horas {
            display: flex;
            gap: 15px;
        }

        .horas > div {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .botones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        button {
            padding: 12px 20px;
            border: none;
            border-radius: 9px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }

        .cancelar {
            background: #f0edf5;
            color: #655b75;
        }

        .cancelar:hover {
            background: #e3dcef;
        }

        .guardar {
            background: #8060b7;
            color: white;
        }

        .guardar:hover {
            background: #67499e;
        }

        .cerrar {
            position: absolute;
            top: 12px;
            right: 12px;
            background: transparent;
            color: #9990aa;
            padding: 5px 10px;
            font-size: 22px;
        }

        .error {
            background: #fff0f0;
            color: #b83232;
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
        }

        /* PIE DEL CALENDARIO */

        .pie {
            margin-top: 20px;
            color: #a39bb4;
            font-size: 12px;
            text-align: center;
        }

        /* ADAPTACIÓN A PANTALLAS PEQUEÑAS */

        @media (max-width: 800px) {

            body {
                padding: 10px;
            }

            main {
                padding: 15px;
            }

            .encabezado {
                align-items: flex-start;
                flex-direction: column;
            }

            .encabezado h1 {
                font-size: 24px;
            }

            .semana {
                overflow-x: auto;
                height: 70vh;
                min-height: 500px;
                min-width: 750px;
            }

            main {
                overflow-x: auto;
            }

        }

    </style>

</head>

<body>

<main>

    <!-- ENCABEZADO -->

    <header class="encabezado">

        <div>

            <h1>Mi calendario semanal</h1>

            <p>Organiza tus actividades y aprovecha mejor tu tiempo.</p>

        </div>

        <div class="etiqueta">
            Mi planificación
        </div>

    </header>


    <!-- CALENDARIO -->

    <section class="semana" id="s1">

        <?php foreach ($diasdelasemana as $dia) { ?>

            <article>

                <div class="nombre-dia">
                    <?= htmlspecialchars($dia, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <?php for ($hora = 0; $hora <= 23; $hora++) { ?>

                    <div
                        class="celda"
                        data-dia="<?= htmlspecialchars($dia, ENT_QUOTES, 'UTF-8') ?>"
                        data-hora="<?= $hora ?>"
                    >

                        <?= $hora ?>:00

                        <?php

                        // COMPROBAR SI EXISTEN EVENTOS

                        if (isset($eventos[$dia][$hora])) {

                            foreach ($eventos[$dia][$hora] as $fila) {

                                $duracion = (int)$fila['horafinal']
                                          - (int)$fila['horainicio'];

                                // COMPROBAR EL COLOR

                                $color = preg_match(
                                    '/^#[0-9a-fA-F]{6}$/',
                                    $fila['color']
                                ) ? $fila['color'] : '#8060b7';

                                ?>

                                <aside
                                    style="
                                        background: <?= $color ?>;
                                        height: calc(<?= $duracion * 100 ?>% - 2px);
                                    "
                                    title="<?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                                    <?= htmlspecialchars(
                                        $fila['nombre'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </aside>

                                <?php

                            }

                        }

                        ?>

                    </div>

                <?php } ?>

            </article>

        <?php } ?>

    </section>


    <div class="pie">
        Cada semana es una nueva oportunidad para organizarte.
    </div>

</main>


<!-- ventana para crear -->

<dialog id="modal">

    <button type="button" class="cerrar" id="cerrar">
        &times;
    </button>

    <h2>Nuevo evento</h2>

    <p class="descripcion">
        Añade una actividad a tu calendario semanal.
    </p>


    <?php if ($error !== '') { ?>

        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php } ?>


    <form method="POST">

        <label for="diadelasemana">
            Día de la semana
        </label>

        <select name="diadelasemana" id="diadelasemana" required>

            <?php foreach ($diasdelasemana as $dia) { ?>

                <option value="<?= htmlspecialchars($dia, ENT_QUOTES, 'UTF-8') ?>">
                    <?= ucfirst($dia) ?>
                </option>

            <?php } ?>

        </select>


        <div class="horas">

            <div>

                <label for="horainicio">
                    Hora de inicio
                </label>

                <input
                    type="number"
                    min="0"
                    max="23"
                    name="horainicio"
                    id="horainicio"
                    required
                >

            </div>


            <div>

                <label for="horafinal">
                    Hora de finalización
                </label>

                <input
                    type="number"
                    min="1"
                    max="24"
                    name="horafinal"
                    id="horafinal"
                    required
                >

            </div>

        </div>


        <label for="nombre">
            Nombre del evento
        </label>

        <input
            type="text"
            name="nombre"
            id="nombre"
            placeholder="Ej. Clase de programación"
            maxlength="100"
            required
        >


        <label for="color">
            Color del evento
        </label>

        <input
            type="color"
            name="color"
            id="color"
            value="#9674d0"
        >


        <div class="botones">

            <button
                type="button"
                class="cancelar"
                id="cancelar"
            >
                Cancelar
            </button>

            <button type="submit" class="guardar">
                Guardar evento
            </button>

        </div>

    </form>

</dialog>


<script>

// seleccionar los elementos

let modal = document.querySelector("#modal");

let celdas = document.querySelectorAll(".celda");

let dia = document.querySelector("#diadelasemana");

let inicio = document.querySelector("#horainicio");

let final = document.querySelector("#horafinal");

let nombre = document.querySelector("#nombre");


// abrir el formulario al pulsar una celda

celdas.forEach(function(celda) {

    celda.onclick = function(evento) {

        // Si pulso un evento existente, no abro el formulario

        if (evento.target.closest("aside")) {
            return;
        }

        // Obtener el día y la hora seleccionados

        dia.value = this.dataset.dia;

        inicio.value = this.dataset.hora;

        // Duración inicial de una hora

        final.value = Number(this.dataset.hora) + 1;

        final.min = Number(inicio.value) + 1;

        // Limpiar el nombre

        nombre.value = "";

        // Abrir la ventana

        modal.showModal();

        nombre.focus();

    };

});


// validar la hora de finalizacion

inicio.oninput = function() {

    final.min = Number(inicio.value) + 1;

    if (Number(final.value) <= Number(inicio.value)) {

        final.value = Number(inicio.value) + 1;

    }

};


// Cerrar con el boton cancelar 

document.querySelector("#cancelar").onclick = function() {

    modal.close();

};


// cerrar con la x

document.querySelector("#cerrar").onclick = function() {

    modal.close();

};


// Cerrar al pulsar fuera de la ventana

modal.onclick = function(evento) {

    if (evento.target === modal) {

        modal.close();

    }

};


// volver a abrir el formulario si existe un error

<?php if ($error !== '') { ?>

    modal.showModal();

<?php } ?>

</script>

</body>
</html>

<?php

// cerrar la conexion


$basededatos->close();

?>

