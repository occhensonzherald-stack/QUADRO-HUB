<?php
/** @var array $rows @var array $filters */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;
?>
<form method="get" class="card filters" data-no-guard>
    <input type="hidden" name="page" value="queue">
    <label class="field wide">Search <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Transaction ID, customer name or plate number"></label>
    <label class="field">Arrangement
        <select name="arrangement"><option value="">All</option>
            <option value="pay_now"<?= $filters['arrangement'] === 'pay_now' ? ' selected' : '' ?>>Pay Now</option>
            <option value="pay_later"<?= $filters['arrangement'] === 'pay_later' ? ' selected' : '' ?>>Pay Later</option></select></label>
    <label class="field">Payment status
        <select name="payment_status"><option value="">All</option>
            <option value="unpaid"<?= $filters['payment_status'] === 'unpaid' ? ' selected' : '' ?>>Unpaid</option></select></label>
    <label class="field">From <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
    <label class="field">To <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
    <div class="actions"><button class="btn btn-primary">Filter</button><a class="btn btn-ghost" href="?page=queue">Reset</a></div>
</form>
<section class="card">
    <p class="muted small">Transactions submitted by Staff that still have a balance. Oldest first.</p>
    <?= Ui::table([
        ['label' => 'Transaction', 'render' => static fn (array $r): string => '<a href="?page=view&id=' . (int) $r['id'] . '"><strong>' . e($r['txn_no']) . '</strong></a><br><small class="muted">' . e(DateFormatter::dateTime((string) $r['submitted_at'])) . '</small>'],
        ['label' => 'Customer', 'render' => static fn (array $r): string => e($r['customer_name']) . '<br><small class="muted">' . e($r['phone']) . '</small>'],
        ['label' => 'Vehicle', 'render' => static fn (array $r): string => e($r['vehicle_label'])],
        ['label' => 'Arrangement', 'render' => static fn (array $r): string => Ui::arrangement($r['payment_arrangement'])],
        ['label' => 'Washing', 'render' => static fn (array $r): string => Ui::txnStatus($r['status'])],
        ['label' => 'Payment', 'render' => static fn (array $r): string => Ui::payStatus($r['payment_status'])],
        ['label' => 'Total', 'class' => 'num', 'render' => static fn (array $r): string => Ui::money($r['total'])],
        ['label' => 'Balance', 'class' => 'num', 'render' => static fn (array $r): string => '<strong>' . Ui::money($r['balance']) . '</strong>'],
        ['label' => '', 'class' => 'actions', 'render' => static fn (array $r): string => '<a class="btn btn-primary btn-sm" href="?page=pay&id=' . (int) $r['id'] . '">Collect payment</a>'],
    ], $rows, 'No payments are waiting.') ?>
</section>
