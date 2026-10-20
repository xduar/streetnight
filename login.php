<?php
session_start();
require 'config/consultas.php';

// Si el usuario ya inició sesión antes, lo mandamos directo a donde le toca sin pedirle clave
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] === 'admin') {
        header("Location: admin_productos.php");
    } else {
        header("Location: tienda.php");
    }
    exit;
}

// Cuando el usuario le da clic al botón "INGRESAR"
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['usuario'];
    $pass = $_POST['password'];

    // 1. Buscamos a la persona SOLO por su nombre de usuario
    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE usuario = :u");
    $stmt->execute(['u' => $user]);
    $usuario_encontrado = $stmt->fetch();

    // 2. VALIDACIÓN: ¿Existe el usuario Y la contraseña coincide con el código secreto (hash)?
    if ($usuario_encontrado && password_verify($pass, $usuario_encontrado['password'])) {
        
        // Guardamos los datos en la memoria de la sesión
        $_SESSION['user_id'] = $usuario_encontrado['id'];
        $_SESSION['usuario'] = $usuario_encontrado['usuario'];
        $_SESSION['rol']     = $usuario_encontrado['rol'];

        // 🚦 REDIRECCIÓN SEGÚN EL ROL
        if ($_SESSION['rol'] === 'admin') {
            header("Location: admin_productos.php");
        } else {
            header("Location: tienda.php"); // El cliente va a tu nuevo catálogo
        }
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | STREET NIGHT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <!-- Ícono de la mascota en la pestaña del navegador -->
    <link rel="icon" type="image/png" href="assets/img/mascota.png">
</head>
<body class="text-white d-flex align-items-center" style="min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4 admin-card">
                <h2 class="text-center fuente-callejera mb-4" style="color: #ff007f; text-shadow: 0 0 10px #ff007f;">ENTRAR</h2>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger text-center py-2 fw-bold"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <label class="form-label">Usuario</label>
                    <input type="text" name="usuario" class="form-control mb-3"
                           autocomplete="username" required autofocus>

                    <label class="form-label">Contraseña</label>
                    <div class="input-group mb-4">
                        <input type="password" name="password" id="campo-password"
                               class="form-control" autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="togglePassword('campo-password', this)" tabindex="-1"
                                title="Mostrar/ocultar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn btn-guardar w-100 py-2">INGRESAR ⚡</button>
                </form>

                <div class="text-center mt-4">
                    <p class="small text-secondary">¿No tienes cuenta? <a href="index.php" style="color: #00ff88;">Regístrate aquí</a></p>
                </div>
            </div>
        </div>
    </div>
    <script>
    function togglePassword(id, btn) {
        const input = document.getElementById(id);
        const icon  = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>