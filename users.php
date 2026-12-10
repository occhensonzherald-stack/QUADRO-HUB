<?php
/** @var \App\Models\User[] $users @var string[] $roles @var \App\Models\User $user */
use App\Helpers\Ui;
?>
<div class="grid grid-main admin-users-layout">
    <section class="card">
        <h2>Accounts</h2>
        <?= Ui::table([
            ['label' => 'Account', 'render' => static fn ($u): string => '<strong>' . e($u->getFullName()) . '</strong><br><small class="muted">@' . e($u->getUsername()) . '</small>'],
            ['label' => 'Role', 'render' => static fn ($u): string =>
                '<form method="post" action="?page=user_update" class="table-action-form role-action-form">' . Ui::csrf()
                . '<input type="hidden" name="id" value="' . $u->getId() . '"><input type="hidden" name="full_name" value="' . e($u->getFullName()) . '">'
                . '<select name="role" aria-label="Role of ' . e($u->getUsername()) . '">' . implode('', array_map(static fn (string $r): string => '<option value="' . e($r) . '"' . ($r === $u->getRole() ? ' selected' : '') . '>' . e(ucfirst($r)) . '</option>', \App\Models\User::roles())) . '</select>'
                . '<button class="btn btn-ghost btn-sm" type="submit">Update role</button></form>'],
            ['label' => 'Status', 'render' => static fn ($u): string => $u->isActive() ? Ui::chip('success', 'Active') : Ui::chip('neutral', 'Inactive')],
            ['label' => 'Reset password', 'render' => static fn ($u): string =>
                '<form method="post" action="?page=user_password" class="table-action-form password-action-form">' . Ui::csrf()
                . '<input type="hidden" name="id" value="' . $u->getId() . '"><input type="password" name="password" minlength="8" placeholder="New password" autocomplete="new-password" aria-label="New password for ' . e($u->getUsername()) . '" required>'
                . '<button class="btn btn-ghost btn-sm" type="submit">Reset</button></form>'],
            ['label' => 'Account action', 'class' => 'actions', 'render' => static fn ($u): string =>
                '<form method="post" action="?page=user_toggle" class="table-action-form">' . Ui::csrf() . '<input type="hidden" name="id" value="' . $u->getId() . '">'
                . '<button class="btn btn-ghost btn-sm" type="submit" data-confirm="' . ($u->isActive() ? 'Deactivate this account? They will not be able to sign in.' : 'Activate this account?') . '">'
                . ($u->isActive() ? 'Deactivate' : 'Activate') . '</button></form>'],
        ], $users) ?>
        <p class="muted small">Accounts are never deleted, so history keeps showing who did what. Deactivate instead.</p>
    </section>
    <section class="card">
        <h2>Add an account</h2>
        <p class="muted small">Create a staff or cashier account and assign its access role.</p>
        <form method="post" action="?page=user_create" class="stack" data-validate>
            <?= Ui::csrf() ?>
            <label class="field">Full name <input name="full_name" required maxlength="100"></label>
            <label class="field">Username <input name="username" autocomplete="off" required maxlength="40"></label>
            <label class="field">Role <select name="role"><?php foreach ($roles as $r): ?><option value="<?= e($r) ?>"<?= $r === 'staff' ? ' selected' : '' ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?></select></label>
            <label class="field">Password <input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Create account</button></div>
        </form>
    </section>
</div>
