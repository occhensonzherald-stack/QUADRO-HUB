</main>

<dialog id="confirm-dialog" class="dialog">
    <form method="dialog">
        <h2 id="confirm-title">Please confirm</h2>
        <p id="confirm-text"></p>
        <div class="dialog-actions">
            <button class="btn btn-ghost" value="cancel">Go back</button>
            <button class="btn btn-primary" id="confirm-ok" value="ok">Confirm</button>
        </div>
    </form>
</dialog>
<script src="<?= e(url('public/assets/js/app.js')) ?>" defer></script>
<?php if (!empty($pageScripts)): foreach ((array) $pageScripts as $script): ?>
<script src="<?= e(url('public/assets/js/' . $script)) ?>" defer></script>
<?php endforeach; endif; ?>
</body>
</html>
