<?php
/**
 * Front-end assessment catalogue, intro, step-by-step session and result views.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Frontend {

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_content_types' ) );
        add_shortcode( 'psy_assessment_app', array( __CLASS__, 'shortcode_app' ) );
        add_shortcode( 'psy_results_history', array( __CLASS__, 'shortcode_history' ) );
        add_shortcode( 'psy_assessment_cards', array( __CLASS__, 'shortcode_cards' ) );

        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'template_redirect', array( __CLASS__, 'redirect_completed_session' ), 20 );

        add_action( 'admin_post_psy_start_assessment', array( __CLASS__, 'handle_start' ) );
        add_action( 'admin_post_nopriv_psy_start_assessment', array( __CLASS__, 'handle_start' ) );
        add_action( 'admin_post_psy_save_step', array( __CLASS__, 'handle_save_step' ) );
        add_action( 'admin_post_nopriv_psy_save_step', array( __CLASS__, 'handle_save_step' ) );
    }

    /**
     * Register the FAQ content type used by the FAQ page template.
     */
    public static function register_content_types() {
        register_post_type(
            'psy_faq',
            array(
                'labels'              => array(
                    'name'          => 'سوالات متداول',
                    'singular_name' => 'سؤال متداول',
                    'add_new'       => 'افزودن سؤال',
                    'add_new_item'  => 'افزودن سؤال متداول',
                    'edit_item'     => 'ویرایش سؤال متداول',
                    'new_item'      => 'سؤال متداول جدید',
                    'view_item'     => 'مشاهده سؤال',
                    'search_items'  => 'جست‌وجوی سؤال‌ها',
                    'not_found'     => 'سؤالی پیدا نشد.',
                    'menu_name'     => 'سوالات متداول',
                ),
                'public'              => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 27,
                'menu_icon'           => 'dashicons-editor-help',
                'supports'            => array( 'title', 'editor', 'page-attributes' ),
                'rewrite'             => false,
                'query_var'           => false,
                'exclude_from_search' => true,
                'publicly_queryable'  => false,
                'has_archive'         => false,
                'capability_type'     => 'post',
                'map_meta_cap'        => true,
            )
        );
    }

    /**
     * Register/enqueue front-end assets on app pages.
     */
    public static function enqueue_assets() {
        if ( ! is_singular() ) {
            return;
        }
        $post = get_post();
        if ( ! $post ) {
            return;
        }
        $content = (string) $post->post_content;
        if ( ! has_shortcode( $content, 'psy_assessment_app' ) && ! has_shortcode( $content, 'psy_results_history' ) && ! has_shortcode( $content, 'psy_assessment_cards' ) ) {
            return;
        }

        wp_enqueue_style( 'psy-assessments', PSY_ASSESSMENTS_URL . 'assets/frontend/assessment.css', array(), PSY_ASSESSMENTS_VERSION );
        wp_enqueue_script( 'psy-assessments', PSY_ASSESSMENTS_URL . 'assets/frontend/assessment.js', array(), PSY_ASSESSMENTS_VERSION, true );
        wp_localize_script( 'psy-assessments', 'PSY_Assessments', array(
            'restUrl' => esc_url_raw( rest_url( 'psy/v1/' ) ),
            'nonce'   => wp_create_nonce( 'wp_rest' ),
            'strings' => array(
                'saving'  => 'در حال ذخیره…',
                'saved'   => 'ذخیره شد',
                'error'   => 'ذخیره خودکار انجام نشد؛ پاسخ شما هنگام رفتن به سؤال بعد ذخیره می‌شود.',
                'offline' => 'اتصال اینترنت قطع است؛ پاسخ‌ها هنگام اتصال دوباره ذخیره می‌شوند.',
            ),
        ) );
    }

    /**
     * Redirect a completed session URL to its report before output.
     */
    public static function redirect_completed_session() {
        if ( empty( $_GET['psy_session'] ) || ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }
        $uuid    = sanitize_text_field( wp_unslash( $_GET['psy_session'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $session = PSY_Sessions_Repository::get_owned_by_uuid( $uuid, get_current_user_id() );
        if ( ! $session || 'completed' !== $session->status ) {
            return;
        }
        $result = PSY_Sessions_Repository::get_result_by_session( (int) $session->id );
        if ( $result ) {
            wp_safe_redirect( psy_page_url( 'assessments', array( 'psy_result' => (int) $result->id ) ) );
            exit;
        }
    }

    /**
     * Main app shortcode router.
     *
     * @return string
     */
    public static function shortcode_app() {
        ob_start();
        echo '<div class="psy-app">';
        psy_render_flash();

        if ( isset( $_GET['psy_result'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_result_view( absint( $_GET['psy_result'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        } elseif ( isset( $_GET['psy_session'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_session_view( sanitize_text_field( wp_unslash( $_GET['psy_session'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        } elseif ( isset( $_GET['psy_assessment'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_intro_view( absint( $_GET['psy_assessment'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        } else {
            $category = isset( $_GET['psy_cat'] ) ? sanitize_title( wp_unslash( $_GET['psy_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_catalogue( $category );
        }

        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Result history shortcode.
     *
     * @return string
     */
    public static function shortcode_history() {
        ob_start();
        psy_render_flash();
        echo '<div class="psy-app">';
        self::render_history( get_current_user_id() );
        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Assessment cards shortcode.
     *
     * @param array $atts Attributes.
     * @return string
     */
    public static function shortcode_cards( $atts ) {
        $atts = shortcode_atts( array(
            'category' => '',
            'limit'    => 3,
            'couples'  => '',
            'columns'  => 3,
        ), $atts, 'psy_assessment_cards' );
        return self::get_cards_html( array(
            'category' => sanitize_title( $atts['category'] ),
            'limit'    => max( 1, min( 12, absint( $atts['limit'] ) ) ),
            'couples'  => '' === $atts['couples'] ? null : (bool) filter_var( $atts['couples'], FILTER_VALIDATE_BOOLEAN ),
            'columns'  => max( 1, min( 4, absint( $atts['columns'] ) ) ),
        ) );
    }

    /**
     * Build assessment cards for the theme or shortcode.
     *
     * @param array $args category, limit, couples, columns.
     * @return string
     */
    public static function get_cards_html( $args = array() ) {
        $args = wp_parse_args( $args, array(
            'category' => '',
            'limit'    => 3,
            'couples'  => null,
            'columns'  => 3,
        ) );

        $query_args = array( 'published' => true, 'limit' => max( 24, max( 1, (int) $args['limit'] ) * 4 ) );
        if ( $args['category'] ) {
            $term = get_term_by( 'slug', $args['category'], PSY_Assessments_Repository::CATEGORY_TAXONOMY );
            if ( ! $term ) {
                return '';
            }
            $query_args['category_id'] = (int) $term->term_id;
        }

        $rows    = PSY_Assessments_Repository::query( $query_args );
        $defs    = array();
        foreach ( $rows as $row ) {
            $definition = PSY_Assessments_Repository::get_published_definition( (int) $row->id );
            if ( is_wp_error( $definition ) ) {
                continue;
            }
            if ( null !== $args['couples'] && (bool) $definition['settings']['couples']['enabled'] !== (bool) $args['couples'] ) {
                continue;
            }
            $defs[] = $definition;
            if ( count( $defs ) >= (int) $args['limit'] ) {
                break;
            }
        }

        if ( ! $defs ) {
            return '';
        }

        ob_start();
        echo '<div class="psy-card-grid psy-card-grid--cols-' . esc_attr( (string) $args['columns'] ) . '">';
        foreach ( $defs as $definition ) {
            echo self::get_assessment_card( $definition ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Render a single assessment card.
     *
     * @param array $definition Published definition.
     * @return string
     */
    public static function get_assessment_card( $definition ) {
        $url       = psy_page_url( 'assessments', array( 'psy_assessment' => (int) $definition['id'] ) );
        $is_demo   = ! empty( $definition['is_demo'] );
        $is_apvd   = ! $is_demo && 'approved' === $definition['approval_status'];
        $couples   = ! empty( $definition['settings']['couples']['enabled'] ) && class_exists( 'PSY_Couples_Plugin' );
        $questions = count( $definition['questions'] );

        ob_start();
        ?>
        <article class="psy-assessment-card">
            <div class="psy-assessment-card__top">
                <span class="psy-assessment-card__icon" aria-hidden="true"><?php echo psy_inline_icon( $couples ? 'heart-pulse' : 'spark', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <div class="psy-assessment-card__badges">
                    <?php if ( $is_demo ) : ?>
                        <span class="psy-badge psy-badge--warning">نمونه آموزشی</span>
                    <?php elseif ( $is_apvd ) : ?>
                        <span class="psy-badge psy-badge--success">تأیید محتوای تخصصی</span>
                    <?php endif; ?>
                    <?php if ( $couples ) : ?>
                        <span class="psy-badge psy-badge--sage">ویژه زوجین</span>
                    <?php endif; ?>
                </div>
            </div>
            <h3 class="psy-assessment-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $definition['title'] ); ?></a></h3>
            <p class="psy-assessment-card__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $definition['description'] ), 24, '…' ) ); ?></p>
            <div class="psy-assessment-card__meta">
                <span><?php echo psy_inline_icon( 'clock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> حدود <?php echo esc_html( psy_persian_digits( (int) $definition['estimated_minutes'] ) ); ?> دقیقه</span>
                <span><?php echo psy_inline_icon( 'clipboard', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( psy_persian_digits( $questions ) ); ?> سؤال</span>
            </div>
            <div class="psy-assessment-card__footer">
                <a class="psy-link" href="<?php echo esc_url( $url ); ?>">
                    مشاهده و شروع آزمون
                    <?php echo psy_inline_icon( 'arrow-left', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }

    /**
     * Render public catalogue/category view.
     *
     * @param string $category_slug Active category slug.
     */
    private static function render_catalogue( $category_slug = '' ) {
        $categories = PSY_Assessments_Repository::get_categories();
        $active     = $category_slug ? get_term_by( 'slug', $category_slug, PSY_Assessments_Repository::CATEGORY_TAXONOMY ) : null;
        $base_url   = psy_page_url( 'assessments' );

        $query_args = array( 'published' => true, 'limit' => 48 );
        if ( $active ) {
            $query_args['category_id'] = (int) $active->term_id;
        }
        $rows = PSY_Assessments_Repository::query( $query_args );
        $defs = array();
        foreach ( $rows as $row ) {
            $definition = PSY_Assessments_Repository::get_published_definition( (int) $row->id );
            if ( ! is_wp_error( $definition ) ) {
                $defs[] = $definition;
            }
        }
        ?>
        <header class="psy-app-hero">
            <div class="psy-app-hero__copy">
                <p class="psy-eyebrow">کتابخانه خودشناسی</p>
                <h1><?php echo esc_html( $active ? $active->name : 'آزمون‌های روان‌شناسی' ); ?></h1>
                <p>
                    <?php
                    if ( $active && $active->description ) {
                        echo esc_html( $active->description );
                    } else {
                        echo esc_html( 'با آزمون‌های ساختارمند، الگوهای فکری، هیجانی و ارتباطی خود را بهتر بشناسید. هر آزمون با گام‌های کوتاه، ذخیره خودکار و یک گزارش تحلیلی همراه است.' );
                    }
                    ?>
                </p>
            </div>
            <div class="psy-app-hero__art" aria-hidden="true">
                <span class="psy-orbit psy-orbit--one"></span>
                <span class="psy-orbit psy-orbit--two"></span>
                <span class="psy-orbit__core"><?php echo psy_inline_icon( 'spark', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            </div>
        </header>

        <?php if ( $categories ) : ?>
            <nav class="psy-filter-pills" aria-label="دسته‌بندی آزمون‌ها">
                <a class="psy-filter-pill<?php echo $active ? '' : ' is-active'; ?>" href="<?php echo esc_url( $base_url ); ?>">همه آزمون‌ها</a>
                <?php foreach ( $categories as $term ) : ?>
                    <?php
                    $term_count = PSY_Assessments_Repository::category_count( (int) $term->term_id );
                    if ( ! $term_count ) {
                        continue;
                    }
                    ?>
                    <a class="psy-filter-pill<?php echo ( $active && (int) $active->term_id === (int) $term->term_id ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'psy_cat', $term->slug, $base_url ) ); ?>">
                        <?php echo esc_html( $term->name ); ?>
                        <span class="psy-filter-pill__count"><?php echo esc_html( psy_persian_digits( $term_count ) ); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ( ! $defs ) : ?>
            <div class="psy-empty">
                <span class="psy-empty__icon" aria-hidden="true"><?php echo psy_inline_icon( 'leaf', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <h2>هنوز آزمونی در این بخش منتشر نشده است</h2>
                <p>می‌توانید از میان پکیج‌های آموزشی یا مقاله‌های وبلاگ شروع کنید.</p>
                <div class="psy-empty__actions">
                    <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_page_url( 'store' ) ); ?>">مشاهده پکیج‌های آموزشی</a>
                    <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_page_url( 'blog' ) ); ?>">خواندن مقالات</a>
                </div>
            </div>
        <?php else : ?>
            <div class="psy-card-grid psy-card-grid--cols-3">
                <?php foreach ( $defs as $definition ) : ?>
                    <?php echo self::get_assessment_card( $definition ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php
    }

    /**
     * Render assessment introduction page.
     *
     * @param int $assessment_id Assessment ID.
     */
    private static function render_intro_view( $assessment_id ) {
        $definition = PSY_Assessments_Repository::get_published_definition( $assessment_id );
        if ( is_wp_error( $definition ) ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">این آزمون در دسترس نیست یا انتشار آن متوقف شده است.</div>';
            echo '<p><a class="psy-btn psy-btn--ghost" href="' . esc_url( psy_page_url( 'assessments' ) ) . '">بازگشت به فهرست آزمون‌ها</a></p>';
            return;
        }

        $is_demo      = ! empty( $definition['is_demo'] );
        $is_approved  = ! $is_demo && 'approved' === $definition['approval_status'];
        $questions    = count( $definition['questions'] );
        $couples      = ! empty( $definition['settings']['couples']['enabled'] ) && class_exists( 'PSY_Couples_Plugin' );
        $intro_url    = psy_page_url( 'assessments', array( 'psy_assessment' => (int) $definition['id'] ) );
        $user_id      = get_current_user_id();
        $active       = $user_id ? PSY_Sessions_Repository::latest_in_progress( $user_id, (int) $definition['id'], true ) : null;
        ?>
        <nav class="psy-breadcrumb" aria-label="مسیر صفحه">
            <a href="<?php echo esc_url( psy_page_url( 'assessments' ) ); ?>">آزمون‌ها</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?php echo esc_html( $definition['title'] ); ?></span>
        </nav>

        <div class="psy-intro-layout">
            <div class="psy-intro-main">
                <div class="psy-intro-badges">
                    <?php if ( $is_demo ) : ?>
                        <span class="psy-badge psy-badge--warning">محتوای نمونه — غیربالینی</span>
                    <?php elseif ( $is_approved ) : ?>
                        <span class="psy-badge psy-badge--success">تأیید محتوای تخصصی ثبت شده</span>
                    <?php else : ?>
                        <span class="psy-badge psy-badge--neutral">محتوای آموزشی تأییدنشده</span>
                    <?php endif; ?>
                    <?php if ( $couples ) : ?>
                        <span class="psy-badge psy-badge--sage">قابل انجام به‌صورت مشترک با همسر</span>
                    <?php endif; ?>
                </div>

                <h1><?php echo esc_html( $definition['title'] ); ?></h1>
                <div class="psy-prose psy-intro-description">
                    <?php echo wp_kses_post( wpautop( $definition['description'] ) ); ?>
                </div>

                <?php if ( $is_demo ) : ?>
                    <div class="psy-callout psy-callout--warning">
                        <strong>این آزمون یک نمونه نمایشی است.</strong>
                        سؤالات، امتیازها و تفسیرهای آن برای معرفی ساختار سامانه ارائه شده‌اند و ابزار تشخیصی یا بالینی معتبر محسوب نمی‌شوند. برای استفاده واقعی، محتوا باید توسط کارشناس واجد صلاحیت روان‌شناسی تهیه یا تأیید شود.
                    </div>
                <?php endif; ?>

                <?php if ( $is_approved && ! empty( $definition['settings']['approved_by_name'] ) ) : ?>
                    <p class="psy-approval-note">
                        <?php echo psy_inline_icon( 'shield', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        تأیید محتوای تخصصی ثبت‌شده در سامانه: <strong><?php echo esc_html( $definition['settings']['approved_by_name'] ); ?></strong>
                    </p>
                <?php endif; ?>

                <section class="psy-intro-section">
                    <h2>این آزمون چه چیزی را مرور می‌کند؟</h2>
                    <p>
                        <?php echo esc_html( 'پرسش‌ها به‌صورت گام‌به‌گام نمایش داده می‌شوند و می‌توانید هر زمان پاسخ‌ها را ذخیره کنید و بعداً ادامه دهید. پس از تکمیل، امتیاز هر بُعد و یک گزارش تحلیلی بر پایه تفسیرهای تنظیم‌شده در سامانه برای شما آماده می‌شود.' ); ?>
                    </p>
                </section>

                <section class="psy-intro-section">
                    <h2>پیش از شروع</h2>
                    <ul class="psy-list psy-list--check">
                        <li>در آرامش و بدون عجله پاسخ دهید؛ پاسخ درست یا غلط وجود ندارد.</li>
                        <li>پاسخ‌ها به نام حساب شما ذخیره می‌شوند و برای دیگران نمایش داده نمی‌شوند.</li>
                        <li>نتیجه این آزمون جایگزین مشاوره یا تشخیص تخصصی نیست.</li>
                    </ul>
                </section>
            </div>

            <aside class="psy-intro-sidebar">
                <div class="psy-action-card">
                    <p class="psy-action-card__label">شروع یا ادامه</p>
                    <h2><?php echo esc_html( $definition['title'] ); ?></h2>
                    <dl class="psy-fact-list">
                        <div>
                            <dt><?php echo psy_inline_icon( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> زمان تقریبی</dt>
                            <dd><?php echo esc_html( psy_persian_digits( (int) $definition['estimated_minutes'] ) ); ?> دقیقه</dd>
                        </div>
                        <div>
                            <dt><?php echo psy_inline_icon( 'clipboard', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> تعداد پرسش‌ها</dt>
                            <dd><?php echo esc_html( psy_persian_digits( $questions ) ); ?> سؤال</dd>
                        </div>
                        <div>
                            <dt><?php echo psy_inline_icon( 'shield', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> نوع نتیجه</dt>
                            <dd>گزارش آموزشی خودشناسی</dd>
                        </div>
                    </dl>

                    <?php if ( $user_id && $active ) : ?>
                        <a class="psy-btn psy-btn--primary psy-btn--block" href="<?php echo esc_url( self::session_url( $active->uuid ) ); ?>">
                            ادامه آزمون ذخیره‌شده
                            <?php echo psy_inline_icon( 'arrow-left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                        <p class="psy-action-card__hint">آخرین به‌روزرسانی: <?php echo esc_html( psy_jalali_date( $active->updated_at, true ) ); ?></p>
                    <?php elseif ( $user_id ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="psy_start_assessment">
                            <input type="hidden" name="assessment_id" value="<?php echo esc_attr( (string) $definition['id'] ); ?>">
                            <?php wp_nonce_field( 'psy_start_assessment' ); ?>
                            <button type="submit" class="psy-btn psy-btn--primary psy-btn--block">
                                شروع آزمون
                                <?php echo psy_inline_icon( 'arrow-left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </button>
                        </form>
                        <p class="psy-action-card__hint">پاسخ‌های شما به‌طور خودکار در حساب کاربری ذخیره می‌شود.</p>
                    <?php else : ?>
                        <a class="psy-btn psy-btn--primary psy-btn--block" href="<?php echo esc_url( psy_page_url( 'login', array( 'redirect_to' => $intro_url ) ) ); ?>">
                            ورود و شروع آزمون
                            <?php echo psy_inline_icon( 'arrow-left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                        <p class="psy-action-card__hint">
                            حساب کاربری ندارید؟
                            <a href="<?php echo esc_url( psy_page_url( 'register', array( 'redirect_to' => $intro_url ) ) ); ?>">ثبت‌نام کنید</a>
                            تا پاسخ‌ها و گزارش‌هایتان ذخیره شود.
                        </p>
                    <?php endif; ?>

                    <p class="psy-privacy-note">
                        <?php echo psy_inline_icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        پاسخ‌های فردی شما محرمانه است و بدون رضایت جداگانه در گزارش مشترک استفاده نمی‌شود.
                    </p>
                </div>

                <?php if ( $couples ) : ?>
                    <div class="psy-side-note">
                        <span aria-hidden="true"><?php echo psy_inline_icon( 'heart-pulse', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <div>
                            <strong>آزمون مشترک زوجین</strong>
                            <p>پس از تکمیل آزمون، می‌توانید از بخش «دعوت از همسر» در داشبورد، لینک اختصاصی و زمان‌دار برای همسر خود بسازید.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
        <?php
    }

    /**
     * Render an assessment session or access message.
     *
     * @param string $uuid Session UUID.
     */
    private static function render_session_view( $uuid ) {
        if ( ! is_user_logged_in() ) {
            $session = PSY_Sessions_Repository::get_by_uuid( $uuid );
            $back    = $session
                ? psy_page_url( 'assessments', array( 'psy_assessment' => (int) $session->assessment_id ) )
                : psy_page_url( 'assessments' );
            echo '<div class="psy-empty"><h2>برای ادامه آزمون وارد شوید</h2><p>پاسخ‌های ذخیره‌شده به حساب کاربری شما گره خورده‌اند.</p>';
            echo '<a class="psy-btn psy-btn--primary" href="' . esc_url( psy_page_url( 'login', array( 'redirect_to' => self::session_url( $uuid ) ) ) ) . '">ورود به حساب کاربری</a>';
            echo '<p class="psy-empty__foot"><a href="' . esc_url( $back ) . '">بازگشت به معرفی آزمون</a></p></div>';
            return;
        }

        $session = PSY_Sessions_Repository::get_owned_by_uuid( $uuid, get_current_user_id() );
        if ( ! $session ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">این نشست آزمون برای حساب شما پیدا نشد.</div>';
            return;
        }
        if ( 'completed' === $session->status ) {
            $result = PSY_Sessions_Repository::get_result_by_session( (int) $session->id );
            if ( $result ) {
                echo '<div class="psy-empty"><h2>این آزمون تکمیل شده است</h2><a class="psy-btn psy-btn--primary" href="' . esc_url( psy_page_url( 'assessments', array( 'psy_result' => (int) $result->id ) ) ) . '">مشاهده گزارش</a></div>';
                return;
            }
            echo '<div class="psy-notice psy-notice--error" role="alert">نتیجه این نشست پیدا نشد.</div>';
            return;
        }

        $definition = PSY_Session_Service::definition_for_session( $session );
        if ( is_wp_error( $definition ) ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">نسخه این آزمون در دسترس نیست.</div>';
            return;
        }

        $questions = array_values( (array) $definition['questions'] );
        $total     = count( $questions );
        if ( ! $total ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">این آزمون سؤالی ندارد.</div>';
            return;
        }

        $index    = max( 0, min( $total - 1, (int) $session->current_index ) );
        $question = $questions[ $index ];
        $responses = PSY_Sessions_Repository::get_responses( (int) $session->id );
        $response  = $responses[ (int) $question['id'] ] ?? null;
        $type      = $question['type'] ?? 'single_choice';
        $is_choice = in_array( $type, array( 'single_choice', 'likert' ), true );
        $percent   = (int) round( ( ( $index + 1 ) / $total ) * 100 );
        $selected  = $response ? (int) $response->option_id : 0;
        $text_val  = '';
        if ( ! $is_choice && $response && ! empty( $response->answer_text ) ) {
            $text_val = PSY_Encryption::decrypt( (string) $response->answer_text, 'response-text' );
        }
        ?>
        <div class="psy-session" data-psy-session="<?php echo esc_attr( $session->uuid ); ?>">
            <header class="psy-session__header">
                <div>
                    <p class="psy-eyebrow"><?php echo esc_html( $definition['title'] ); ?></p>
                    <h1>سؤال <?php echo esc_html( psy_persian_digits( $index + 1 ) ); ?> از <?php echo esc_html( psy_persian_digits( $total ) ); ?></h1>
                </div>
                <div class="psy-save-state" data-psy-save-status role="status" aria-live="polite">
                    <?php echo psy_inline_icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    پاسخ‌ها به‌طور خودکار ذخیره می‌شوند
                </div>
            </header>

            <div class="psy-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $percent ); ?>" aria-label="پیشرفت آزمون">
                <span class="psy-progress__bar" style="width: <?php echo esc_attr( (string) $percent ); ?>%;"></span>
            </div>

            <div class="psy-session-layout">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-question-card" data-psy-answer-form data-question-id="<?php echo esc_attr( (string) $question['id'] ); ?>" data-answer-type="<?php echo esc_attr( $is_choice ? 'choice' : 'text' ); ?>">
                    <input type="hidden" name="action" value="psy_save_step">
                    <input type="hidden" name="session" value="<?php echo esc_attr( $session->uuid ); ?>">
                    <input type="hidden" name="index" value="<?php echo esc_attr( (string) $index ); ?>">
                    <?php wp_nonce_field( 'psy_save_step_' . $session->uuid ); ?>

                    <?php if ( $is_choice ) : ?>
                        <fieldset class="psy-question-fieldset">
                            <legend class="psy-question-prompt"><?php echo esc_html( $question['prompt'] ); ?><?php echo ! empty( $question['required'] ) ? '<span class="psy-required" aria-hidden="true">*</span>' : ''; ?></legend>
                            <?php if ( ! empty( $question['help_text'] ) ) : ?>
                                <p class="psy-question-help"><?php echo esc_html( $question['help_text'] ); ?></p>
                            <?php endif; ?>
                            <div class="psy-options<?php echo 'likert' === $type ? ' psy-options--likert' : ''; ?>">
                                <?php foreach ( (array) $question['options'] as $option_index => $option ) : ?>
                                    <?php $option_id = (int) $option->id; ?>
                                    <label class="psy-option" for="psy-opt-<?php echo esc_attr( (string) $option_id ); ?>">
                                        <input type="radio" id="psy-opt-<?php echo esc_attr( (string) $option_id ); ?>" name="option_id" value="<?php echo esc_attr( (string) $option_id ); ?>" <?php checked( $selected, $option_id ); ?> <?php echo ( ! empty( $question['required'] ) && 0 === $option_index ) ? 'required' : ''; ?>>
                                        <span class="psy-option__control" aria-hidden="true"></span>
                                        <span class="psy-option__label"><?php echo esc_html( $option->label ); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php else : ?>
                        <div class="psy-question-fieldset">
                            <label class="psy-question-prompt" for="psy-answer-text"><?php echo esc_html( $question['prompt'] ); ?><?php echo ! empty( $question['required'] ) ? '<span class="psy-required" aria-hidden="true">*</span>' : ''; ?></label>
                            <?php if ( ! empty( $question['help_text'] ) ) : ?>
                                <p class="psy-question-help"><?php echo esc_html( $question['help_text'] ); ?></p>
                            <?php endif; ?>
                            <?php if ( 'long_text' === $type ) : ?>
                                <textarea id="psy-answer-text" name="answer_text" rows="5" maxlength="2000" class="psy-textarea" placeholder="پاسخ خود را بنویسید…" <?php echo ! empty( $question['required'] ) ? 'required' : ''; ?>><?php echo esc_textarea( $text_val ); ?></textarea>
                            <?php else : ?>
                                <input type="text" id="psy-answer-text" name="answer_text" maxlength="200" class="psy-input" value="<?php echo esc_attr( $text_val ); ?>" placeholder="پاسخ خود را بنویسید…" <?php echo ! empty( $question['required'] ) ? 'required' : ''; ?>>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="psy-question-actions">
                        <div class="psy-question-actions__main">
                            <?php if ( $index > 0 ) : ?>
                                <button type="submit" name="direction" value="prev" class="psy-btn psy-btn--ghost" formnovalidate>
                                    <?php echo psy_inline_icon( 'arrow-right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    سؤال قبلی
                                </button>
                            <?php endif; ?>
                            <button type="submit" name="direction" value="next" class="psy-btn psy-btn--primary">
                                <?php echo $index + 1 >= $total ? 'پایان آزمون و مشاهده نتیجه' : 'سؤال بعد'; ?>
                                <?php echo psy_inline_icon( 'arrow-left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </button>
                        </div>
                        <button type="submit" name="direction" value="save_exit" class="psy-btn psy-btn--text" formnovalidate>
                            ذخیره و خروج
                        </button>
                    </div>
                </form>

                <aside class="psy-session-aside">
                    <h2>راهنمای پاسخ‌گویی</h2>
                    <ul class="psy-list psy-list--check">
                        <li>به اولین گزینه‌ای که با تجربه شما نزدیک است اعتماد کنید.</li>
                        <li>می‌توانید به سؤال‌های قبلی برگردید و پاسخ را اصلاح کنید.</li>
                        <li>اگر خارج شوید، پاسخ‌ها در داشبورد باقی می‌مانند.</li>
                    </ul>
                    <a class="psy-link" href="<?php echo esc_url( psy_page_url( 'dashboard', array( 'psy_tab' => 'assessments' ) ) ); ?>">بازگشت به آزمون‌های من</a>
                    <p class="psy-privacy-note"><?php echo psy_inline_icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> پاسخ‌های این نشست فقط برای حساب شما و گزارش‌های مجاز شما استفاده می‌شود.</p>
                </aside>
            </div>
        </div>
        <?php
    }

    /**
     * Render result/report view.
     *
     * @param int $result_id Result ID.
     */
    private static function render_result_view( $result_id ) {
        if ( ! is_user_logged_in() ) {
            echo '<div class="psy-empty"><h2>برای مشاهده گزارش وارد شوید</h2><p>گزارش‌ها به حساب کاربری شما وابسته هستند.</p>';
            echo '<a class="psy-btn psy-btn--primary" href="' . esc_url( psy_page_url( 'login', array( 'redirect_to' => psy_page_url( 'assessments', array( 'psy_result' => $result_id ) ) ) ) ) . '">ورود به حساب کاربری</a></div>';
            return;
        }

        $owned = PSY_Sessions_Repository::get_owned_result( $result_id, get_current_user_id() );
        if ( ! $owned && ! current_user_can( 'view_psy_sensitive_reports' ) ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">این گزارش برای حساب کاربری شما در دسترس نیست.</div>';
            return;
        }

        if ( has_action( 'psy_render_result_report' ) ) {
            /**
             * Render the rich report. The reports plugin verifies access again.
             */
            do_action( 'psy_render_result_report', $result_id, array() );
            return;
        }

        // Minimal fallback if the reports plugin is not active.
        $result = $owned ? $owned : PSY_Sessions_Repository::get_result( $result_id );
        if ( ! $result ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">نتیجه آزمون پیدا نشد.</div>';
            return;
        }
        $has_range = ( (float) $result->max_score - (float) $result->min_score ) > 0;
        echo '<div class="psy-fallback-result">';
        echo '<h1>نتیجه آزمون</h1>';
        echo '<p>تاریخ: ' . esc_html( psy_jalali_date( $result->created_at ) ) . '</p>';
        if ( $has_range ) {
            echo '<p>امتیاز نسبی: ' . esc_html( psy_persian_digits( (int) round( (float) $result->normalized_score ) ) ) . '٪</p>';
        }
        echo '<p>برای مشاهده تفسیر کامل، افزونه گزارش‌های تحلیلی باید فعال باشد.</p>';
        echo '</div>';
    }

    /**
     * Render session history / user assessment lists.
     *
     * @param int $user_id User ID.
     */
    public static function render_history( $user_id = 0 ) {
        $user_id = $user_id ? absint( $user_id ) : get_current_user_id();
        if ( ! $user_id ) {
            echo '<div class="psy-empty"><h2>برای مشاهده سوابق وارد شوید</h2><a class="psy-btn psy-btn--primary" href="' . esc_url( psy_page_url( 'login', array( 'redirect_to' => psy_page_url( 'assessments' ) ) ) ) . '">ورود به حساب کاربری</a></div>';
            return;
        }

        $active  = PSY_Sessions_Repository::active_sessions( $user_id );
        $results = PSY_Sessions_Repository::get_user_results( $user_id, 50 );
        ?>
        <div class="psy-history">
            <section class="psy-history__section" aria-labelledby="psy-active-title">
                <div class="psy-section-heading">
                    <div>
                        <p class="psy-eyebrow">ادامه از همین‌جا</p>
                        <h2 id="psy-active-title">آزمون‌های نیمه‌تمام</h2>
                    </div>
                </div>
                <?php if ( ! $active ) : ?>
                    <div class="psy-empty psy-empty--compact">
                        <p>در حال حاضر آزمون نیمه‌تمامی ندارید.</p>
                        <a class="psy-link" href="<?php echo esc_url( psy_page_url( 'assessments' ) ); ?>">شروع یک آزمون جدید</a>
                    </div>
                <?php else : ?>
                    <div class="psy-row-list">
                        <?php foreach ( $active as $session ) : ?>
                            <article class="psy-row-card">
                                <div class="psy-row-card__main">
                                    <span class="psy-row-card__icon" aria-hidden="true"><?php echo psy_inline_icon( 'pause', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                    <div>
                                        <h3><?php echo esc_html( $session->assessment_title ); ?></h3>
                                        <p>آخرین فعالیت: <?php echo esc_html( psy_jalali_date( $session->updated_at, true ) ); ?></p>
                                    </div>
                                </div>
                                <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( self::session_url( $session->uuid ) ); ?>">ادامه آزمون</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="psy-history__section" aria-labelledby="psy-results-title">
                <div class="psy-section-heading">
                    <div>
                        <p class="psy-eyebrow">آرشیو شما</p>
                        <h2 id="psy-results-title">نتایج و گزارش‌ها</h2>
                    </div>
                </div>
                <?php if ( ! $results ) : ?>
                    <div class="psy-empty psy-empty--compact">
                        <p>هنوز آزمونی را کامل نکرده‌اید.</p>
                        <a class="psy-btn psy-btn--primary psy-btn--sm" href="<?php echo esc_url( psy_page_url( 'assessments' ) ); ?>">مشاهده آزمون‌ها</a>
                    </div>
                <?php else : ?>
                    <div class="psy-row-list">
                        <?php foreach ( $results as $result ) : ?>
                            <?php
                            $data = json_decode( (string) $result->report_data, true );
                            $band = is_array( $data ) && ! empty( $data['band']['label'] ) ? $data['band']['label'] : '';
                            $url  = psy_page_url( 'assessments', array( 'psy_result' => (int) $result->id ) );
                            ?>
                            <article class="psy-row-card">
                                <div class="psy-row-card__main">
                                    <span class="psy-row-card__icon" aria-hidden="true"><?php echo psy_inline_icon( 'chart', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                    <div>
                                        <h3><?php echo esc_html( $result->assessment_title ); ?><?php echo ! empty( $result->is_demo ) ? ' <span class="psy-badge psy-badge--warning">نمونه</span>' : ''; ?></h3>
                                        <p>
                                            <?php echo esc_html( psy_jalali_date( $result->created_at ) ); ?>
                                            <?php if ( $band ) : ?>
                                                <span class="psy-dot" aria-hidden="true">·</span> <?php echo esc_html( $band ); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( $url ); ?>">مشاهده گزارش</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }

    /**
     * Handle start-assessment form.
     */
    public static function handle_start() {
        $assessment_id = isset( $_POST['assessment_id'] ) ? absint( $_POST['assessment_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $intro_url     = psy_page_url( 'assessments', array( 'psy_assessment' => $assessment_id ) );

        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( psy_page_url( 'login', array( 'redirect_to' => $intro_url ) ) );
            exit;
        }
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'psy_start_assessment' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            PSY_Flash::add( 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
            wp_safe_redirect( $intro_url );
            exit;
        }
        if ( ! PSY_Rate_Limiter::allow( 'start_assessment', 20, 10 * MINUTE_IN_SECONDS, (string) get_current_user_id() ) ) {
            PSY_Flash::add( 'تعداد درخواست‌های شما زیاد بوده است. چند دقیقه دیگر دوباره تلاش کنید.', 'warning' );
            wp_safe_redirect( $intro_url );
            exit;
        }

        $session_id = PSY_Session_Service::start( $assessment_id, get_current_user_id(), 'self', 0 );
        if ( is_wp_error( $session_id ) ) {
            PSY_Flash::add( $session_id->get_error_message(), 'error' );
            wp_safe_redirect( $intro_url );
            exit;
        }
        $session = PSY_Sessions_Repository::get( $session_id );
        if ( ! $session ) {
            PSY_Flash::add( 'ایجاد نشست آزمون ممکن نشد.', 'error' );
            wp_safe_redirect( $intro_url );
            exit;
        }

        wp_safe_redirect( self::session_url( $session->uuid ) );
        exit;
    }

    /**
     * Handle one server-rendered step submission (works without JavaScript).
     */
    public static function handle_save_step() {
        $uuid = isset( $_POST['session'] ) ? sanitize_text_field( wp_unslash( $_POST['session'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( psy_page_url( 'login', array( 'redirect_to' => self::session_url( $uuid ) ) ) );
            exit;
        }

        $session = $uuid ? PSY_Sessions_Repository::get_owned_by_uuid( $uuid, get_current_user_id() ) : null;
        if ( ! $session ) {
            PSY_Flash::add( 'نشست آزمون پیدا نشد.', 'error' );
            wp_safe_redirect( psy_page_url( 'dashboard', array( 'psy_tab' => 'assessments' ) ) );
            exit;
        }
        $session_url = self::session_url( $session->uuid );

        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'psy_save_step_' . $session->uuid ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            PSY_Flash::add( 'درخواست شما معتبر نبود. لطفاً دوباره تلاش کنید.', 'error' );
            wp_safe_redirect( $session_url );
            exit;
        }
        if ( ! PSY_Rate_Limiter::allow( 'save_step', 120, 10 * MINUTE_IN_SECONDS, (string) get_current_user_id() ) ) {
            PSY_Flash::add( 'تعداد درخواست‌های شما زیاد بوده است. کمی صبر کنید و دوباره تلاش کنید.', 'warning' );
            wp_safe_redirect( $session_url );
            exit;
        }

        if ( 'completed' === $session->status ) {
            $result = PSY_Sessions_Repository::get_result_by_session( (int) $session->id );
            wp_safe_redirect( $result ? psy_page_url( 'assessments', array( 'psy_result' => (int) $result->id ) ) : psy_page_url( 'dashboard' ) );
            exit;
        }

        $definition = PSY_Session_Service::definition_for_session( $session );
        if ( is_wp_error( $definition ) ) {
            PSY_Flash::add( 'نسخه این آزمون در دسترس نیست.', 'error' );
            wp_safe_redirect( psy_page_url( 'dashboard', array( 'psy_tab' => 'assessments' ) ) );
            exit;
        }

        $index     = isset( $_POST['index'] ) ? absint( $_POST['index'] ) : (int) $session->current_index; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $direction = isset( $_POST['direction'] ) ? sanitize_key( wp_unslash( $_POST['direction'] ) ) : 'next'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ( ! in_array( $direction, array( 'next', 'prev', 'save_exit' ), true ) ) {
            $direction = 'next';
        }
        $input = array(
            'option_id'   => isset( $_POST['option_id'] ) ? absint( $_POST['option_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'answer_text' => isset( $_POST['answer_text'] ) ? wp_unslash( $_POST['answer_text'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        );

        $service_direction = 'save_exit' === $direction ? 'stay' : $direction;
        $result            = PSY_Session_Service::save_and_move( $session, $definition, $index, $input, $service_direction );
        if ( is_wp_error( $result ) ) {
            PSY_Flash::add( $result->get_error_message(), 'error' );
            wp_safe_redirect( $session_url );
            exit;
        }

        if ( 'save_exit' === $direction ) {
            PSY_Flash::add( 'پاسخ‌های شما ذخیره شد. هر زمان خواستید می‌توانید آزمون را ادامه دهید.', 'success' );
            wp_safe_redirect( psy_page_url( 'dashboard', array( 'psy_tab' => 'assessments' ) ) );
            exit;
        }

        if ( isset( $result['status'] ) && 'completed' === $result['status'] ) {
            wp_safe_redirect( psy_page_url( 'assessments', array( 'psy_result' => (int) $result['result_id'] ) ) );
            exit;
        }

        wp_safe_redirect( $session_url );
        exit;
    }

    /**
     * URL of an assessment session page.
     *
     * @param string $uuid UUID.
     * @return string
     */
    public static function session_url( $uuid ) {
        return psy_page_url( 'assessments', array( 'psy_session' => sanitize_text_field( $uuid ) ) );
    }
}
