<?php
/**
 * Search results.
 *
 * @package PsychologyPlatform
 */

get_header();
?>
<header class="psy-page-hero">
    <div class="psy-container">
        <p class="psy-eyebrow">جست‌وجو در سایت</p>
        <h1>نتایج جست‌وجو برای «<?php echo esc_html( get_search_query() ); ?>»</h1>
        <?php get_search_form(); ?>
    </div>
</header>

<section class="psy-blog-section">
    <div class="psy-container">
        <?php if ( have_posts() ) : ?>
            <div class="psy-post-grid">
                <?php while ( have_posts() ) : the_post(); ?>
                    <?php get_template_part( 'template-parts/post-card', null, array( 'post_id' => get_the_ID() ) ); ?>
                <?php endwhile; ?>
            </div>
            <?php
            the_posts_pagination( array(
                'mid_size'  => 1,
                'prev_text' => 'قبلی',
                'next_text' => 'بعدی',
                'class'     => 'psy-pagination',
            ) );
            ?>
        <?php else : ?>
            <div class="psy-empty"><h2>نتیجه‌ای پیدا نشد</h2><p>عبارت دیگری را امتحان کنید یا از بخش‌های اصلی سایت دیدن کنید.</p><div class="psy-empty__actions"><a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">آزمون‌ها</a><a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_theme_url( 'blog' ) ); ?>">مقالات</a></div></div>
        <?php endif; ?>
    </div>
</section>
<?php get_footer(); ?>
