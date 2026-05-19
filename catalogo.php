<?php
session_start();
require_once 'config/consultas.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$id_usuario = $_SESSION['user_id'];

// 🧠 1. LÓGICA PARA AGREGAR AL CARRITO
if (isset($_GET['agregar'])) {
    $id_producto = $_GET['agregar'];
    $cat_actual = $_GET['categoria'] ?? 'ninguna';

    $check = $conexion->prepare("SELECT id, cantidad FROM carrito WHERE id_usuario = :u AND id_producto = :p");
    $check->execute(['u' => $id_usuario, 'p' => $id_producto]);
    $item_existente = $check->fetch();

    if ($item_existente) {
        $nueva_cant = $item_existente['cantidad'] + 1;
        $upd = $conexion->prepare("UPDATE carrito SET cantidad = :c WHERE id = :id");
        $upd->execute(['c' => $nueva_cant, 'id' => $item_existente['id']]);
    } else {
        $ins = $conexion->prepare("INSERT INTO carrito (id_usuario, id_producto, cantidad) VALUES (:u, :p, 1)");
        $ins->execute(['u' => $id_usuario, 'p' => $id_producto]);
    }

    header("Location: catalogo.php?categoria=" . urlencode($cat_actual) . "&agregado=exito");
    exit;
}

// 🧠 1.5 LÓGICA: MODIFICAR/ELIMINAR DEL CARRITO
if (isset($_GET['accion']) && isset($_GET['id_carrito'])) {
    $accion = $_GET['accion'];
    $id_carrito = $_GET['id_carrito'];
    $cat_actual = $_GET['categoria'] ?? 'ninguna';

    if ($accion == 'sumar') {
        $stmt = $conexion->prepare("UPDATE carrito SET cantidad = cantidad + 1 WHERE id = :id AND id_usuario = :u");
        $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
    } elseif ($accion == 'restar') {
        $stmt = $conexion->prepare("SELECT cantidad FROM carrito WHERE id = :id AND id_usuario = :u");
        $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
        $item = $stmt->fetch();
        if ($item && $item['cantidad'] > 1) {
            $stmt = $conexion->prepare("UPDATE carrito SET cantidad = cantidad - 1 WHERE id = :id AND id_usuario = :u");
            $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
        }
    } elseif ($accion == 'eliminar') {
        $stmt = $conexion->prepare("DELETE FROM carrito WHERE id = :id AND id_usuario = :u");
        $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
    }

    header("Location: catalogo.php?categoria=" . urlencode($cat_actual) . "&carrito=abrir");
    exit;
}

// 🛒 2. CONTADOR DE ARTÍCULOS
$stmt_count = $conexion->prepare("SELECT SUM(cantidad) as total FROM carrito WHERE id_usuario = :u");
$stmt_count->execute(['u' => $id_usuario]);
$res_count = $stmt_count->fetch();
$total_articulos = $res_count['total'] ?? 0;

// 👗 3. OBTENER PRODUCTOS
$categoria_elegida = $_GET['categoria'] ?? 'ninguna';

$sql = "SELECT p.* FROM productos p 
        INNER JOIN categorias c ON p.categoria = c.nombre 
        WHERE p.categoria = :cat_seleccionada 
        AND p.activo = 1 
        AND c.activo = 1";

