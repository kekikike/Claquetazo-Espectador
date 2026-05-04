<?php
require_once '../Config/db.php';
require_once '../Repository/EspectadorRepository.php';
session_start();

// Verificación de sesión de Espectador
if (!isset($_SESSION['espectador'])) {
    header("Location: ../login.php");
    exit();
}

$repo = new EspectadorRepository($pdo);
$cartelera = $repo->obtenerCartelera();
$reembolso = $repo->obtenerReembolsoPendiente($_SESSION['espectador']['id_espectador']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claquetazo - Cartelera de Cine</title>
    <style>
        :root {
            --cafe-oscuro: #3e2723;
            --cafe-claro: #5d4037;
            --beige: #f5f5dc;
            --dorado: #d2b48c;
            --blanco: #fffaf0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--beige);
            margin: 0;
            color: var(--cafe-oscuro);
        }

        /* Navbar Estilo Claquetazo */
        .navbar {
            background-color: var(--cafe-oscuro);
            color: var(--blanco);
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .navbar h1 { margin: 0; font-size: 1.5rem; letter-spacing: 2px; }

        /* Notificación de Reembolso (Aparece una vez) */
        .reembolso-banner {
            background-color: #ffecb3;
            border: 1px solid #ffcc80;
            padding: 15px 5%;
            text-align: center;
            color: #795548;
        }

        .reembolso-banner button {
            background: var(--cafe-claro);
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }

        /* Grid de Películas */
        .contenedor { padding: 40px 5%; }
        .grid-peliculas {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 30px;
        }

        .pelicula-card {
            background: var(--blanco);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            cursor: pointer;
            border: 1px solid var(--dorado);
        }

        .pelicula-card:hover { transform: translateY(-10px); }

        .pelicula-card img { width: 100%; height: 320px; object-fit: cover; }

        .pelicula-info { padding: 15px; text-align: center; }
        .pelicula-info h3 { margin: 10px 0; font-size: 1.1rem; }

        /* Modal de Compra */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.8);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: var(--blanco);
            width: 80%;
            max-width: 800px;
            border-radius: 15px;
            display: flex;
            overflow: hidden;
            position: relative;
        }

        .modal-body { display: flex; width: 100%; }
        .modal-img { width: 40%; background: #000; }
        .modal-img img { width: 100%; height: 100%; object-fit: cover; }
        .modal-detalles { width: 60%; padding: 30px; }

        .btn-cerrar {
            position: absolute;
            right: 15px;
            top: 10px;
            font-size: 28px;
            cursor: pointer;
            color: var(--cafe-oscuro);
        }

        /* Barra de progreso para Funding */
        .progress-container {
            background: #eee;
            border-radius: 10px;
            height: 12px;
            margin: 15px 0;
        }
        .progress-bar {
            background: #8b4513;
            height: 100%;
            border-radius: 10px;
            width: 0%;
            transition: width 0.5s;
        }

        .form-pago {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed var(--dorado);
        }

        .input-pago {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid var(--dorado);
            border-radius: 5px;
        }

        .btn-comprar {
            background: var(--cafe-oscuro);
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <h1>CLAQUETAZO 🎬</h1>
        <div>
            <span>Bienvenido, <strong><?php echo $_SESSION['espectador']['nombre1']; ?></strong></span>
            <a href="../logout.php" style="color: white; margin-left: 20px; text-decoration: none;">Salir</a>
        </div>
    </nav>

    <?php if ($reembolso): ?>
    <div class="reembolso-banner" id="bannerReembolso">
        📢 <strong>Notificación de Reembolso:</strong> 
        La película "<?php echo $reembolso['titulo']; ?>" no alcanzó su meta de financiamiento. 
        Se han devuelto <strong><?php echo $reembolso['monto_aporte']; ?> BS</strong> a su cuenta.
        <form action="../Controlador/EspectadorController.php" method="POST" style="display: inline;">
            <input type="hidden" name="accion" value="marcar_reembolso">
            <input type="hidden" name="id_funding" value="<?php echo $reembolso['id_funding']; ?>">
            <button type="submit">Entendido</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="contenedor">
        <h2>Cartelera Actual</h2>
        <div class="grid-peliculas">
            <?php foreach ($cartelera as $p): ?>
            <div class="pelicula-card" onclick="abrirDetalle(<?php echo htmlspecialchars(json_encode($p)); ?>)">
                <img src="<?php echo $p['poster']; ?>" alt="<?php echo $p['titulo']; ?>">
                <div class="pelicula-info">
                    <h3><?php echo $p['titulo']; ?></h3>
                    <p><?php echo $p['anio']; ?> | <?php echo $p['nombre_sala']; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal Detalle y Pago -->
    <div id="modalPelicula" class="modal">
        <div class="modal-content">
            <span class="btn-cerrar" onclick="cerrarModal()">&times;</span>
            <div class="modal-body">
                <div class="modal-img">
                    <img id="m-img" src="" alt="">
                </div>
                <div class="modal-detalles">
                    <h2 id="m-titulo"></h2>
                    <p id="m-sinopsis"></p>
                    <p><strong>Costo:</strong> <span id="m-costo"></span> BS</p>
                    <p><strong>Horario:</strong> <span id="m-horario"></span></p>

                    <!-- Sección dinámica para Películas de Funding -->
                    <div id="area-funding" style="display: none;">
                        <hr>
                        <p><strong>Estado del Funding:</strong></p>
                        <div class="progress-container">
                            <div class="progress-bar" id="m-progreso"></div>
                        </div>
                        <small id="m-meta-info"></small>
                    </div>

                    <!-- Formulario de Pago -->
                    <div class="form-pago">
                        <form action="../Controlador/EspectadorController.php" method="POST">
                            <input type="hidden" name="accion" value="procesar_pago">
                            <input type="hidden" name="id_sesion" id="f-sesion">
                            <input type="hidden" name="monto" id="f-monto">
                            
                            <label>Tarjeta de Crédito/Débito:</label>
                            <input type="text" name="tarjeta" class="input-pago" placeholder="0000 0000 0000 0000" required maxlength="16">
                            
                            <button type="submit" class="btn-comprar">CONFIRMAR COMPRA</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalPelicula');

        function abrirDetalle(p) {
            document.getElementById('m-img').src = p.poster;
            document.getElementById('m-titulo').innerText = p.titulo;
            document.getElementById('m-sinopsis').innerText = p.sinopsis;
            document.getElementById('m-costo').innerText = p.costo;
            document.getElementById('m-horario').innerText = p.fecha + ' a las ' + p.hora;
            
            // Datos del formulario oculto
            document.getElementById('f-sesion').value = p.id_sesion;
            document.getElementById('f-monto').value = p.costo;

            // Lógica de Funding
            const areaFunding = document.getElementById('area-funding');
            if (p.meta > 0) {
                areaFunding.style.display = 'block';
                const porcentaje = (p.acumulado / p.meta) * 100;
                document.getElementById('m-progreso').style.width = porcentaje + '%';
                document.getElementById('m-meta-info').innerText = `Recaudado: ${p.acumulado} / Meta: ${p.meta} BS`;
            } else {
                areaFunding.style.display = 'none';
            }

            modal.style.display = 'flex';
        }

        function cerrarModal() {
            modal.style.display = 'none';
        }

        // Cerrar al hacer clic fuera del modal
        window.onclick = function(event) {
            if (event.target == modal) cerrarModal();
        }
    </script>
</body>
</html>