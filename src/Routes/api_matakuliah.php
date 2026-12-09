<?php
/** @var \UMM\Pemweb\Core\Router $router */
use UMM\Pemweb\Controllers\ApiMataKuliahController as MK;

// POST /{id} = update multipart (bisa kirim silabus); PUT /{id} = update JSON.
$router->get('/api/mata-kuliah', [MK::class, 'index']);
$router->post('/api/mata-kuliah', [MK::class, 'store']);
$router->get('/api/mata-kuliah/{id}', [MK::class, 'show']);
$router->post('/api/mata-kuliah/{id}', [MK::class, 'update']);
$router->put('/api/mata-kuliah/{id}', [MK::class, 'update']);
$router->delete('/api/mata-kuliah/{id}', [MK::class, 'destroy']);
