<?php
session_start();
require_once 'config/consultas.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$id_usuario = $_SESSION['user_id'];

// 1. Obtener el carrito, pero ahora también traemos el nombre del producto para los mensajes de error
$stmt = $conexion->prepare("
    SELECT c.id_producto, c.cantidad, p.nombre 
    FROM carrito c
    INNER JOIN productos p ON c.id_producto = p.id
    WHERE c.id_usuario = :u
");
$stmt->execute(['u' => $id_usuario]);
$items_carrito = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($items_carrito) === 0) {
    header("Location: tienda.php");
    exit;
}

try {
    // Iniciamos la transacción de seguridad
    $conexion->beginTransaction();
    $total_productos_comprados = 0;

    foreach ($items_carrito as $item) {
        
        // 🔒 EL GRAN CANDADO FINAL (NIVEL DIOS): Verificamos el stock exacto y CONGELAMOS la fila con FOR UPDATE
        $stmt_stock = $conexion->prepare("SELECT stock FROM productos WHERE id = :id FOR UPDATE");
        $stmt_stock->execute(['id' => $item['id_producto']]);
        $stock_real = $stmt_stock->fetchColumn();

        // Si alguien más lo compró y ya no alcanza para este cliente...
        if ($stock_real < $item['cantidad']) {
            $conexion->rollBack(); // Abortamos la misión, no se le cobra nada
            
            // Lo mandamos a la tienda con una advertencia en la URL
            header("Location: tienda.php?error=stock&prenda=" . urlencode($item['nombre']));
            exit;
        }

        // Si pasó el candado, hacemos el descuento mágico 📉
        $sql_stock = "UPDATE productos SET stock = stock - :cantidad WHERE id = :id_prod";
        $stmt_desc = $conexion->prepare($sql_stock);
        $stmt_desc->execute([
            ':cantidad' => $item['cantidad'],
            ':id_prod'  => $item['id_producto']
        ]);

        $total_productos_comprados += $item['cantidad'];
    }

    // 3. ¡VACIAR EL CARRITO! 🗑️
    $stmt_vaciar = $conexion->prepare("DELETE FROM carrito WHERE id_usuario = :u");
    $stmt_vaciar->execute(['u' => $id_usuario]);

    // Guardamos todos los cambios definitivamente
    $conexion->commit();

    // 4. Redirigir a la pantalla de éxito
    header("Location: exito.php?prod=Varios+Articulos&cant=" . $total_productos_comprados . "&total=0");
    exit;

} catch (PDOException $e) {
    $conexion->rollBack();
    die("Error crítico en el pago: " . $e->getMessage());
}