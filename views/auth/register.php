<?php require BASE_PATH . '/views/layout/header.php'; ?>
<h1>Daftar Akun</h1>
<form method="post" action="/register">
    <label>Username
        <input name="username" value="<?= e($data['username'] ?? '') ?>" autofocus>
        <?php if (isset($errors['username'])): ?><span class="error"><?= e($errors['username']) ?></span><?php endif; ?>
    </label>
    <label>Password
        <input name="password" type="password">
        <?php if (isset($errors['password'])): ?><span class="error"><?= e($errors['password']) ?></span><?php endif; ?>
    </label>
    <p><button class="btn" type="submit">Daftar</button> <a class="btn abu" href="/login">Sudah punya akun</a></p>
</form>
<?php require BASE_PATH . '/views/layout/footer.php'; ?>
