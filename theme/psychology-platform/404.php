<?php
/**
 * 404 page.
 *
 * @package PsychologyPlatform
 */

get_header();
?>
<section class="psy-404">
    <div class="psy-container psy-404__inner">
        <span class="psy-404__code" aria-hidden="true">۴۰۴</span>
        <p class="psy-eyebrow">صفحه پیدا نشد</p>
        <h1>به نظر می‌رسد این مسیر کمی گم شده است</h1>
        <p>نشانی صفحه تغییر کرده یا صفحه حذف شده است. می‌توانید از بخش‌های زیر ادامه دهید یا عبارت موردنظر را جست‌وجو کنید.</p>
        <div class="psy-404__actions">
            <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">بازگشت به صفحه اصلی</a>
            <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">مشاهده آزمون‌ها</a>
        </div>
        <div class="psy-404__search"><?php get_search_form(); ?></div>
    </div>
</section>
<?php get_footer(); ?>
