<?php
session_start();
require_once '../config/consultas.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'No autenticado']);
    exit;
}

$id_usuario = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$accion = $data['accion'] ?? '';

function getCartCount($conexion, $id_usuario) {
    $stmt = $conexion->prepare("SELECT SUM(cantidad) as total FROM carrito WHERE id_usuario = :u");
    $stmt->execute(['u' => $id_usuario]);
    $row = $stmt->fetch();
    return (int)($row['total'] ?? 0);
}

function getCartData($conexion, $id_usuario) {
    $stmt = $conexion->prepare("
        SELECT c.id as id_carrito, p.id as id_producto, p.nombre, p.precio, p.imagen, p.descuento, c.cantidad
        FROM carrito c
        INNER JOIN productos p ON c.id_producto = p.id
        WHERE c.id_usuario = :u
        ORDER BY c.id DESC
    ");
    $stmt->execute(['u' => $id_usuario]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = 0;
    foreach ($items as &$item) {
        $desc = (float)($item['descuento'] ?? 0);
        $item['precio_unitario'] = round($item['precio'] - ($item['precio'] * $desc / 100), 2);
        $item['subtotal'] = round($item['precio_unitario'] * $item['cantidad'], 2);
        $total += $item['subtotal'];
    }
    unset($item);

    return ['items' => $items, 'total' => round($total, 2)];
}

switch ($accion) {
    case 'agregar':
        $id_producto = (int)($data['id_producto'] ?? 0);
        $cantidad = max(1, (int)($data['cantidad'] ?? 1));

        if (!$id_producto) {
            echo json_encode(['ok' => false, 'msg' => 'Producto inválido']);
            exit;
        }

        $stmt = $conexion->prepare("SELECT id, stock, nombre FROM productos WHERE id = :id AND activo = 1");
        $stmt->execute(['id' => $id_producto]);
        $producto = $stmt->fetch();

        if (!$producto) {
            echo json_encode(['ok' => false, 'msg' => 'Producto no disponible']);
            exit;
        }

        $check = $conexion->prepare("SELECT id, cantidad FROM carrito WHERE id_usuario = :u AND id_producto = :p");
        $check->execute(['u' => $id_usuario, 'p' => $id_producto]);
        $existente = $check->fetch();

        // 🔒 CANDADO 1: Verificamos si supera el stock real al agregar desde el catálogo
        $cantidad_total_pedida = $existente ? ($existente['cantidad'] + $cantidad) : $cantidad;

        if ($cantidad_total_pedida > $producto['stock']) {
            echo json_encode([
                'ok' => false, 
                'msg' => 'Solo hay ' . $producto['stock'] . ' unidades disponibles.'
            ]);
            exit;
        }

        if ($existente) {
            $upd = $conexion->prepare("UPDATE carrito SET cantidad = :c WHERE id = :id");
            $upd->execute(['c' => $cantidad_total_pedida, 'id' => $existente['id']]);
        } else {
            $ins = $conexion->prepare("INSERT INTO carrito (id_usuario, id_producto, cantidad) VALUES (:u, :p, :c)");
            $ins->execute(['u' => $id_usuario, 'p' => $id_producto, 'c' => $cantidad]);
        }

        echo json_encode([
            'ok'    => true,
            'msg'   => '¡' . htmlspecialchars($producto['nombre'], ENT_QUOTES) . ' añadido al carrito!',
            'count' => getCartCount($conexion, $id_usuario),
            'cart'  => getCartData($conexion, $id_usuario),
        ]);
        break;

    case 'sumar':
    case 'restar':
    case 'eliminar':
        $id_carrito = (int)($data['id_carrito'] ?? 0);

        if (!$id_carrito) {
            echo json_encode(['ok' => false, 'msg' => 'Item inválido']);
            exit;
        }

        if ($accion === 'sumar') {
            // 🔒 CANDADO 2: Verificamos el stock antes de sumar +1 dentro del modal del carrito
            $check = $conexion->prepare("
                SELECT c.cantidad as cant_carrito, p.stock 
                FROM carrito c 
                INNER JOIN productos p ON c.id_producto = p.id 
                WHERE c.id = :id AND c.id_usuario = :u
            ");
            $check->execute(['id' => $id_carrito, 'u' => $id_usuario]);
            $item = $check->fetch();

            if ($item) {
                if ($item['cant_carrito'] + 1 > $item['stock']) {
                    echo json_encode(['ok' => false, 'msg' => 'Stock máximo alcanzado']);
                    exit;
                }
                
                $stmt = $conexion->prepare("UPDATE carrito SET cantidad = cantidad + 1 WHERE id = :id AND id_usuario = :u");
                $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
            }

        } elseif ($accion === 'restar') {
            $check = $conexion->prepare("SELECT cantidad FROM carrito WHERE id = :id AND id_usuario = :u");
            $check->execute(['id' => $id_carrito, 'u' => $id_usuario]);
            $item = $check->fetch();
            if ($item && $item['cantidad'] > 1) {
                $stmt = $conexion->prepare("UPDATE carrito SET cantidad = cantidad - 1 WHERE id = :id AND id_usuario = :u");
                $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
            }
        } elseif ($accion === 'eliminar') {
            $stmt = $conexion->prepare("DELETE FROM carrito WHERE id = :id AND id_usuario = :u");
            $stmt->execute(['id' => $id_carrito, 'u' => $id_usuario]);
        }

        echo json_encode([
            'ok'    => true,
            'count' => getCartCount($conexion, $id_usuario),
            'cart'  => getCartData($conexion, $id_usuario),
        ]);
        break;

    default:
        echo json_encode(['ok' => false, 'msg' => 'Acción desconocida']);
}