<?php
/**
 * @var array $filters @var array $rows @var \App\Helpers\Paginator $pager @var array $staffList @var \App\Models\User $user
 */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;
use App\Models\Transaction;

$isStaff = $user->getRole() === 'staff';
$scope = (string) ($_GET['scope'] ?? 'mine');
?>
<?php if ($user->can('create_transaction')): ?>
<div class="row" style="margin-bottom:14px"><a class="btn btn-primary btn-lg" href="?page=new">+ New transaction</a></div>
<?php endif; ?>
<form method="get" class="card filters" data-no-guard>
    <input type="hidden" name="page" value="transactions">
    <label class="field wide">Search <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Transaction ID, customer name, phone or plate number"></label>
    <label class="field">Transaction status
        <select name="status"><option value="">All</option>
            <?php foreach (Transaction::statuses() as $s): ?>
                <option value="<?= e($s) ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= e(Transaction::statusLabel($s)) ?></option>
            <?php endforeach; ?>
        </select></label>
    <label class="field">Payment status
        <select name="payment_status"><option value="">All</option>
            <?php foreach (Transaction::paymentStatuses() as $s): ?>
                <option value="<?= e($s) ?>"<?= $filters['payment_status'] === $s ? ' selected' : '' ?>><?= e(Transaction::paymentLabel($s)) ?></option>
            <?php endforeach; ?>
        </select></label>
    <label class="field">Arrangement
        <select name="arrangement"><option value="">All</option>
            <option value="pay_now"<?= $filters['arrangement'] === 'pay_now' ? ' selected' : '' ?>>Pay Now</option>
            <option value="pay_later"<?= $filters['arrangement'] === 'pay_later' ? ' selected' : '' ?>>Pay Later</option>
        </select></label>
    <?php if (!$isStaff): ?>
    <label class="field">Payment method
        <select name="method"><option value="">All</option>
            <option value="cash"<?= $filters['method'] === 'cash' ? ' selected' : '' ?>>Cash</option>
            <option value="ewallet"<?= $filters['method'] === 'ewallet' ? ' selected' : '' ?>>E-Wallet</option>
        </select></label>
    <?php endif; ?>
    <label class="field">Vehicle release
        <select name="release_status"><option value="">All</option>
            <?php foreach (['not_released', 'released'] as $s): ?>
                <option value="<?= e($s) ?>"<?= $filters['release_status'] === $s ? ' selected' : '' ?>><?= e(Transaction::releaseLabel($s)) ?></option>
            <?php endforeach; ?>
        </select></label>
    <?php if ($staffList): ?>
    <label class="field">Staff
        <select name="staff_id"><option value="">All</option>
            <?php foreach ($staffList as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $filters['staff_id'] == $s['id'] ? ' selected' : '' ?>><?= e($s['full_name']) ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <?php if ($isStaff): ?>
    <label class="field">Show
        <select name="scope"><option value="mine"<?= $scope === 'mine' ? ' selected' : '' ?>>My transactions</option><option value="all"<?= $scope === 'all' ? ' selected' : '' ?>>Everyone's</option></select></label>
    <?php endif; ?>
    <label class="field">From <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
    <label class="field">To <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
    <div class="actions"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-ghost" href="?page=transactions">Reset</a></div>
</form>

<section class="card">
    <?= Ui::table([
        ['label' => 'Transaction', 'render' => static function (array $r): string {
            $when = $r['submitted_at'] ?? $r['created_at'];
            return '<a href="?page=view&id=' . (int) $r['id'] . '"><strong>' . e($r['txn_no']) . '</strong></a><br><small class="muted">' . e(DateFormatter::dateTime((string) $when)) . '</small>';
        }],
        ['label' => 'Customer', 'render' => static fn (array $r): string => e($r['customer_name']) . '<br><small class="muted">' . e($r['phone']) . '</small>'],
        ['label' => 'Vehicle', 'render' => static fn (array $r): string => e($r['vehicle_label'] ?? '')],
        ['label' => 'Status', 'render' => static fn (array $r): string => Ui::txnStatus($r['status'])],
        ['label' => 'Payment', 'render' => static fn (array $r): string => Ui::payStatus($r['payment_status']) . '<br><small class="muted">' . e(Transaction::arrangementLabel($r['payment_arrangement'])) . '</small>'],
        ['label' => 'Release', 'render' => static fn (array $r): string => Ui::releaseStatus($r['release_status'])],
        ['label' => 'Total', 'class' => 'num', 'render' => static fn (array $r): string => Ui::money($r['total'])],
        ['label' => 'Balance', 'class' => 'num', 'render' => static fn (array $r): string => Ui::money($r['balance'])],
    ], $rows, 'No transactions match these filters.') ?>
    <?= Ui::pager($pager) ?>
</section>
