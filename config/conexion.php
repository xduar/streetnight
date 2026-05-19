<?php
$servidor = "127.0.0.1"; // 127.0.0.1 es más preciso que localhost en WAMP
$base_datos = "street_night";
$usuario = "root";
$contrasena = "";

try {
    $conexion = new PDO("mysql:host=$servidor;dbname=$base_datos;charset=utf8", $usuario, $contrasena);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Si falla aquí, nos dirá exactamente por qué
    die("Error crítico de conexión: " . $e->getMessage());
}
?>