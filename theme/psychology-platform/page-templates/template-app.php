<?php
/**
 * Template Name: صفحه کاربردی (اپلیکیشن)
 * Description: صفحه تمام‌عرض برای شورت‌کدهای آزمون، داشبورد و زوجین؛ بدون عنوان تکراری.
 *
 * @package PsychologyPlatform
 */

get_header();
?>
<div class="psy-app-shell">
    <div class="psy-container">
        <?php
        while ( have_posts() ) :
            the_post();
            the_content();
        endwhile;
        ?>
    </div>
</div>
<?php
get_footer();
