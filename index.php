<?php
session_start();

// --- 1. EL PORTERO: ¿Ya tienes cuenta y sesión iniciada? ---
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] === 'admin') {
        header("Location: admin_productos.php");
    } else {
        header("Location: tienda.php"); // Redirige a la nueva tienda.php
    }
    exit;
}

require_once 'config/consultas.php';
$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['usuario'];
    $pass = $_POST['password'];
    $pass_confirm = $_POST['confirm_password'];

    if ($pass !== $pass_confirm) {
        $mensaje = "<p class='text-danger text-center fw-bold'>Las contraseñas no coinciden.</p>";
    } else {
        $check = $conexion->prepare("SELECT id FROM usuarios WHERE usuario = :u");
        $check->execute(['u' => $user]);
        
        if ($check->rowCount() > 0) {
            $mensaje = "<p class='text-warning text-center fw-bold'>El nombre de usuario ya está en uso.</p>";
        } else {
            // --- 2. SEGURIDAD: Encriptamos la contraseña ---
            $pass_encriptada = password_hash($pass, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO usuarios (usuario, password, rol) VALUES (:u, :p, 'cliente')";
            $stmt = $conexion->prepare($sql);
            
            if ($stmt->execute(['u' => $user, 'p' => $pass_encriptada])) {
                $mensaje = "<div class='alert alert-success text-center'>¡Registro exitoso!<br>Ya puedes <a href='login.php' class='alert-link' style='color: #ff007f;'>iniciar sesión aquí</a>.</div>";
            } else {
                $mensaje = "<p class='text-danger text-center'>Error al registrar. Inténtalo de nuevo.</p>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | STREET NIGHT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Ícono de la mascota en la pestaña del navegador -->
    <link rel="icon" type="image/png" href="assets/img/mascota.png">
</head>
<body class="text-white d-flex align-items-center" style="min-height: 100vh;">

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4 admin-card">
                
                <h2 class="text-center fuente-callejera mb-4" style="color: #00ff88; text-shadow: 0 0 10px #00ff88;">UNIRSE A LA CALLE</h2>
                
                <?php echo $mensaje; ?>

                <form method="POST">
                    <label class="form-label">Crea tu Usuario</label>
                    <input type="text" name="usuario" class="form-control mb-3" placeholder="Ej: StreetVibes99" required>
                    
                    <label class="form-label">Contraseña</label>
                    <div class="input-group mb-3">
                        <input type="password" name="password" id="campo-pass" class="form-control" placeholder="••••••••" required>
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="togglePassword('campo-pass', this)" tabindex="-1" title="Mostrar/ocultar">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <label class="form-label">Confirmar Contraseña</label>
                    <div class="input-group mb-4">
                        <input type="password" name="confirm_password" id="campo-pass2" class="form-control" placeholder="••••••••" required>
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="togglePassword('campo-pass2', this)" tabindex="-1" title="Mostrar/ocultar">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    
                    <button type="submit" class="btn btn-guardar w-100 py-2">REGISTRARSE ⚡</button>
                </form>

                <div class="text-center mt-4">
                    <p class="small text-secondary">¿Ya tienes cuenta? <a href="login.php" style="color: #ff007f;">Inicia sesión aquí</a></p>
                    <a href="tienda.php" class="text-secondary text-decoration-none small">← Ver el catálogo</a>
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