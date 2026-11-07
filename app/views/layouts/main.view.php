<?php
$navSession = new Core\Session();
$pageTitle = ($title ?? APP_NAME) === APP_NAME
    ? esc(APP_NAME)
    : esc($title) . ' &middot; ' . esc(APP_NAME);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="<?= assets('css/app.css') ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= url('home') ?>"><?= esc(APP_NAME) ?></a>

        <nav class="nav">
            <a href="<?= url('home') ?>">Home</a>
            <a href="<?= url('about') ?>">About</a>

            <?php if ($navSession->is_logged_in()): ?>
                <span class="nav-user"><?= esc($navSession->user('name')) ?></span>
                <form class="inline-form" action="<?= url('logout') ?>" method="post">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a href="<?= url('signin') ?>">Sign in</a>
                <a class="btn" href="<?= url('signup') ?>">Create account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php require APP_PATH . 'views/partials/flash.view.php'; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span><?= esc(APP_NAME) ?> &middot; <?= esc(APP_DESC) ?></span>
        <span>PHP <?= PHP_VERSION ?></span>
    </div>
</footer>
</body>
</html>
