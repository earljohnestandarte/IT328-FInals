<?php
session_start();

$page = $_GET['page'] ?? 'home';

switch ($page) {
    case 'register':
    case 'register.php':
        require 'pages/register.php';
        break;

    case 'login':
    case 'login.php':
        require 'pages/login.php';
        break;

    case 'dashboard':
        require 'pages/dashboard.php';
        break;

    case 'update-profile':
        require 'pages/dashboard.php';
        break;

    case 'logout':
        session_destroy();
        header("Location: index.php?page=login");
        break;

    default:
        require 'pages/home.php';
        break;
}
