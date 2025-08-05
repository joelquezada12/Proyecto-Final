<?php
// Configuración base
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDE_PATH', ROOT_PATH . '/includes');
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('CAJERO_PATH', ROOT_PATH . '/cajero');

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'farmacia_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400,
        'read_and_close'  => false,
    ]);
}

// Autocarga de clases (si las hubiera)
spl_autoload_register(function ($class) {
    $file = ROOT_PATH . '/includes/classes/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// Manejo básico de errores
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (error_reporting() === 0) return false;
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

// Zona horaria
date_default_timezone_set('America/Tegucigalpa');
?>