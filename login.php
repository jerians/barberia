<?php
session_start();
require_once "funciones.php";

// si ya inicio sesion, va directo al inicio
if (isset($_SESSION["usuario"])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BarberApp - Iniciar sesión</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <header>
        <h1>BarberApp</h1>
    </header>

    <main>
        <section class="login">
            <h2>Iniciar sesión</h2>
            <?php mostrarMensaje(); ?>

            <form method="post" action="procesar.php">
                <input type="hidden" name="accion" value="login">

                <label for="correo">Correo</label>
                <input type="text" id="correo" name="correo" required>

                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Ingresar</button>
            </form>
        </section>
    </main>

</body>
</html>