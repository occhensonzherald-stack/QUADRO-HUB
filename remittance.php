<?php
/** @var array $available @var float $unremitted @var array $rows @var \App\Helpers\Paginator $pager @var array $closing */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;
?>
<div class="stats">
    <?= Ui::stat('Cash to remit now', Ui::money($available['total']), $available['count'] . ' cash payment(s) not yet in a remittance', $available['total'] > 0 ? 'warning' : 'neutral') ?>
    <?= Ui::stat('Unremitted cash', Ui::money($unremitted), 'Counts down only when Admin verifies', $unremitted > 0 ? 'error' : 'success') ?>
    <?= Ui::stat('Cash collected today', Ui::money($closing['cash']), 'E-wallet is not remitted') ?>
</div>
<section class="card">
    <h2>Submit cash remittance</h2>
    <?php if ($available['count'] === 0 && $shortage > 0): ?>
    <form method="post" action="?page=remit_create" class="form-grid">
        <?= Ui::csrf() ?>
        <label class="field">Shortage to settle <input type="number" name="amount" step="0.01" min="0.01" max="<?= e(number_format($shortage, 2, '.', '')) ?>" value="<?= e(number_format($shortage, 2, '.', '')) ?>" required></label>
        <label class="field">Remarks <input name="remarks" value="Shortage settlement" minlength="3" maxlength="255" required></label>
        <div class="actions wide"><button class="btn btn-primary" name="mode" value="submit">Settle shortage</button></div>
    </form>
    <?php elseif ($available['count'] === 0): ?>
        <?= Ui::empty('There is no cash waiting to be remitted.') ?>
    <?php else: ?>
    <p class="muted">Count the cash in your drawer and enter the actual amount. The Admin will verify it. You cannot approve your own remittance.</p>
    <form method="post" action="?page=remit_create" data-validate class="form-grid">
        <?= Ui::csrf() ?>
        <label class="field">Expected cash <input value="<?= e(number_format($available['total'], 2, '.', '')) ?>" readonly></label>
        <label class="field">Actual amount remitted
            <input type="number" name="amount" step="0.01" min="0.01" max="<?= e(number_format($available['total'], 2, '.', '')) ?>" value="<?= e(number_format($available['total'], 2, '.', '')) ?>" inputmode="decimal" required></label>
        <label class="field wide">Remarks (explain any shortage) <input name="remarks" maxlength="255"></label>
        <div class="actions wide">
            <button class="btn btn-primary" name="mode" value="submit" data-confirm="Send this remittance to the Admin for verification?" data-confirm-ok="Submit">Submit to Admin</button>
            <button class="btn btn-ghost" name="mode" value="save">Save as pending</button>
        </div>
    </form>
    <?php endif; ?>
</section>
<section class="card">
    <h2>Remittance history</h2>
    <?= Ui::table([
        ['label' => 'Remittance', 'render' => static fn (array $r): string => '<strong>' . e($r['remittance_no']) . '</strong>'],
        ['label' => 'Expected', 'class' => 'num', 'render' => static fn (array $r): string => Ui::money($r['expected_amount'])],
        ['label' => 'Remitted', 'class' => 'num', 'render' => static fn (array $r): string => Ui::money($r['amount'])],
        ['label' => 'Status', 'render' => static fn (array $r): string => Ui::remittanceStatus($r['status'])],
        ['label' => 'Created', 'render' => static fn (array $r): string => e(DateFormatter::dateTime((string) $r['created_at']))],
        ['label' => 'Admin remarks', 'render' => static fn (array $r): string => e((string) ($r['admin_remarks'] ?? '')) . ($r['admin_name'] ? '<br><small class="muted">' . e($r['admin_name']) . '</small>' : '')],
        ['label' => '', 'class' => 'actions', 'render' => static fn (array $r): string => $r['status'] === 'pending'
            ? '<form method="post" action="?page=remit_submit">' . Ui::csrf() . '<input type="hidden" name="id" value="' . (int) $r['id'] . '"><button class="btn btn-primary btn-sm">Submit</button></form>' : ''],
    ], $rows, 'No remittances yet.') ?>
    <?= Ui::pager($pager) ?>
</section>
