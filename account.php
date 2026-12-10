<?php
/** @var \App\Models\User $user */
use App\Helpers\Ui;
?>
<div class="grid grid-2">
    <section class="card">
        <h2>Profile</h2>
        <dl class="kv">
            <dt>Name</dt><dd><?= e($user->getFullName()) ?></dd>
            <dt>Username</dt><dd><?= e($user->getUsername()) ?></dd>
            <dt>Role</dt><dd><?= e($user->getTitle()) ?></dd>
        </dl>
        <h3 style="margin-top:18px">Change username</h3>
        <form method="post" action="?page=username" class="stack" data-validate>
            <?= Ui::csrf() ?>
            <label class="field">New username <small class="hint">3 to 50 letters, numbers, dots, dashes or underscores</small>
                <input name="username" minlength="3" maxlength="50" pattern="[a-zA-Z0-9._-]{3,50}" value="<?= e($user->getUsername()) ?>" required>
            </label>
            <button class="btn btn-primary" type="submit">Update username</button>
        </form>
    </section>
    <section class="card">
        <h2>Change password</h2>
        <form method="post" action="?page=password" class="stack" data-validate>
            <?= Ui::csrf() ?>
            <label class="field">Current password
                <input type="password" name="current" autocomplete="current-password" required>
            </label>
            <label class="field">New password <small class="hint">At least 8 characters</small>
                <input type="password" name="new" minlength="8" autocomplete="new-password" required>
            </label>
            <label class="field">Confirm new password
                <input type="password" name="confirm" minlength="8" autocomplete="new-password" required>
            </label>
            <button class="btn btn-primary" type="submit">Change password</button>
        </form>
    </section>
</div>
