<?php
/**
 * @var \App\Models\Transaction $t @var array $payments @var array $logs @var \App\Models\User $user
 */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;
use App\Models\Transaction;

$id = $t->getId();
$status = $t->getStatus();
$completed = $status === Transaction::STATUS_COMPLETED;
$canPay = $user->can('process_payment') && $t->isPayable();
$next = $status === 'pending' ? 'processing' : ($status === 'processing' ? 'completed' : '');
$blockers = $t->releaseBlockers();
?>
<div class="row" style="margin-bottom:14px">
    <a class="btn btn-ghost" href="?page=transactions">&larr; All transactions</a>
    <?php if ($canPay): ?><a class="btn btn-primary" href="?page=pay&id=<?= $id ?>">Process payment</a><?php endif; ?>
    <?php if ($user->can('view_payments') && $payments): ?><a class="btn btn-ghost" href="?page=receipt&id=<?= (int) end($payments)['id'] ?>" target="_blank" rel="noopener">Latest receipt</a><?php endif; ?>
</div>

<div class="stats">
    <?= Ui::stat('Washing status', Ui::txnStatus($status)) ?>
    <?= Ui::stat('Payment status', Ui::payStatus($t->getPaymentStatus()), Transaction::arrangementLabel($t->getArrangement())) ?>
    <?= Ui::stat('Total amount', Ui::money($t->getTotal())) ?>
    <?= Ui::stat('Paid (verified)', Ui::money($t->getPaidTotal()), '', 'success') ?>
    <?= Ui::stat('Remaining balance', Ui::money($t->getBalance()), '', $t->getBalance() > 0 ? 'error' : 'neutral') ?>
    <?= Ui::stat('Vehicle release', Ui::releaseStatus($t->getReleaseStatus())) ?>
</div>

<div class="grid grid-main">
<div class="stack">
    <section class="card">
        <h2><?= e($t->getTxnNo()) ?></h2>
        <div class="grid grid-2" style="gap:12px">
            <dl class="kv">
                <dt>Customer</dt><dd><?= e($t->getCustomerName()) ?></dd>
                <dt>Contact</dt><dd><?= e($t->getPhone()) ?></dd>
                <dt>Accommodated by</dt><dd><?= e($t->getRow()['accommodated_by_name'] ?? $t->getStaffName()) ?></dd>
                <dt>Created by</dt><dd><?= e($t->getStaffName()) ?></dd>
                <dt>Original assigned washer</dt><dd><?= e($t->getRow()['original_assigned_staff_name'] ?? $t->getStaffName()) ?></dd>
                <dt>Actual assigned washer</dt><dd><?= e($t->getAssignedStaffName() ?: 'Not assigned') ?></dd>
                <dt>Paid / received by</dt><dd><?= e($t->getRow()['payment_cashier_names'] ?? '—') ?></dd>
                <dt>Submitted</dt><dd><?= $t->getSubmittedAt() ? e(DateFormatter::dateTime($t->getSubmittedAt())) : '—' ?></dd>
            </dl>
            <div>
                <?php foreach ($t->getVehicles() as $v): ?>
                <dl class="kv">
                    <dt>Vehicle</dt><dd><?= e($v->getBrand()) ?></dd>
                    <dt>Type</dt><dd><?= e($v->getLabel()) ?></dd>
                    <dt>Plate</dt><dd><?= e($v->getPlate()) ?></dd>
                </dl>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($t->getNotes() !== ''): ?><p class="muted" style="margin-top:10px">Notes: <?= e($t->getNotes()) ?></p><?php endif; ?>
        <?php if ($completed): ?>
            <div class="notice notice-info assignment-locked" role="status"><strong>Assignment locked.</strong> This washing job is already completed and can no longer be transferred. The original washer and assignment history are preserved.</div>
        <?php elseif ($user->can('transfer_assignment') && $staffList && ($user->getRole() !== 'staff' || (int) ($t->getRow()['assigned_staff_id'] ?? 0) === $user->getId())): ?>
            <div class="divider" style="margin:14px 0"></div>
            <h3>Transfer washing assignment</h3>
            <p class="muted small">The original washer and transaction creator remain in the record. Every transfer is saved in the assignment history.</p>
            <form method="post" action="?page=transfer" class="row" style="align-items:end;gap:10px">
                <?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
                <label class="field" style="flex:1">New assigned washer
                    <select name="assigned_staff_id" required><option value="">Choose active staff</option>
                    <?php foreach ($staffList as $staff): if ((int) $staff['id'] !== (int) ($t->getRow()['assigned_staff_id'] ?? 0)): ?>
                        <option value="<?= (int) $staff['id'] ?>"><?= e($staff['full_name']) ?></option>
                    <?php endif; endforeach; ?></select>
                </label>
                <button class="btn btn-primary" type="submit">Transfer assignment</button>
            </form>
        <?php endif; ?>
        <?php if (!empty($assignmentHistory)): ?>
            <h3 style="margin-top:16px">Assignment history</h3>
            <?= Ui::table([
                ['label' => 'From', 'render' => static fn (array $h): string => e($h['from_name'] ?? 'Initial assignment')],
                ['label' => 'To', 'render' => static fn (array $h): string => e($h['to_name'])],
                ['label' => 'Transferred by', 'render' => static fn (array $h): string => e($h['actor_name'])],
                ['label' => 'Date / time', 'render' => static fn (array $h): string => e(DateFormatter::dateTime((string) $h['transferred_at']))],
            ], $assignmentHistory) ?>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Services (price at time of transaction)</h2>
        <?= Ui::table([
            ['label' => 'Service', 'render' => static fn (array $l): string => e($l['service_name'])],
            ['label' => 'Price', 'class' => 'num', 'render' => static fn (array $l): string => Ui::money($l['unit_price'])],
        ], $t->getLines()) ?>
        <p class="right" style="margin-top:8px"><strong>Total <?= Ui::money($t->getTotal()) ?></strong></p>
    </section>

    <section class="card">
        <h2>Payments</h2>
        <?php if (!$user->can('view_payments')): ?>
            <p class="muted">Payment status: <?= Ui::payStatus($t->getPaymentStatus()) ?>. Payments are received by the Cashier.</p>
        <?php else: ?>
        <?= Ui::table([
            ['label' => 'Receipt', 'render' => static fn (array $p): string => '<a href="?page=receipt&id=' . (int) $p['id'] . '" target="_blank" rel="noopener">' . e($p['receipt_no']) . '</a>'],
            ['label' => 'Method', 'render' => static fn (array $p): string => Ui::method($p['method'])],
            ['label' => 'Reference', 'render' => static fn (array $p): string => e($p['reference_no'] ?? '') ?: '—'],
            ['label' => 'Amount', 'class' => 'num', 'render' => static fn (array $p): string => Ui::money($p['amount'])],
            ['label' => 'Status', 'render' => static fn (array $p): string => Ui::paymentRowStatus($p['status']) . ($p['status'] === 'rejected' && !empty($p['remarks']) ? '<br><small class="muted">' . e($p['remarks']) . '</small>' : '')],
            ['label' => 'Cashier', 'render' => static fn (array $p): string => e($p['cashier_name'] ?? '')],
            ['label' => 'Date', 'render' => static fn (array $p): string => e(DateFormatter::dateTime((string) $p['paid_at']))],
        ], $payments, 'No payment has been received yet.') ?>
        <?php endif; ?>
        </section>

    <?php if ($logs): ?>
    <section class="card">
        <h2>Activity</h2>
        <ul class="timeline">
            <?php foreach ($logs as $l): ?>
                <li><time><?= e(DateFormatter::dateTime((string) $l['created_at'])) ?> · <?= e($l['full_name'] ?? 'System') ?></time>
                    <?= e(ucwords(str_replace('_', ' ', $l['action']))) ?>
                    <?php if ($l['previous_values'] || $l['new_values']): ?>
                        <details class="diff"><summary>Previous / new values</summary><pre><?= e(trim(($l['previous_values'] ? "Before: " . $l['previous_values'] . "\n" : '') . ($l['new_values'] ? "After: " . $l['new_values'] : ''))) ?></pre></details>
                    <?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</div>

