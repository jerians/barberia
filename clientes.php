<?php
// registro y ficha de clientes

session_start();
require_once "funciones.php";
revisarLogin();

$clientes = clientes($conexion);
$citas    = citas($conexion);

// modo editar: clientes.php?editar=2 (-1 = cliente nuevo)
$editado = null;
if (isset($_GET["editar"])) {
    $editado = buscar($clientes, $_GET["editar"]);
}
if ($editado == null) {
    $editado = array("Id" => -1, "Nombre" => "", "Telefono" => "", "Preferencias" => "");
}

require "encabezado.php";
?>

<!-- formulario -->
<section>
    <h2><?php if ($editado["Id"] == -1) { echo "Nuevo cliente"; } else { echo "Editar cliente"; } ?></h2>
    <form method="post" action="procesar.php" onsubmit="return validarCliente()">
        <input type="hidden" name="accion" value="guardar_cliente">
        <input type="hidden" name="id" value="<?php echo $editado["Id"]; ?>">

        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($editado["Nombre"]); ?>">

        <label for="telefono">Teléfono (8888-8888)</label>
        <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($editado["Telefono"]); ?>">

        <label for="preferencias">Preferencias</label>
        <textarea id="preferencias" name="preferencias" rows="3"><?php echo htmlspecialchars($editado["Preferencias"]); ?></textarea>

        <p id="error_cliente" class="error"></p>
        <button type="submit">Guardar cliente</button>
        <?php if ($editado["Id"] != -1) { echo "<a href='clientes.php'>Cancelar edición</a>"; } ?>
    </form>
</section>

<!-- lista de clientes -->
<section>
    <h2>Clientes registrados</h2>
    <table>
        <tr><th>Nombre</th><th>Teléfono</th><th>Desde</th><th></th></tr>
        <?php
        for ($i = 0; $i < count($clientes); $i++) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($clientes[$i]["Nombre"]) . "</td>";
            echo "<td>" . htmlspecialchars($clientes[$i]["Telefono"]) . "</td>";
            echo "<td>" . $clientes[$i]["Registro"] . "</td>";
            $id = $clientes[$i]["Id"];
            echo "<td><a href='clientes.php?ver=$id'>Ver ficha</a> | <a href='clientes.php?editar=$id'>Editar</a> "
                . botonEliminar("eliminar_cliente", $id) . "</td>";
            echo "</tr>";
        }
        ?>
    </table>
</section>

<!-- ficha e historial -->
<?php
// solo se muestra si viene clientes.php?ver=numero
if (isset($_GET["ver"]) && buscar($clientes, $_GET["ver"]) != null) {
    $cliente = buscar($clientes, $_GET["ver"]);

    echo "<section>";
    echo "<h2>Ficha de " . htmlspecialchars($cliente["Nombre"]) . "</h2>";
    echo "<p>Teléfono: " . htmlspecialchars($cliente["Telefono"]) . "</p>";
    echo "<p>Preferencias: " . htmlspecialchars($cliente["Preferencias"]) . "</p>";

    echo "<table>";
    echo "<tr><th>Fecha</th><th>Servicio</th><th>Barbero</th><th>Estado</th></tr>";

    $visitas = 0;
    $total = 0;
    for ($i = 0; $i < count($citas); $i++) {
        if ($citas[$i]["id_cliente"] == $cliente["Id"]) {
            echo "<tr>";
            echo "<td>" . $citas[$i]["Fecha"] . "</td>";
            echo "<td>" . $citas[$i]["Servicio"] . "</td>";
            echo "<td>" . $citas[$i]["Barbero"] . "</td>";
            echo "<td>" . $citas[$i]["Estado"] . "</td>";
            echo "</tr>";

            // solo las finalizadas se pagaron
            if ($citas[$i]["Estado"] == "Finalizada") {
                $visitas++;
                $total = $total + $citas[$i]["Precio"];
            }
        }
    }
    echo "</table>";

    echo "<p>Visitas: $visitas | Total pagado: " . colones($total) . "</p>";
    echo "<a href='clientes.php'>Cerrar ficha</a>";
    echo "</section>";
}
?>

<?php require "pie.php"; ?>