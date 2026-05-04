<?php
class EspectadorRepository {
    private $pdo;
    public function __construct($pdo) { $this->pdo = $pdo; }

    public function login($correo, $pass) {
        $stmt = $this->pdo->prepare("SELECT * FROM Espectador WHERE correo = ? AND contrasena = ?");
        $stmt->execute([$correo, $pass]);
        return $stmt->fetch();
    }

    public function obtenerReembolsoPendiente($id_espectador) {
        // Corregido: El monto se saca de s.costo (Sesiones) ya que es lo que el usuario pagó
        $sql = "SELECT p.titulo, s.costo as monto_reembolso, f.id_funding 
                FROM FundingEspectador fe
                JOIN Funding f ON fe.id_funding = f.id_funding
                JOIN Peliculas p ON f.id_pelicula = p.id_pelicula
                JOIN Sesiones s ON p.id_pelicula = s.id_pelicula
                WHERE fe.id_espectador = ? 
                AND f.estado_funding = 0 
                AND fe.estado = 1 
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_espectador]);
        return $stmt->fetch();
    }

    public function marcarReembolsoVisto($id_espectador, $id_funding) {
        // Cambiamos el estado en FundingEspectador para que no vuelva a salir el aviso
        $stmt = $this->pdo->prepare("UPDATE FundingEspectador SET estado = 0 WHERE id_espectador = ? AND id_funding = ?");
        return $stmt->execute([$id_espectador, $id_funding]);
    }

    public function obtenerCartelera() {
        $sql = "SELECT p.*, s.id_sesion, s.fecha, s.hora, s.costo, sa.nombre_sala, sa.capacidad,
                (SELECT COUNT(*) FROM EspectadorSesion es WHERE es.id_sesion = s.id_sesion) as ocupados,
                f.meta, f.acumulado, f.fecha_sin_costo, f.fecha_funding
                FROM Peliculas p
                JOIN Sesiones s ON p.id_pelicula = s.id_pelicula
                JOIN Salas sa ON s.id_sala = sa.id_sala
                LEFT JOIN Funding f ON p.id_pelicula = f.id_pelicula
                WHERE p.estado_peticion = 'aceptado' AND s.estado = 1";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarCompra($id_e, $id_s, $monto, $metodo) {
        $this->pdo->beginTransaction();
        try {
            $no_cuenta = mt_rand(1000000000, 1999999999);
            
            $stmt1 = $this->pdo->prepare("INSERT INTO Pagos (id_espectador, id_sesion, metodo_pago, monto, no_cuenta) VALUES (?, ?, ?, ?, ?)");
            $stmt1->execute([$id_e, $id_s, $metodo, $monto, $no_cuenta]);

            $stmt2 = $this->pdo->prepare("INSERT INTO EspectadorSesion (id_espectador, id_sesion) VALUES (?, ?)");
            $stmt2->execute([$id_e, $id_s]);

            $this->pdo->commit();
            return $no_cuenta;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
}