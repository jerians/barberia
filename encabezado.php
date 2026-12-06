<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BarberApp</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <header>
        <h1>BarberApp</h1>
        <p>Usuario: <?php echo htmlspecialchars($_SESSION["usuario"]); ?></p>
        <nav>
            <ul>
                <li><a href="index.php">Inicio</a></li>
                <li><a href="citas.php">Citas</a></li>
                <li><a href="clientes.php">Clientes</a></li>
                <li><a href="barberos.php">Barberos</a></li>
                <li><a href="inventario.php">Inventario</a></li>
                <li><a href="finanzas.php">Finanzas</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <?php mostrarMensaje(); ?>