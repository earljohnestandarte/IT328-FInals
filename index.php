<?php
session_start();

require_once 'controllers/AuthController.php';
require_once 'controllers/DashboardController.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;

$page = $_GET['page'] ?? 'home';

switch ($page) {
    case 'register':
    case 'register.php':
        $auth = new AuthController();
        $auth->register();
        break;

    case 'login':
    case 'login.php':
        $auth = new AuthController();
        $auth->login();
        break;

    case 'dashboard':
        $dashboard = new DashboardController();
        $dashboard->dashboard();
        break;

    case 'update-profile':
        $dashboard = new DashboardController();
        $dashboard->updateProfile();
        break;

    case 'logout':
        session_destroy();
        header("Location: index.php?page=login");
        break;

    default:
        require 'pages/home.php';
        break;
}
