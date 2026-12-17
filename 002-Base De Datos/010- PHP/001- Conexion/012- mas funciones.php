<?php

// conexion con la base de datos

$db = new SQLite3(__DIR__ . '/agenda.db');

// dias de la semana

$dias = [
    'lunes',
    'martes',
    'miércoles',
    'jueves',
    'viernes',
    'sábado',
    'domingo'
];


// guardar o eliminar eventos

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? '';

    // eliminar un evento

    if ($accion === 'eliminar') {

        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            $consulta = $db->prepare(
                'DELETE FROM eventos WHERE id = :id'
            );

            $consulta->bindValue(':id', $id, SQLITE3_INTEGER);
            $consulta->execute();
        }

        header('Location: 012- mas funciones.php');
        exit;
    }


    // añadir o editar un evento

    if ($accion === 'guardar' || $accion === 'editar') {

        $id = (int)($_POST['id'] ?? 0);
        $dia = $_POST['dia'] ?? '';
        $inicio = (int)($_POST['inicio'] ?? -1);
        $final = (int)($_POST['final'] ?? -1);
        $nombre = trim($_POST['nombre'] ?? '');
        $color = $_POST['color'] ?? '#a78bfa';

        // comprobar que los datos sean correctos

        $diaValido = in_array($dia, $dias, true);

        $horasValidas = $inicio >= 0 && $inicio <= 23
            && $final > $inicio && $final <= 24;

        $colorValido = preg_match('/^#[0-9a-fA-F]{6}$/', $color);

        if ($diaValido && $horasValidas && $colorValido && $nombre !== '') {

            // guardar un evento nuevo

            if ($accion === 'guardar') {

                $consulta = $db->prepare(
                    'INSERT INTO eventos
                    (diadelasemana, horainicio, horafinal, nombre, color)
                    VALUES (:dia, :inicio, :final, :nombre, :color)'
                );

            } else {

                // modificar un evento

                $consulta = $db->prepare(
                    'UPDATE eventos SET
                    diadelasemana = :dia,
                    horainicio = :inicio,
                    horafinal = :final,
                    nombre = :nombre,
                    color = :color
                    WHERE id = :id'
                );

                $consulta->bindValue(':id', $id, SQLITE3_INTEGER);
            }

            $consulta->bindValue(':dia', $dia, SQLITE3_TEXT);
            $consulta->bindValue(':inicio', (string)$inicio, SQLITE3_TEXT);
            $consulta->bindValue(':final', (string)$final, SQLITE3_TEXT);
            $consulta->bindValue(':nombre', $nombre, SQLITE3_TEXT);
            $consulta->bindValue(':color', $color, SQLITE3_TEXT);

            $consulta->execute();
        }

        header('Location: 010-supercalendario.php');
        exit;
    }
}


// mostrar los eventos guardados

$resultado = $db->query(
    'SELECT * FROM eventos ORDER BY horainicio ASC'
);

$eventos = [];

while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {

    $dia = $fila['diadelasemana'];
    $hora = (int)$fila['horainicio'];

    $eventos[$dia][$hora][] = $fila;
}


// funcion para mostrar los datos de forma segura

