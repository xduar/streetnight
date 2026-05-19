<?php
require_once __DIR__ . '/conexion.php';

// 🤖 Robot 1: Trae todos los productos
function obtenerTodosLosProductos(?PDO $conexion) {
    if ($conexion === null) return [];
    try {
        $sentencia = $conexion->prepare("SELECT * FROM productos");
        $sentencia->execute();
        return $sentencia->fetchAll();
    } catch (PDOException $error) {
        return [];
    }
}

// 🤖 Robot 2: Filtra por categoría
function obtenerProductosPorCategoria(?PDO $conexion, string $categoria) {
    if ($conexion === null) return [];
    try {
        $sentencia = $conexion->prepare("SELECT * FROM productos WHERE categoria = :categoria");
        $sentencia->execute(['categoria' => $categoria]);
        return $sentencia->fetchAll();
    } catch (PDOException $error) {
        return [];
    }
}
// ❌ AQUÍ NO DEBE HABER NADA MÁS. Borra cualquier otro try-catch que veas abajo.
?>