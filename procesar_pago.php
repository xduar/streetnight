<?php
require_once 'config/consultas.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $producto_id = intval($_POST['producto_id']);
    $cantidad_comprar = intval($_POST['cantidad']);

    // 1. Verificar si el producto existe y tiene stock suficiente
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id = :id");
    $stmt->execute([':id' => $producto_id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$producto) {
        die("Error: El producto no existe.");
    }

    if ($producto['stock'] < $cantidad_comprar) {
        // Si el cliente pide más de lo que tienes, detenemos el pago
        die("Lo sentimos, no hay suficiente stock. Stock disponible: " . $producto['stock']);
    }

    try {
        // 2. HACER EL DESCUENTO MÁGICO EN EL INVENTARIO 📉
        $sql_descuento = "UPDATE productos SET stock = stock - :cantidad WHERE id = :id";
        $stmt_desc = $conexion->prepare($sql_descuento);
        $stmt_desc->execute([
            ':cantidad' => $cantidad_comprar,
            ':id' => $producto_id
        ]);

        // 3. Redirigir a la página de éxito enviando la información para el conteo
        $nombre_url = urlencode($producto['nombre']);
        header("Location: exito.php?prod={$nombre_url}&cant={$cantidad_comprar}&total=" . ($producto['precio'] * $cantidad_comprar));
        exit;

    } catch (PDOException $e) {
        die("Error crítico al procesar la base de datos: " . $e->getMessage());
    }
} else {
    header("Location: carrito.php");
    exit;
}