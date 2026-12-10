<?php
/** @var array $filters @var array $rows @var \App\Helpers\Paginator $pager @var array $cashiers (id=>name, may be empty) @var \App\Models\User $user */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;

$page = $_GET['page'] ?? 'history';
?>
<form method="get" class="card filters" data-no-guard>
    <input type="hidden" name="page" value="<?= e($page) ?>">
    <label class="field wide">Search <input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Transaction, receipt, customer or reference no."></label>
    <label class="field">Method
        <select name="method"><option value="">All</option>
            <option value="cash"<?= ($filters['method'] ?? '') === 'cash' ? ' selected' : '' ?>>Cash</option>
            <option value="ewallet"<?= ($filters['method'] ?? '') === 'ewallet' ? ' selected' : '' ?>>E-Wallet</option></select></label>
    <label class="field">Status
        <select name="status"><option value="">All</option>
            <option value="verified"<?= ($filters['status'] ?? '') === 'verified' ? ' selected' : '' ?>>Verified</option>
            <option value="rejected"<?= ($filters['status'] ?? '') === 'rejected' ? ' selected' : '' ?>>Rejected</option></select></label>
    <?php if ($cashiers): ?>
    <label class="field">Cashier
        <select name="cashier_id"><option value="">All</option>
            <?php foreach ($cashiers as $cid => $cname): ?><option value="<?= (int) $cid ?>"<?= (string) ($filters['cashier_id'] ?? '') === (string) $cid ? ' selected' : '' ?>><?= e($cname) ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <label class="field">From <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></label>
    <label class="field">To <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></label>
    <div class="actions"><button class="btn btn-primary">Filter</button><a class="btn btn-ghost" href="?page=<?= e($page) ?>">Reset</a></div>
</form>
<section class="card">
    <?= Ui::table([
        ['label' => 'Receipt', 'render' => static fn (array $r): string => '<a href="?page=receipt&id=' . (int) $r['id'] . '" target="_blank" rel="noopener"><strong>' . e($r['receipt_no']) . '</strong></a>'],
        ['label' => 'Transaction', 'render' => static fn (array $r): string => e($r['txn_no'])],
        ['label' => 'Customer', 'render' => static fn (array $r): string => e((string) $r['customer_name'])],
        ['label' => 'Method', 'render' => static fn (array $r): string => Ui::method($r['method'])],
        ['label' => 'Reference', 'render' => static fn (array $r): string => $r['reference_no'] !== '' ? e($r['reference_no']) : '<span class="muted">—</span>'],
        ['label' => 'Amount', 'class' => 'num', 'render' => static fn (array $r): string => '<strong>' . Ui::money($r['amount']) . '</strong>'],
        ['label' => 'Status', 'render' => static fn (array $r): string => Ui::paymentRowStatus($r['status'])],
        ['label' => 'Paid', 'render' => static fn (array $r): string => e(DateFormatter::dateTime((string) $r['paid_at']))],
    ], $rows, 'No payments match these filters.') ?>
    <?= Ui::pager($pager) ?>
</section>
