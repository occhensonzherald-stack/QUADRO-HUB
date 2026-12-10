<?php
/** @var array $jobs @var int $mineCount @var int $done @var int $processing @var int $waiting @var \App\Models\User $user */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;

$uid = $user->getId();
?>
<div class="row" style="margin-bottom:16px">
    <a class="btn btn-primary btn-lg" href="?page=transactions">Transactions</a>
</div>

<div class="stats">
    <?= Ui::stat('Waiting to start', (string) (int) $waiting, 'Pending, not started', 'warning') ?>
    <?= Ui::stat('Being washed', (string) (int) $processing, 'Processing now', 'info') ?>
    <?= Ui::stat('Done', (string) (int) $done, 'Completed, not yet released', 'success') ?>
    <?= Ui::stat('Your assigned jobs', (string) (int) $mineCount, 'Assigned to your account') ?>
</div>

<section class="card">
    <div class="card-head"><h2>Active jobs</h2><span class="muted small">Whole shop. Tap a job to update it.</span></div>
    <?= Ui::table([
        ['label' => 'Transaction', 'render' => static fn (array $r): string => '<a href="?page=view&id=' . (int) $r['id'] . '"><strong>' . e($r['txn_no']) . '</strong></a>'
            . '<br><small class="muted">' . e(DateFormatter::ago((string) $r['submitted_at'])) . ((int) ($r['assigned_staff_id'] ?? 0) === $uid ? ' · assigned to you' : '') . '</small>'],
        ['label' => 'Customer / vehicle', 'render' => static fn (array $r): string => e($r['customer_name']) . '<br><small class="muted">' . e($r['vehicle_label']) . '</small>'],
        ['label' => 'Services', 'render' => static fn (array $r): string => '<small>' . e($r['service_names']) . '</small>'],
        ['label' => 'Washing', 'render' => static fn (array $r): string => Ui::txnStatus($r['status'])],
        ['label' => 'Payment', 'render' => static fn (array $r): string => Ui::payStatus($r['payment_status'])],
        ['label' => 'Release', 'render' => static fn (array $r): string => Ui::releaseStatus($r['release_status'])],
        ['label' => '', 'class' => 'actions', 'render' => static function (array $r): string {
            $csrf = Ui::csrf();
            $to = $r['status'] === 'pending' ? 'processing' : ($r['status'] === 'processing' ? 'completed' : '');
            if ($to === '') { return '<a class="btn btn-ghost btn-sm" href="?page=view&id=' . (int) $r['id'] . '">Open</a>'; }
            return '<form method="post" action="?page=progress" class="inline-form">' . $csrf . '<input type="hidden" name="id" value="' . (int) $r['id'] . '">'
                 . '<input type="hidden" name="to" value="' . $to . '"><button class="btn ' . ($to === 'processing' ? 'btn-dark' : 'btn-success') . ' btn-sm">'
                 . ($to === 'processing' ? 'Start washing' : 'Mark completed') . '</button></form>';
        }],
    ], $jobs, 'No active jobs. Create a new transaction to get started.') ?>
</section>
