<?php use App\Helpers\Ui; ?>
<section class="card">
    <?= Ui::empty('Your account is not allowed to open this page.', '<a class="btn btn-primary" href="' . e(url($user->getHomePath())) . '">Back to home</a>') ?>
</section>
