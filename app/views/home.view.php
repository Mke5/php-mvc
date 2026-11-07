<?php /** @var bool $loggedIn @var object|null $user */ ?>
<section class="hero">
    <h1>A small, readable PHP MVC framework</h1>
    <p class="lead">
        Routing, a PDO-backed model layer, hardened sessions with CSRF protection and a
        CLI for migrations and scaffolding &mdash; in about 1,400 lines of framework code you can read in one sitting.
    </p>

    <div class="hero-actions">
        <?php if ($loggedIn): ?>
            <p class="signed-in">You are signed in as <strong><?= esc($user['name'] ?? 'user') ?></strong>.</p>
            <a class="btn" href="<?= url('about') ?>">Learn more</a>
        <?php else: ?>
            <a class="btn" href="<?= url('signup') ?>">Create an account</a>
            <a class="btn btn-ghost" href="<?= url('signin') ?>">Sign in</a>
        <?php endif; ?>
    </div>
</section>

<section class="grid">
    <article class="card">
        <h2>Routing</h2>
        <p><code>/signin/authenticate</code> maps to <code>Controller\Signin::authenticate()</code>.
            Anything unknown returns a real 404 instead of a blank page.</p>
    </article>

    <article class="card">
        <h2>Models &amp; PDO</h2>
        <p>Every query is prepared. Models get <code>findAll()</code>, <code>where()</code>,
            <code>first()</code>, <code>search()</code>, <code>insert()</code>, <code>update()</code>,
            <code>delete()</code> and <code>count()</code> for free.</p>
    </article>

    <article class="card">
        <h2>Security</h2>
        <p>Hashed passwords, <code>HttpOnly</code>/<code>SameSite</code> session cookies,
            timing-safe CSRF checks and MIME-verified uploads.</p>
    </article>

    <article class="card">
        <h2>CLI</h2>
        <p><code>php sh db:migrate</code>, <code>php sh make:model Post</code>,
            <code>php sh make:controller Post</code> &mdash; scaffolding without leaving the terminal.</p>
    </article>
</section>

<section class="panel">
    <h2>Quick start</h2>
    <pre><code>cp app/core/config.example.php app/core/config.php
php sh db:create
php sh db:migrate
php sh db:seed
php -S localhost:8000 -t public</code></pre>
    <p class="muted">The seeder creates <code>demo@example.com</code> with the password <code>password123</code>.</p>
</section>
