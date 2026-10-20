<?php
$producto_comprado = $_GET['prod'] ?? 'Prenda Street';
$cantidad_comprada = $_GET['cant'] ?? 0;
$total_pagado = $_GET['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STREET NIGHT | &iexcl;Gracias por tu compra!</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <!-- Ícono de la mascota en la pestaña del navegador -->
    <link rel="icon" type="image/png" href="assets/img/mascota.png">
    <style>
        body {
            background: #0a0c10;
            color: #fff;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .fuente-callejera { font-family: 'Bungee', cursive; }

        .glass-card {
            background: rgba(22, 27, 34, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid #30363d;
            border-radius: 20px;
            max-width: 500px;
            width: 100%;
        }

        .neon-text-green {
            color: #00ff88;
            text-shadow: 0 0 10px rgba(0, 255, 136, 0.5);
        }

        #contenido-exito { display: none; }

        @media (max-width: 575.98px) {
            .glass-card { border-radius: 14px; }
            .glass-card .p-5 { padding: 1.5rem !important; }
            .check-icon { font-size: 3.5rem !important; }
            h1.fuente-callejera { font-size: 1.5rem !important; }
        }
    </style>
</head>
<body>
    <div id="pantalla-carga" class="text-center">
        <div class="spinner-border text-info mb-3" style="width: 4rem; height: 4rem;" role="status"></div>
        <h4 class="fw-bold text-white-50">Procesando pago seguro...</h4>
        <small class="text-muted">Por favor, no cierres esta ventana.</small>
    </div>

    <div id="contenido-exito" class="glass-card p-4 p-md-5 text-center shadow-lg">
        <div class="mb-4">
            <i class="bi bi-check-circle-fill neon-text-green check-icon" style="font-size: 5rem;"></i>
        </div>
        <h1 class="fuente-callejera neon-text-green mb-2" style="font-size: 2rem;">&iexcl;COMPRA REALIZADA!</h1>
        <p class="text-white-50 mb-4">Tu pago ha sido aprobado de manera exitosa.</p>

        <div class="p-3 rounded mb-4 text-start" style="background: #161b22; border: 1px solid #30363d;">
            <div class="d-flex justify-content-between border-bottom border-secondary pb-2 mb-2">
                <span class="fw-bold text-info">Resumen del pedido</span>
                <span class="badge bg-primary px-3 rounded-pill">Completado</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span>Prenda:</span>
                <span class="text-white fw-bold"><?= htmlspecialchars($producto_comprado) ?></span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span>Unidades adquiridas:</span>
                <span class="text-warning fw-bold"><?= (int)$cantidad_comprada ?> piezas</span>
            </div>
            <div class="d-flex justify-content-between pt-2 border-top border-secondary mt-2 fs-5 fw-bold">
                <span>Total debitado:</span>
                <span class="text-success">$<?= number_format((float)$total_pagado, 2) ?></span>
            </div>
        </div>

        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
            <a href="tienda.php" class="btn btn-outline-light px-4 py-2">Seguir comprando</a>
            <a href="admin_productos.php" class="btn btn-info px-4 py-2 text-dark fw-bold">Ver Inventario</a>
        </div>
    </div>

    <script>
        setTimeout(function() {
            document.getElementById('pantalla-carga').style.display = 'none';
            document.getElementById('contenido-exito').style.display = 'block';
        }, 3000);
    </script>
</body>
</html>
