<?php
session_start();
// Seguridad: Solo admin
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: tienda.php");
    exit;
}

// Llamamos a la configuración centralizada
require_once 'config/consultas.php';

$mensaje = "";

// ==========================================
// 🔔 SISTEMA DE MENSAJES (Lee la URL limpia)
// ==========================================
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'creado') {
        $mensaje = "<div class='alert alert-success alert-dismissible fade show shadow-sm'>✅ Producto creado y fondo removido<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif ($_GET['msg'] == 'error_ia') {
        $mensaje = "<div class='alert alert-warning alert-dismissible fade show shadow-sm'>⚠️ Producto creado, pero falló<small>Revisa que Python esté bien instalado.</small> <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif ($_GET['msg'] == 'cat_agregada') {
        $mensaje = "<div class='alert alert-success alert-dismissible fade show shadow-sm'>✅ Categoría agregada con éxito. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif ($_GET['msg'] == 'borrado') {
        $mensaje = "<div class='alert alert-danger alert-dismissible fade show shadow-sm'>🗑️ Producto eliminado permanentemente. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif ($_GET['msg'] == 'error_carrito') {
        $mensaje = "<div class='alert alert-warning alert-dismissible fade show shadow-sm'><strong>⚠️ No se pudo eliminar:</strong> El producto está en un carrito de compras. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif ($_GET['msg'] == 'actualizado') {
        $mensaje = "<div class='alert alert-info alert-dismissible fade show shadow-sm'>🔹 Producto actualizado con éxito. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    // Recolección de datos básicos
    $nombre = $_POST['nombre'];
    $precio = $_POST['precio'];
    $stock  = $_POST['stock'];
    $marca  = $_POST['marca'];
    $categoria = $_POST['categoria'];
    $descuento = $_POST['descuento'] ?? 0;

    // Gestión de Imagen con IA
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $nombre_base = time();

        $ruta_temp  = "uploads/producto/temp_" . $nombre_base . "." . $ext;
        $ruta_final = "uploads/producto/" . $nombre_base . ".png";

        if (!is_dir('uploads/producto/')) {
            mkdir('uploads/producto/', 0777, true);
        }

        // Paso 1: Guardar materia prima
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_temp)) {

            // Paso 2: Ejecutar Bot de Python
            $comando = "python bot_recorte.py " . escapeshellarg($ruta_temp) . " " . escapeshellarg($ruta_final) . " 2>&1";
            $salida = shell_exec($comando);

            // Paso 3: Verificar resultado y limpiar
            if (trim($salida) === "EXITO") {
                $imagen_db = $ruta_final;
                if (file_exists($ruta_temp)) unlink($ruta_temp); // 🗑️ Borrar temporal
                $estado = "creado";
            } else {
                $imagen_db = $ruta_temp; // Si falla la IA, usamos la original
                $estado = "error_ia";
            }

            // Paso 4: Insertar en la Base de Datos
            $sql = "INSERT INTO productos (nombre, categoria, precio, stock, marca, imagen, activo, descuento) 
                    VALUES (:n, :c, :p, :s, :m, :i, 1, :d)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':n' => $nombre,
                ':c' => $categoria,
                ':p' => $precio,
                ':s' => $stock,
                ':m' => $marca,
                ':i' => $imagen_db,
                ':d' => $descuento
            ]);

            // Redirección para limpiar URL
            header("Location: admin_productos.php?msg=" . $estado);
            exit;
        }
    }
}

// --- 1.5 LÓGICA: AGREGAR NUEVA CATEGORÍA ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_category') {
    $nueva_cat = strtolower(trim($_POST['nueva_categoria']));
    if (!empty($nueva_cat)) {
        $stmt = $conexion->prepare("INSERT INTO categorias (nombre, activo) VALUES (:n, 1)");
        $stmt->execute([':n' => $nueva_cat]);
        header("Location: admin_productos.php?msg=cat_agregada");
        exit;
    }
}

// --- 1. LÓGICA: ACTIVAR/DESACTIVAR CATEGORÍA ---
if (isset($_GET['toggle_cat']) && isset($_GET['estado_cat'])) {
    $id_cat = $_GET['toggle_cat'];
    $nuevo_estado = $_GET['estado_cat'];
    $stmt = $conexion->prepare("UPDATE categorias SET activo = :estado WHERE id = :id");
    $stmt->execute([':estado' => $nuevo_estado, ':id' => $id_cat]);
    header("Location: admin_productos.php");
    exit;
}

