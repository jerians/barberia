<?php
session_start();
require_once "funciones.php";
revisarLogin();

$productos = productos($conexion);

// modo editar: inventario.php?editar=2 (-1 = producto nuevo)
$editado = null;
if (isset($_GET["editar"])) {
    $editado = buscar($productos, $_GET["editar"]);
}
if ($editado == null) {
    $editado = array("Id" => -1, "Nombre" => "", "Categoria" => "", "Compra" => "",
                     "Venta" => "", "Cantidad" => "", "Minimo" => "");
}

require "encabezado.php";
?>

<!-- lista de productos -->
<section>
    <h2>Productos</h2>
    <table>
        <tr><th>Producto</th><th>Categoría</th><th>Compra</th><th>Venta</th><th>Cantidad</th><th>Mínimo</th><th>Estado</th><th></th></tr>
        <?php
        for ($i = 0; $i < count($productos); $i++) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($productos[$i]["Nombre"]) . "</td>";
            echo "<td>" . $productos[$i]["Categoria"] . "</td>";
            echo "<td>" . colones($productos[$i]["Compra"]) . "</td>";
            echo "<td>" . colones($productos[$i]["Venta"]) . "</td>";
            echo "<td>" . $productos[$i]["Cantidad"] . "</td>";
            echo "<td>" . $productos[$i]["Minimo"] . "</td>";

            if ($productos[$i]["Cantidad"] <= $productos[$i]["Minimo"]) {
                echo "<td class='error'>Stock bajo</td>";
            } else {
                echo "<td>Disponible</td>";
            }
            $id = $productos[$i]["Id"];
            echo "<td><a href='inventario.php?editar=$id'>Editar</a> " . botonEliminar("eliminar_producto", $id) . "</td>";
            echo "</tr>";
        }
        ?>
    </table>
</section>

<!-- nuevo producto -->
<section>
    <h2><?php if ($editado["Id"] == -1) { echo "Nuevo producto"; } else { echo "Editar producto"; } ?></h2>
    <form method="post" action="procesar.php" onsubmit="return validarProducto()">
        <input type="hidden" name="accion" value="guardar_producto">
        <input type="hidden" name="id" value="<?php echo $editado["Id"]; ?>">

        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($editado["Nombre"]); ?>">

        <label for="categoria">Categoría</label>
        <select id="categoria" name="categoria">
            <option value="">Seleccione</option>
            <?php opciones(array("Venta", "Uso interno"), $editado["Categoria"]); ?>
        </select>

        <label for="compra">Precio de compra</label>
        <input type="number" id="compra" name="compra" min="0" value="<?php echo $editado["Compra"]; ?>">

        <label for="venta">Precio de venta (0 si es de uso interno)</label>
        <input type="number" id="venta" name="venta" min="0" value="<?php echo $editado["Venta"]; ?>">

        <label for="cantidad">Cantidad</label>
        <input type="number" id="cantidad" name="cantidad" min="0" value="<?php echo $editado["Cantidad"]; ?>">

        <label for="minimo">Stock mínimo</label>
        <input type="number" id="minimo" name="minimo" min="0" value="<?php echo $editado["Minimo"]; ?>">

        <p id="error_producto" class="error"></p>
        <button type="submit">Guardar producto</button>
        <?php if ($editado["Id"] != -1) { echo "<a href='inventario.php'>Cancelar edición</a>"; } ?>
    </form>
</section>

<!-- entradas y salidas -->
<section>
    <h2>Actualizar existencias</h2>
    <form method="post" action="procesar.php" onsubmit="return validarExistencias()">
        <input type="hidden" name="accion" value="mover_existencias">

        <label for="producto_mov">Producto</label>
        <select id="producto_mov" name="producto">
            <option value="">Seleccione</option>
            <?php opcionesId($productos, ""); ?>
        </select>

        <p>
            <input type="radio" id="entrada" name="tipo" value="Entrada" checked>
            <label for="entrada" class="en-linea">Entrada (compra, se registra como gasto)</label>
            <br>
            <input type="radio" id="salida" name="tipo" value="Salida">
            <label for="salida" class="en-linea">Salida (uso o pérdida)</label>
        </p>

        <label for="cantidad_mov">Cantidad</label>
        <input type="number" id="cantidad_mov" name="cantidad" min="1" value="1">

        <p id="error_existencias" class="error"></p>
        <button type="submit">Actualizar</button>
    </form>
</section>

<?php require "pie.php"; ?>