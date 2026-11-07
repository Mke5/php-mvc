<?php foreach (['success' => 'success', 'error' => 'error'] as $type): ?>
    <?php if ($text = flash($type)): ?>
        <div class="alert alert-<?= esc($type) ?>" role="status"><?= esc($text) ?></div>
    <?php endif; ?>
<?php endforeach; ?>