// --- 2. LÓGICA: ACTIVAR/OCULTAR PRODUCTO (Toggle) ---
if (isset($_GET['action']) && $_GET['action'] == 'toggle_status' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $nuevo_estado = $_GET['new_status'];
    $stmt = $conexion->prepare("UPDATE productos SET activo = :estado WHERE id = :id");
    $stmt->execute([':estado' => $nuevo_estado, ':id' => $id]);
    header("Location: admin_productos.php");
    exit;
}

// --- 3. LÓGICA: ELIMINACIÓN PERMANENTE ---
if (isset($_GET['action']) && $_GET['action'] == 'hard_delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $stmt = $conexion->prepare("DELETE FROM productos WHERE id = :id");
        $stmt->execute([':id' => $id]);
        header("Location: admin_productos.php?msg=borrado");
        exit;
    } catch (PDOException $e) {
        header("Location: admin_productos.php?msg=error_carrito");
        exit;
    }
}

// --- 4. LÓGICA: ACTUALIZACIÓN ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $nombre    = $_POST['nombre'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $precio    = $_POST['precio'] ?? '';
    $stock     = $_POST['stock'] ?? '';
    $marca     = $_POST['marca'] ?? '';
    $activo    = $_POST['activo'] ?? 1;
    $descuento = $_POST['descuento'] ?? 0;
    $id        = $_POST['id'];

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == UPLOAD_ERR_OK) {
        $ruta_destino = "uploads/producto/" . time() . "_" . $_FILES['imagen']['name'];
        move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_destino);
        $sql = "UPDATE productos SET nombre=:nombre, categoria=:categoria, precio=:precio, stock=:stock, marca=:marca, imagen=:imagen, activo=:activo, descuento=:descuento WHERE id=:id";
        $params = [':nombre' => $nombre, ':categoria' => $categoria, ':precio' => $precio, ':stock' => $stock, ':marca' => $marca, ':imagen' => $ruta_destino, ':activo' => $activo, ':descuento' => $descuento, ':id' => $id];
    } else {
        $sql = "UPDATE productos SET nombre=:nombre, categoria=:categoria, precio=:precio, stock=:stock, marca=:marca, activo=:activo, descuento=:descuento WHERE id=:id";
        $params = [':nombre' => $nombre, ':categoria' => $categoria, ':precio' => $precio, ':stock' => $stock, ':marca' => $marca, ':activo' => $activo, ':descuento' => $descuento, ':id' => $id];
    }
    $conexion->prepare($sql)->execute($params);
    header("Location: admin_productos.php?msg=actualizado");
    exit;
}

// --- 5. CONSULTAS ---
$total_prod = $conexion->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$bajo_stock = $conexion->query("SELECT COUNT(*) FROM productos WHERE stock < 5")->fetchColumn();
$inactivos  = $conexion->query("SELECT COUNT(*) FROM productos WHERE activo = 0")->fetchColumn();
$categorias_db = $conexion->query("SELECT * FROM categorias")->fetchAll(PDO::FETCH_ASSOC);

