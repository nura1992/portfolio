<?php
/** Contact form with details column + honeypot + AJAX. */
require_once __DIR__ . '/_helpers.php';
$errors = $_SESSION['_contact_errors'] ?? [];
$success = $_SESSION['_contact_success'] ?? null;
unset($_SESSION['_contact_errors'], $_SESSION['_contact_success']);
$email = (string) setting('site.email', '');
$phone = (string) setting('site.phone', '');
$whatsapp = (string) setting('site.whatsapp', '');
$location = (string) setting('site.location', '');
$services = app()->db()->select('SELECT title FROM services WHERE is_visible = 1 ORDER BY sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container contact-layout">
        <div data-reveal>
            <?= section_head($section) ?>
            <div class="prose"><p>Whether you are digitising a revenue process, shipping a payments feature or building a product from scratch — start here. Include the constraints and the timeline you are working with.</p></div>
            <?php if ($email): ?>
                <div class="contact-detail">
                    <div class="contact-detail__ic"><?= icon('mail') ?></div>
                    <div><strong>Email</strong><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></div>
                </div>
            <?php endif; ?>
            <?php if ($phone): ?>
                <div class="contact-detail">
                    <div class="contact-detail__ic"><?= icon('phone') ?></div>
                    <div><strong>Phone</strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></div>
                </div>
            <?php endif; ?>
            <?php if ($whatsapp): ?>
                <div class="contact-detail">
                    <div class="contact-detail__ic"><?= icon('message') ?></div>
                    <div><strong>WhatsApp</strong><a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $whatsapp)) ?>" target="_blank" rel="noopener"><?= e($whatsapp) ?></a></div>
                </div>
            <?php endif; ?>
            <?php if ($location): ?>
                <div class="contact-detail">
                    <div class="contact-detail__ic"><?= icon('map-pin') ?></div>
                    <div><strong>Location</strong><span><?= e($location) ?></span></div>
                </div>
            <?php endif; ?>
            <div class="contact-detail">
                <div class="contact-detail__ic"><?= icon('clock') ?></div>
                <div><strong>Response time</strong><span>Usually within 2 business days</span></div>
            </div>
        </div>
        <div data-reveal="right">
            <div class="form-card">
                <div class="alert alert--success" data-form-status <?= $success ? '' : 'hidden' ?>>
                    <?= icon('check') ?><span><?= e((string) ($success ?? '')) ?></span>
                </div>
                <?php if ($errors !== []): ?>
                    <div class="form-errors">
                        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <form action="<?= e(url('contact')) ?>" method="post" data-ajax-form novalidate>
                    <?= csrf_field() ?>
                    <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="c-name">Your name <span class="req">*</span></label>
                            <input class="input" id="c-name" type="text" name="name" value="<?= e((string) old('name')) ?>" required maxlength="150" autocomplete="name">
                        </div>
                        <div class="form-field">
                            <label for="c-email">Email <span class="req">*</span></label>
                            <input class="input" id="c-email" type="email" name="email" value="<?= e((string) old('email')) ?>" required maxlength="190" autocomplete="email">
                        </div>
                        <div class="form-field">
                            <label for="c-phone">Phone</label>
                            <input class="input" id="c-phone" type="tel" name="phone" value="<?= e((string) old('phone')) ?>" maxlength="40" autocomplete="tel">
                        </div>
                        <div class="form-field">
                            <label for="c-company">Company / organisation</label>
                            <input class="input" id="c-company" type="text" name="company" value="<?= e((string) old('company')) ?>" maxlength="190" autocomplete="organization">
                        </div>
                        <div class="form-field">
                            <label for="c-service">Interested in</label>
                            <select class="select" id="c-service" name="service_interest">
                                <option value="">Select a service</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?= e($service['title']) ?>"><?= e($service['title']) ?></option>
                                <?php endforeach; ?>
                                <option value="Other">Something else</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="c-budget">Budget range</label>
                            <select class="select" id="c-budget" name="budget">
                                <option value="">Prefer not to say</option>
                                <option>Under ₦500k</option>
                                <option>₦500k – ₦2m</option>
                                <option>₦2m – ₦10m</option>
                                <option>₦10m+</option>
                                <option>Monthly retainer</option>
                            </select>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="c-subject">Subject</label>
                            <input class="input" id="c-subject" type="text" name="subject" value="<?= e((string) old('subject')) ?>" maxlength="190">
                        </div>
                        <div class="form-field form-field--full">
                            <label for="c-message">Project details <span class="req">*</span></label>
                            <textarea class="textarea" id="c-message" name="message" required minlength="10" maxlength="5000" placeholder="The problem, the users, the integrations, the timeline…"><?= e((string) old('message')) ?></textarea>
                            <span class="form-hint">Please do not include passwords, card numbers or other sensitive credentials.</span>
                        </div>
                        <div class="form-field form-field--full">
                            <label style="display:flex;gap:.6rem;align-items:flex-start;font-weight:400;font-size:.85rem;color:var(--muted)">
                                <input type="checkbox" name="consent" value="1" required style="margin-top:.3rem">
                                <span>I agree that my details may be stored and used to respond to this enquiry, as described in the <a href="<?= e(url('privacy-policy')) ?>">privacy policy</a>.</span>
                            </label>
                        </div>
                        <div class="form-field form-field--full">
                            <button class="btn btn--primary btn--lg" type="submit">Send message <?= icon('send') ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