<aside class="stack">
    <section class="card">
        <h2>Vehicle release</h2>
        <?php if ($t->getReleaseStatus() === 'released'): ?>
            <div class="notice notice-success">Released by <?= e($t->getReleasedByName()) ?><br><?= $t->getReleasedAt() ? e(DateFormatter::dateTime($t->getReleasedAt())) : '' ?></div>
        <?php elseif ($t->isEligibleForRelease()): ?>
            <div class="notice notice-success"><strong>Eligible for release.</strong> Washing is completed and the balance is ₱0.00.</div>
            <?php if ($user->can('release_vehicle')): ?>
            <form method="post" action="?page=release" style="margin-top:10px"><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-success btn-block" data-confirm="Confirm that the vehicle is handed over to the customer?" data-confirm-title="Release vehicle" data-confirm-ok="Release">Release vehicle</button></form>
            <?php else: ?><p class="muted small" style="margin-top:8px">Only the Cashier or Admin can confirm the release.</p><?php endif; ?>
        <?php else: ?>
            <div class="notice notice-warning"><strong>Not eligible for release.</strong>
                <ul><?php foreach ($blockers as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
    </section>

    <?php if ($user->can('update_progress') && $next !== '' && (int) ($t->getRow()['assigned_staff_id'] ?? 0) === $user->getId()): ?>
    <section class="card">
        <h2>Washing progress</h2>
        <form method="post" action="?page=progress"><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="to" value="<?= $next ?>">
            <button class="btn btn-lg btn-block <?= $next === 'processing' ? 'btn-dark' : 'btn-success' ?>"><?= $next === 'processing' ? 'Start washing' : 'Mark as Done' ?></button></form>
        <p class="muted small" style="margin-top:8px">Payment does not change washing status. Completing the wash does not mark it paid.</p>
    </section>
    <?php endif; ?>

    <?php if ($user->can('edit_transaction') && $t->getReleaseStatus() !== 'released'): ?>
    <section class="card">
        <h2>Edit (Admin)</h2>
        <form method="post" action="?page=edit" class="stack" data-validate><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
            <label class="field">Payment arrangement
                <select name="arrangement"><option value="pay_now"<?= $t->getArrangement() === 'pay_now' ? ' selected' : '' ?>>Pay Now</option>
                    <option value="pay_later"<?= $t->getArrangement() === 'pay_later' ? ' selected' : '' ?>>Pay Later</option></select></label>
            <label class="field">Notes <textarea name="notes" maxlength="255"><?= e($t->getNotes()) ?></textarea></label>
            <button class="btn btn-ghost">Save changes</button>
        </form>
    </section>
    <?php endif; ?>

</aside>
</div>
