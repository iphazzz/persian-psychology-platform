<?php
/**
 * Blog index (posts page).
 *
 * @package PsychologyPlatform
 */

get_header();
$psy_blog_id = (int) get_option( 'page_for_posts' );
$psy_title   = $psy_blog_id ? get_the_title( $psy_blog_id ) : 'وبلاگ';
$psy_intro   = $psy_blog_id ? get_post_field( 'post_content', $psy_blog_id ) : '';
$psy_cats    = get_categories( array( 'hide_empty' => true ) );
?>
<header class="psy-page-hero">
    <div class="psy-container">
        <p class="psy-eyebrow">یادداشت‌ها و آموزش‌ها</p>
        <h1><?php echo esc_html( $psy_title ); ?></h1>
        <div class="psy-page-hero__lead">
            <?php if ( $psy_intro ) : ?>
                <?php echo wp_kses_post( wpautop( $psy_intro ) ); ?>
            <?php else : ?>
                <p>مقالات کوتاه و کاربردی درباره خودشناسی، مدیریت هیجان‌ها و مهارت‌های ارتباطی؛ نوشته‌شده برای زندگی روزمره.</p>
            <?php endif; ?>
        </div>
    </div>
</header>

<section class="psy-blog-section">
    <div class="psy-container">
        <?php if ( $psy_cats ) : ?>
            <nav class="psy-filter-pills" aria-label="دسته‌بندی مقالات">
                <a class="psy-filter-pill is-active" href="<?php echo esc_url( get_permalink( $psy_blog_id ) ?: home_url( '/' ) ); ?>">همه مقالات</a>
                <?php foreach ( $psy_cats as $psy_cat ) : ?>
                    <a class="psy-filter-pill" href="<?php echo esc_url( get_category_link( $psy_cat->term_id ) ); ?>"><?php echo esc_html( $psy_cat->name ); ?><span class="psy-filter-pill__count"><?php echo esc_html( psy_persian_digits( (int) $psy_cat->count ) ); ?></span></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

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
            <div class="psy-empty"><h2>هنوز مقاله‌ای منتشر نشده است</h2><p>به‌زودی یادداشت‌های تازه‌ای درباره خودشناسی و روابط اینجا منتشر می‌شود.</p></div>
        <?php endif; ?>
    </div>
</section>
<?php get_footer(); ?>
