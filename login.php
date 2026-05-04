<?php
session_start();
if (isset($_SESSION['espectador'])) {
    header("Location: Vista/dashboard_espectador.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Claquetazo - Login Espectador</title>
    <style>
        body { background-color: #f5f5dc; font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; color: #3e2723; }
        .login-card { background: #fffaf0; padding: 2.5rem; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border: 1px solid #d2b48c; width: 350px; text-align: center; }
        img { width: 160px; margin-bottom: 1.5rem; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #d2b48c; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #5d4037; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .error { color: #bf360c; font-size: 0.9rem; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="login-card">
        <img src="media/logo.png" alt="Claquetazo">
        <h2>Portal Espectador</h2>
        <form action="Controlador/EspectadorController.php" method="POST">
            <input type="hidden" name="accion" value="login">
            <input type="email" name="correo" placeholder="Correo Electrónico" required>
            <!-- El name debe ser 'contrasena' -->
            <input type="password" name="contrasena" placeholder="Contraseña" required>
            <button type="submit">INGRESAR</button>
        </form>
        <?php if (isset($_GET['error'])): ?>
            <p class="error">⚠️ Credenciales incorrectas</p>
        <?php endif; ?>
    </div>
</body>
</html>