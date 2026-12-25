<?php
/**
 * Shared couples report template.
 *
 * Available: $report, $viewer_id, $in_admin, $back_url.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$assessment  = $report['assessment'] ?? array();
$participants = $report['participants'] ?? array();
$a_id        = (int) ( $participants['a']['user_id'] ?? 0 );
$b_id        = (int) ( $participants['b']['user_id'] ?? 0 );
$viewer_id   = absint( $viewer_id );
$in_admin    = ! empty( $in_admin );

if ( $viewer_id && $viewer_id === $a_id ) {
    $a_label = 'شما';
    $b_label = 'همسر شما';
} elseif ( $viewer_id && $viewer_id === $b_id ) {
    $a_label = 'همسر شما';
    $b_label = 'شما';
} else {
    $a_label = 'طرف اول';
    $b_label = 'طرف دوم';
}

$is_demo      = ! empty( $assessment['is_demo'] );
$is_approved  = 'approved' === ( $assessment['approval_status'] ?? 'unapproved' ) && ! $is_demo;
$dimensions   = $report['dimensions'] ?? array();
$sections     = $report['sections'] ?? array();
$threshold    = (int) ( $report['threshold'] ?? 10 );
$section_meta = array(
    'shared'      => array( 'title' => 'نقاط اشتراک زوجین', 'icon' => 'heart' ),
    'differences' => array( 'title' => 'تفاوت‌های ارتباطی', 'icon' => 'chart' ),
    'needs'       => array( 'title' => 'نیازهای عاطفی', 'icon' => 'leaf' ),
    'strengths'   => array( 'title' => 'نقاط قوت رابطه', 'icon' => 'spark' ),
    'conflict'    => array( 'title' => 'زمینه‌های احتمالی تعارض', 'icon' => 'info' ),
    'patterns'    => array( 'title' => 'الگوهای ارتباطی', 'icon' => 'refresh' ),
);
$has_content = ! empty( $dimensions );
foreach ( $section_meta as $key => $unused ) {
    if ( ! empty( $sections[ $key ] ) ) {
        $has_content = true;
    }
}
?>
<article class="psy-report psy-report--sage psy-couple-report" dir="rtl" lang="fa-IR" data-couple-report="<?php echo esc_attr( (string) ( $report['couple_id'] ?? 0 ) ); ?>">
    <header class="psy-report__toolbar">
        <div class="psy-report__toolbar-actions">
            <?php if ( ! empty( $back_url ) && ! $in_admin ) : ?>
                <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( $back_url ); ?>">
                    <?php echo psy_inline_icon( 'arrow-right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span>بازگشت به وضعیت آزمون</span>
                </a>
            <?php endif; ?>
            <button type="button" class="psy-btn psy-btn--primary" data-psy-print>
                <?php echo psy_inline_icon( 'file', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span>ذخیره به‌عنوان PDF یا چاپ</span>
            </button>
        </div>
        <?php if ( $in_admin ) : ?>
            <p class="psy-report__print-hint">نمای مدیریتی برای نقش مجاز؛ این مشاهده در گزارش ممیزی ثبت می‌شود.</p>
        <?php endif; ?>
    </header>

    <div class="psy-report__sheet">
        <header class="psy-report__cover">
            <div class="psy-report__brand">
                <span class="psy-report__brand-mark" aria-hidden="true"><?php echo psy_inline_icon( 'heart-pulse', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span>گزارش تحلیلی مشترک زوجین</span>
            </div>
            <p class="psy-report__date"><?php echo esc_html( psy_jalali_date( $report['generated_at'] ?? '' ) ); ?></p>
            <h1><?php echo esc_html( $report['title'] ?? 'گزارش مشترک زوجین' ); ?></h1>
            <div class="psy-report__meta">
                <span><?php echo psy_inline_icon( 'clipboard', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> آزمون: <?php echo esc_html( $assessment['title'] ?? '' ); ?></span>
                <span><?php echo psy_inline_icon( 'users', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> شرکت‌کنندگان: <?php echo esc_html( $a_label . ' و ' . $b_label ); ?></span>
            </div>
            <div class="psy-report__badges">
                <?php if ( $is_demo ) : ?>
                    <span class="psy-badge psy-badge--warning">محتوای نمونه — غیربالینی</span>
                <?php elseif ( $is_approved ) : ?>
                    <span class="psy-badge psy-badge--success">محتوای تأییدشده توسط تیم تخصصی</span>
                <?php else : ?>
                    <span class="psy-badge psy-badge--neutral">محتوای آموزشی تأییدنشده</span>
                <?php endif; ?>
                <span class="psy-badge psy-badge--neutral">بدون نمره سازگاری یا پیش‌بینی رابطه</span>
            </div>
        </header>

        <?php if ( $is_demo ) : ?>
            <div class="psy-callout psy-callout--warning">
                <strong>این گزارش نمونه است.</strong>
                سؤالات، امتیازها و متن‌های تفسیری برای نمایش ساختار سامانه ارائه شده‌اند و ابزار تشخیصی یا بالینی معتبر نیستند. استفاده واقعی منوط به بررسی و تأیید کارشناس واجد صلاحیت روان‌شناسی است.
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $report['intro'] ) ) : ?>
            <section class="psy-report__section psy-couple-intro" aria-labelledby="psy-couple-intro-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'book', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-couple-intro-title">درباره این گزارش</h2>
                </div>
                <div class="psy-prose"><?php echo wp_kses_post( PSY_Report_Renderer::paragraphs( $report['intro'] ) ); ?></div>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $dimensions ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-couple-dimensions-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'chart', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-couple-dimensions-title">مقایسه ابعاد</h2>
                </div>
                <p class="psy-report__note">
                    هر نوار، امتیاز نسبی همان فرد را در آن بُعد نشان می‌دهد. «هم‌راستا» یعنی اختلاف دو امتیاز حداکثر <?php echo esc_html( psy_persian_digits( $threshold ) ); ?> واحد بوده و «تفاوت» یعنی بیشتر از آن. تفاوت در یک بُعد به‌خودی‌خود خوب یا بد نیست.
                </p>
                <div class="psy-cd-list">
                    <?php foreach ( $dimensions as $dimension ) : ?>
                        <?php
                        $a_percent = max( 0.0, min( 100.0, (float) ( $dimension['a_percent'] ?? 0 ) ) );
                        $b_percent = max( 0.0, min( 100.0, (float) ( $dimension['b_percent'] ?? 0 ) ) );
                        $is_shared = 'shared' === ( $dimension['status'] ?? '' );
                        $text      = trim( (string) ( $dimension['text'] ?? '' ) );
                        $a_range   = ! empty( $dimension['a_has_range'] );
                        $b_range   = ! empty( $dimension['b_has_range'] );
                        ?>
                        <article class="psy-cd <?php echo $is_shared ? 'psy-cd--shared' : 'psy-cd--different'; ?>">
                            <header class="psy-cd__head">
                                <h3><?php echo esc_html( $dimension['label'] ?? '' ); ?></h3>
                                <span class="psy-cd__flag"><?php echo $is_shared ? 'هم‌راستا' : 'تفاوت'; ?></span>
                            </header>
                            <div class="psy-cd__rows">
                                <div class="psy-cd__person">
                                    <div class="psy-cd__person-head">
                                        <span><?php echo esc_html( $a_label ); ?></span>
                                        <strong><?php echo $a_range ? esc_html( psy_persian_digits( (int) round( $a_percent ) ) . '٪' ) : 'بدون دامنه'; ?></strong>
                                    </div>
                                    <div class="psy-cd__track" role="img" aria-label="<?php echo esc_attr( $a_label . ': ' . ( $a_range ? psy_persian_digits( (int) round( $a_percent ) ) . ' درصد' : 'بدون دامنه امتیاز' ) ); ?>">
                                        <span class="psy-cd__fill psy-cd__fill--a" style="width: <?php echo esc_attr( (string) ( $a_range ? $a_percent : 0 ) ); ?>%;"></span>
                                    </div>
                                    <?php if ( ! empty( $dimension['a_band_label'] ) ) : ?>
                                        <span class="psy-cd__band"><?php echo esc_html( $dimension['a_band_label'] ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="psy-cd__person">
                                    <div class="psy-cd__person-head">
                                        <span><?php echo esc_html( $b_label ); ?></span>
                                        <strong><?php echo $b_range ? esc_html( psy_persian_digits( (int) round( $b_percent ) ) . '٪' ) : 'بدون دامنه'; ?></strong>
                                    </div>
                                    <div class="psy-cd__track" role="img" aria-label="<?php echo esc_attr( $b_label . ': ' . ( $b_range ? psy_persian_digits( (int) round( $b_percent ) ) . ' درصد' : 'بدون دامنه امتیاز' ) ); ?>">
                                        <span class="psy-cd__fill psy-cd__fill--b" style="width: <?php echo esc_attr( (string) ( $b_range ? $b_percent : 0 ) ); ?>%;"></span>
                                    </div>
                                    <?php if ( ! empty( $dimension['b_band_label'] ) ) : ?>
                                        <span class="psy-cd__band"><?php echo esc_html( $dimension['b_band_label'] ); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ( '' !== $text ) : ?>
                                <p class="psy-cd__text"><?php echo esc_html( $text ); ?></p>
                            <?php elseif ( ! $is_shared ) : ?>
                                <p class="psy-cd__text"><?php echo esc_html( 'امتیاز ' . $a_label . ' و ' . $b_label . ' در این بُعد با هم متفاوت است؛ این تفاوت به‌تنهایی نشانه مشکل نیست و می‌تواند آغاز گفت‌وگو باشد.' ); ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php
        $visible_sections = array();
        foreach ( $section_meta as $key => $meta ) {
            if ( ! empty( $sections[ $key ] ) && is_array( $sections[ $key ] ) ) {
                $visible_sections[ $key ] = $sections[ $key ];
            }
        }
        ?>
        <?php if ( $visible_sections ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-couple-map-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'grid', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-couple-map-title">نقشه ارتباطی شما</h2>
                </div>
                <div class="psy-couple-insights">
                    <?php foreach ( $visible_sections as $key => $items ) : ?>
                        <div class="psy-couple-insight psy-couple-insight--<?php echo esc_attr( $key ); ?>">
                            <div class="psy-insight-card__head">
                                <span class="psy-insight-card__icon" aria-hidden="true"><?php echo psy_inline_icon( $section_meta[ $key ]['icon'], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <h3><?php echo esc_html( $section_meta[ $key ]['title'] ); ?></h3>
                            </div>
                            <ul class="psy-list psy-list--check">
                                <?php foreach ( $items as $item ) : ?>
                                    <li><?php echo esc_html( $item ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( ! $has_content ) : ?>
            <div class="psy-callout psy-callout--neutral"><strong>محتوای تفسیری تنظیم نشده است.</strong> برای این آزمون هنوز متن یا قاعده‌ای برای گزارش مشترک پیکربندی نشده است؛ بنابراین فقط اطلاعات ساختاری نمایش داده می‌شود.</div>
        <?php endif; ?>

        <?php if ( ! empty( $report['exercises'] ) && is_array( $report['exercises'] ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-couple-exercises-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'leaf', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-couple-exercises-title">تمرین‌های مشترک</h2>
                </div>
                <div class="psy-exercise-grid">
                    <?php foreach ( $report['exercises'] as $exercise ) : ?>
                        <article class="psy-exercise-card">
                            <h3><?php echo esc_html( $exercise['title'] ?? '' ); ?></h3>
                            <?php if ( ! empty( $exercise['description'] ) ) : ?>
                                <p><?php echo esc_html( $exercise['description'] ); ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $report['recommendations'] ) && is_array( $report['recommendations'] ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-couple-recommendations-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'sun', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-couple-recommendations-title">راهکارهای بهبود رابطه</h2>
                </div>
                <ol class="psy-list psy-list--steps">
                    <?php foreach ( $report['recommendations'] as $recommendation ) : ?>
                        <li><?php echo esc_html( $recommendation ); ?></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $report['packages'] ) && is_array( $report['packages'] ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-couple-packages-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'book', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-couple-packages-title">پکیج‌های آموزشی پیشنهادی</h2>
                </div>
                <div class="psy-package-grid">
                    <?php foreach ( $report['packages'] as $package ) : ?>
                        <article class="psy-package-card">
                            <?php if ( ! empty( $package['image'] ) ) : ?>
                                <div class="psy-package-card__media"><img src="<?php echo esc_url( $package['image'] ); ?>" alt="" loading="lazy" decoding="async"></div>
                            <?php endif; ?>
                            <div class="psy-package-card__body">
                                <h3><a href="<?php echo esc_url( $package['url'] ); ?>"><?php echo esc_html( $package['title'] ); ?></a></h3>
                                <?php if ( ! empty( $package['excerpt'] ) ) : ?>
                                    <p><?php echo esc_html( $package['excerpt'] ); ?></p>
                                <?php endif; ?>
                                <div class="psy-package-card__footer">
                                    <span class="psy-package-card__price"><?php echo wp_kses_post( $package['price'] ); ?></span>
                                    <a class="psy-link" href="<?php echo esc_url( $package['url'] ); ?>">مشاهده پکیج <?php echo psy_inline_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <aside class="psy-callout psy-callout--neutral" aria-label="سلب مسئولیت">
            <h2>یادآوری مهم</h2>
            <?php echo wp_kses_post( PSY_Report_Renderer::paragraphs( $report['disclaimer'] ?? '' ) ); ?>
            <?php if ( $is_approved && ! empty( $assessment['approved_by_name'] ) ) : ?>
                <p>تأیید محتوای تخصصی ثبت‌شده در سامانه: <?php echo esc_html( $assessment['approved_by_name'] ); ?></p>
            <?php endif; ?>
        </aside>

        <footer class="psy-report__footer">
            <?php if ( ! empty( $report['footer_note'] ) ) : ?>
                <p><?php echo esc_html( $report['footer_note'] ); ?></p>
            <?php endif; ?>
            <p>تاریخ صدور گزارش مشترک: <?php echo esc_html( psy_jalali_date( $report['generated_at'] ?? '', true ) ); ?></p>
        </footer>
    </div>
</article>
