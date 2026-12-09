<?php
/** @var \UMM\Pemweb\Core\Router $router */
use UMM\Pemweb\Controllers\AuthController;
use UMM\Pemweb\Controllers\BerkasController;

// ---- Web (cookie JWT) ----
$router->get('/login', [AuthController::class, 'formLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'formRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);

// ---- API (Bearer JWT) ----
$router->post('/api/register', [AuthController::class, 'apiRegister']);
$router->post('/api/login', [AuthController::class, 'apiLogin']);
$router->get('/api/me', [AuthController::class, 'apiMe']);

// ---- File Storage: unduh/tampil berkas (wajib JWT) ----
$router->get('/berkas', [BerkasController::class, 'tampil']);
