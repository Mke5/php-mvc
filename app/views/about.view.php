<section class="panel">
    <h1>About</h1>

    <p>
        <?= esc(APP_NAME) ?> is an educational MVC framework: small enough to read end to end,
        structured enough to build a real application on top of.
    </p>

    <h2>Request lifecycle</h2>
    <ol class="steps">
        <li><code>public/index.php</code> starts the bootstrap and error handler.</li>
        <li><code>app/core/init.php</code> loads configuration, helpers, the autoloader and core classes.</li>
        <li><code>App</code> turns <code>$_GET['url']</code> into a controller, a method and parameters.</li>
        <li>The controller renders a view inside <code>layouts/main.view.php</code>.</li>
    </ol>

    <h2>Directory layout</h2>
    <pre><code>app/
  controllers/   request handlers
  models/        data access
  views/         templates (and layouts/)
  core/          framework internals
  migrations/    database schema changes
  seeders/       sample data
public/          the only web-exposed directory
sh               command line tool</code></pre>
</section>
