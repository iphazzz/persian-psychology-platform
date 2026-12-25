<?php
/**
 * Report template.
 *
 * Available: $report, $args.
 *
 * @package PsychologyReports
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$assessment   = $report['assessment'] ?? array();
$band         = $report['band'] ?? array();
$score        = $report['score'] ?? array();
$sections     = $report['sections'] ?? array();
$dimensions   = $report['dimensions'] ?? array();
$packages     = $report['packages'] ?? array();
$print_mode   = ! empty( $args['print_mode'] );
$in_admin     = ! empty( $args['in_admin'] );
$show_print   = ! empty( $args['show_print_btn'] );
$is_demo      = ! empty( $assessment['is_demo'] );
$is_approved  = 'approved' === ( $assessment['approval_status'] ?? 'unapproved' ) && ! $is_demo;
$normalized   = max( 0, min( 100, (float) ( $score['normalized'] ?? 0 ) ) );
$has_range    = ( (float) ( $score['max'] ?? 0 ) - (float) ( $score['min'] ?? 0 ) ) > 0;
$user_name    = $report['user']['name'] ?? '';
$band_label   = $band['label'] ?? '';
$band_color   = sanitize_html_class( $band['color'] ?? 'sage' );

$section_titles = array(
    'strengths'       => 'نقاط قوت',
    'growth'          => 'زمینه‌های نیازمند توجه',
    'relationship'    => 'وضعیت ارتباطی و عاطفی',
    'patterns'        => 'الگوهای رفتاری مرتبط',
);
$section_icons = array(
    'strengths'    => 'spark',
    'growth'       => 'leaf',
    'relationship' => 'heart',
    'patterns'     => 'refresh',
);
?>
<article class="psy-report psy-report--<?php echo esc_attr( $band_color ); ?><?php echo $print_mode ? ' psy-report--print' : ''; ?>" dir="rtl" lang="fa-IR" data-result-id="<?php echo esc_attr( (string) ( $report['result_id'] ?? 0 ) ); ?>">
    <header class="psy-report__toolbar<?php echo $print_mode ? ' psy-report__toolbar--print' : ''; ?>">
        <div class="psy-report__toolbar-actions">
            <?php if ( ! empty( $args['back_url'] ) && ! $print_mode ) : ?>
                <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( $args['back_url'] ); ?>">
                    <?php echo psy_inline_icon( 'arrow-right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span>بازگشت به داشبورد</span>
                </a>
            <?php endif; ?>
            <?php if ( $show_print && ! $print_mode && ! empty( $args['pdf_url'] ) ) : ?>
                <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( $args['pdf_url'] ); ?>" target="_blank" rel="noopener">
                    <?php echo psy_inline_icon( 'download', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span>دریافت نسخه PDF</span>
                </a>
            <?php elseif ( $show_print && ( $print_mode || $in_admin ) ) : ?>
                <button type="button" class="psy-btn psy-btn--primary" data-psy-print>
                    <?php echo psy_inline_icon( 'file', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span>ذخیره به‌عنوان PDF یا چاپ</span>
                </button>
            <?php endif; ?>
        </div>
        <?php if ( $print_mode ) : ?>
            <p class="psy-report__print-hint">برای نگهداری نسخه PDF، در پنجره چاپ گزینه «ذخیره به‌عنوان PDF» را انتخاب کنید.</p>
        <?php endif; ?>
    </header>

    <?php if ( $in_admin ) : ?>
        <div class="psy-notice psy-notice--info" role="status">
            نمای مدیریتی گزارش. این مشاهده در گزارش ممیزی ثبت شد؛ متن پاسخ‌های خام در این صفحه نمایش داده نمی‌شود.
        </div>
    <?php endif; ?>

    <div class="psy-report__sheet">
        <header class="psy-report__cover">
            <div class="psy-report__brand">
                <span class="psy-report__brand-mark" aria-hidden="true"><?php echo psy_inline_icon( 'leaf', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span>گزارش تحلیلی خودشناسی</span>
            </div>
            <p class="psy-report__date"><?php echo esc_html( psy_jalali_date( $report['generated_at'] ?? '' ) ); ?></p>
            <h1><?php echo esc_html( $assessment['title'] ?? 'گزارش آزمون' ); ?></h1>
            <div class="psy-report__meta">
                <?php if ( $user_name ) : ?>
                    <span><?php echo psy_inline_icon( 'user', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> صادرشده برای <?php echo esc_html( $user_name ); ?></span>
                <?php endif; ?>
                <?php if ( ! empty( $assessment['estimated_minutes'] ) ) : ?>
                    <span><?php echo psy_inline_icon( 'clock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> زمان تقریبی آزمون: <?php echo esc_html( psy_persian_digits( (int) $assessment['estimated_minutes'] ) ); ?> دقیقه</span>
                <?php endif; ?>
            </div>
            <div class="psy-report__badges">
                <?php if ( $is_demo ) : ?>
                    <span class="psy-badge psy-badge--warning">محتوای نمونه — غیربالینی</span>
                <?php elseif ( $is_approved ) : ?>
                    <span class="psy-badge psy-badge--success">محتوای تأییدشده توسط تیم تخصصی</span>
                <?php else : ?>
                    <span class="psy-badge psy-badge--neutral">محتوای آموزشی تأییدنشده</span>
                <?php endif; ?>
            </div>
        </header>

        <?php if ( $is_demo ) : ?>
            <div class="psy-callout psy-callout--warning">
                <strong>این گزارش نمونه است.</strong>
                سؤالات، امتیازدهی و تفسیرهای این آزمون برای نمایش قابلیت‌های سامانه ارائه شده‌اند و به‌عنوان ابزار تشخیصی یا بالینی معتبر نیستند. پیش از استفاده واقعی، محتوا باید توسط کارشناس واجد صلاحیت روان‌شناسی بررسی و تأیید شود.
            </div>
        <?php endif; ?>

        <section class="psy-report__summary" aria-labelledby="psy-report-summary-title">
            <div class="psy-report__summary-main">
                <p class="psy-report__label">جمع‌بندی نتیجه</p>
                <h2 id="psy-report-summary-title">
                    <?php echo esc_html( $band_label ?: 'نتیجه محاسبه‌شده' ); ?>
                </h2>
                <?php if ( ! empty( $band['summary'] ) ) : ?>
                    <p class="psy-report__lead"><?php echo esc_html( $band['summary'] ); ?></p>
                <?php endif; ?>
            </div>
            <div class="psy-report__score" aria-label="نمودار امتیاز کلی">
                <?php if ( $has_range ) : ?>
                    <div class="psy-score-ring" style="--score: <?php echo esc_attr( (string) $normalized ); ?>;">
                        <div class="psy-score-ring__inner">
                            <strong><?php echo esc_html( psy_persian_digits( (int) round( $normalized ) ) ); ?><span>٪</span></strong>
                            <span>امتیاز نسبی</span>
                        </div>
                    </div>
                    <p class="psy-report__raw-score">
                        امتیاز خام: <?php echo esc_html( psy_format_number( (float) $score['total'], 1 ) ); ?>
                        از <?php echo esc_html( psy_format_number( (float) $score['max'], 1 ) ); ?>
                    </p>
                <?php else : ?>
                    <p class="psy-report__no-range">برای این آزمون دامنه امتیاز قابل محاسبه تعریف نشده است؛ متن تفسیر بر پایه تنظیمات تأییدشده نمایش داده می‌شود.</p>
                <?php endif; ?>
            </div>
        </section>

        <?php if ( ! empty( $report['intro'] ) ) : ?>
            <section class="psy-report__section psy-report__intro" aria-labelledby="psy-report-intro-title">
                <h2 id="psy-report-intro-title">درباره این گزارش</h2>
                <?php echo wp_kses_post( PSY_Report_Renderer::paragraphs( $report['intro'] ) ); ?>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $dimensions ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-report-dimensions-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'chart', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-report-dimensions-title">نمودار ابعاد آزمون</h2>
                </div>
                <p class="psy-report__note">درصدها نسبت به دامنه ممکن هر بُعد محاسبه شده‌اند و برای مقایسه درونی پاسخ‌های شما هستند، نه یک نمره هوش، سلامت یا تشخیص.</p>
                <div class="psy-dim-list">
                    <?php foreach ( $dimensions as $dimension ) : ?>
                        <?php
                        $dim_percent = max( 0, min( 100, (float) ( $dimension['percent'] ?? 0 ) ) );
                        $dim_label   = $dimension['label'] ?: $dimension['key'];
                        ?>
                        <div class="psy-dim">
                            <div class="psy-dim__head">
                                <span class="psy-dim__label"><?php echo esc_html( $dim_label ); ?></span>
                                <span class="psy-dim__value">
                                    <?php if ( ! empty( $dimension['has_range'] ) ) : ?>
                                        <?php echo esc_html( psy_persian_digits( (int) round( $dim_percent ) ) ); ?>٪
                                    <?php else : ?>
                                        بدون دامنه امتیاز
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="psy-dim__track" role="img" aria-label="<?php echo esc_attr( $dim_label . ': ' . ( ! empty( $dimension['has_range'] ) ? psy_persian_digits( (int) round( $dim_percent ) ) . ' درصد' : 'بدون دامنه امتیاز' ) ); ?>">
                                <span class="psy-dim__fill" style="width: <?php echo esc_attr( (string) ( ! empty( $dimension['has_range'] ) ? $dim_percent : 0 ) ); ?>%;"></span>
                            </div>
                            <?php if ( ! empty( $dimension['band_label'] ) || ! empty( $dimension['band_text'] ) ) : ?>
                                <div class="psy-dim__interpretation">
                                    <?php if ( ! empty( $dimension['band_label'] ) ) : ?>
                                        <span class="psy-dim__band"><?php echo esc_html( $dimension['band_label'] ); ?></span>
                                    <?php endif; ?>
                                    <?php if ( ! empty( $dimension['band_text'] ) ) : ?>
                                        <p><?php echo esc_html( $dimension['band_text'] ); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $band['interpretation'] ) || ! empty( $band['summary'] ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-report-interpretation-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'book', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-report-interpretation-title">تفسیر نتیجه آزمون</h2>
                </div>
                <div class="psy-prose">
                    <?php echo wp_kses_post( PSY_Report_Renderer::paragraphs( $band['interpretation'] ?: $band['summary'] ) ); ?>
                </div>
            </section>
        <?php endif; ?>

        <?php
        $text_sections = array();
        foreach ( $section_titles as $key => $title ) {
            if ( ! empty( $sections[ $key ] ) && is_array( $sections[ $key ] ) ) {
                $text_sections[ $key ] = $sections[ $key ];
            }
        }
        ?>
        <?php if ( ! empty( $text_sections ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-report-map-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'grid', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-report-map-title">نقشه خودشناسی شما</h2>
                </div>
                <div class="psy-insight-grid">
                    <?php foreach ( $text_sections as $key => $items ) : ?>
                        <div class="psy-insight-card psy-insight-card--<?php echo esc_attr( $key ); ?>">
                            <div class="psy-insight-card__head">
                                <span class="psy-insight-card__icon" aria-hidden="true"><?php echo psy_inline_icon( $section_icons[ $key ] ?? 'spark', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <h3><?php echo esc_html( $section_titles[ $key ] ); ?></h3>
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

        <?php if ( ! empty( $sections['exercises'] ) && is_array( $sections['exercises'] ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-report-exercises-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'leaf', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-report-exercises-title">تمرین‌های پیشنهادی</h2>
                </div>
                <div class="psy-exercise-grid">
                    <?php foreach ( $sections['exercises'] as $exercise ) : ?>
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

        <?php if ( ! empty( $sections['recommendations'] ) && is_array( $sections['recommendations'] ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-report-recommendations-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'sun', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-report-recommendations-title">راهکارهای پیشنهادی</h2>
                </div>
                <ol class="psy-list psy-list--steps">
                    <?php foreach ( $sections['recommendations'] as $recommendation ) : ?>
                        <li><?php echo esc_html( $recommendation ); ?></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $packages ) && is_array( $packages ) ) : ?>
            <section class="psy-report__section" aria-labelledby="psy-report-packages-title">
                <div class="psy-report__section-head">
                    <span class="psy-report__section-icon" aria-hidden="true"><?php echo psy_inline_icon( 'book', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2 id="psy-report-packages-title">پکیج‌های آموزشی مرتبط</h2>
                </div>
                <div class="psy-package-grid">
                    <?php foreach ( $packages as $package ) : ?>
                        <article class="psy-package-card">
                            <?php if ( ! empty( $package['image'] ) ) : ?>
                                <div class="psy-package-card__media">
                                    <img src="<?php echo esc_url( $package['image'] ); ?>" alt="" loading="lazy" decoding="async">
                                </div>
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

        <?php if ( ! empty( $report['crisis_notice'] ) ) : ?>
            <aside class="psy-callout psy-callout--urgent" aria-label="اطلاعیه مهم">
                <h2>اگر در وضعیت بحرانی هستید</h2>
                <?php echo wp_kses_post( PSY_Report_Renderer::paragraphs( $report['crisis_notice'] ) ); ?>
            </aside>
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
            <p>تاریخ صدور گزارش: <?php echo esc_html( psy_jalali_date( $report['generated_at'] ?? '', true ) ); ?></p>
        </footer>
    </div>
</article>
