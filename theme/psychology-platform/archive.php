<?php
/**
 * Category, tag, date and other archives.
 *
 * @package PsychologyPlatform
 */

get_header();
$psy_desc = wp_strip_all_tags( strip_tags( (string) get_the_archive_description() ) );
?>
<header class="psy-page-hero">
    <div class="psy-container">
        <p class="psy-eyebrow">آرشیو مقالات</p>
        <h1><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
        <?php if ( $psy_desc ) : ?>
            <div class="psy-page-hero__lead"><p><?php echo esc_html( $psy_desc ); ?></p></div>
        <?php endif; ?>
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
            <div class="psy-empty"><h2>مطلبی در این بخش پیدا نشد</h2><p>می‌توانید به فهرست مقالات برگردید یا عبارت دیگری را جست‌وجو کنید.</p><a class="psy-btn psy-btn--secondary" href="<?php echo esc_url( psy_theme_url( 'blog' ) ); ?>">همه مقالات</a></div>
        <?php endif; ?>
    </div>
</section>
<?php get_footer(); ?>