function escapar($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi calendario semanal</title>

    <style>

        /* estilos generales */

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f7f5fc;
            color: #39334b;
        }

        .contenedor {
            max-width: 1500px;
            margin: auto;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
            color: #5b438c;
            font-size: 30px;
        }

        .subtitulo {
            color: #8b849b;
            margin: 0;
        }

        .boton {
            border: none;
            border-radius: 12px;
            padding: 13px 20px;
            background: #8b6bc1;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .boton:hover {
            background: #7251a9;
            transform: translateY(-2px);
        }


        /* diseño del calendario */

        .calendario-contenedor {
            background: white;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 5px 25px rgba(80, 60, 120, 0.08);
            overflow-x: auto;
        }

        .calendario {
            display: grid;
            grid-template-columns: 65px repeat(7, minmax(125px, 1fr));
            min-width: 1000px;
        }

        .cabecera {
            background: #eee8f8;
            color: #654b96;
            padding: 15px 5px;
            text-align: center;
            font-weight: bold;
            border-bottom: 1px solid #ded5ed;
        }

        .hora-cabecera {
            background: #eee8f8;
            border-bottom: 1px solid #ded5ed;
        }

        .hora {
            height: 58px;
            padding: 5px;
            text-align: center;
            font-size: 12px;
            color: #958ba6;
            border-bottom: 1px solid #eeeaf4;
        }

        .casilla {
            height: 58px;
            border-left: 1px solid #eeeaf4;
            border-bottom: 1px solid #eeeaf4;
            position: relative;
            cursor: pointer;
            background: white;
        }

        .casilla:hover {
            background: #faf8ff;
        }


        /* diseño de los eventos */

        .evento {
            position: absolute;
            top: 3px;
            left: 3px;
            width: calc(100% - 6px);
            padding: 7px;
            border: none;
            border-left: 4px solid #7655ad;
            border-radius: 7px;
            color: #45365f;
            text-align: left;
            cursor: pointer;
            z-index: 5;
            overflow: hidden;
            font-size: 12px;
        }

        .evento strong {
            display: block;
            margin-bottom: 4px;
            overflow-wrap: anywhere;
        }

        .evento span {
            font-size: 11px;
        }

        .evento:hover {
            filter: brightness(0.96);
        }


        /* ventana para añadir y editar eventos */

        .modal {
            display: none;
            position: fixed;
            z-index: 20;
            inset: 0;
            background: rgba(40, 30, 60, 0.45);
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .modal-contenido {
            background: white;
            width: 100%;
            max-width: 430px;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }

        .modal-contenido h2 {
            color: #654b96;
            margin-top: 0;
        }

        .cerrar {
            float: right;
            border: none;
            background: none;
            font-size: 25px;
            color: #9287a5;
            cursor: pointer;
        }


        /* campos del formulario */

        .campo {
            margin-bottom: 15px;
        }

        .campo label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: bold;
            color: #5b526b;
        }

        .campo input,
        .campo select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ded7e9;
            border-radius: 9px;
            font-size: 14px;
            background: white;
        }

        .campo input:focus,
        .campo select:focus {
            outline: 2px solid #c7b5e7;
        }

        .acciones {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .acciones button {
            flex: 1;
        }

        .boton-secundario {
            background: #eeeaf5;
            color: #655b75;
        }

        .boton-secundario:hover {
            background: #ded5ed;
        }

        .boton-eliminar {
            background: #f8e6e9;
            color: #a33e52;
        }

        .boton-eliminar:hover {
            background: #f1d0d7;
        }


        /* adaptar el calendario a moviles */

        @media (max-width: 600px) {

            body {
                padding: 15px;
            }

            h1 {
                font-size: 24px;
            }

        }

    </style>

</head>

<body>

<div class="contenedor">

    <header>

        <div>
            <h1>Mi calendario semanal</h1>

            <p class="subtitulo">
                Organiza tus actividades y planifica tu semana.
            </p>
        </div>

        <button class="boton" type="button" onclick="nuevoEvento()">
            + Añadir evento
        </button>

    </header>


    <!-- calendario semanal -->

    <div class="calendario-contenedor">

        <div class="calendario">

            <div class="hora-cabecera"></div>

            <?php foreach ($dias as $dia): ?>

                <div class="cabecera">
                    <?= ucfirst(escapar($dia)) ?>
                </div>

            <?php endforeach; ?>


            <?php for ($hora = 0; $hora < 24; $hora++): ?>

                <div class="hora">
                    <?= sprintf('%02d:00', $hora) ?>
                </div>

                <?php foreach ($dias as $dia): ?>

                    <div class="casilla"
                         data-dia="<?= escapar($dia) ?>"
                         data-hora="<?= $hora ?>"
                         onclick="nuevaCasilla(this)">

                        <?php if (isset($eventos[$dia][$hora])): ?>

                            <?php foreach ($eventos[$dia][$hora] as $evento): ?>

                                <?php

                                $duracion = max(
                                    1,
                                    (int)$evento['horafinal'] - (int)$evento['horainicio']
                                );

                                $altura = ($duracion * 58) - 6;

                                ?>

                                <button
                                    type="button"
                                    class="evento"
                                    style="
                                        background: <?= escapar($evento['color']) ?>33;
                                        border-left-color: <?= escapar($evento['color']) ?>;
                                        height: <?= $altura ?>px;
                                    "
                                    data-id="<?= (int)$evento['id'] ?>"
                                    data-dia="<?= escapar($evento['diadelasemana']) ?>"
                                    data-inicio="<?= (int)$evento['horainicio'] ?>"
                                    data-final="<?= (int)$evento['horafinal'] ?>"
                                    data-nombre="<?= escapar($evento['nombre']) ?>"
                                    data-color="<?= escapar($evento['color']) ?>"
                                    onclick="editarEvento(this, event)">

                                    <strong>
                                        <?= escapar($evento['nombre']) ?>
                                    </strong>

                                    <span>
                                        <?= sprintf('%02d:00', (int)$evento['horainicio']) ?>
                                        -
                                        <?= sprintf('%02d:00', (int)$evento['horafinal']) ?>
                                    </span>

                                </button>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php endfor; ?>

        </div>

    </div>

</div>


<!-- formulario de eventos -->

<div class="modal" id="modal">

    <div class="modal-contenido">

        <button class="cerrar" type="button" onclick="cerrarModal()">
            &times;
        </button>

        <h2 id="tituloModal">Añadir evento</h2>

        <form method="POST" id="formulario">

            <input type="hidden" name="accion" id="accion" value="guardar">
            <input type="hidden" name="id" id="id">

            <div class="campo">

                <label for="nombre">Nombre del evento</label>

                <input type="text"
                       name="nombre"
                       id="nombre"
                       placeholder="Ej. Estudiar programación"
                       maxlength="150"
                       required>

            </div>


            <div class="campo">

                <label for="dia">Día</label>

                <select name="dia" id="dia" required>

                    <?php foreach ($dias as $dia): ?>

                        <option value="<?= escapar($dia) ?>">
                            <?= ucfirst(escapar($dia)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="campo">

                <label for="inicio">Hora de inicio</label>

                <input type="number"
                       name="inicio"
                       id="inicio"
                       min="0"
                       max="23"
                       required>

            </div>


            <div class="campo">

                <label for="final">Hora de finalización</label>

                <input type="number"
                       name="final"
                       id="final"
                       min="1"
                       max="24"
                       required>

            </div>


            <div class="campo">

                <label for="color">Color del evento</label>

                <input type="color"
                       name="color"
                       id="color"
                       value="#a78bfa">

            </div>


            <div class="acciones">

                <button class="boton boton-secundario"
                        type="button"
                        onclick="cerrarModal()">

                    Cancelar

                </button>

                <button class="boton" type="submit">
                    Guardar evento
                </button>

            </div>

        </form>


        <!-- boton para eliminar eventos -->

        <form method="POST"
              id="formEliminar"
              onsubmit="return confirm('¿Seguro que quieres eliminar este evento?')">

            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id" id="idEliminar">

            <div class="acciones" id="zonaEliminar" style="display:none;">

                <button class="boton boton-eliminar" type="submit">
                    Eliminar evento
                </button>

            </div>

        </form>

    </div>

</div>


<script>

// abrir el formulario para crear un evento

const modal = document.getElementById('modal');

function nuevoEvento() {

    document.getElementById('formulario').reset();

    document.getElementById('tituloModal').textContent = 'Añadir evento';

    document.getElementById('accion').value = 'guardar';
    document.getElementById('id').value = '';

    document.getElementById('dia').value = 'lunes';
    document.getElementById('inicio').value = 8;
    document.getElementById('final').value = 9;
    document.getElementById('color').value = '#a78bfa';

    document.getElementById('zonaEliminar').style.display = 'none';

    modal.style.display = 'flex';

}


// añadir un evento desde una casilla del calendario

function nuevaCasilla(casilla) {

    nuevoEvento();

    const dia = casilla.dataset.dia;
    const hora = parseInt(casilla.dataset.hora);

    document.getElementById('dia').value = dia;
    document.getElementById('inicio').value = hora;
    document.getElementById('final').value = Math.min(hora + 1, 24);

}


// editar un evento existente

function editarEvento(boton, evento) {

    evento.stopPropagation();

    document.getElementById('tituloModal').textContent = 'Editar evento';

    document.getElementById('accion').value = 'editar';
    document.getElementById('id').value = boton.dataset.id;

    document.getElementById('nombre').value = boton.dataset.nombre;
    document.getElementById('dia').value = boton.dataset.dia;
    document.getElementById('inicio').value = boton.dataset.inicio;
    document.getElementById('final').value = boton.dataset.final;
    document.getElementById('color').value = boton.dataset.color;

    document.getElementById('idEliminar').value = boton.dataset.id;

    document.getElementById('zonaEliminar').style.display = 'flex';

    modal.style.display = 'flex';

}


// cerrar el formulario

function cerrarModal() {

    modal.style.display = 'none';

}


// cerrar al pulsar fuera de la ventana

modal.addEventListener('click', function(evento) {

    if (evento.target === modal) {
        cerrarModal();
    }

});

</script>

</body>
</html>

<?php

// cerrar la base de datos

$db->close();

?>

