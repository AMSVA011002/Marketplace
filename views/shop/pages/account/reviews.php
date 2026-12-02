<?php
/**
 * AMSVA Marketplace — Customer reviews.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_reviews   rows joined with products (amsva_product_name, amsva_product_slug)
 * @var array  $amsva_customer
 */
$amsva_reviews = $amsva_reviews ?? [];
$amsva_statuses = ['approved' => ['Approved', 'success'], 'pending' => ['Pending', 'warning'], 'not_approved' => ['Not approved', 'danger'], 'disapproved' => ['Disapproved', 'danger']];
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'My Account', 'slug' => ''], ['name' => 'My Reviews', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <h1 class="amsva-heading mb-4">My Reviews</h1>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer ?? Auth::customer()]) ?>
            </div>

            <div class="col-lg-9">
                <?php if (count($amsva_reviews) === 0): ?>
                    <div class="amsva-panel">
                        <div class="amsva-empty amsva-empty--sm">
                            <i class="bi bi-star"></i>
                            <h3>No reviews yet</h3>
                            <p>Reviews you write on product pages will appear here.</p>
                            <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>">Browse Products</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="amsva-panel">
                        <div class="table-responsive">
                            <table class="amsva-datagrid amsva-datagrid--shop mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Product</th>
                                        <th scope="col">Review</th>
                                        <th scope="col" class="text-center">Rating</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Date</th>
                                        <th scope="col" class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($amsva_reviews as $amsva_review): ?>
                                        <?php $amsva_state = $amsva_statuses[$amsva_review['status'] ?? ''] ?? [ucfirst((string) ($amsva_review['status'] ?? '')), 'secondary']; ?>
                                        <tr>
                                            <td data-amsva-label="Product">
                                                <?php if (! empty($amsva_review['amsva_product_slug'])): ?>
                                                    <a href="<?= View::e($amsva_base_url . $amsva_review['amsva_product_slug']) ?>"><?= View::e($amsva_review['amsva_product_name']) ?></a>
                                                <?php else: ?>
                                                    <span class="text-muted">Deleted product</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-amsva-label="Review">
                                                <div class="fw-medium" style="color:#060C3B"><?= View::e($amsva_review['title']) ?></div>
                                                <div class="small text-muted"><?= View::e(Helper::limit((string) $amsva_review['comment'], 90)) ?></div>
                                            </td>
                                            <td data-amsva-label="Rating" class="text-center">
                                                <span class="amsva-stars">
                                                    <?php for ($amsva_star = 1; $amsva_star <= 5; $amsva_star++): ?>
                                                        <i class="bi bi-star-fill" style="<?= $amsva_star <= (int) $amsva_review['rating'] ? '' : 'color:#D1D5DB' ?>"></i>
                                                    <?php endfor; ?>
                                                </span>
                                            </td>
                                            <td data-amsva-label="Status"><span class="badge bg-<?= View::e($amsva_state[1]) ?>"><?= View::e($amsva_state[0]) ?></span></td>
                                            <td data-amsva-label="Date"><?= View::e(Helper::date($amsva_review['created_at'] ?? null)) ?></td>
                                            <td class="text-end">
                                                <form method="post" action="<?= View::e($amsva_base_url . 'customer/account/reviews/delete/' . (int) $amsva_review['id']) ?>" data-amsva-confirm="Delete this review?">
                                                    <?= Auth::csrfField() ?>
                                                    <button type="submit" class="btn btn-amsva-outline btn-amsva-sm text-danger" aria-label="Delete review"><i class="bi bi-trash3"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
