<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

verificarAutenticacion();
soloParaRoles(['dba']);

$modulo = $_GET['module'] ?? 'dashboard';
$modulosPermitidos = ['clientes', 'medicinas', 'laboratorios', 'facturas', 'cajeros', 'dashboard'];

if (!in_array($modulo, $modulosPermitidos)) {
    $modulo = 'dashboard';
}

$titulosModulos = [
    'dashboard' => 'Dashboard',
    'clientes' => 'Gestión de Clientes',
    'medicinas' => 'Gestión de Medicinas',
    'laboratorios' => 'Gestión de Laboratorios',
    'facturas' => 'Gestión de Facturas',
    'cajeros' => 'Gestión de Cajeros'
];

$tituloPagina = $titulosModulos[$modulo];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <i class="bi bi-shop fs-1 text-primary"></i>
                    <h5 class="text-white mt-2">Farmacia Admin</h5>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $modulo === 'dashboard' ? 'active' : ''; ?>" 
                           href="<?php echo ADMIN_PATH; ?>/index.php">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $modulo === 'clientes' ? 'active' : ''; ?>" 
                           href="<?php echo ADMIN_PATH; ?>/?module=clientes">
                            <i class="bi bi-people-fill me-2"></i> Clientes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $modulo === 'medicinas' ? 'active' : ''; ?>" 
                           href="<?php echo ADMIN_PATH; ?>/?module=medicinas">
                            <i class="bi bi-capsule me-2"></i> Medicinas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $modulo === 'laboratorios' ? 'active' : ''; ?>" 
                           href="<?php echo ADMIN_PATH; ?>/?module=laboratorios">
                            <i class="bi bi-building me-2"></i> Laboratorios
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $modulo === 'facturas' ? 'active' : ''; ?>" 
                           href="<?php echo ADMIN_PATH; ?>/?module=facturas">
                            <i class="bi bi-receipt me-2"></i> Facturas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $modulo === 'cajeros' ? 'active' : ''; ?>" 
                           href="<?php echo ADMIN_PATH; ?>/?module=cajeros">
                            <i class="bi bi-person-badge me-2"></i> Cajeros
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="bi <?php 
                        echo $modulo === 'clientes' ? 'bi-people-fill' : 
                            ($modulo === 'medicinas' ? 'bi-capsule' : 
                            ($modulo === 'laboratorios' ? 'bi-building' : 
                            ($modulo === 'facturas' ? 'bi-receipt' : 
                            ($modulo === 'cajeros' ? 'bi-person-badge' : 'bi-speedometer2')))); 
                    ?> me-2"></i>
                    <?php echo $tituloPagina; ?>
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i> <?php echo $_SESSION['usuario']; ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?php echo ROOT_PATH; ?>/logout.php"><i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <?php
            // Cargar módulo solicitado
            if ($modulo === 'dashboard') {
                require_once __DIR__ . '/partials/dashboard.php';
            } else {
                $moduloPath = __DIR__ . "/modules/{$modulo}.php";
                if (file_exists($moduloPath)) {
                    require_once $moduloPath;
                } else {
                    echo '<div class="alert alert-danger">Módulo no disponible</div>';
                }
            }
            ?>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>