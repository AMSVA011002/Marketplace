<?php
/**
 * AMSVA Marketplace — Shipping rate quotes partial.
 *
 * @var array      $amsva_rates
 * @var array|null $amsva_selected
 * @var string     $amsva_country
 */
$amsva_rates = $amsva_rates ?? [];
?>
<?php if (count($amsva_rates) === 0): ?>
    <p class="text-muted small mb-0">No shipping rates are available for the selected destination.</p>
<?php else: ?>
    <ul class="amsva-list-plain mb-0">
        <?php foreach ($amsva_rates as $amsva_rate): ?>
            <li>
                <span>
                    <strong style="color:#060C3B"><?= View::e($amsva_rate['carrier_title']) ?></strong>
                    <span class="d-block text-muted small"><?= View::e($amsva_rate['method_description']) ?></span>
                </span>
                <span class="amsva-price"><?= ((float) $amsva_rate['price']) > 0 ? View::e(Helper::money($amsva_rate['price'])) : 'Free' ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
