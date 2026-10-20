<?php
session_start();
require_once 'config/consultas.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$id_usuario = $_SESSION['user_id'];

// Contador del carrito
$stmt_count = $conexion->prepare("SELECT SUM(cantidad) as total FROM carrito WHERE id_usuario = :u");
$stmt_count->execute(['u' => $id_usuario]);
$res_count  = $stmt_count->fetch();
$total_articulos = (int)($res_count['total'] ?? 0);

// Productos por categoría
$categoria_elegida = $_GET['categoria'] ?? 'ninguna';

$stmt = $conexion->prepare("
    SELECT p.* FROM productos p
    INNER JOIN categorias c ON p.categoria = c.nombre
    WHERE p.categoria = :cat AND p.activo = 1 AND c.activo = 1
    ORDER BY p.nombre
");
$stmt->execute([':cat' => $categoria_elegida]);
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Items actuales del carrito (para render inicial del modal)
$stmt_c = $conexion->prepare("
    SELECT c.id as id_carrito, p.nombre, p.precio, p.imagen, p.descuento, c.cantidad
    FROM carrito c
    INNER JOIN productos p ON c.id_producto = p.id
    WHERE c.id_usuario = :u
    ORDER BY c.id DESC
");
$stmt_c->execute(['u' => $id_usuario]);
$items_carrito = $stmt_c->fetchAll(PDO::FETCH_ASSOC);

$total_dinero = 0;
foreach ($items_carrito as &$item) {
    $desc = (float)($item['descuento'] ?? 0);
    $item['subtotal'] = round(($item['precio'] - $item['precio'] * $desc / 100) * $item['cantidad'], 2);
    $total_dinero += $item['subtotal'];
}
unset($item);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cat&aacute;logo - STREET NIGHT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/catalogo.css">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Ícono de la mascota en la pestaña del navegador -->
    <link rel="icon" type="image/png" href="assets/img/mascota.png">
</head>
<body class="text-white" style="background-color:#0b0c10;">

<!-- ── Toast container ───────────────────────────────────────── -->
<div id="toast-container" aria-live="polite"></div>

<!-- ── Navbar ────────────────────────────────────────────────── -->
<nav class="navbar navbar-dark bg-dark sticky-top border-bottom border-secondary border-opacity-25 py-1">
    <div class="container position-relative d-flex justify-content-center align-items-center">

        <div class="position-absolute start-0 ms-3">
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <button class="btn btn-outline-light border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuAdminLateral">
                    <i class="bi bi-list fs-2"></i>
                </button>
            <?php endif; ?>
        </div>

        <a class="navbar-brand fuente-callejera texto-neon-sutil m-0" href="tienda.php">STREET NIGHT</a>

        <div class="dropdown position-absolute end-0 me-3 d-flex align-items-center">
            <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="avatar-circle rounded-circle d-flex justify-content-center align-items-center" style="width:40px;height:40px;background:#00ff88;box-shadow:0 0 10px #00ff88;">
                    <i class="bi bi-person-fill fs-5 text-dark"></i>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow mt-2">
                <li><span class="dropdown-item-text">Hola, <strong style="color:#00ff88;"><?php echo htmlspecialchars($_SESSION['usuario']); ?></strong></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger fw-bold" href="logout.php">CERRAR SESI&Oacute;N <i class="bi bi-box-arrow-right ms-2"></i></a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ── Botón flotante del carrito ────────────────────────────── -->
<button type="button" id="btn-carrito-flotante"
        class="btn position-fixed bottom-0 end-0 m-4 p-3 shadow-lg"
        style="z-index:1050;border-radius:50px;background:#121212;border:2px solid #00ff88;box-shadow:0 0 15px rgba(0,255,136,.5)!important;"
        data-bs-toggle="modal" data-bs-target="#modalCarrito">
    <span class="fs-4">&#x1F6D2;</span>
    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="carrito-badge">
        <?php echo $total_articulos; ?>
    </span>
</button>

<!-- ── Botón volver arriba ───────────────────────────────────── -->
<button id="btn-top" title="Volver arriba" onclick="window.scrollTo({top:0,behavior:'smooth'})">
    <i class="bi bi-arrow-up"></i>
</button>

<!-- ── Contenido principal ───────────────────────────────────── -->
<div class="container mt-4 mt-md-5">

    <!-- Encabezado de categoría -->
    <div class="cabecera-categoria text-center mb-4">
        <h1 class="titulo-neon-avanzado">
            <?php echo strtoupper(htmlspecialchars($categoria_elegida)); ?>
        </h1>
    </div>

    <!-- Buscador (solo si hay más de 3 productos) -->
    <?php if (count($resultado) > 3): ?>
    <div class="mb-4 px-1 px-md-2">
        <div class="input-group input-group-buscar">
            <span class="input-group-text bg-dark border-secondary text-secondary">
                <i class="bi bi-search"></i>
            </span>
            <input type="text" id="buscar-producto"
                   class="form-control bg-dark text-white border-secondary"
                   placeholder="Buscar en <?php echo htmlspecialchars($categoria_elegida); ?>..."
                   autocomplete="off">
            <button class="btn btn-outline-secondary" type="button" id="btn-limpiar-busqueda"
                    onclick="limpiarBusqueda()" style="display:none;" title="Limpiar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <p id="resultado-busqueda" class="text-secondary small mt-2 ms-1" style="display:none;"></p>
    </div>
    <?php endif; ?>

    <!-- Grid de productos -->
    <div class="row g-3 g-md-4 justify-content-center" id="grid-productos">

        <?php if (count($resultado) === 0): ?>
        <div class="text-center py-5">
            <i class="bi bi-bag-x fs-1 text-secondary mb-3 d-block"></i>
            <p class="text-secondary fs-5">No hay productos disponibles en esta categor&iacute;a.</p>
            <a href="tienda.php" class="btn btn-outline-light mt-2">Ver otras colecciones</a>
        </div>
        <?php endif; ?>

        <?php foreach ($resultado as $producto):
            $tiene_desc  = $producto['descuento'] > 0;
            $precio_final = $tiene_desc
                ? $producto['precio'] - $producto['precio'] * $producto['descuento'] / 100
                : $producto['precio'];
            $stock_bajo  = $producto['stock'] > 0 && $producto['stock'] <= 5;
            $sin_stock   = $producto['stock'] == 0;
        ?>
        <div class="col-6 col-md-4 col-lg-3 producto-item">
            <div class="card producto-card h-100 text-center bg-transparent border-secondary border-opacity-50 shadow-sm">
                <div class="img-container p-2">
                    <img src="<?php echo htmlspecialchars($producto['imagen']); ?>"
                         class="card-img-top rounded shadow"
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                         style="aspect-ratio:1/1;object-fit:cover;">
                </div>
                <div class="card-body d-flex flex-column justify-content-between p-2 p-md-4 text-start">
                    <div>
                        <div class="mb-1 mb-md-2 d-flex flex-wrap gap-1">
                            <span class="badge bg-dark text-secondary border border-secondary">
                                <?php echo htmlspecialchars($producto['marca'] ?? 'STREET NIGHT'); ?>
                            </span>
                            <?php if ($tiene_desc): ?>
                                <span class="badge bg-danger">-<?php echo $producto['descuento']; ?>% OFF</span>
                            <?php endif; ?>
                            <?php if ($sin_stock): ?>
                                <span class="badge bg-secondary">SIN STOCK</span>
                            <?php elseif ($stock_bajo): ?>
                                <span class="badge badge-stock-bajo">&iexcl;LAST <?php echo $producto['stock']; ?>!</span>
                            <?php endif; ?>
                        </div>

                        <h5 class="text-white mb-2 nombre-producto">
                            <?php echo htmlspecialchars($producto['nombre']); ?>
                        </h5>

                        <?php if ($tiene_desc): ?>
                            <p class="text-secondary mb-0 text-decoration-line-through small">
                                $<?php echo number_format($producto['precio'], 2); ?>
                            </p>
                            <p class="text-success fw-bold mb-2 precio-final">
                                $<?php echo number_format($precio_final, 2); ?>
                            </p>
                        <?php else: ?>
                            <p class="text-success fw-bold mb-2 precio-final mt-3">
                                $<?php echo number_format($producto['precio'], 2); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <button type="button"
                            class="btn btn-outline-light w-100 mt-auto py-1 py-md-2 fw-bold btn-ver-detalle"
                            data-bs-toggle="modal"
                            data-bs-target="#modalProducto<?php echo $producto['id']; ?>">
                        VER DETALLES
                    </button>
                </div>
            </div>

            <!-- Modal de detalle del producto -->
            <div class="modal fade" id="modalProducto<?php echo $producto['id']; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-md-down">
                    <div class="modal-content bg-dark border-secondary" style="border:2px solid #333!important;">
                        <div class="modal-header border-secondary">
                            <h6 class="modal-title text-secondary small text-uppercase">
                                <?php echo htmlspecialchars($producto['marca'] ?? 'STREET NIGHT'); ?>
                            </h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-3 p-md-4">
                            <div class="row align-items-center g-3 g-md-4">
                                <div class="col-12 col-md-6 text-center">
                                    <img src="<?php echo htmlspecialchars($producto['imagen']); ?>"
                                         class="img-fluid rounded border border-secondary shadow-lg img-producto-modal">
                                </div>
                                <div class="col-12 col-md-6">
                                    <h2 class="text-uppercase fw-bold mb-2 fs-4 fs-md-2">
                                        <?php echo htmlspecialchars($producto['nombre']); ?>
                                    </h2>

                                    <?php if ($tiene_desc): ?>
                                        <p class="text-secondary text-decoration-line-through mb-0 fs-6">
                                            $<?php echo number_format($producto['precio'], 2); ?>
                                        </p>
                                        <h3 class="text-success fw-bold mb-1">
                                            $<?php echo number_format($precio_final, 2); ?>
                                            <span class="badge bg-danger fs-6 align-middle">-<?php echo $producto['descuento']; ?>%</span>
                                        </h3>
                                    <?php else: ?>
                                        <h3 class="text-success fw-bold mb-1">
                                            $<?php echo number_format($producto['precio'], 2); ?>
                                        </h3>
                                    <?php endif; ?>

                                    <p class="text-secondary small mb-3">
                                        <?php if ($sin_stock): ?>
                                            <span class="badge bg-secondary fs-6">Sin stock disponible</span>
                                        <?php elseif ($stock_bajo): ?>
                                            <span class="badge badge-stock-bajo fs-6">&iexcl;Solo <?php echo $producto['stock']; ?> disponibles!</span>
                                        <?php else: ?>
                                            <i class="bi bi-check-circle-fill text-success me-1"></i>
                                            En stock &middot; <?php echo $producto['stock']; ?> unidades
                                        <?php endif; ?>
                                    </p>

                                    <p class="text-light opacity-75 my-3" style="line-height:1.6;">
                                        Prenda exclusiva de la colecci&oacute;n STREET NIGHT. Dise&ntilde;o de alta resistencia y estilo vanguardista.
                                    </p>

                                    <?php if (!$sin_stock): ?>
                                    <!-- Selector de cantidad -->
                                    <div class="d-flex align-items-center mb-3 gap-2">
                                        <span class="text-secondary small">CANTIDAD:</span>
                                        <button class="btn btn-outline-secondary btn-sm px-3 fw-bold btn-cantidad"
                                                onclick="cambiarCantidad(this, -1)" type="button">&#8722;</button>
                                        <span class="fw-bold text-white fs-5 cantidad-valor" style="min-width:2rem;text-align:center;">1</span>
                                        <button class="btn btn-outline-secondary btn-sm px-3 fw-bold btn-cantidad"
                                                onclick="cambiarCantidad(this, 1)" type="button">+</button>
                                    </div>
                                    <?php endif; ?>

                                    <button class="btn btn-success w-100 py-3 fw-bold fs-5 shadow-sm btn-agregar-carrito"
                                            data-id="<?php echo $producto['id']; ?>"
                                            <?php if ($sin_stock): ?>disabled<?php endif; ?>>
                                        <?php if ($sin_stock): ?>
                                            <i class="bi bi-bag-x me-2"></i>SIN STOCK
                                        <?php else: ?>
                                            A&Ntilde;ADIR AL CARRITO &#x1F6D2;
                                        <?php endif; ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="text-center mt-5 pt-3 mb-5">
        <a href="tienda.php" class="btn btn-outline-light btn-lg btn-volver px-3 px-md-5 py-2 py-md-3 shadow-sm"
           style="border:2px solid #fff;font-family:'Bungee';">
            &larr; VOLVER A LA TIENDA
        </a>
    </div>
</div>

<!-- ── Modal Carrito ──────────────────────────────────────────── -->
<div class="modal fade" id="modalCarrito" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down">
        <div class="modal-content bg-dark border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fuente-callejera" style="color:#00ff88;">TU CARRITO &#x1F6D2;</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="carrito-items-container">
                    <?php if (count($items_carrito) > 0): ?>
                        <?php foreach ($items_carrito as $item):
                            $desc_p = $item['descuento'] ?? 0;
                        ?>
                        <div class="d-flex align-items-center mb-3 p-2 border-bottom border-secondary border-opacity-50">
                            <img src="<?php echo htmlspecialchars($item['imagen']); ?>"
                                 style="width:55px;height:55px;object-fit:cover;"
                                 class="rounded border border-secondary flex-shrink-0">
                            <div class="ms-3 flex-grow-1 overflow-hidden">
                                <h6 class="mb-0 text-uppercase fw-bold text-truncate" style="font-size:.85rem;">
                                    <?php echo htmlspecialchars($item['nombre']); ?>
                                    <?php if ($desc_p > 0): ?>
                                        <span class="badge bg-danger ms-1" style="font-size:.6rem;">-<?php echo $desc_p; ?>%</span>
                                    <?php endif; ?>
                                </h6>
                                <div class="d-flex align-items-center mt-2 gap-1">
                                    <button class="btn btn-sm btn-outline-secondary px-2 py-0 text-white fw-bold"
                                            style="border-radius:4px;"
                                            onclick="modificarCarrito('restar', <?php echo $item['id_carrito']; ?>)">&#8722;</button>
                                    <span class="mx-2 small fw-bold text-info"><?php echo $item['cantidad']; ?></span>
                                    <button class="btn btn-sm btn-outline-secondary px-2 py-0 text-white fw-bold"
                                            style="border-radius:4px;"
                                            onclick="modificarCarrito('sumar', <?php echo $item['id_carrito']; ?>)">+</button>
                                    <button class="btn btn-sm btn-outline-danger px-2 py-0 ms-3" title="Eliminar"
                                            onclick="confirmarEliminar(<?php echo $item['id_carrito']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="text-end fw-bold text-success ms-2 flex-shrink-0">
                                $<?php echo number_format($item['subtotal'], 2); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between align-items-center mt-4 pt-2 border-top border-secondary">
                            <span class="fw-bold fs-5">TOTAL:</span>
                            <span class="text-success fw-bold fs-3">$<?php echo number_format($total_dinero, 2); ?></span>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-cart-x fs-1 text-secondary mb-2 d-block"></i>
                            <p class="text-secondary fs-5 m-0">Tu carrito est&aacute; vac&iacute;o.</p>
                            <p class="text-secondary small">&iexcl;Agrega productos para comenzar!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer border-secondary" id="modal-carrito-footer">
                <button type="button" class="btn btn-outline-secondary text-white" data-bs-dismiss="modal">Seguir comprando</button>
                <?php if ($total_articulos > 0): ?>
                    <a href="pagar.php" class="btn btn-success fw-bold px-4 btn-pagar-link">PAGAR AHORA &#x26A1;</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ── Admin Offcanvas ───────────────────────────────────────── -->
<?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
<div class="offcanvas offcanvas-start bg-dark border-end border-secondary" tabindex="-1" id="menuAdminLateral" style="width:300px;">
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
                <a href="catalogo.php?categoria=PANTALONES" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-tags text-warning me-3 fs-5"></i> Editar Cat&aacute;logo</span>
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
<script>
// ══════════════════════════════════════════
//  TOAST SYSTEM
// ══════════════════════════════════════════
function mostrarToast(mensaje, tipo = 'exito') {
    const container = document.getElementById('toast-container');
    const colores = { exito: '#00ff88', error: '#ff007f', info: '#00bfff' };
    const iconos  = { exito: '✓', error: '✕', info: 'ℹ' };
    const color   = colores[tipo] || colores.info;

    const t = document.createElement('div');
    t.className = 'sn-toast';
    t.style.cssText = `border-color:${color};box-shadow:0 0 20px ${color}40;`;
    t.innerHTML = `<span style="color:${color};margin-right:8px;font-size:1.1rem;">${iconos[tipo]}</span>${mensaje}`;
    container.appendChild(t);

    requestAnimationFrame(() => t.classList.add('visible'));
    setTimeout(() => {
        t.classList.remove('visible');
        setTimeout(() => t.remove(), 350);
    }, 3200);
}

// ══════════════════════════════════════════
//  BADGE ANIMATION
// ══════════════════════════════════════════
function animarBadge() {
    const b = document.getElementById('carrito-badge');
    b.classList.remove('badge-pop');
    void b.offsetWidth;
    b.classList.add('badge-pop');
}

// ══════════════════════════════════════════
//  QUANTITY SELECTOR IN PRODUCT MODALS
// ══════════════════════════════════════════
function cambiarCantidad(btn, delta) {
    const row = btn.closest('.d-flex');
    const span = row.querySelector('.cantidad-valor');
    let v = parseInt(span.textContent) + delta;
    span.textContent = Math.min(99, Math.max(1, v));
}

// ══════════════════════════════════════════
//  AJAX – ADD TO CART
// ══════════════════════════════════════════
document.querySelectorAll('.btn-agregar-carrito').forEach(btn => {
    btn.addEventListener('click', async function () {
        const modal    = this.closest('.modal');
        const cantEl   = modal ? modal.querySelector('.cantidad-valor') : null;
        const cantidad = cantEl ? parseInt(cantEl.textContent) : 1;
        const original = this.innerHTML;

        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Añadiendo…';

        try {
            const res  = await fetch('api/carrito.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ accion: 'agregar', id_producto: parseInt(this.dataset.id), cantidad })
            });
            const data = await res.json();

            if (data.ok) {
                document.getElementById('carrito-badge').textContent = data.count;
                animarBadge();
                renderizarCarrito(data.cart, data.count);
                mostrarToast(data.msg, 'exito');
                if (modal) bootstrap.Modal.getInstance(modal)?.hide();
                if (cantEl) cantEl.textContent = '1';
            } else {
                mostrarToast(data.msg || 'Error al añadir al carrito', 'error');
            }
        } catch (_) {
            mostrarToast('Error de conexión. Intenta de nuevo.', 'error');
        } finally {
            this.disabled = false;
            this.innerHTML = original;
        }
    });
});

// ══════════════════════════════════════════
//  AJAX – CART MODIFICATIONS
// ══════════════════════════════════════════
async function modificarCarrito(accion, idCarrito) {
    try {
        const res  = await fetch('api/carrito.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion, id_carrito: idCarrito })
        });
        const data = await res.json();

        if (data.ok) {
            document.getElementById('carrito-badge').textContent = data.count;
            renderizarCarrito(data.cart, data.count);
        } else {
            mostrarToast(data.msg, 'error');
        }
    } catch (_) {
        mostrarToast('Error al actualizar el carrito', 'error');
    }
}

