<?php
require_once "conexion.php";

// la agenda se maneja en bloques de 30 minutos
$horas = array("08:00", "08:30", "09:00", "09:30", "10:00", "10:30", "11:00", "11:30",
               "12:00", "12:30", "13:00", "13:30", "14:00", "14:30", "15:00", "15:30",
               "16:00", "16:30", "17:00", "17:30");

// la fecha de hoy se le pide a MySQL
function fechaHoy($conexion)
{
    $fila = lista($conexion, "SELECT CURDATE() AS hoy");
    return $fila[0]["hoy"];
}

// fechaHace($conexion, 6) = la fecha de hace 6 dias
function fechaHace($conexion, $dias)
{
    return date("Y-m-d", strtotime(fechaHoy($conexion) . " -" . $dias . " days"));
}

// hora en que termina un servicio, ej: horaFin("10:00", 30) = "10:30"
function horaFin($hora, $duracion)
{
    return date("H:i", strtotime($hora) + $duracion * 60);
}

// si no hay usuario en la sesion, vuelve al login
function revisarLogin()
{
    if (!isset($_SESSION["usuario"])) {
        header("Location: login.php");
        exit;
    }
}

// pasa el resultado de un SELECT a un arreglo
function lista($conexion, $sql)
{
    $resultado = $conexion->query($sql);
    $filas = array();
    while ($fila = $resultado->fetch_assoc()) {
        array_push($filas, $fila);
    }
    return $filas;
}

// listas de cada tabla 
function clientes($conexion)
{
    return lista($conexion, "SELECT id_cliente AS Id, nombre AS Nombre, telefono AS Telefono,
                             fecha_registro AS Registro, preferencias AS Preferencias
                             FROM clientes ORDER BY nombre");
}

function barberos($conexion)
{
    return lista($conexion, "SELECT id_barbero AS Id, nombre AS Nombre FROM barberos ORDER BY nombre");
}

function servicios($conexion)
{
    return lista($conexion, "SELECT id_servicio AS Id, nombre AS Nombre, precio AS Precio, duracion AS Duracion FROM servicios");
}

function productos($conexion)
{
    return lista($conexion, "SELECT id_producto AS Id, nombre AS Nombre, categoria AS Categoria,
                             precio_compra AS Compra, precio_venta AS Venta, cantidad AS Cantidad,
                             stock_minimo AS Minimo
                             FROM productos ORDER BY nombre");
}

function movimientos($conexion)
{
    return lista($conexion, "SELECT id_movimiento AS Id, fecha AS Fecha, tipo AS Tipo,
                             descripcion AS Descripcion, monto AS Monto
                             FROM movimientos ORDER BY fecha DESC, id_movimiento DESC");
}

// citas con el nombre del cliente, barbero y servicio
function citas($conexion)
{
    $citas = lista($conexion, "SELECT id_cita AS Id, id_cliente, id_barbero, id_servicio,
                               fecha AS Fecha, hora AS Hora, estado AS Estado
                               FROM citas ORDER BY fecha, hora");
    $clientes  = clientes($conexion);
    $barberos  = barberos($conexion);
    $servicios = servicios($conexion);

    // a cada cita se le agregan los nombres buscando por su id
    for ($i = 0; $i < count($citas); $i++) {
        $cliente  = buscar($clientes, $citas[$i]["id_cliente"]);
        $barbero  = buscar($barberos, $citas[$i]["id_barbero"]);
        $servicio = buscar($servicios, $citas[$i]["id_servicio"]);

        $citas[$i]["Cliente"]  = $cliente["Nombre"];
        $citas[$i]["Barbero"]  = $barbero["Nombre"];
        $citas[$i]["Servicio"] = $servicio["Nombre"];
        $citas[$i]["Precio"]   = $servicio["Precio"];
        $citas[$i]["Duracion"] = $servicio["Duracion"];
    }
    return $citas;
}

// guarda un mensaje para la siguiente pagina ("exito" o "error")
function mensaje($tipo, $texto)
{
    $_SESSION["mensaje"] = array("Tipo" => $tipo, "Texto" => $texto);
}

// muestra el mensaje y lo borra para que no se repita
function mostrarMensaje()
{
    if (isset($_SESSION["mensaje"])) {
        echo "<p class='" . $_SESSION["mensaje"]["Tipo"] . "'>";
        echo htmlspecialchars($_SESSION["mensaje"]["Texto"]);
        echo "</p>";
        unset($_SESSION["mensaje"]);
    }
}

function colones($monto)
{
    return "₡" . $monto;
}

// busca una fila por su Id dentro de una lista, o null si no existe
function buscar($lista, $id)
{
    for ($i = 0; $i < count($lista); $i++) {
        if ($lista[$i]["Id"] == $id) {
            return $lista[$i];
        }
    }
    return null;
}

// formulario pequeno con el boton Eliminar 
function botonEliminar($accion, $id)
{
    return "<form method='post' action='procesar.php' class='en-linea'
                  onsubmit=\"return confirm('¿Desea eliminar este registro?')\">
                <input type='hidden' name='accion' value='$accion'>
                <input type='hidden' name='id' value='$id'>
                <button type='submit' class='peligro'>Eliminar</button>
            </form>";
}

// revisa que la nueva cita no choque con otra del mismo barbero
// cada cita ocupa desde su hora hasta su hora + la duracion del servicio
// $idEditada = -1 si la cita es nueva
function barberoLibre($conexion, $barbero, $servicio, $fecha, $hora, $idEditada)
{
    $nuevo  = buscar(servicios($conexion), $servicio);
    $inicio = strtotime($hora);
    $fin    = $inicio + $nuevo["Duracion"] * 60;

    $citas = citas($conexion);
    for ($i = 0; $i < count($citas); $i++) {
        $otra = $citas[$i];
        if ($otra["id_barbero"] == $barbero && $otra["Fecha"] == $fecha
            && $otra["Estado"] != "Cancelada" && $otra["Id"] != $idEditada) {

            $inicio2 = strtotime($otra["Hora"]);
            $fin2    = $inicio2 + $otra["Duracion"] * 60;

            // dos horarios chocan si uno empieza antes de que el otro termine
            if ($inicio < $fin2 && $inicio2 < $fin) {
                return false;
            }
        }
    }
    return true;
}

// opciones de un select con una lista de textos (horas, categorias)
function opciones($lista, $elegida)
{
    for ($i = 0; $i < count($lista); $i++) {
        if ($lista[$i] == $elegida) {
            echo "<option value='$lista[$i]' selected>$lista[$i]</option>";
        } else {
            echo "<option value='$lista[$i]'>$lista[$i]</option>";
        }
    }
}

// opciones de un select con filas que tienen Id y Nombre (clientes, barberos, productos)
function opcionesId($lista, $elegida)
{
    for ($i = 0; $i < count($lista); $i++) {
        $id     = $lista[$i]["Id"];
        $nombre = htmlspecialchars($lista[$i]["Nombre"]);
        if ($id == $elegida) {
            echo "<option value='$id' selected>$nombre</option>";
        } else {
            echo "<option value='$id'>$nombre</option>";
        }
    }
}