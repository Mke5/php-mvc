<section class="auth">
    <h1>Sign in</h1>
    <p class="muted">Use the demo account after running <code>php sh db:seed</code>.</p>

    <form class="form" action="<?= url('signin/authenticate') ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= esc(old_value('email')) ?>"
               autocomplete="email" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password"
               autocomplete="current-password" required>

        <button class="btn btn-block" type="submit">Sign in</button>
    </form>

    <p class="muted">No account yet? <a href="<?= url('signup') ?>">Create one</a>.</p>
</section>