$search = isset($_GET['q']) ? $_GET['q'] : '';
$sql_lista = $search ? "SELECT * FROM productos WHERE nombre LIKE :q OR marca LIKE :q OR categoria LIKE :q ORDER BY id DESC" : "SELECT * FROM productos ORDER BY id DESC";
$stmt_lista = $conexion->prepare($sql_lista);
if ($search) $stmt_lista->execute([':q' => "%$search%"]);
else $stmt_lista->execute();
$lista_productos = $stmt_lista->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>STREET NIGHT | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="icon" type="image/png" href="assets/img/mascota.png">
    <style>
        :root {
            --neon-pink: #ff007f;
            --neon-blue: #00d4ff;
            --neon-green: #00ff88;
        }

        body {
            background: #0a0c10;
            color: #fff;
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        .fuente-callejera {
            font-family: 'Bungee', cursive;
        }

        .stat-card {
            background: #161b22;
            border-radius: 15px;
            border: 1px solid #30363d;
        }

        .glass-card {
            background: rgba(22, 27, 34, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid #30363d;
            border-radius: 20px;
        }
    </style>
</head>

<body>

    <div class="d-flex">
        <main class="flex-grow-1 p-4 p-md-5" style="max-height: 100vh; overflow-y: auto;">

            <header class="mb-5 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-light border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuAdminLateral">
                        <i class="bi bi-list fs-2"></i>
                    </button>
                    <h2 class="fuente-callejera mb-0 text-white">Gestión de Inventario</h2>
                </div>

                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control bg-dark border-secondary text-white" placeholder="Buscar..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                </form>
            </header>

            <?php echo $mensaje; ?>

            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="stat-card p-4 d-flex align-items-center">
                        <div class="h3 me-3 text-primary"><i class="bi bi-box"></i></div>
                        <div><small class="text-white-50 fw-bold">Total</small>
                            <h4 class="mb-0 fw-bold"><?php echo $total_prod; ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card p-4 d-flex align-items-center">
                        <div class="h3 me-3 text-danger"><i class="bi bi-exclamation-triangle"></i></div>
                        <div><small class="text-white-50 fw-bold">Stock Bajo</small>
                            <h4 class="mb-0 fw-bold"><?php echo $bajo_stock; ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card p-4 d-flex align-items-center">
                        <div class="h3 me-3 text-warning"><i class="bi bi-eye-slash"></i></div>
                        <div><small class="text-white-50 fw-bold">Inactivos</small>
                            <h4 class="mb-0 fw-bold"><?php echo $inactivos; ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="glass-card p-4">
                        <div class="d-flex justify-content-between mb-4 align-items-center">
                            <h5 class="fuente-callejera text-neon-blue mb-0">Inventario</h5>
                            <button class="btn btn-success btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#createModal">+ Nuevo</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Foto</th>
                                        <th>Producto</th>
                                        <th>Stock</th>
                                        <th>Precio</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lista_productos as $item): ?>
                                        <tr>
                                            <td><img src="<?php echo $item['imagen']; ?>" width="45" height="45" style="object-fit: cover;" class="rounded"></td>
                                            <td>
                                                <div class="fw-bold"><?php echo $item['nombre']; ?></div>
                                                <small class="text-muted text-capitalize"><?php echo $item['categoria']; ?></small>
                                            </td>
                                            <td><span class="badge <?php echo $item['stock'] < 5 ? 'bg-danger' : 'bg-dark border border-secondary'; ?>"><?php echo $item['stock']; ?></span></td>
                                            <td class="text-success fw-bold">$<?php echo $item['precio']; ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-info me-1" onclick='fillEditModal(<?php echo json_encode($item); ?>)' data-bs-toggle="modal" data-bs-target="#editModal"><i class="bi bi-pencil"></i></button>

                                                <?php if ($item['activo'] == 1): ?>
                                                    <a href="?action=toggle_status&id=<?php echo $item['id']; ?>&new_status=0" class="btn btn-sm btn-outline-warning me-1"><i class="bi bi-eye-slash"></i></a>
                                                <?php else: ?>
                                                    <a href="?action=toggle_status&id=<?php echo $item['id']; ?>&new_status=1" class="btn btn-sm btn-success me-1"><i class="bi bi-eye"></i></a>
                                                <?php endif; ?>

                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="prepararEliminar(<?php echo $item['id']; ?>)" data-bs-toggle="modal" data-bs-target="#deleteModal"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="glass-card p-4">
                        <h5 class="fuente-callejera text-neon-green mb-4">Gestión Temporada</h5>

                        <form method="POST" class="d-flex gap-2 mb-4">
                            <input type="hidden" name="action" value="add_category">
                            <input type="text" name="nueva_categoria" class="form-control bg-dark border-secondary text-white" placeholder="Nueva categoría..." required>
                            <button type="submit" class="btn btn-success fw-bold">+</button>
                        </form>

                        <?php foreach ($categorias_db as $cat): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 border border-secondary rounded bg-dark bg-opacity-25">
                                <span class="text-capitalize fw-bold"><?php echo $cat['nombre']; ?></span>
                                <a href="?toggle_cat=<?php echo $cat['id']; ?>&estado_cat=<?php echo $cat['activo'] == 1 ? 0 : 1; ?>"
                                    class="btn btn-sm <?php echo $cat['activo'] == 1 ? 'btn-success' : 'btn-outline-danger'; ?>">
                                    <?php echo $cat['activo'] == 1 ? 'Activa' : 'Oculta'; ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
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

    <div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card text-white">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fuente-callejera text-neon-green">Nuevo Producto</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="" method="POST" enctype="multipart/form-data" class="row g-3">
                        <input type="hidden" name="action" value="create">
                        <div class="col-12"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control bg-dark text-white border-secondary" required></div>
                        <div class="col-md-6"><label class="form-label">Categoría</label>
                            <select name="categoria" class="form-select bg-dark text-white border-secondary">
                                <?php foreach ($categorias_db as $c): ?> <option value="<?php echo $c['nombre']; ?>"><?php echo ucfirst($c['nombre']); ?></option> <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Precio</label><input type="number" step="0.01" name="precio" class="form-control bg-dark text-white border-secondary" required></div>
                        <div class="col-md-6"><label class="form-label">Stock</label><input type="number" name="stock" class="form-control bg-dark text-white border-secondary" required></div>
                        <div class="col-md-6"><label class="form-label">Marca</label><input type="text" name="marca" class="form-control bg-dark text-white border-secondary" required></div>
                        <div class="col-md-6"><label class="form-label text-warning">Estado</label><select name="activo" class="form-select bg-dark text-white border-secondary">
                                <option value="1">Visible</option>
                                <option value="0">Oculto</option>
                            </select></div>
                        <div class="col-md-6"><label class="form-label text-warning">Descuento %</label><input type="number" name="descuento" value="0" class="form-control bg-dark text-white border-secondary"></div>
                        <div class="col-12"><label class="form-label">Imagen</label><input type="file" name="imagen" class="form-control bg-dark text-white border-secondary" required></div>
                        <button type="submit" class="btn btn-success w-100 fw-bold mt-3 text-dark">PUBLICAR PRODUCTO 🚀</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card text-white">
                <div class="modal-header border-secondary text-neon-blue">
                    <h5 class="modal-title fuente-callejera">Editar Prenda</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="" method="POST" enctype="multipart/form-data" class="row g-3">
                        <input type="hidden" name="action" value="update"><input type="hidden" name="id" id="edit_id">
                        <div class="col-12"><label class="form-label">Nombre</label><input type="text" name="nombre" id="edit_nombre" class="form-control bg-dark text-white border-secondary"></div>
                        <div class="col-md-6"><label class="form-label">Precio</label><input type="number" step="0.01" name="precio" id="edit_precio" class="form-control bg-dark text-white border-secondary"></div>
                        <div class="col-md-6"><label class="form-label">Stock</label><input type="number" name="stock" id="edit_stock" class="form-control bg-dark text-white border-secondary"></div>
                        <div class="col-md-6"><label class="form-label">Marca</label><input type="text" name="marca" id="edit_marca" class="form-control bg-dark text-white border-secondary"></div>
                        <div class="col-md-6"><label class="form-label">Descuento</label><input type="number" name="descuento" id="edit_descuento" class="form-control bg-dark text-white border-secondary"></div>
                        <div class="col-12"><label class="form-label text-info">Imagen (Opcional)</label><input type="file" name="imagen" class="form-control bg-dark text-white border-secondary"></div>
                        <input type="hidden" name="categoria" id="edit_categoria">
                        <input type="hidden" name="activo" id="edit_activo">
                        <button type="submit" class="btn btn-info w-100 fw-bold mt-4 text-dark">GUARDAR CAMBIOS 💾</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card text-white border-danger">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> Confirmar Acción</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="bi bi-trash3 text-danger mb-3" style="font-size: 3rem;"></i>
                    <p class="fs-5 mb-1">¿Estás completamente seguro de eliminar esta prenda?</p>
                    <small class="text-white-50">Esta acción no se puede deshacer y borrará el producto de la tienda.</small>
                </div>
                <div class="modal-footer border-secondary justify-content-center">
                    <button type="button" class="btn btn-outline-light px-4" data-bs-dismiss="modal">Cancelar</button>
                    <a href="#" id="btnConfirmarEliminar" class="btn btn-danger fw-bold px-4">SÍ, ELIMINAR</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Llenar datos en el modal de Editar (Versión completa)
        function fillEditModal(p) {
            document.getElementById('edit_id').value = p.id;
            document.getElementById('edit_nombre').value = p.nombre;
            document.getElementById('edit_precio').value = p.precio;
            document.getElementById('edit_stock').value = p.stock;
            document.getElementById('edit_marca').value = p.marca;
            document.getElementById('edit_descuento').value = p.descuento;
            document.getElementById('edit_categoria').value = p.categoria;
            document.getElementById('edit_activo').value = p.activo;
        }

        // Llenar ID en el modal de Eliminar
        function prepararEliminar(id) {
            document.getElementById('btnConfirmarEliminar').href = "?action=hard_delete&id=" + id;
        }

        // MAGIA 1: Ocultar alertas solas después de 4 segundos ⏱️
        setTimeout(function() {
            let alertas = document.querySelectorAll('.alert');
            alertas.forEach(function(alerta) {
                // Usamos Bootstrap para cerrarla con una animación suave
                let bsAlert = new bootstrap.Alert(alerta);
                bsAlert.close();
            });
        }, 4000);

        // MAGIA 2: Limpiar la barra de direcciones para que no se repitan mensajes 🧹
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.pathname);
        }
    </script>
</body>

</html>