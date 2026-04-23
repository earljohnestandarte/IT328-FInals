<?php

session_start();

require_once 'controllers/AuthController.php';

use App\Controllers\AuthController;

$auth = new AuthController();
$auth->googleCallback();
