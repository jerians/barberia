<?php
// recibe todos los formularios, hace el cambio en la base de datos y regresa a la pagina
session_start();
require_once "funciones.php";

// si se abre directo en el navegador, vuelve al inicio
if (!isset($_POST["accion"])) {
    header("Location: index.php");
    exit;
}

$accion = $_POST["accion"];
$volver = "index.php";
$hoy    = fechaHoy($conexion);

// todo menos el login necesita haber iniciado sesion
if ($accion != "login") {
    revisarLogin();
}

try {
    switch ($accion) {
        // LOGIN
        case "login":
            $volver   = "login.php";
            $correo   = $_POST["correo"];
            $password = $_POST["password"];

            $stmt = $conexion->prepare("SELECT nombre FROM usuarios WHERE correo = ? AND password = ?");
            $stmt->bind_param("ss", $correo, $password);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($resultado->num_rows == 0) {
                throw new Exception("Correo o contraseña incorrectos.");
            }
            $usuario = $resultado->fetch_assoc();
            $_SESSION["usuario"] = $usuario["nombre"];
            $volver = "index.php";
            break;
        case "salir":
            session_destroy();
            header("Location: login.php");
            exit;

        // CITAS
        // nueva (id = -1) o editada
        case "guardar_cita":
            $volver   = "citas.php";
            $id       = $_POST["id"];
            $cliente  = $_POST["cliente"];
            $servicio = $_POST["servicio"];
            $barbero  = $_POST["barbero"];
            $fecha    = $_POST["fecha"];
            $hora     = $_POST["hora"];

            if ($cliente == "" || $servicio == "" || $barbero == "" || $fecha == "" || $hora == "") {
                throw new Exception("Complete todos los campos de la cita.");
            }
            if ($fecha < $hoy) {
                throw new Exception("No se puede agendar en una fecha que ya pasó.");
            }
            if (!barberoLibre($conexion, $barbero, $servicio, $fecha, $hora, $id)) {
                throw new Exception("Horario ocupado: ese barbero ya tiene una cita que choca con ese horario.");
            }

            if ($id == -1) {
                $stmt = $conexion->prepare("INSERT INTO citas (id_cliente, id_barbero, id_servicio, fecha, hora, estado)
                                            VALUES (?, ?, ?, ?, ?, 'Pendiente')");
                $stmt->bind_param("iiiss", $cliente, $barbero, $servicio, $fecha, $hora);
                $stmt->execute();
                mensaje("exito", "Cita registrada.");
            } else {
                $stmt = $conexion->prepare("UPDATE citas SET id_cliente = ?, id_barbero = ?, id_servicio = ?, fecha = ?, hora = ?
                                            WHERE id_cita = ?");
                $stmt->bind_param("iiissi", $cliente, $barbero, $servicio, $fecha, $hora, $id);
                $stmt->execute();
                mensaje("exito", "Cita modificada.");
            }
            $volver = "citas.php?dia=" . $fecha;
            break;

        case "cancelar_cita":
            $volver = "citas.php";
            $id = $_POST["id"];
            if ($id == "") {
                throw new Exception("Seleccione una cita.");
            }
            // no se borra, queda para el historial
            $stmt = $conexion->prepare("UPDATE citas SET estado = 'Cancelada' WHERE id_cita = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            mensaje("exito", "Cita cancelada.");
            break;

        // cobrar: ingreso a caja + descontar producto del inventario
        case "cobrar_cita":
            $volver   = "citas.php";
            $cita     = buscar(citas($conexion), $_POST["id"]);
            $producto = buscar(productos($conexion), $_POST["producto"]);

            if ($cita == null) {
                throw new Exception("Seleccione una cita.");
            }
            // revisar existencias antes de cobrar
            if ($_POST["producto"] != "" && ($producto == null || $producto["Cantidad"] < 1)) {
                throw new Exception("No hay existencias de ese producto.");
            }

            // ingreso del servicio
            $descripcion = "Cita: " . $cita["Servicio"] . " - " . $cita["Cliente"];
            $stmt = $conexion->prepare("INSERT INTO movimientos (fecha, tipo, descripcion, monto, id_cita)
                                        VALUES (?, 'Ingreso', ?, ?, ?)");
            $stmt->bind_param("ssii", $hoy, $descripcion, $cita["Precio"], $cita["Id"]);
            $stmt->execute();
            $texto = "Cita cobrada: " . colones($cita["Precio"]) . ".";

            // venta del producto (opcional)
            if ($producto != null) {
                $stmt = $conexion->prepare("UPDATE productos SET cantidad = cantidad - 1 WHERE id_producto = ?");
                $stmt->bind_param("i", $producto["Id"]);
                $stmt->execute();

                $descripcion = "Venta: " . $producto["Nombre"];
                $stmt = $conexion->prepare("INSERT INTO movimientos (fecha, tipo, descripcion, monto, id_producto)
                                            VALUES (?, 'Ingreso', ?, ?, ?)");
                $stmt->bind_param("ssii", $hoy, $descripcion, $producto["Venta"], $producto["Id"]);
                $stmt->execute();
                $texto = $texto . " Se vendió 1 " . $producto["Nombre"] . ".";

                if ($producto["Cantidad"] - 1 <= $producto["Minimo"]) {
                    $texto = $texto . " Atención: " . $producto["Nombre"] . " llegó al stock mínimo.";
                }
            }

            $stmt = $conexion->prepare("UPDATE citas SET estado = 'Finalizada' WHERE id_cita = ?");
            $stmt->bind_param("i", $cita["Id"]);
            $stmt->execute();
            mensaje("exito", $texto);
            break;

        // CLIENTES
        // nuevo (id = -1) o editado
        case "guardar_cliente":
            $volver       = "clientes.php";
            $id           = $_POST["id"];
            $nombre       = trim($_POST["nombre"]);
            $telefono     = trim($_POST["telefono"]);
            $preferencias = trim($_POST["preferencias"]);

            if (strlen($nombre) < 3) {
                throw new Exception("El nombre debe tener al menos 3 letras.");
            }
            // se quita el guion y se revisa que queden 8 numeros
            $soloNumeros = str_replace("-", "", $telefono);
            if (strlen($soloNumeros) != 8 || !is_numeric($soloNumeros)) {
                throw new Exception("El teléfono debe tener 8 números. Ejemplo: 8888-8888.");
            }
            // el telefono no puede ser de otro cliente
            $clientes = clientes($conexion);
            for ($i = 0; $i < count($clientes); $i++) {
                if (str_replace("-", "", $clientes[$i]["Telefono"]) == $soloNumeros && $clientes[$i]["Id"] != $id) {
                    throw new Exception("Ya existe un cliente con ese teléfono.");
                }
            }

            if ($id == -1) {
                $stmt = $conexion->prepare("INSERT INTO clientes (nombre, telefono, fecha_registro, preferencias) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nombre, $telefono, $hoy, $preferencias);
                $stmt->execute();
                mensaje("exito", "Cliente registrado.");
            } else {
                $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, telefono = ?, preferencias = ? WHERE id_cliente = ?");
                $stmt->bind_param("sssi", $nombre, $telefono, $preferencias, $id);
                $stmt->execute();
                mensaje("exito", "Cliente modificado.");
            }
            break;

        case "eliminar_cliente":
            $volver = "clientes.php";
            $id = $_POST["id"];
            // no se elimina si tiene citas, para no perder el historial
            $citas = citas($conexion);
            for ($i = 0; $i < count($citas); $i++) {
                if ($citas[$i]["id_cliente"] == $id) {
                    throw new Exception("No se puede eliminar: el cliente tiene citas registradas.");
                }
            }
            $stmt = $conexion->prepare("DELETE FROM clientes WHERE id_cliente = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            mensaje("exito", "Cliente eliminado.");
            break;

        // BARBEROS
        // nuevo (id = -1) o editado
        case "guardar_barbero":
            $volver = "barberos.php";
            $id     = $_POST["id"];
            $nombre = trim($_POST["nombre"]);

            if (strlen($nombre) < 3) {
                throw new Exception("El nombre debe tener al menos 3 letras.");
            }

            if ($id == -1) {
                $stmt = $conexion->prepare("INSERT INTO barberos (nombre) VALUES (?)");
                $stmt->bind_param("s", $nombre);
                $stmt->execute();
                mensaje("exito", "Barbero registrado.");
            } else {
                $stmt = $conexion->prepare("UPDATE barberos SET nombre = ? WHERE id_barbero = ?");
                $stmt->bind_param("si", $nombre, $id);
                $stmt->execute();
                mensaje("exito", "Barbero modificado.");
            }
            break;

        case "eliminar_barbero":
            $volver = "barberos.php";
            $id = $_POST["id"];
            // no se elimina si tiene citas, para no perder el historial
            $citas = citas($conexion);
            for ($i = 0; $i < count($citas); $i++) {
                if ($citas[$i]["id_barbero"] == $id) {
                    throw new Exception("No se puede eliminar: el barbero tiene citas registradas.");
                }
            }
            $stmt = $conexion->prepare("DELETE FROM barberos WHERE id_barbero = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            mensaje("exito", "Barbero eliminado.");
            break;

        // INVENTARIO

        // nuevo (id = -1) o editado
        case "guardar_producto":
            $volver    = "inventario.php";
            $id        = $_POST["id"];
            $nombre    = trim($_POST["nombre"]);
            $categoria = $_POST["categoria"];
            $compra    = $_POST["compra"];
            $venta     = $_POST["venta"];
            $cantidad  = $_POST["cantidad"];
            $minimo    = $_POST["minimo"];

            // uso interno no se vende
            if ($categoria == "Uso interno") {
                $venta = 0;
            }

            if ($nombre == "" || $categoria == "" || $compra == "" || $venta == "" || $cantidad == "" || $minimo == "") {
                throw new Exception("Complete todos los campos del producto.");
            }
            if ($categoria == "Venta" && $venta <= $compra) {
                throw new Exception("El precio de venta debe ser mayor al de compra.");
            }
            // el nombre no puede ser de otro producto
            $productos = productos($conexion);
            for ($i = 0; $i < count($productos); $i++) {
                if ($productos[$i]["Nombre"] == $nombre && $productos[$i]["Id"] != $id) {
                    throw new Exception("Ese producto ya existe.");
                }
            }

            if ($id == -1) {
                $stmt = $conexion->prepare("INSERT INTO productos (nombre, categoria, precio_compra, precio_venta, cantidad, stock_minimo)
                                            VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssiiii", $nombre, $categoria, $compra, $venta, $cantidad, $minimo);
                $stmt->execute();
                mensaje("exito", "Producto registrado.");
            } else {
                $stmt = $conexion->prepare("UPDATE productos SET nombre = ?, categoria = ?, precio_compra = ?, precio_venta = ?,
                                            cantidad = ?, stock_minimo = ? WHERE id_producto = ?");
                $stmt->bind_param("ssiiiii", $nombre, $categoria, $compra, $venta, $cantidad, $minimo, $id);
                $stmt->execute();
                mensaje("exito", "Producto modificado.");
            }
            break;

        case "eliminar_producto":
            $volver = "inventario.php";
            $id = $_POST["id"];
            $stmt = $conexion->prepare("DELETE FROM productos WHERE id_producto = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            mensaje("exito", "Producto eliminado.");
            break;

        case "mover_existencias":
            $volver   = "inventario.php";
            $producto = buscar(productos($conexion), $_POST["producto"]);
            $tipo     = $_POST["tipo"];
            $cantidad = $_POST["cantidad"];

            if ($producto == null) {
                throw new Exception("Seleccione un producto.");
            }
            if ($cantidad < 1) {
                throw new Exception("La cantidad debe ser al menos 1.");
            }

            if ($tipo == "Entrada") {
                $stmt = $conexion->prepare("UPDATE productos SET cantidad = cantidad + ? WHERE id_producto = ?");
                $stmt->bind_param("ii", $cantidad, $producto["Id"]);
                $stmt->execute();

                // la compra se registra como gasto
                $costo = $producto["Compra"] * $cantidad;
                $descripcion = "Compra: " . $producto["Nombre"] . " x" . $cantidad;
                $stmt = $conexion->prepare("INSERT INTO movimientos (fecha, tipo, descripcion, monto, id_producto)
                                            VALUES (?, 'Gasto', ?, ?, ?)");
                $stmt->bind_param("ssii", $hoy, $descripcion, $costo, $producto["Id"]);
                $stmt->execute();
                mensaje("exito", "Entrada registrada. Gasto: " . colones($costo) . ".");
            } else {
                if ($cantidad > $producto["Cantidad"]) {
                    throw new Exception("No hay suficientes unidades.");
                }
                $stmt = $conexion->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ?");
                $stmt->bind_param("ii", $cantidad, $producto["Id"]);
                $stmt->execute();
                mensaje("exito", "Salida registrada.");
            }
            break;

        // FINANZAS
        case "agregar_movimiento":
            $volver      = "finanzas.php";
            $tipo        = $_POST["tipo"];
            $descripcion = trim($_POST["descripcion"]);
            $monto       = $_POST["monto"];
            $fecha       = $_POST["fecha"];

            if ($descripcion == "" || $monto == "" || $fecha == "") {
                throw new Exception("Complete todos los campos.");
            }
            if ($monto <= 0) {
                throw new Exception("El monto debe ser mayor a cero.");
            }
            if ($fecha > $hoy) {
                throw new Exception("No se permiten fechas futuras.");
            }

            $stmt = $conexion->prepare("INSERT INTO movimientos (fecha, tipo, descripcion, monto) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $fecha, $tipo, $descripcion, $monto);
            $stmt->execute();
            mensaje("exito", $tipo . " registrado.");
            break;
        case "eliminar_movimiento":
            $volver = "finanzas.php";
            $id = $_POST["id"];
            $stmt = $conexion->prepare("DELETE FROM movimientos WHERE id_movimiento = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            mensaje("exito", "Movimiento eliminado.");
            break;
    }
} catch (Exception $e) {
    mensaje("error", $e->getMessage());
}
header("Location: " . $volver);
exit;