$stmt = $conexion->prepare($sql);
$stmt->execute([':cat_seleccionada' => $categoria_elegida]);
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Catálogo - STREET NIGHT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/catalogo.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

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

            <a class="navbar-brand fuente-callejera fs-2 texto-neon-sutil m-0" href="tienda.php">STREET NIGHT</a>

            <div class="dropdown position-absolute end-0 me-3 d-flex align-items-center">
                <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="rounded-circle d-flex justify-content-center align-items-center" style="width: 40px; height: 40px; background-color: #00ff88; box-shadow: 0 0 10px #00ff88;">
                        <i class="bi bi-person-fill fs-5 text-dark"></i>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow mt-2">
                    <li><span class="dropdown-item-text">Hola, <strong style="color: #00ff88;"><?php echo htmlspecialchars($_SESSION['usuario']); ?></strong></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger fw-bold" href="logout.php">CERRAR SESIÓN <i class="bi bi-box-arrow-right ms-2"></i></a></li>
                </ul>
            </div>
        </div>
    </nav>

    <button type="button" class="btn position-fixed bottom-0 end-0 m-4 p-3 shadow-lg"
        style="z-index: 1050; border-radius: 50px; background: #121212; border: 2px solid #00ff88; box-shadow: 0 0 15px rgba(0,255,136,0.5) !important;"
        data-bs-toggle="modal" data-bs-target="#modalCarrito">
        <span class="fs-4">🛒</span>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
            <?php echo $total_articulos; ?>
        </span>
    </button>

    <div class="container mt-5">
        <div class="cabecera-categoria text-center mb-5">
            <h1 class="titulo-neon-avanzado" style="font-family: 'Bungee'; color: #fff; text-shadow: 0 0 15px #ff007f;">
                <?php echo strtoupper(htmlspecialchars($categoria_elegida)); ?>
            </h1>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach ($resultado as $producto): ?>
                <?php
                $tiene_descuento = $producto['descuento'] > 0;
                $precio_final = $tiene_descuento ?
                    $producto['precio'] - ($producto['precio'] * ($producto['descuento'] / 100)) :
                    $producto['precio'];
                ?>
                <div class="col-10 col-md-6 col-lg-3">
                    <div class="card producto-card h-100 text-center bg-transparent border-secondary border-opacity-50 shadow-sm">
                        <div class="img-container p-2">
                            <img src="<?php echo htmlspecialchars($producto['imagen']); ?>" class="card-img-top rounded shadow" alt="<?php echo htmlspecialchars($producto['nombre']); ?>" style="aspect-ratio: 1/1; object-fit: cover;">
                        </div>
                        <div class="card-body d-flex flex-column justify-content-between p-4 text-start">
                            <div>
                                <span class="badge bg-dark text-secondary border border-secondary mb-2">
                                    <?php echo htmlspecialchars($producto['marca'] ?? 'STREET NIGHT'); ?>
                                </span>
                                <?php if ($tiene_descuento): ?>
                                    <span class="badge bg-danger ms-1 mb-2">-<?php echo $producto['descuento']; ?>% OFF</span>
                                <?php endif; ?>

                                <h5 class="text-white mb-3" style="font-size: 1.1rem;"><?php echo htmlspecialchars($producto['nombre']); ?></h5>

                                <?php if ($tiene_descuento): ?>
                                    <p class="text-secondary mb-0 text-decoration-line-through small">$<?php echo number_format($producto['precio'], 2); ?></p>
                                    <p class="text-success fw-bold mb-2 fs-5">$<?php echo number_format($precio_final, 2); ?></p>
                                <?php else: ?>
                                    <p class="text-success fw-bold mb-2 fs-5 mt-4">$<?php echo number_format($producto['precio'], 2); ?></p>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-outline-light w-100 mt-auto py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#modalProducto<?php echo $producto['id']; ?>">
                                VER DETALLES
                            </button>
                        </div>
                    </div>

                    <div class="modal fade" id="modalProducto<?php echo $producto['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content bg-dark border-secondary" style="border: 2px solid #333 !important;">
                                <div class="modal-body p-4">
                                    <div class="row align-items-center">
                                        <div class="col-md-6 text-center">
                                            <img src="<?php echo htmlspecialchars($producto['imagen']); ?>" class="img-fluid rounded border border-secondary shadow-lg">
                                        </div>
                                        <div class="col-md-6">
                                            <span class="badge bg-secondary mb-2"><?php echo htmlspecialchars($producto['marca'] ?? 'STREET NIGHT'); ?></span>
                                            <h2 class="text-uppercase fw-bold"><?php echo htmlspecialchars($producto['nombre']); ?></h2>

                                            <?php if ($tiene_descuento): ?>
                                                <h4 class="text-secondary text-decoration-line-through mb-1">$<?php echo number_format($producto['precio'], 2); ?></h4>
                                                <h3 class="text-success fw-bold">$<?php echo number_format($precio_final, 2); ?> <span class="badge bg-danger fs-6 align-middle">-<?php echo $producto['descuento']; ?>%</span></h3>
                                            <?php else: ?>
                                                <h3 class="text-success fw-bold">$<?php echo number_format($producto['precio'], 2); ?></h3>
                                            <?php endif; ?>

                                            <p class="text-secondary small mb-4">Stock: <?php echo $producto['stock']; ?> unidades</p>
                                            <p class="text-light opacity-75 my-4">
                                                Prenda exclusiva de la colección STREET NIGHT. Diseño de alta resistencia y estilo vanguardista.
                                            </p>
                                            <a href="catalogo.php?agregar=<?php echo $producto['id']; ?>&categoria=<?php echo urlencode($categoria_elegida); ?>" class="btn btn-success w-100 py-3 fw-bold fs-5 shadow-sm">
                                                AÑADIR AL CARRITO 🛒
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5 pt-4 mb-5">
            <a href="tienda.php" class="btn btn-outline-light btn-lg px-5 py-3 shadow-sm" style="border: 2px solid #fff; font-family: 'Bungee';">
                VOLVER A LA TIENDA
            </a>
        </div>
    </div>

    <div class="modal fade" id="modalCarrito" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content bg-dark border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fuente-callejera" style="color: #00ff88;">TU CARRITO 🛒</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="carrito-items-container" style="max-height: 400px; overflow-y: auto;">
                        <?php
                        $total_dinero = 0;
                        $sql_c = "SELECT c.id as id_carrito, p.nombre, p.precio, p.imagen, p.descuento, c.cantidad 
                                FROM carrito c 
                                INNER JOIN productos p ON c.id_producto = p.id 
                                WHERE c.id_usuario = :u";
                        $stmt_c = $conexion->prepare($sql_c);
                        $stmt_c->execute(['u' => $id_usuario]);
                        $items = $stmt_c->fetchAll(PDO::FETCH_ASSOC);

                        if (count($items) > 0):
                            foreach ($items as $item):
                                $desc_porc = $item['descuento'] ?? 0;
                                $precio_unitario = $item['precio'] - ($item['precio'] * ($desc_porc / 100));
                                $subtotal = $precio_unitario * $item['cantidad'];
                                $total_dinero += $subtotal;
                        ?>
                                <div class="d-flex align-items-center mb-3 p-2 border-bottom border-secondary border-opacity-50">
                                    <img src="<?php echo htmlspecialchars($item['imagen']); ?>" style="width: 55px; height: 55px; object-fit: cover;" class="rounded border border-secondary">
                                    <div class="ms-3 flex-grow-1">
                                        <h6 class="mb-0 text-uppercase fw-bold" style="font-size: 0.85rem;">
                                            <?php echo htmlspecialchars($item['nombre']); ?>
                                            <?php if ($desc_porc > 0): ?>
                                                <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">-<?php echo $desc_porc; ?>%</span>
                                            <?php endif; ?>
                                        </h6>

                                        <div class="d-flex align-items-center mt-2">
                                            <a href="catalogo.php?accion=restar&id_carrito=<?php echo $item['id_carrito']; ?>&categoria=<?php echo urlencode($categoria_elegida); ?>" class="btn btn-sm btn-outline-secondary px-2 py-0 text-white fw-bold" style="border-radius: 4px;">-</a>
                                            <span class="mx-3 small fw-bold text-info"><?php echo $item['cantidad']; ?></span>
                                            <a href="catalogo.php?accion=sumar&id_carrito=<?php echo $item['id_carrito']; ?>&categoria=<?php echo urlencode($categoria_elegida); ?>" class="btn btn-sm btn-outline-secondary px-2 py-0 text-white fw-bold" style="border-radius: 4px;">+</a>
                                            <a href="catalogo.php?accion=eliminar&id_carrito=<?php echo $item['id_carrito']; ?>&categoria=<?php echo urlencode($categoria_elegida); ?>" class="btn btn-sm btn-outline-danger px-2 py-0 ms-4" title="Eliminar del carrito">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="text-end fw-bold text-success">
                                        $<?php echo number_format($subtotal, 2); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <span class="fw-bold fs-5">TOTAL:</span>
                                <span class="text-success fw-bold fs-3">$<?php echo number_format($total_dinero, 2); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <p class="text-secondary fs-5 m-0">Carrito vacío.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary text-white" data-bs-dismiss="modal">Cerrar</button>
                    <?php if ($total_articulos > 0): ?>
                        <a href="pagar.php" class="btn btn-success fw-bold px-4">PAGAR AHORA ⚡</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
    <div class="offcanvas offcanvas-start bg-dark border-end border-secondary" tabindex="-1" id="menuAdminLateral" style="width: 300px;">
        <div class="offcanvas-header border-bottom border-secondary bg-black">
            <h5 class="offcanvas-title fuente-callejera text-neon-green">
                <i class="bi bi-gear-fill me-2"></i>ADMINISTRACIÓN
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        
        <div class="offcanvas-body p-0 d-flex flex-column justify-content-between h-100">
            <div>
                <div class="p-3 text-secondary small fw-bold">MENÚ PRINCIPAL</div>
                <div class="list-group list-group-flush rounded-0">
                    <a href="admin_productos.php" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-box-seam text-info me-3 fs-5"></i> Panel de Control</span>
                        <i class="bi bi-chevron-right small text-secondary"></i>
                    </a>
                    <a href="tienda.php" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shop text-success me-3 fs-5"></i> Ver Tienda</span>
                        <i class="bi bi-chevron-right small text-secondary"></i>
                    </a>
                    <a href="catalogo.php?categoria=PANTALONES" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-tags text-warning me-3 fs-5"></i> Editar Catálogo</span>
                        <i class="bi bi-chevron-right small text-secondary"></i>
                    </a>
                </div>
            </div>
            
            <div class="list-group list-group-flush rounded-0 border-top border-secondary">
                <a href="logout.php" class="list-group-item list-group-item-action bg-transparent text-danger py-3 fw-bold">
                    <i class="bi bi-power me-3 fs-5"></i> CERRAR SESIÓN
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <?php if (isset($_GET['agregado']) || isset($_GET['carrito'])): ?>
        <script>
            var modalCarrito = new bootstrap.Modal(document.getElementById('modalCarrito'));
            modalCarrito.show();
        </script>
    <?php endif; ?>
</body>
</html>