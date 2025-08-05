<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexion.php';

function autenticarUsuario($usuario, $contrasena) {
    $conn = conectarDB();
    $stmt = $conn->prepare("SELECT * FROM usuario WHERE username = ? AND password = SHA1(?)");
    $stmt->execute([$usuario, $contrasena]);
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $_SESSION['usuario'] = $user['username'];
        $_SESSION['tipo'] = $user['tipo'];
        $_SESSION['id_cajero'] = $user['id_cajero'] ?? null;
        return true;
    }
    return false;
}

function estaAutenticado() {
    return isset($_SESSION['usuario']);
}

function redirigirSegunRol() {
    if ($_SESSION['tipo'] == 'dba') {
        header("Location: " . ADMIN_PATH . "/index.php");
    } else {
        header("Location: " . CAJERO_PATH . "/facturas.php");
    }
    exit();
}

function verificarAutenticacion() {
    if (!estaAutenticado()) {
        header("Location: " . ROOT_PATH . "/index.php");
        exit();
    }
}

function soloParaRoles($rolesPermitidos) {
    verificarAutenticacion();
    
    // Restricciones específicas para cajeros
    if ($_SESSION['tipo'] == 'cajero') {
        $modulo = $_GET['module'] ?? '';
        $accion = $_GET['accion'] ?? '';
        
        // Módulos permitidos para cajeros
        $modulosPermitidos = ['clientes', 'facturas'];
        if (!in_array($modulo, $modulosPermitidos)) {
            header("Location: " . CAJERO_PATH . "/facturas.php");
            exit();
        }
        
        // Acciones prohibidas para cajeros
        if ($modulo == 'clientes' && $accion == 'eliminar') {
            header("Location: " . CAJERO_PATH . "/facturas.php");
            exit();
        }
        
        if ($modulo == 'facturas' && ($accion == 'editar' || $accion == 'eliminar')) {
            header("Location: " . CAJERO_PATH . "/facturas.php");
            exit();
        }
    }
    
    // Verificación general de roles
    if (!in_array($_SESSION['tipo'], $rolesPermitidos)) {
        header("Location: " . ROOT_PATH . "/index.php");
        exit();
    }
}

function conectarDB() {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
                DB_USER,
                DB_PASS
            );
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ATTR_ERRMODE_EXCEPTION);
            $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
    return $conn;
}
?>