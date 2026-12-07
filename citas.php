<?php
// agenda de citas

session_start();
require_once "funciones.php";
revisarLogin();

$hoy = fechaHoy($conexion);
$citas     = citas($conexion);
$servicios = servicios($conexion);

// solo productos de venta con existencias
$productosVenta = array();
$productos = productos($conexion);
for ($i = 0; $i < count($productos); $i++) {
    if ($productos[$i]["Categoria"] == "Venta" && $productos[$i]["Cantidad"] > 0) {
        array_push($productosVenta, $productos[$i]);
    }
}

// modo editar: citas.php?editar=2 (-1 = cita nueva)
$id       = -1;
$cliente  = "";
$servicio = "";
$barbero  = "";
$fecha    = $hoy;
$hora     = "";

if (isset($_GET["editar"]) && buscar($citas, $_GET["editar"]) != null) {
    $cita     = buscar($citas, $_GET["editar"]);
    $id       = $cita["Id"];
    $cliente  = $cita["id_cliente"];
    $servicio = $cita["id_servicio"];
    $barbero  = $cita["id_barbero"];
    $fecha    = $cita["Fecha"];
    $hora     = $cita["Hora"];
}

// dia que se muestra en la agenda
$diaAgenda = $hoy;
if (isset($_GET["dia"]) && $_GET["dia"] != "") {
    $diaAgenda = $_GET["dia"];
}

require "encabezado.php";
?>

<!-- formulario de cita -->
<section>
    <?php
    if ($id == -1) {
        echo "<h2>Nueva cita</h2>";
    } else {
        echo "<h2>Editar cita N° $id</h2>";
    }
    ?>

    <form method="post" action="procesar.php" onsubmit="return validarCita()">
        <input type="hidden" name="accion" value="guardar_cita">
        <input type="hidden" id="id_cita" name="id" value="<?php echo $id; ?>">

        <label for="cliente">Cliente</label>
        <select id="cliente" name="cliente">
            <option value="">Seleccione</option>
            <?php opcionesId(clientes($conexion), $cliente); ?>
        </select>

        <label for="servicio">Servicio</label>
        <select id="servicio" name="servicio" onchange="revisarDisponibilidad()">
            <option value="">Seleccione</option>
            <?php
            foreach ($servicios as $s) {
                $elegido = "";
                if ($s["Id"] == $servicio) {
                    $elegido = "selected";
                }
                echo "<option value='" . $s["Id"] . "' $elegido>" . $s["Nombre"] . " - " . colones($s["Precio"]) . " - " . $s["Duracion"] . " min</option>";
            }
            ?>
        </select>

        <label for="barbero">Barbero</label>
        <select id="barbero" name="barbero" onchange="revisarDisponibilidad()">
            <option value="">Seleccione</option>
            <?php opcionesId(barberos($conexion), $barbero); ?>
        </select>

        <label for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" value="<?php echo $fecha; ?>" onchange="revisarDisponibilidad()">

        <label for="hora">Hora</label>
        <select id="hora" name="hora" onchange="revisarDisponibilidad()">
            <option value="">Seleccione</option>
            <?php opciones($horas, $hora); ?>
        </select>

        <!-- aqui fetch avisa si el barbero esta libre u ocupado -->
        <p id="disponibilidad"></p>
        <p id="error_cita" class="error"></p>
        <button type="submit">Guardar cita</button>
        <?php
        if ($id != -1) {
            echo "<a href='citas.php'>Cancelar edición</a>";
        }
        ?>
    </form>
</section>

<!-- agenda del dia -->
<section>
    <h2>Agenda del <?php echo $diaAgenda; ?></h2>

    <form method="get" action="citas.php">
        <input type="date" name="dia" value="<?php echo $diaAgenda; ?>">
        <button type="submit">Ver día</button>
    </form>

    <table>
        <tr>
            <th>N°</th><th>Hora</th><th>Cliente</th><th>Servicio</th><th>Barbero</th><th>Estado</th><th></th>
        </tr>
        <?php
        $cantidad = 0;
        for ($i = 0; $i < count($citas); $i++) {
            if ($citas[$i]["Fecha"] == $diaAgenda) {
                $cantidad++;
                echo "<tr>";
                echo "<td>" . $citas[$i]["Id"] . "</td>";
                echo "<td>" . $citas[$i]["Hora"] . " - " . horaFin($citas[$i]["Hora"], $citas[$i]["Duracion"]) . "</td>";
                echo "<td>" . htmlspecialchars($citas[$i]["Cliente"]) . "</td>";
                echo "<td>" . $citas[$i]["Servicio"] . "</td>";
                echo "<td>" . $citas[$i]["Barbero"] . "</td>";
                echo "<td>" . $citas[$i]["Estado"] . "</td>";

                if ($citas[$i]["Estado"] == "Pendiente") {
                    echo "<td><a href='citas.php?editar=" . $citas[$i]["Id"] . "'>Editar</a></td>";
                } else {
                    echo "<td></td>";
                }
                echo "</tr>";
            }
        }
        if ($cantidad == 0) {
            echo "<tr><td colspan='7'>No hay citas este día.</td></tr>";
        }
        ?>
    </table>
</section>

<!-- cobrar o cancelar -->
<section>
    <h2>Cobrar o cancelar una cita</h2>
    <p>Al cobrar, el dinero se registra en Finanzas y el producto vendido se descuenta del Inventario.</p>

    <form method="post" action="procesar.php">
        <label for="posicion_cita">Cita pendiente</label>
        <select id="posicion_cita" name="id">
            <option value="">Seleccione</option>
            <?php
            for ($i = 0; $i < count($citas); $i++) {
                if ($citas[$i]["Estado"] == "Pendiente") {
                    echo "<option value='" . $citas[$i]["Id"] . "'>N° " . $citas[$i]["Id"] . " - " . htmlspecialchars($citas[$i]["Cliente"])
                        . " - " . $citas[$i]["Fecha"] . " " . $citas[$i]["Hora"] . "</option>";
                }
            }
            ?>
        </select>

        <label for="producto">Producto vendido (opcional)</label>
        <select id="producto" name="producto">
            <option value="">Ninguno</option>
            <?php opcionesId($productosVenta, ""); ?>
        </select>

        <!-- cada boton envia su propio valor en "accion" -->
        <button type="submit" name="accion" value="cobrar_cita">Cobrar</button>
        <button type="submit" name="accion" value="cancelar_cita">Cancelar cita</button>
    </form>
</section>

<?php require "pie.php"; ?>