function confirmarEliminar(idCarrito) {
    if (confirm('¿Eliminar este artículo del carrito?')) {
        modificarCarrito('eliminar', idCarrito);
    }
}

// ══════════════════════════════════════════
//  RENDER CART MODAL FROM JSON
// ══════════════════════════════════════════
function esc(str) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(str));
    return d.innerHTML;
}

function renderizarCarrito(cart, count) {
    const container = document.getElementById('carrito-items-container');
    const footer    = document.getElementById('modal-carrito-footer');

    if (!cart || !cart.items.length) {
        container.innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-cart-x fs-1 text-secondary mb-2 d-block"></i>
                <p class="text-secondary fs-5 m-0">Tu carrito está vacío.</p>
                <p class="text-secondary small">¡Agrega productos para comenzar!</p>
            </div>`;
        footer.querySelector('.btn-pagar-link')?.remove();
        return;
    }

    let html = '';
    cart.items.forEach(item => {
        const badge = item.descuento > 0
            ? `<span class="badge bg-danger ms-1" style="font-size:.6rem;">-${item.descuento}%</span>`
            : '';
        html += `
        <div class="d-flex align-items-center mb-3 p-2 border-bottom border-secondary border-opacity-50">
            <img src="${esc(item.imagen)}" style="width:55px;height:55px;object-fit:cover;"
                 class="rounded border border-secondary flex-shrink-0">
            <div class="ms-3 flex-grow-1 overflow-hidden">
                <h6 class="mb-0 text-uppercase fw-bold text-truncate" style="font-size:.85rem;">
                    ${esc(item.nombre)}${badge}
                </h6>
                <div class="d-flex align-items-center mt-2 gap-1">
                    <button class="btn btn-sm btn-outline-secondary px-2 py-0 text-white fw-bold"
                            style="border-radius:4px;" onclick="modificarCarrito('restar',${item.id_carrito})">−</button>
                    <span class="mx-2 small fw-bold text-info">${item.cantidad}</span>
                    <button class="btn btn-sm btn-outline-secondary px-2 py-0 text-white fw-bold"
                            style="border-radius:4px;" onclick="modificarCarrito('sumar',${item.id_carrito})">+</button>
                    <button class="btn btn-sm btn-outline-danger px-2 py-0 ms-3" title="Eliminar"
                            onclick="confirmarEliminar(${item.id_carrito})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            <div class="text-end fw-bold text-success ms-2 flex-shrink-0">$${parseFloat(item.subtotal).toFixed(2)}</div>
        </div>`;
    });

    html += `
    <div class="d-flex justify-content-between align-items-center mt-4 pt-2 border-top border-secondary">
        <span class="fw-bold fs-5">TOTAL:</span>
        <span class="text-success fw-bold fs-3">$${parseFloat(cart.total).toFixed(2)}</span>
    </div>`;

    container.innerHTML = html;

    if (!footer.querySelector('.btn-pagar-link')) {
        const a = document.createElement('a');
        a.href = 'pagar.php';
        a.className = 'btn btn-success fw-bold px-4 btn-pagar-link';
        a.innerHTML = 'PAGAR AHORA ⚡';
        footer.appendChild(a);
    }
}

// ══════════════════════════════════════════
//  PRODUCT SEARCH FILTER
// ══════════════════════════════════════════
const inputBuscar = document.getElementById('buscar-producto');
if (inputBuscar) {
    const btnLimpiar = document.getElementById('btn-limpiar-busqueda');
    const infoEl     = document.getElementById('resultado-busqueda');
    const items      = document.querySelectorAll('.producto-item');

    inputBuscar.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        btnLimpiar.style.display = q ? '' : 'none';
        let visibles = 0;

        items.forEach(el => {
            const nombre = el.querySelector('.nombre-producto')?.textContent.toLowerCase() ?? '';
            const show   = !q || nombre.includes(q);
            el.style.display = show ? '' : 'none';
            if (show) visibles++;
        });

        if (q) {
            infoEl.style.display = '';
            infoEl.textContent = visibles === 0
                ? 'No se encontraron productos.'
                : `${visibles} producto${visibles !== 1 ? 's' : ''} encontrado${visibles !== 1 ? 's' : ''}.`;
        } else {
            infoEl.style.display = 'none';
        }
    });
}

function limpiarBusqueda() {
    const i = document.getElementById('buscar-producto');
    i.value = '';
    i.dispatchEvent(new Event('input'));
    i.focus();
}

// ══════════════════════════════════════════
//  BACK TO TOP
// ══════════════════════════════════════════
const btnTop = document.getElementById('btn-top');
window.addEventListener('scroll', () => {
    btnTop.classList.toggle('visible', window.scrollY > 320);
}, { passive: true });

// ══════════════════════════════════════════
//  ABRIR CARRITO si viene por URL (compat)
// ══════════════════════════════════════════
<?php if (isset($_GET['carrito'])): ?>
new bootstrap.Modal(document.getElementById('modalCarrito')).show();
<?php endif; ?>
</script>
</body>
</html>
