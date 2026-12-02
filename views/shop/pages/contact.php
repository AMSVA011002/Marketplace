<?php
/**
 * AMSVA Marketplace — Contact us.
 *
 * @var string $amsva_base_url
 */
$amsva_customer = Auth::customer();
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'Contact Us', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="amsva-panel">
                    <span class="amsva-eyebrow">We would love to hear from you</span>
                    <h1 class="amsva-heading mb-2">Contact Us</h1>
                    <p class="text-muted mb-4">Fill in the form below and our team will get back to you within one business day.</p>

                    <form method="post" action="<?= View::e($amsva_base_url) ?>contact-us" data-amsva-validate>
                        <?= Auth::csrfField() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaContactName">Your Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaContactName" name="name" maxlength="191" required
                                       value="<?= View::e(trim(($amsva_customer['first_name'] ?? '') . ' ' . ($amsva_customer['last_name'] ?? ''))) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaContactEmail">Your Email <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="email" id="amsvaContactEmail" name="email" maxlength="191" required
                                       value="<?= View::e((string) ($amsva_customer['email'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-amsva-label" for="amsvaContactSubject">Subject <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaContactSubject" name="subject" maxlength="191" required>
                            </div>
                            <div class="col-12">
                                <label class="form-amsva-label" for="amsvaContactMessage">Message <span class="text-danger">*</span></label>
                                <textarea class="form-amsva-control" id="amsvaContactMessage" name="message" rows="6" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-amsva-primary">Send Message <i class="bi bi-send ms-1"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="amsva-panel">
                    <h2 class="amsva-panel-title mb-4">Get in Touch</h2>
                    <ul class="amsva-contact-list list-unstyled mb-0">
                        <li>
                            <i class="bi bi-geo-alt"></i>
                            <div><strong style="color:#060C3B">Address</strong><span>AMSVA Marketplace, 221B Market Street, Colombo 00200, Sri Lanka</span></div>
                        </li>
                        <li>
                            <i class="bi bi-telephone"></i>
                            <div><strong style="color:#060C3B">Phone</strong><span>+94 11 234 5678 · Mon–Sat, 9:00–18:00</span></div>
                        </li>
                        <li>
                            <i class="bi bi-envelope"></i>
                            <div><strong style="color:#060C3B">Email</strong><span>support@amsva-marketplace.test</span></div>
                        </li>
                        <li>
                            <i class="bi bi-chat-dots"></i>
                            <div><strong style="color:#060C3B">Live Chat</strong><span>Available from the bottom-right corner during business hours.</span></div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
