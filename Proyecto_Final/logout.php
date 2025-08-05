<?php
require_once __DIR__ . '/includes/config.php';

session_start();
session_unset();
session_destroy();

header("Location: " . ROOT_PATH . "/index.php");
exit();
?>