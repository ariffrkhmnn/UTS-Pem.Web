<?php
/** @var \UMM\Pemweb\Core\Router $router */
use UMM\Pemweb\Controllers\ApiMahasiswaController as M;

// POST /{id} = update multipart (bisa kirim foto); PUT /{id} = update JSON.
$router->get('/api/mahasiswa', [M::class, 'index']);
$router->post('/api/mahasiswa', [M::class, 'store']);
$router->get('/api/mahasiswa/{id}', [M::class, 'show']);
$router->post('/api/mahasiswa/{id}', [M::class, 'update']);
$router->put('/api/mahasiswa/{id}', [M::class, 'update']);
$router->delete('/api/mahasiswa/{id}', [M::class, 'destroy']);
