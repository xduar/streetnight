<?php
require_once 'config/consultas.php';
// Jalamos los productos para que puedas elegir cuál "comprar" en la simulación
$productos = $conexion->query("SELECT * FROM productos WHERE stock > 0")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>STREET NIGHT | Carrito de Prueba</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <!-- Ícono de la mascota en la pestaña del navegador -->
    <link rel="icon" type="image/png" href="assets/img/mascota.png">
    <style>
        body { background: #0a0c10; color: #fff; font-family: 'Inter', sans-serif; }
        .fuente-callejera { font-family: 'Bungee', cursive; }
        .glass-card { background: rgba(22, 27, 34, 0.8); backdrop-filter: blur(10px); border: 1px solid #30363d; border-radius: 20px; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <h2 class="fuente-callejera mb-4 text-info">Simulador de Carrito</h2>
                <div class="glass-card p-4 text-start">
                    <p class="text-white-50 small">Selecciona un producto y la cantidad para simular una compra exitosa con Wompi.</p>
                    
                    <form action="procesar_pago.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Producto a comprar:</label>
                            <select name="producto_id" class="form-select bg-dark text-white border-secondary" required>
                                <?php foreach ($productos as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?> (Stock actual: <?= $p['stock'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Cantidad:</label>
                            <input type="number" name="cantidad" value="1" min="1" class="form-control bg-dark text-white border-secondary" required>
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-bold py-3 text-dark">
                            💳 SIMULAR PAGO PROFEISONAL
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>