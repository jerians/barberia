<?php
// registro de barberos

session_start();
require_once "funciones.php";
revisarLogin();

$barberos = barberos($conexion);

// modo editar: barberos.php?editar=2 (-1 = barbero nuevo)
$editado = null;
if (isset($_GET["editar"])) {
    $editado = buscar($barberos, $_GET["editar"]);
}
if ($editado == null) {
    $editado = array("Id" => -1, "Nombre" => "");
}

require "encabezado.php";
?>

<!-- formulario -->
<section>
    <h2><?php if ($editado["Id"] == -1) { echo "Nuevo barbero"; } else { echo "Editar barbero"; } ?></h2>
    <form method="post" action="procesar.php" onsubmit="return validarBarbero()">
        <input type="hidden" name="accion" value="guardar_barbero">
        <input type="hidden" name="id" value="<?php echo $editado["Id"]; ?>">

        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($editado["Nombre"]); ?>">

        <p id="error_barbero" class="error"></p>
        <button type="submit">Guardar barbero</button>
        <?php if ($editado["Id"] != -1) { echo "<a href='barberos.php'>Cancelar edición</a>"; } ?>
    </form>
</section>

<!-- lista de barberos -->
<section>
    <h2>Barberos registrados</h2>
    <table>
        <tr><th>Nombre</th><th></th></tr>
        <?php
        for ($i = 0; $i < count($barberos); $i++) {
            $id = $barberos[$i]["Id"];
            echo "<tr>";
            echo "<td>" . htmlspecialchars($barberos[$i]["Nombre"]) . "</td>";
            echo "<td><a href='barberos.php?editar=$id'>Editar</a> " . botonEliminar("eliminar_barbero", $id) . "</td>";
            echo "</tr>";
        }
        ?>
    </table>
</section>

<?php require "pie.php"; ?>