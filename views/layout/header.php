<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Pemweb MVC') ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<nav>
    <strong>Pemweb MVC</strong>
    <a href="/mahasiswa">Mahasiswa</a>
    <a href="/mata-kuliah">Mata Kuliah</a>
    <span class="spacer"></span>
<?php if (\UMM\Pemweb\Core\Auth::user() !== null): ?>
    <span class="user">&#128100; <?= e(\UMM\Pemweb\Core\Auth::user()['username']) ?></span>
    <form class="inline" method="post" action="/logout"><button class="btn abu" type="submit">Logout</button></form>
<?php else: ?>
    <a href="/login">Login</a>
    <a href="/register">Daftar</a>
<?php endif; ?>
</nav>
<main>
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert <?= e($_SESSION['flash']['tipe']) ?>"><?= e($_SESSION['flash']['pesan']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
