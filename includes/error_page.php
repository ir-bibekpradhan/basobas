<?php
// error_page.php - shown by abort(). Needs $pageTitle and $errorMessage.
require __DIR__ . '/header.php';
?>
<div class="card empty-state">
    <h1><?= e($pageTitle) ?></h1>
    <p><?= e($errorMessage) ?></p>
    <p><a class="btn btn-primary" href="<?= url('/') ?>">Back to home</a></p>
</div>
<?php require __DIR__ . '/footer.php'; ?>
