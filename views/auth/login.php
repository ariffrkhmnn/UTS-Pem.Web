<?php require BASE_PATH . '/views/layout/header.php'; ?>
<h1>Login</h1>
<form method="post" action="/login">
    <?php if (isset($errors['umum'])): ?><div class="alert gagal"><?= e($errors['umum']) ?></div><?php endif; ?>
    <label>Username
        <input name="username" value="<?= e($data['username'] ?? '') ?>" autofocus>
    </label>
    <label>Password
        <input name="password" type="password">
    </label>
    <p><button class="btn" type="submit">Login</button> <a class="btn abu" href="/register">Buat akun</a></p>
</form>
<?php require BASE_PATH . '/views/layout/footer.php'; ?>
