<?php if (!empty($testimonials)): ?>
    <section class="<?= !empty($isClinicHome) ? 'home-section clinic-testimonials' : 'services-testimonials' ?>" id="testimonials" aria-labelledby="clinic-testimonials-title">
        <div class="container" data-testimonials>
            <div class="section-head section-head-row" data-home-reveal>
                <h2 id="clinic-testimonials-title">What our patients say</h2>
                <?php if (count($testimonials) > 1): ?>
                    <div class="clinic-testimonial-controls" hidden>
                        <button type="button" data-testimonial-direction="-1" aria-label="Previous patient comment" aria-controls="clinic-testimonial-track">
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                        </button>
                        <button type="button" data-testimonial-direction="1" aria-label="Next patient comment" aria-controls="clinic-testimonial-track">
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <ul class="testimonial-cards clinic-testimonial-track" id="clinic-testimonial-track" aria-labelledby="clinic-testimonials-title" tabindex="0" data-home-reveal>
                <?php foreach ($testimonials as [$comment, $name]): ?>
                    <li class="testimonial-card">
                        <span class="material-symbols-outlined" aria-hidden="true">format_quote</span>
                        <blockquote><?= e($comment) ?></blockquote>
                        <?php if ($name !== ''): ?>
                            <p class="testimonial-name"><?= e($name) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
    <?php if (count($testimonials) > 1): ?>
        <script defer src="<?= url('js/testimonials.js') ?>"></script>
    <?php endif; ?>
<?php endif; ?>
