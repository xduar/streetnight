<?php
session_start();
require_once 'config/consultas.php';

if (!isset($_SESSION['rol'])) {
    header("Location: index.php");
    exit;
}

// 📦 OBTENER SOLO LAS CATEGORÍAS ACTIVAS
$stmt_cat = $conexion->query("SELECT * FROM categorias WHERE activo = 1");
$categorias_activas = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STREET NIGHT - Tienda Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/catalogo.css">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Ícono de la mascota en la pestaña del navegador -->
    <link rel="icon" type="image/png" href="assets/img/mascota.png"></head>

<body class="text-white" style="background-color: #0b0c10;">

<nav class="navbar navbar-dark bg-dark sticky-top border-bottom border-secondary border-opacity-25 py-1">
    <div class="container position-relative d-flex justify-content-center align-items-center">

        <div class="position-absolute start-0 ms-3 d-flex align-items-center">
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <button class="btn btn-outline-light border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuAdminLateral">
                    <i class="bi bi-list fs-2"></i>
                </button>
            <?php endif; ?>
        </div>

        <a class="navbar-brand fuente-callejera texto-neon-sutil m-0" href="#">STREET NIGHT</a>

        <div class="dropdown position-absolute end-0 me-3">
            <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="rounded-circle d-flex justify-content-center align-items-center" style="width: 40px; height: 40px; background-color: #00ff88; box-shadow: 0 0 10px #00ff88;">
                    <i class="bi bi-person-fill fs-5 text-dark"></i>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow mt-2">
                <li><span class="dropdown-item-text">Hola, <strong style="color: #00ff88;"><?php echo htmlspecialchars($_SESSION['usuario']); ?></strong></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger fw-bold" href="logout.php">CERRAR SESI&Oacute;N <i class="bi bi-box-arrow-right ms-2"></i></a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
    <?php if (isset($_GET['error']) && $_GET['error'] == 'stock'): ?>
        <div class="container mt-4">
            <div class="alert alert-danger alert-dismissible fade show border-danger shadow-lg text-center" style="background-color: #1a0008; color: #ff007f;" role="alert">
                <h4 class="alert-heading fw-bold fuente-callejera"><i class="bi bi-exclamation-triangle-fill"></i> &iexcl;Ups! Alguien fue m&aacute;s r&aacute;pido</h4>
                <p class="mb-0 text-white-50">Lo sentimos, en este momento el inventario no es suficiente para procesar la compra de <strong><?php echo htmlspecialchars($_GET['prenda']); ?></strong>. Por favor, verifica tu carrito.</p>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <section id="inicio" class="py-4 py-md-5">
        <div class="container">
            <div class="row align-items-center justify-content-center text-center">
                <div class="col-4 col-md-3 mb-2 mb-md-0">
                    <img src="assets/img/mascota.png" alt="Mascota Izquierda" class="img-fluid mascota-zoom">
                </div>
                <div class="col-12 col-md-6 mb-3 mb-md-0 order-first order-md-0">
                    <img src="assets/img/street_night.png" alt="Logo Street Night" class="img-fluid mascota-zoom drop-shadow-neon">
                </div>
                <div class="col-4 col-md-3 mb-2 mb-md-0">
                    <img src="assets/img/mascota.png" alt="Mascota Derecha" class="img-fluid mascota-zoom">
                </div>
            </div>
        </div>
    </section>

    <section id="productos" class="container mt-4 mb-5">
        <div class="cabecera-seccion">
            <h2 class="fuente-callejera texto-neon-sutil mb-0 fs-1">CAT&Aacute;LOGO</h2>
        </div>

        <div class="row text-center g-3 g-md-4 justify-content-center">
            <?php foreach ($categorias_activas as $cat): ?>
                <div class="col-6 col-md-4">
                    <a href="catalogo.php?categoria=<?php echo urlencode($cat['nombre']); ?>" class="text-decoration-none h-100">
                        <div class="card categoria-card h-100 text-center p-2 p-md-4">
                            <?php
                            $stmt_img = $conexion->prepare("SELECT imagen FROM productos WHERE categoria = :cat AND activo = 1 LIMIT 1");
                            $stmt_img->execute([':cat' => $cat['nombre']]);
                            $producto_foto = $stmt_img->fetch(PDO::FETCH_ASSOC);
                            $imagen_mostrar = $producto_foto ? $producto_foto['imagen'] : 'img/icono/default.png';
                            ?>
                            <div class="img-container p-2" style="border: none; aspect-ratio: 1/1; display: flex; align-items: center; justify-content: center;">
                                <img src="<?php echo $imagen_mostrar; ?>" class="categoria-img" style="max-height: 100%; object-fit: contain;" alt="<?php echo strtoupper($cat['nombre']); ?>">
                            </div>
                            <div class="card-body mt-2 mt-md-3 px-1">
                                <h5 class="fuente-callejera m-0 cat-title"><?php echo strtoupper($cat['nombre']); ?></h5>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($categorias_activas) == 0): ?>
            <div class="text-center py-5">
                <p class="text-secondary fs-4">Actualmente no hay colecciones disponibles. &iexcl;Vuelve pronto!</p>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
    <div class="offcanvas offcanvas-start bg-dark border-end border-secondary" tabindex="-1" id="menuAdminLateral" style="width: 300px;">
        <div class="offcanvas-header border-bottom border-secondary bg-black">
            <h5 class="offcanvas-title fuente-callejera text-neon-green">
                <i class="bi bi-gear-fill me-2"></i>ADMINISTRACI&Oacute;N
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column justify-content-between h-100">
            <div>
                <div class="p-3 text-secondary small fw-bold">MEN&Uacute; PRINCIPAL</div>
                <div class="list-group list-group-flush rounded-0">
                    <a href="admin_productos.php" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-box-seam text-info me-3 fs-5"></i> Panel de Control</span>
                        <i class="bi bi-chevron-right small text-secondary"></i>
                    </a>
                    <a href="tienda.php" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shop text-success me-3 fs-5"></i> Ver Tienda</span>
                        <i class="bi bi-chevron-right small text-secondary"></i>
                    </a>
                </div>
            </div>
            <div class="list-group list-group-flush rounded-0 border-top border-secondary">
                <a href="logout.php" class="list-group-item list-group-item-action bg-transparent text-danger py-3 fw-bold">
                    <i class="bi bi-power me-3 fs-5"></i> CERRAR SESI&Oacute;N
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
