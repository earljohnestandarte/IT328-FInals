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

    case 'payment':
    case 'payment.php':
        require 'pages/payment.php';
        break;

    case 'payment_success':
        require 'pages/payment_success.php';
        break;

    case 'payment_cancel':
        require 'pages/payment_cancel.php';
        break;

    case 'payment_confirmation':
        require 'pages/payment_confirmation.php';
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
