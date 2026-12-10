<?php
/**
 * @var \App\Models\Service[] $services @var array $pricing @var array $form @var string $token
 * @var array<string,string[]> $errors @var bool $showFinal @var ?array $preCustomer
 * @var string[] $vehicleTypes @var string[] $motoClasses
 */
use App\Helpers\Ui;

$c = $form['customer'];
$v = $form['vehicle'];
$selected = array_map('intval', $form['service_ids']);
$stepNames = [1 => 'Washing Services', 2 => 'Customer', 3 => 'Vehicle', 4 => 'Summary', 5 => 'Final Submission'];
$stepKeys  = ['services' => 1, 'customer' => 2, 'vehicle' => 3, 'payment' => 4];
?>
<form id="wizard" method="post" action="?page=submit" class="wizard" data-start="<?= $showFinal ? 5 : 1 ?>">
    <?= Ui::csrf() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <script type="application/json" id="wizard-config"><?= json_encode([
        'pricing' => $pricing, 'customer' => $preCustomer, 'lookupUrl' => '?page=lookup',
        'startStep' => $showFinal ? 5 : 1,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

    <?php if ($errors): ?>
        <div class="notice notice-error" role="alert" id="server-errors">
            <strong>This transaction was not submitted. Fix the following and submit again:</strong>
            <ul>
                <?php foreach ($errors as $step => $messages): foreach ($messages as $m): ?>
                    <li><?php if (isset($stepKeys[$step])): ?><a href="#" data-goto="<?= (int) $stepKeys[$step] ?>"><?= e($stepNames[$stepKeys[$step]]) ?></a>: <?php endif; ?><?= e($m) ?></li>
                <?php endforeach; endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <p class="muted small" style="margin:0 0 10px">Start at any step. Nothing is lost when you move between steps.</p>

    <div class="wizard-steps" role="tablist" aria-label="Transaction steps">
        <?php foreach ($stepNames as $n => $name): ?>
            <button type="button" role="tab" data-step-tab="<?= $n ?>"><span class="step-no">Step <?= $n ?></span><?= e($name) ?></button>
        <?php endforeach; ?>
    </div>

    <!-- STEP 1: services -->
    <section class="wizard-panel card" data-step="1" aria-label="Washing services">
        <h2>1. Washing Services</h2>
        <p class="muted small">Choose one wash package (Basic or Premium) and any add-ons. Wash package prices depend on the vehicle type, so they show "from" until the vehicle is chosen.</p>
        <h3>Main Washing Service</h3>
        <div class="service-grid">
            <?php foreach ($services as $s): if (!in_array($s->getKey(), ['pkg_basic', 'pkg_premium'], true)) continue; $on = in_array($s->getId(), $selected, true); ?>
                <label class="service-card<?= $on ? ' is-selected' : '' ?>" data-service="<?= (int) $s->getId() ?>" data-by-size="1">
                    <input type="checkbox" name="service_ids[]" value="<?= (int) $s->getId() ?>"<?= $on ? ' checked' : '' ?>>
                    <span class="service-icon" aria-hidden="true"><?= Ui::serviceIcon($s->getKey(), $s->getName()) ?></span>
                    <h3><?= e($s->getName()) ?></h3><p><?= e($s->getDescription()) ?></p>
                    <span class="price" data-price-for="<?= (int) $s->getId() ?>"><?= e($s->priceLabel()) ?></span>
                    <span class="pick"><span class="pick-text"><?= $on ? 'Selected ✓' : 'Tap to select' ?></span></span>
                </label>
            <?php endforeach; ?>
        </div>
        <h3 style="margin-top:22px">Optional Add-ons</h3>
        <p class="muted small">Choose one or more additional services.</p>
        <div class="service-grid">
            <?php foreach ($services as $s): if (in_array($s->getKey(), ['pkg_basic', 'pkg_premium'], true)) continue; $on = in_array($s->getId(), $selected, true); ?>
                <label class="service-card<?= $on ? ' is-selected' : '' ?>" data-service="<?= (int) $s->getId() ?>" data-by-size="0">
                    <input type="checkbox" name="service_ids[]" value="<?= (int) $s->getId() ?>"<?= $on ? ' checked' : '' ?>>
                    <span class="service-icon" aria-hidden="true"><?= Ui::serviceIcon($s->getKey(), $s->getName()) ?></span>
                    <h3><?= e($s->getName()) ?></h3><p><?= e($s->getDescription()) ?></p>
                    <span class="price" data-price-for="<?= (int) $s->getId() ?>"><?= e($s->priceLabel()) ?></span>
                    <span class="pick"><span class="pick-text"><?= $on ? 'Selected ✓' : 'Tap to select' ?></span></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if (!$services): ?><?= Ui::empty('No services are available. Ask the Admin to activate services.') ?><?php endif; ?>
        <p class="field-error" id="err-services" hidden></p>
    </section>

    <!-- STEP 2: customer -->
    <section class="wizard-panel card" data-step="2" aria-label="Customer information">
        <h2>2. Customer Information</h2>
        <div class="stack">
            <div>
                <label class="field">Find an existing customer <small class="hint">Search by name, phone number or plate number to avoid duplicates</small>
                    <input type="search" id="customer-search" autocomplete="off" placeholder="e.g. Ana, 0917… or ABC 123">
                </label>
                <div class="lookup-results" id="customer-results" aria-live="polite"></div>
            </div>
            <input type="hidden" name="customer_id" id="customer-id" value="<?= e($c['id'] ?? '') ?>">
            <div class="notice notice-info" id="customer-picked" hidden>
                <span>Using existing customer record. Details cannot be changed here.</span>
                <button type="button" class="btn btn-ghost btn-sm" id="customer-clear">Enter a different customer</button>
            </div>
            <div class="form-grid form-grid-2">
                <label class="field">Customer name *
                    <input name="customer_name" id="customer-name" maxlength="100" autocomplete="off" value="<?= e($c['name']) ?>">
                </label>
                <label class="field">Contact number * <small class="hint">Philippine mobile, e.g. 09171234567</small>
                    <input name="customer_phone" id="customer-phone" type="tel" inputmode="tel" maxlength="20" autocomplete="off" value="<?= e($c['phone']) ?>">
                </label>
                <label class="field">Email <small class="hint">Optional</small>
                    <input name="customer_email" id="customer-email" type="email" maxlength="100" value="<?= e($c['email']) ?>">
                </label>
                <label class="field">Address <small class="hint">Optional</small>
                    <input name="customer_address" id="customer-address" maxlength="255" value="<?= e($c['address']) ?>">
                </label>
            </div>
            <div class="notice notice-warning" id="phone-match" hidden></div>
        </div>
    </section>

    <!-- STEP 3: vehicle -->
    <section class="wizard-panel card" data-step="3" aria-label="Vehicle information">
        <h2>3. Vehicle Information</h2>
        <div class="vehicle-options" id="vehicle-options" hidden></div>
        <input type="hidden" name="vehicle_id" id="vehicle-id" value="<?= e($v['id'] ?? '') ?>">
        <div id="vehicle-new" class="form-grid form-grid-2">
            <label class="field">Vehicle type *
                <select name="vehicle_type" id="vehicle-type">
                    <option value="">Choose…</option>
                    <?php foreach ($vehicleTypes as $type): ?>
                        <option value="<?= e($type) ?>"<?= $v['vehicle_type'] === $type ? ' selected' : '' ?>><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field" id="moto-class-field" hidden>Motorcycle class *
                <select name="motorcycle_class" id="moto-class">
                    <option value="">Choose…</option>
                    <?php foreach ($motoClasses as $class): ?>
                        <option value="<?= e($class) ?>"<?= $v['motorcycle_class'] === $class ? ' selected' : '' ?>><?= e($class) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">Brand *
                <input name="vehicle_brand" id="vehicle-brand" maxlength="50" value="<?= e($v['brand']) ?>" placeholder="e.g. Toyota">
            </label>
            <label class="field">Plate number *
                <input name="vehicle_plate" id="vehicle-plate" maxlength="15" autocapitalize="characters" value="<?= e($v['plate_number']) ?>" placeholder="e.g. ABC 1234">
            </label>
            <label class="field">Color <small class="hint">Optional</small>
                <input name="vehicle_color" id="vehicle-color" maxlength="30" value="<?= e($v['color']) ?>">
            </label>
        </div>
        <p class="muted small" id="vehicle-size-note"></p>
    </section>

    <!-- STEP 4: summary -->
    <section class="wizard-panel card" data-step="4" aria-label="Transaction summary">
        <h2>4. Transaction Summary</h2>
        <div class="grid grid-2">
            <div class="card" style="margin:0">
                <h3>Customer</h3><div id="sum-customer" class="muted">Not entered yet</div>
                <button type="button" class="btn btn-ghost btn-sm" data-goto="2" style="margin-top:8px">Edit customer</button>
            </div>
            <div class="card" style="margin:0">
                <h3>Vehicle</h3><div id="sum-vehicle" class="muted">Not entered yet</div>
                <button type="button" class="btn btn-ghost btn-sm" data-goto="3" style="margin-top:8px">Edit vehicle</button>
            </div>
        </div>
        <div class="card" style="margin-top:16px">
            <h3>Selected services</h3>
            <ul class="summary-list" id="sum-services"></ul>
            <button type="button" class="btn btn-ghost btn-sm" data-goto="1" style="margin-top:8px">Edit services</button>
        </div>
        <h3 style="margin:16px 0 8px">Payment arrangement</h3>
        <div class="radio-cards">
            <label class="radio-card"><input type="radio" name="payment_arrangement" value="pay_now"<?= $form['arrangement'] === 'pay_now' ? ' checked' : '' ?>>
                <div><strong>Pay Now</strong><span>The customer will pay at the Cashier right away. It is not marked Paid until the Cashier confirms.</span></div></label>
            <label class="radio-card"><input type="radio" name="payment_arrangement" value="pay_later"<?= $form['arrangement'] === 'pay_later' ? ' checked' : '' ?>>
                <div><strong>Pay Later</strong><span>No down payment. The full amount stays as a balance (Unpaid) until the Cashier collects it.</span></div></label>
        </div>
        <label class="field" style="margin-top:14px">Notes <small class="hint">Optional, e.g. scratches, valuables left in the car</small>
            <textarea name="notes" maxlength="255"><?= e($form['notes']) ?></textarea>
        </label>
    </section>

    <!-- STEP 5: final submission -->
    <section class="wizard-panel card" data-step="5" aria-label="Final submission">
        <h2>5. Final Submission</h2>
        <div id="final-status" class="notice" role="status"></div>
        <ul class="checklist" id="final-checklist" style="margin:14px 0"></ul>
        <div class="card" style="margin:0 0 14px">
            <h3>Final summary</h3>
            <div id="final-summary" class="stack-sm"></div>
        </div>
        <p class="muted small">After you submit, the transaction goes to the Cashier and the details can no longer be edited by Staff.</p>
        <button type="submit" formaction="?page=submit" formnovalidate class="btn btn-primary btn-lg btn-block" id="submit-btn"
                data-confirm="Submit this transaction to the Cashier? You will not be able to edit it afterwards."
                data-confirm-title="Submit transaction" data-confirm-ok="Submit to Cashier">Submit to Cashier</button>
    </section>

    <div class="wizard-bar">
        <div class="total"><small>Total</small><strong id="total-amount">₱0.00</strong></div>
        <button type="button" class="btn btn-ghost" id="btn-back">Back</button>
        <button type="button" class="btn btn-dark" id="btn-next">Next</button>
    </div>
</form>
