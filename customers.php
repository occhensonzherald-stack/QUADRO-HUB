<?php
/** @var array $rows @var string $term @var bool $canManage */
use App\Helpers\DateFormatter;
use App\Helpers\Ui;
?>
<form method="get" class="card filters" data-no-guard>
    <input type="hidden" name="page" value="customers">
    <label class="field wide">Search customers <input type="search" name="q" value="<?= e($term) ?>" placeholder="Name, phone number or plate number"></label>
    <div class="actions"><button class="btn btn-primary">Search</button><a class="btn btn-ghost" href="?page=customers">Reset</a></div>
</form>
<section class="card">
    <?= Ui::table([
        ['label' => 'Customer', 'render' => static fn (array $c): string => ($canManage ? '<a href="?page=customer&id=' . (int) $c['id'] . '"><strong>' . e($c['full_name']) . '</strong></a>' : '<strong>' . e($c['full_name']) . '</strong>') . '<br><small class="muted">' . e($c['phone']) . '</small>'],
        ['label' => 'Vehicles', 'render' => static fn (array $c): string => $c['vehicles'] ? e($c['vehicles']) : '<span class="muted">None</span>'],
        ['label' => 'Visits', 'class' => 'num', 'render' => static fn (array $c): string => (string) (int) $c['visits']],
        ['label' => 'Last visit', 'render' => static fn (array $c): string => $c['last_visit'] ? e(DateFormatter::date((string) $c['last_visit'])) : '—'],
        ['label' => 'Balance owed', 'class' => 'num', 'render' => static fn (array $c): string => (float) $c['balance'] > 0 ? '<span class="chip chip-error">' . Ui::money($c['balance']) . '</span>' : '—'],
    ], $rows, 'No customers found.') ?>
</section>
