<?php
/**
 * Homepage.
 *
 * @package PsychologyPlatform
 */

get_header();

$assessments_url   = psy_theme_url( 'assessments' );
$store_url         = psy_store_url();
$couples_url       = psy_theme_url( 'couples' );
$faq_url           = psy_theme_url( 'faq' );
$blog_url          = psy_theme_url( 'blog' );
$hero_primary_url  = trim( (string) psy_mod( 'hero_primary_url', '' ) );
$hero_primary_url  = $hero_primary_url ? $hero_primary_url : $assessments_url;
$hero_secondary    = trim( (string) psy_mod( 'hero_secondary_url', '' ) );
$hero_secondary    = $hero_secondary ? $hero_secondary : $store_url;
$cta_url           = trim( (string) psy_mod( 'cta_url', '' ) );
$cta_url           = $cta_url ? $cta_url : $assessments_url;
?>

<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="psy-container home-hero__inner">
        <div class="home-hero__copy">
            <p class="psy-eyebrow"><?php echo esc_html( (string) psy_mod( 'hero_kicker', 'روان‌شناسی برای زندگی روزمره' ) ); ?></p>
            <h1 id="home-hero-title"><?php echo esc_html( (string) psy_mod( 'hero_title', 'خودت را بهتر بشناس؛ رابطه‌ات را عمیق‌تر کن.' ) ); ?></h1>
            <p class="home-hero__lead"><?php echo esc_html( (string) psy_mod( 'hero_text', 'با آزمون‌های ساختارمند، الگوهای فکری، هیجانی و ارتباطی خود را بشناسید. گزارش‌های گام‌به‌گام به شما کمک می‌کنند نقطه شروع بعدی را روشن ببینید.' ) ); ?></p>
            <div class="home-hero__actions">
                <a class="psy-btn psy-btn--primary psy-btn--lg" href="<?php echo esc_url( $hero_primary_url ); ?>">
                    <?php echo esc_html( (string) psy_mod( 'hero_primary_label', 'شروع آزمون روانشناسی' ) ); ?>
                    <?php echo psy_icon( 'arrow-left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
                <a class="psy-btn psy-btn--ghost psy-btn--lg" href="<?php echo esc_url( $hero_secondary ); ?>">
                    <?php echo esc_html( (string) psy_mod( 'hero_secondary_label', 'مشاهده پکیج‌های آموزشی' ) ); ?>
                </a>
            </div>
            <p class="home-hero__note"><?php echo psy_icon( 'shield', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> آزمون‌ها آموزشی‌اند؛ نتیجه آن‌ها تشخیص پزشکی نیست.</p>
        </div>

        <div class="home-hero__visual" aria-hidden="true">
            <div class="hero-art">
                <div class="hero-art__arch">
                    <span class="hero-art__ring hero-art__ring--one"></span>
                    <span class="hero-art__ring hero-art__ring--two"></span>
                    <span class="hero-art__leaf"><?php echo psy_icon( 'leaf', 46 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                </div>
                <div class="hero-art__card">
                    <span class="hero-art__quote"><?php echo esc_html( (string) psy_mod( 'hero_quote', 'پرسش‌های درست، شروعِ شناخت‌اند.' ) ); ?></span>
                    <ol class="hero-art__steps">
                        <li><span>۱</span> آزمون کوتاه و گام‌به‌گام</li>
                        <li><span>۲</span> گزارش تفسیری قابل فهم</li>
                        <li><span>۳</span> تمرین‌های کوچک روزمره</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="trust-strip" aria-label="اصول سامانه">
    <div class="psy-container trust-strip__inner">
        <div class="trust-item">
            <span class="trust-item__icon" aria-hidden="true"><?php echo psy_icon( 'shield', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <div><strong>پاسخ‌های محرمانه</strong><span>پاسخ‌ها به حساب شما گره خورده‌اند و بدون رضایت در گزارش مشترک استفاده نمی‌شوند.</span></div>
        </div>
        <div class="trust-item">
            <span class="trust-item__icon" aria-hidden="true"><?php echo psy_icon( 'chart', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <div><strong>گزارش قابل فهم</strong><span>نتیجه فقط یک عدد نیست؛ تفسیر، تمرین و پیشنهادهای روشن می‌بینید.</span></div>
        </div>
        <div class="trust-item">
            <span class="trust-item__icon" aria-hidden="true"><?php echo psy_icon( 'book', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <div><strong>آموزش، نه تشخیص</strong><span>محتوای سامانه برای خودشناسی است و جایگزین ارزیابی تخصصی نمی‌شود.</span></div>
        </div>
    </div>
</section>

<section class="home-section home-assessments" aria-labelledby="home-assessments-title">
    <div class="psy-container">
        <div class="home-section__head">
            <div>
                <p class="psy-eyebrow">شروع از اینجا</p>
                <h2 id="home-assessments-title">آزمون‌های پیشنهادی برای شناخت بهتر خود</h2>
                <p>پرسش‌های کوتاه، ذخیره خودکار و یک گزارش تحلیلی که مسیر ادامه را روشن می‌کند.</p>
            </div>
            <a class="psy-link home-section__more" href="<?php echo esc_url( $assessments_url ); ?>">مشاهده همه آزمون‌ها <?php echo psy_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
        </div>
        <?php
        $cards = ( class_exists( 'PSY_Frontend' ) && class_exists( 'PSY_Assessments_Repository' ) )
            ? PSY_Frontend::get_cards_html( array( 'limit' => 3, 'columns' => 3 ) )
            : '';
        if ( $cards ) {
            echo $cards; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        } else {
            ?>
            <div class="psy-empty">
                <span class="psy-empty__icon" aria-hidden="true"><?php echo psy_icon( 'spark', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <h3>آزمون‌های تازه در راه‌اند</h3>
                <p>به‌زودی آزمون‌های ساختارمند در این بخش منتشر می‌شوند. تا آن زمان می‌توانید مقالات و پکیج‌های آموزشی را ببینید.</p>
                <a class="psy-btn psy-btn--secondary" href="<?php echo esc_url( $blog_url ); ?>">خواندن مقالات</a>
            </div>
            <?php
        }
        ?>
    </div>
</section>

<?php
$products = array();
if ( function_exists( 'wc_get_products' ) ) {
    $products = wc_get_products( array(
        'status'     => 'publish',
        'limit'      => 3,
        'visibility' => 'visible',
        'orderby'    => 'date',
        'order'      => 'DESC',
    ) );
}
if ( $products ) :
    ?>
    <section class="home-section home-packages" aria-labelledby="home-packages-title">
        <div class="psy-container">
            <div class="home-section__head">
                <div>
                    <p class="psy-eyebrow">یادگیری عمیق‌تر</p>
                    <h2 id="home-packages-title">پکیج‌های آموزشی برای ادامه مسیر</h2>
                    <p>محتوای ساختارمند برای تمرین مهارت‌هایی که در آزمون‌ها به آن‌ها پرداخته‌اید.</p>
                </div>
                <a class="psy-link home-section__more" href="<?php echo esc_url( $store_url ); ?>">مشاهده فروشگاه <?php echo psy_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
            </div>
            <div class="psy-package-teaser-grid">
                <?php foreach ( $products as $product ) : ?>
                    <?php psy_render_package_teaser( $product ); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="home-couples" aria-labelledby="home-couples-title">
    <div class="psy-container home-couples__inner">
        <div class="home-couples__copy">
            <p class="psy-eyebrow">ویژه زوجین</p>
            <h2 id="home-couples-title">رابطه‌تان را با زبان مشترک بهتر بشناسید</h2>
            <p>یک نفر آزمون رابطه‌ای را کامل می‌کند و با یک لینک امن و زمان‌دار همسرش را دعوت می‌کند. وقتی هر دو نفر آزمون را کامل کردند و رضایت دادند، تصویری روشن از شباهت‌ها و تفاوت‌های‌تان شکل می‌گیرد.</p>
            <ul class="psy-list psy-list--check home-couples__list">
                <li>لینک دعوت یک‌بارمصرف، رمزگذاری‌شده و قابل لغو</li>
                <li>رضایت صریح هر دو نفر پیش از ساخت گزارش</li>
                <li>بدون نمره سازگاری، قضاوت یا پیش‌بینی آینده رابطه</li>
                <li>امکان لغو اشتراک‌گذاری و حذف گزارش مشترک توسط هر دو طرف</li>
            </ul>
            <div class="home-hero__actions">
                <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( $couples_url ); ?>">
                    دعوت از همسر
                    <?php echo psy_icon( 'heart-pulse', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
                <a class="psy-link" href="<?php echo esc_url( $assessments_url ); ?>">مشاهده آزمون‌های زوجین</a>
            </div>
        </div>
        <div class="home-couples__visual" aria-hidden="true">
            <div class="couple-venn">
                <span class="couple-venn__circle couple-venn__circle--a"></span>
                <span class="couple-venn__circle couple-venn__circle--b"></span>
                <span class="couple-venn__core"><?php echo psy_icon( 'heart', 34 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span class="couple-venn__label couple-venn__label--a">شما</span>
                <span class="couple-venn__label couple-venn__label--b">همسر شما</span>
            </div>
        </div>
    </div>
</section>

<section class="home-section home-how" aria-labelledby="home-how-title">
    <div class="psy-container">
        <div class="home-section__head home-section__head--center">
            <div>
                <p class="psy-eyebrow">مسیر روشن</p>
                <h2 id="home-how-title">چگونه پیش می‌رویم؟</h2>
                <p>سه گام ساده از اولین پرسش تا تمرین در زندگی روزمره.</p>
            </div>
        </div>
        <ol class="how-steps">
            <li class="how-step">
                <span class="how-step__number" aria-hidden="true">۱</span>
                <span class="how-step__icon" aria-hidden="true"><?php echo psy_icon( 'clipboard', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <h3>آزمون را انتخاب و پاسخ دهید</h3>
                <p>پرسش‌ها یکی‌یکی نمایش داده می‌شوند. پاسخ‌ها خودکار ذخیره می‌شوند و هر زمان بخواهید می‌توانید ادامه دهید.</p>
            </li>
            <li class="how-step">
                <span class="how-step__number" aria-hidden="true">۲</span>
                <span class="how-step__icon" aria-hidden="true"><?php echo psy_icon( 'chart', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <h3>گزارش تحلیلی را ببینید</h3>
                <p>امتیاز ابعاد، تفسیر آموزشی، نقاط قوت، زمینه‌های نیازمند توجه و تمرین‌های پیشنهادی را در یک گزارش منظم می‌بینید.</p>
            </li>
            <li class="how-step">
                <span class="how-step__number" aria-hidden="true">۳</span>
                <span class="how-step__icon" aria-hidden="true"><?php echo psy_icon( 'leaf', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <h3>تمرین‌ها را وارد زندگی کنید</h3>
                <p>یک تمرین کوچک را انتخاب کنید و در روزهای معمولی تمرین کنید. پکیج‌های آموزشی برای ادامه مسیر در دسترس‌اند.</p>
            </li>
        </ol>
    </div>
</section>

<?php
$posts = get_posts( array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
    'orderby'        => 'date',
    'order'          => 'DESC',
) );
if ( $posts ) :
    ?>
    <section class="home-section home-articles" aria-labelledby="home-articles-title">
        <div class="psy-container">
            <div class="home-section__head">
                <div>
                    <p class="psy-eyebrow">از وبلاگ</p>
                    <h2 id="home-articles-title">یادداشت‌هایی برای زندگی روزمره</h2>
                    <p>متن‌های کوتاه و کاربردی درباره خودشناسی، هیجان‌ها و گفت‌وگوهای مهم.</p>
                </div>
                <a class="psy-link home-section__more" href="<?php echo esc_url( $blog_url ); ?>">مشاهده همه مقالات <?php echo psy_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
            </div>
            <div class="psy-post-grid">
                <?php foreach ( $posts as $post ) : ?>
                    <?php get_template_part( 'template-parts/post-card', null, array( 'post_id' => $post->ID ) ); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
$faqs = get_posts( array(
    'post_type'      => 'psy_faq',
    'post_status'    => 'publish',
    'posts_per_page' => 4,
    'orderby'        => 'menu_order',
    'order'          => 'ASC',
) );
if ( $faqs ) :
    $faq_schema = array();
    ?>
    <section class="home-section home-faq" aria-labelledby="home-faq-title">
        <div class="psy-container home-faq__inner">
            <div class="home-faq__intro">
                <p class="psy-eyebrow">پرسش‌های پرتکرار</p>
                <h2 id="home-faq-title">شاید پاسخ پرسش شما اینجا باشد</h2>
                <p>درباره ماهیت آزمون‌ها، حریم خصوصی پاسخ‌ها و مسیر گزارش مشترک زوجین.</p>
                <a class="psy-link" href="<?php echo esc_url( $faq_url ); ?>">مشاهده همه پرسش‌ها <?php echo psy_icon( 'arrow-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
            </div>
            <div class="home-faq__list">
                <?php foreach ( $faqs as $faq ) : ?>
                    <?php
                    $question = get_the_title( $faq->ID );
                    $answer   = wp_strip_all_tags( (string) $faq->post_content );
                    $faq_schema[] = array(
                        '@type'          => 'Question',
                        'name'           => $question,
                        'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
                    );
                    ?>
                    <details class="psy-faq-item">
                        <summary><?php echo esc_html( $question ); ?><span class="psy-faq-icon" aria-hidden="true"><?php echo psy_icon( 'plus', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></summary>
                        <div class="psy-faq-answer"><?php echo wp_kses_post( wpautop( $faq->post_content ) ); ?></div>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq_schema ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
<?php endif; ?>

<section class="home-cta" aria-labelledby="home-cta-title">
    <div class="psy-container">
        <div class="home-cta__card">
            <div class="home-cta__copy">
                <h2 id="home-cta-title"><?php echo esc_html( (string) psy_mod( 'cta_title', 'آماده‌اید از یک قدم کوچک شروع کنید؟' ) ); ?></h2>
                <p><?php echo esc_html( (string) psy_mod( 'cta_text', 'یک آزمون کوتاه می‌تواند آغاز گفت‌وگویی تازه با خودتان باشد. امروز اولین قدم را بردارید.' ) ); ?></p>
            </div>
            <a class="psy-btn psy-btn--light psy-btn--lg" href="<?php echo esc_url( $cta_url ); ?>">
                <?php echo esc_html( (string) psy_mod( 'cta_label', 'شروع آزمون روانشناسی' ) ); ?>
                <?php echo psy_icon( 'arrow-left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        </div>
    </div>
</section>

<?php get_footer(); ?>
