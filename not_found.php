<?php use App\Helpers\Ui; ?>
<section class="card">
    <?= Ui::empty('We could not find that page or record.', '<a class="btn btn-primary" href="' . e(url($user->getHomePath())) . '">Back to home</a>') ?>
</section>
