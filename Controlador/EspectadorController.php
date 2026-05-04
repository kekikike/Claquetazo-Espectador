<?php
require_once '../Config/db.php';
require_once '../Repository/EspectadorRepository.php';
session_start();

$repo = new EspectadorRepository($pdo);

if (isset($_POST['accion'])) {
    switch ($_POST['accion']) {
        case 'login':
            // Usamos 'contrasena' como en tu SQL
            $user = $repo->login($_POST['correo'], $_POST['contrasena']);
            if ($user) {
                $_SESSION['espectador'] = $user;
                header("Location: ../Vista/dashboard_espectador.php");
            } else {
                header("Location: ../login.php?error=1");
            }
            break;

        case 'procesar_pago':
            $res = $repo->registrarCompra(
                $_SESSION['espectador']['id_espectador'],
                $_POST['id_sesion'],
                $_POST['monto'],
                'Tarjeta de Crédito'
            );

            if ($res) {
                header("Location: ../Vista/dashboard_espectador.php?compra_exitosa=" . $res);
            } else {
                header("Location: ../Vista/dashboard_espectador.php?error=pago");
            }
            break;
    }
}