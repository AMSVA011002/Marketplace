<?php
/**
 * AMSVA Marketplace — Customer address book.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_addresses
 * @var array  $amsva_countries
 * @var array  $amsva_customer
 */

$amsva_render = static function (array $amsva_address) use ($amsva_countries): string {
    $amsva_lines = [
        trim($amsva_address['first_name'] . ' ' . $amsva_address['last_name']),
        $amsva_address['company_name'] ?? '',
        $amsva_address['address1'],
        $amsva_address['address2'] ?? '',
        trim(($amsva_address['city'] ?? '') . (($amsva_address['state'] ?? '') !== '' ? ', ' . $amsva_address['state'] : '')),
        trim($amsva_address['postcode'] . ' ' . ($amsva_countries[$amsva_address['country']] ?? $amsva_address['country'])),
        $amsva_address['phone'] ?? '',
    ];

    $amsva_html = '';

    foreach ($amsva_lines as $amsva_line) {
        if (trim((string) $amsva_line) !== '') {
            $amsva_html .= '<span class="d-block">' . View::e($amsva_line) . '</span>';
        }
    }

    return $amsva_html;
};
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'My Account', 'slug' => ''], ['name' => 'Address Book', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <h1 class="amsva-heading mb-0">Address Book</h1>
            <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account/addresses/create">
                <i class="bi bi-plus-lg me-1"></i> Add New Address
            </a>
        </div>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer ?? Auth::customer()]) ?>
            </div>

            <div class="col-lg-9">
                <?php if (count($amsva_addresses ?? []) === 0): ?>
                    <div class="amsva-panel">
                        <div class="amsva-empty amsva-empty--sm">
                            <i class="bi bi-geo-alt"></i>
                            <h3>No addresses saved</h3>
                            <p>Add a shipping or billing address to speed up checkout.</p>
                            <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account/addresses/create">Add Address</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($amsva_addresses as $amsva_address): ?>
                            <div class="col-md-6">
                                <div class="amsva-panel amsva-address-card h-100">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <strong style="color:#060C3B">
                                            <?= View::e(trim($amsva_address['first_name'] . ' ' . $amsva_address['last_name'])) ?>
                                            <?php if (! empty($amsva_address['default_address'])): ?>
                                                <span class="badge bg-success ms-1">Default</span>
                                            <?php endif; ?>
                                        </strong>
                                    </div>
                                    <div class="small text-muted mt-2"><?= $amsva_render($amsva_address) ?></div>
                                    <div class="d-flex gap-2 mt-3">
                                        <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url . 'customer/account/addresses/edit/' . (int) $amsva_address['id']) ?>">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form method="post" action="<?= View::e($amsva_base_url . 'customer/account/addresses/delete/' . (int) $amsva_address['id']) ?>" data-amsva-confirm="Delete this address?">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="btn btn-amsva-outline btn-amsva-sm text-danger"><i class="bi bi-trash3"></i> Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
