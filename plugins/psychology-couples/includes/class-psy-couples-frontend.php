<?php
/**
 * Partner-facing couples invitation, status and shared report screens.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Couples_Frontend {

    /**
     * Register hooks.
     */
    public static function init() {
        add_shortcode( 'psy_couples_app', array( __CLASS__, 'shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
    }

    /**
     * Enqueue couples assets on couples and dashboard pages.
     */
    public static function assets() {
        if ( ! is_singular() ) {
            return;
        }
        $post = get_post();
        if ( ! $post ) {
            return;
        }
        $content = (string) $post->post_content;
        if ( ! has_shortcode( $content, 'psy_couples_app' ) && ! has_shortcode( $content, 'psy_dashboard' ) ) {
            return;
        }
        $style_deps = array();
        if ( wp_style_is( 'psy-assessments', 'registered' ) || wp_style_is( 'psy-assessments', 'enqueued' ) ) {
            $style_deps[] = 'psy-assessments';
        } elseif ( defined( 'PSY_ASSESSMENTS_URL' ) ) {
            wp_enqueue_style( 'psy-assessments-base', PSY_ASSESSMENTS_URL . 'assets/frontend/assessment.css', array(), defined( 'PSY_ASSESSMENTS_VERSION' ) ? PSY_ASSESSMENTS_VERSION : null );
            $style_deps[] = 'psy-assessments-base';
        }
        wp_enqueue_style( 'psy-couples', PSY_COUPLES_URL . 'assets/frontend/couples.css', $style_deps, PSY_COUPLES_VERSION );
        wp_enqueue_script( 'psy-couples', PSY_COUPLES_URL . 'assets/frontend/couples.js', array(), PSY_COUPLES_VERSION, true );
        wp_localize_script( 'psy-couples', 'PSY_Couples', array(
            'copied'      => 'کپی شد',
            'copy'        => 'کپی لینک دعوت',
            'copyFailed'  => 'کپی خودکار ممکن نشد. لینک را دستی انتخاب و کپی کنید.',
            'shareTitle'  => 'دعوت به آزمون مشترک',
            'shareCopied' => 'اشتراک‌گذاری مستقیم در این مرورگر ممکن نیست؛ لینک کپی شد تا آن را برای همسرتان بفرستید.',
        ) );
    }

    /**
     * Keep private invitation and report screens out of search indexes.
     *
     * @param array $robots Robots directives.
     * @return array
     */
    public static function robots( $robots ) {
        if ( isset( $_GET['psy_invite'] ) || isset( $_GET['psy_couple'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $robots['noindex']  = true;
            $robots['nofollow'] = true;
            $robots['noarchive'] = true;
        }
        return $robots;
    }

    /**
     * Shortcode router.
     *
     * @return string
     */
    public static function shortcode() {
        ob_start();
        echo '<div class="psy-app psy-couples">';
        psy_render_flash();

        if ( isset( $_GET['psy_invite'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_invite( sanitize_text_field( wp_unslash( $_GET['psy_invite'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        } elseif ( isset( $_GET['psy_couple'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $view = isset( $_GET['psy_view'] ) ? sanitize_key( wp_unslash( $_GET['psy_view'] ) ) : 'status'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_couple( sanitize_text_field( wp_unslash( $_GET['psy_couple'] ) ), $view ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        } else {
            self::render_home();
        }

        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Couples landing/list page.
     */
    private static function render_home() {
        if ( ! is_user_logged_in() ) {
            $couples_url = psy_page_url( 'couples' );
            ?>
            <header class="psy-app-hero">
                <div class="psy-app-hero__copy">
                    <p class="psy-eyebrow">ویژه زوجین</p>
                    <h1>شناخت تفاوت‌ها، آغاز یک گفت‌وگوی تازه</h1>
                    <p>اگر آزمون رابطه‌ای را کامل کرده‌اید، می‌توانید لینک اختصاصی و زمان‌دار برای همسرتان بسازید. پس از تکمیل آزمون توسط هر دو نفر و با رضایت صریح شما، یک گزارش مشترک برای شناخت شباهت‌ها و تفاوت‌ها آماده می‌شود.</p>
                    <div class="psy-hero-actions">
                        <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_page_url( 'login', array( 'redirect_to' => $couples_url ) ) ); ?>">ورود به حساب کاربری</a>
                        <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_page_url( 'register', array( 'redirect_to' => $couples_url ) ) ); ?>">ثبت‌نام</a>
                    </div>
                </div>
                <div class="psy-app-hero__art" aria-hidden="true">
                    <span class="psy-orbit psy-orbit--one"></span>
                    <span class="psy-orbit psy-orbit--two"></span>
                    <span class="psy-orbit__core"><?php echo psy_inline_icon( 'heart-pulse', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                </div>
            </header>

            <section class="psy-couples-steps" aria-labelledby="psy-couples-steps-title">
                <h2 id="psy-couples-steps-title">مسیر آزمون مشترک</h2>
                <ol class="psy-couple-step-grid">
                    <li><strong>تکمیل آزمون فردی</strong><span>آزمون رابطه‌ای سازگار با گزارش مشترک را کامل می‌کنید و گزارش فردی خود را می‌بینید.</span></li>
                    <li><strong>ساخت دعوت‌نامه امن</strong><span>لینک یک‌بارمصرف و زمان‌دار می‌سازید و آن را برای همسرتان می‌فرستید.</span></li>
                    <li><strong>پذیرش و آزمون همسر</strong><span>همسر شما پس از ورود، رضایت‌نامه را می‌خواند و همان نسخه آزمون را کامل می‌کند.</span></li>
                    <li><strong>گزارش مشترک</strong><span>با رضایت هر دو نفر، گزارش مقایسه‌ای ابعاد برای گفت‌وگوی سازنده آماده می‌شود.</span></li>
                </ol>
            </section>

            <div class="psy-callout psy-callout--info psy-couples-privacy">
                <strong>حریم خصوصی دو طرف محفوظ است.</strong>
                گزارش مشترک فقط شباهت و تفاوت امتیازهای ابعاد را نشان می‌دهد. پاسخ‌های خام و گزارش فردی هیچ‌یک از شما برای طرف مقابل نمایش داده نمی‌شود و هر زمان می‌توانید اشتراک‌گذاری گزارش مشترک را لغو کنید.
            </div>
            <?php
            return;
        }

        $user_id         = get_current_user_id();
        $results         = PSY_Sessions_Repository::get_user_results( $user_id, 50 );
        $invitations     = PSY_Couples_Repository::get_invitations_for_creator( $user_id );
        $partner_couples = PSY_Couples_Repository::get_couples_for_partner( $user_id );

        // One active invitation/couple per assessment and creator keeps consent and status unambiguous.
        $busy_assessments = array();
        foreach ( $invitations as $invitation_row ) {
            $invitation_row = PSY_Couples_Repository::maybe_expire( $invitation_row );
            if ( in_array( $invitation_row->status, array( 'pending', 'accepted', 'completed' ), true ) ) {
                $busy_assessments[ (int) $invitation_row->assessment_id ] = true;
            }
        }
        foreach ( $partner_couples as $couple_row ) {
            if ( in_array( $couple_row->status, array( 'in_progress', 'awaiting_partner' ), true ) ) {
                $busy_assessments[ (int) $couple_row->assessment_id ] = true;
            }
        }

        $eligible = array();
        foreach ( $results as $result ) {
            $definition = PSY_Assessments_Repository::get_version_definition( (int) $result->version_id );
            if ( is_wp_error( $definition ) || empty( $definition['settings']['couples']['enabled'] ) ) {
                continue;
            }
            if ( ! empty( $busy_assessments[ (int) $result->assessment_id ] ) ) {
                continue;
            }
            $result_session = PSY_Sessions_Repository::get( (int) $result->session_id );
            if ( ! $result_session || 'self' !== $result_session->context || ! empty( $result_session->couple_id ) ) {
                continue;
            }
            if ( PSY_Couples_Repository::get_active_for_result( (int) $result->id ) ) {
                continue;
            }
            $eligible[] = array( 'result' => $result, 'definition' => $definition );
        }
        ?>
        <header class="psy-couples-header">
            <div>
                <p class="psy-eyebrow">ویژه زوجین</p>
                <h1>دعوت از همسر</h1>
                <p>از نتایج آزمون‌های رابطه‌ای خود یک دعوت‌نامه امن بسازید، وضعیت آزمون مشترک را پیگیری کنید و در صورت تکمیل هر دو آزمون، گزارش مشترک را ببینید.</p>
            </div>
            <a class="psy-btn psy-btn--ghost psy-btn--sm" href="<?php echo esc_url( psy_page_url( 'assessments' ) ); ?>">مشاهده آزمون‌ها</a>
        </header>

        <section class="psy-couples-section" aria-labelledby="psy-eligible-title">
            <div class="psy-section-heading">
                <div>
                    <h2 id="psy-eligible-title">ساخت دعوت‌نامه تازه</h2>
                    <p class="psy-section-subtitle">فقط نتیجه آزمون‌هایی که قابلیت گزارش مشترک دارند و هنوز در دعوت فعالی استفاده نشده‌اند، اینجا نمایش داده می‌شوند.</p>
                </div>
            </div>
            <?php if ( ! $eligible ) : ?>
                <div class="psy-empty psy-empty--compact">
                    <p>در حال حاضر نتیجه واجد شرایطی برای ساخت دعوت‌نامه ندارید. ابتدا یکی از آزمون‌های ویژه زوجین را کامل کنید.</p>
                    <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_page_url( 'assessments' ) ); ?>">مشاهده آزمون‌های ویژه زوجین</a>
                </div>
            <?php else : ?>
                <div class="psy-couples-grid">
                    <?php foreach ( $eligible as $item ) : ?>
                        <?php $result = $item['result']; $definition = $item['definition']; ?>
                        <article class="psy-couple-card">
                            <div class="psy-couple-card__body">
                                <h3><?php echo esc_html( $result->assessment_title ); ?><?php echo ! empty( $result->is_demo ) ? ' <span class="psy-badge psy-badge--warning">نمونه</span>' : ''; ?></h3>
                                <p>تاریخ نتیجه: <?php echo esc_html( psy_jalali_date( $result->created_at ) ); ?></p>
                                <p class="psy-couple-card__note"><?php echo esc_html( 'با ساخت دعوت‌نامه، رضایت شما برای استفاده از امتیازهای این نتیجه در گزارش مشترک ثبت می‌شود. پاسخ‌های خام شما به اشتراک گذاشته نمی‌شود.' ); ?></p>
                            </div>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <input type="hidden" name="action" value="psy_couples_create">
                                <input type="hidden" name="result_id" value="<?php echo esc_attr( (string) $result->id ); ?>">
                                <?php wp_nonce_field( 'psy_couples_create_' . (int) $result->id ); ?>
                                <label class="psy-consent-check">
                                    <input type="checkbox" name="creator_consent" value="1" required>
                                    <span>رضایت می‌دهم امتیازهای این نتیجه برای تولید گزارش مشترک با همسرم استفاده شود. می‌دانم پاسخ‌های خام و گزارش فردی‌ام به اشتراک گذاشته نمی‌شود و می‌توانم بعداً اشتراک‌گذاری را لغو کنم.</span>
                                </label>
                                <button type="submit" class="psy-btn psy-btn--primary psy-btn--sm">ساخت دعوت‌نامه برای همسر</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="psy-couples-section" aria-labelledby="psy-invitations-title">
            <div class="psy-section-heading">
                <div>
                    <h2 id="psy-invitations-title">دعوت‌نامه‌های من</h2>
                    <p class="psy-section-subtitle">وضعیت دعوت‌هایی که شما ساخته‌اید.</p>
                </div>
            </div>
            <?php if ( ! $invitations ) : ?>
                <div class="psy-empty psy-empty--compact"><p>هنوز دعوت‌نامه‌ای نساخته‌اید.</p></div>
            <?php else : ?>
                <div class="psy-couples-list">
                    <?php foreach ( $invitations as $invite ) : ?>
                        <?php
                        $invite = PSY_Couples_Repository::maybe_expire( $invite );
                        $status = $invite->status;
                        $status_url = self::status_url( $invite );
                        $partner = (int) $invite->accepted_by ? get_userdata( (int) $invite->accepted_by ) : null;
                        $copy_url = 'pending' === $status ? PSY_Couples_Repository::invitation_url( $invite ) : '';
                        ?>
                        <article class="psy-couple-row">
                            <div class="psy-couple-row__main">
                                <span class="psy-status-dot psy-status-dot--<?php echo esc_attr( PSY_Couples_Repository::status_class( $status ) ); ?>" aria-hidden="true"></span>
                                <div>
                                    <h3><?php echo esc_html( $invite->assessment_title ); ?></h3>
                                    <p>
                                        <span class="psy-badge psy-badge--neutral"><?php echo esc_html( PSY_Couples_Repository::invitation_status_label( $status ) ); ?></span>
                                        <span class="psy-meta-sep">ساخته‌شده در <?php echo esc_html( psy_jalali_date( $invite->created_at ) ); ?></span>
                                    </p>
                                    <?php if ( 'pending' === $status ) : ?>
                                        <p class="psy-meta-line">مهلت پذیرش: <?php echo esc_html( psy_jalali_date( $invite->expires_at, true ) ); ?></p>
                                    <?php elseif ( $partner ) : ?>
                                        <p class="psy-meta-line">پذیرفته‌شده توسط: <?php echo esc_html( $partner->display_name ); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="psy-couple-row__actions">
                                <?php if ( $copy_url ) : ?>
                                    <?php self::render_copy_box( $copy_url ); ?>
                                <?php endif; ?>
                                <div class="psy-inline-actions">
                                    <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( $status_url ); ?>">
                                        <?php echo 'completed' === $status ? 'مشاهده گزارش و وضعیت' : 'مشاهده وضعیت'; ?>
                                    </a>
                                    <?php if ( 'pending' === $status ) : ?>
                                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-inline-form">
                                            <input type="hidden" name="action" value="psy_couples_revoke">
                                            <input type="hidden" name="uuid" value="<?php echo esc_attr( $invite->uuid ); ?>">
                                            <?php wp_nonce_field( 'psy_couples_revoke_' . $invite->uuid ); ?>
                                            <button type="submit" class="psy-btn psy-btn--text psy-btn--sm" data-confirm="با لغو دعوت‌نامه، لینک ارسال‌شده دیگر قابل استفاده نخواهد بود. ادامه می‌دهید؟">لغو دعوت‌نامه</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ( $partner_couples ) : ?>
            <section class="psy-couples-section" aria-labelledby="psy-partner-title">
                <div class="psy-section-heading">
                    <div>
                        <h2 id="psy-partner-title">دعوت‌هایی که پذیرفته‌اید</h2>
                        <p class="psy-section-subtitle">آزمون‌ها و گزارش‌های مشترکی که با دعوت همسرتان در آن‌ها شرکت کرده‌اید.</p>
                    </div>
                </div>
                <div class="psy-couples-list">
                    <?php foreach ( $partner_couples as $couple ) : ?>
                        <?php
                        $invite_row = PSY_Couples_Repository::get( (int) $couple->invitation_id );
                        $creator    = get_userdata( (int) $couple->user_a );
                        $status_url = $invite_row ? self::status_url( $invite_row ) : psy_page_url( 'couples' );
                        ?>
                        <article class="psy-couple-row">
                            <div class="psy-couple-row__main">
                                <span class="psy-status-dot psy-status-dot--<?php echo esc_attr( PSY_Couples_Repository::status_class( $couple->status ) ); ?>" aria-hidden="true"></span>
                                <div>
                                    <h3><?php echo esc_html( $couple->assessment_title ); ?></h3>
                                    <p>
                                        <span class="psy-badge psy-badge--neutral"><?php echo esc_html( PSY_Couples_Repository::status_label( $couple->status ) ); ?></span>
                                        <?php if ( $creator ) : ?>
                                            <span class="psy-meta-sep">دعوت از طرف <?php echo esc_html( $creator->display_name ); ?></span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <div class="psy-couple-row__actions">
                                <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( $status_url ); ?>">
                                    <?php echo 'completed' === $couple->status ? 'مشاهده گزارش مشترک' : 'مشاهده وضعیت و ادامه'; ?>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <aside class="psy-callout psy-callout--neutral psy-couples-privacy">
            <strong>یادآوری حریم خصوصی</strong>
            <p>پاسخ‌های فردی و گزارش شخصی شما نزد خودتان می‌ماند. گزارش مشترک فقط پس از رضایت هر دو طرف ساخته می‌شود و هر یک از شما می‌تواند با لغو اشتراک‌گذاری، آن را برای هر دو نفر حذف کند.</p>
        </aside>
        <?php
    }

    /**
     * Render an invitation acceptance page.
     *
     * @param string $token Invitation token.
     */
    private static function render_invite( $token ) {
        $token  = strtolower( trim( (string) $token ) );
        $invite_url = preg_match( '/^[a-f0-9]{48}$/', $token ) ? psy_page_url( 'couples', array( 'psy_invite' => $token ) ) : psy_page_url( 'couples' );

        if ( ! is_user_logged_in() ) {
            ?>
            <div class="psy-couples-auth-card">
                <span class="psy-auth-icon" aria-hidden="true"><?php echo psy_inline_icon( 'heart-pulse', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <h1>دعوت به یک آزمون مشترک</h1>
                <p>برای مشاهده جزئیات دعوت و ادامه، ابتدا وارد حساب کاربری خود شوید. اگر حساب ندارید، ثبت‌نام کنید؛ پس از ورود به همین صفحه دعوت بازمی‌گردید.</p>
                <div class="psy-hero-actions">
                    <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_page_url( 'login', array( 'redirect_to' => $invite_url ) ) ); ?>">ورود برای مشاهده دعوت</a>
                    <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_page_url( 'register', array( 'redirect_to' => $invite_url ) ) ); ?>">ثبت‌نام</a>
                </div>
            </div>
            <?php
            return;
        }

        $user_id = get_current_user_id();
        $invite  = PSY_Couples_Repository::get_by_token( $token );
        if ( ! $invite ) {
            echo '<div class="psy-empty"><h2>دعوت‌نامه در دسترس نیست</h2><p>این لینک معتبر نیست، منقضی شده یا لغو شده است. از سازنده دعوت‌نامه بخواهید لینک تازه‌ای بسازد.</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( psy_page_url( 'couples' ) ) . '">بازگشت به بخش دعوت از همسر</a></div>';
            return;
        }
        $status_url = self::status_url( $invite );

        if ( (int) $invite->creator_id === $user_id ) {
            ?>
            <div class="psy-single-card">
                <span class="psy-badge psy-badge--sage">این دعوت‌نامه را شما ساخته‌اید</span>
                <h1><?php echo esc_html( $invite->assessment_title ?: 'دعوت از همسر' ); ?></h1>
                <p>لینک دعوت را برای همسرتان بفرستید. وضعیت پذیرش و تکمیل آزمون را می‌توانید از صفحه وضعیت پیگیری کنید.</p>
                <?php $copy = 'pending' === $invite->status ? PSY_Couples_Repository::invitation_url( $invite ) : ''; ?>
                <?php if ( $copy ) : ?>
                    <?php self::render_copy_box( $copy ); ?>
                <?php endif; ?>
                <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( $status_url ); ?>">مشاهده وضعیت دعوت‌نامه</a>
            </div>
            <?php
            return;
        }

        if ( (int) $invite->accepted_by === $user_id && in_array( $invite->status, array( 'accepted', 'completed', 'revoked' ), true ) ) {
            $couple = PSY_Couples_Repository::get_couple_by_invitation( (int) $invite->id );
            if ( 'revoked' === $invite->status || ! $couple || 'revoked' === $couple->status ) {
                echo '<div class="psy-empty"><h2>این آزمون مشترک لغو شده است</h2><p>اشتراک‌گذاری این آزمون مشترک لغو شده و گزارش آن در دسترس نیست. گزارش فردی شما همچنان در داشبورد باقی است.</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( psy_page_url( 'couples' ) ) . '">بازگشت به دعوت از همسر</a></div>';
                return;
            }
            if ( 'completed' === $couple->status ) {
                ?>
                <div class="psy-single-card">
                    <span class="psy-badge psy-badge--success">آزمون مشترک تکمیل شده است</span>
                    <h1>گزارش مشترک آماده است</h1>
                    <p>شما این دعوت را پذیرفته و آزمون را کامل کرده‌اید. گزارش مشترک برای هر دو نفر آماده مشاهده است.</p>
                    <div class="psy-hero-actions">
                        <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( self::report_url( $invite ) ); ?>">مشاهده گزارش مشترک</a>
                        <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( $status_url ); ?>">وضعیت آزمون مشترک</a>
                    </div>
                </div>
                <?php
                return;
            }
            $session = self::partner_session( $couple, $invite, $user_id, true );
            ?>
            <div class="psy-single-card">
                <span class="psy-badge psy-badge--sage">شما این دعوت را پذیرفته‌اید</span>
                <h1><?php echo esc_html( $invite->assessment_title ?: 'آزمون مشترک' ); ?></h1>
                <?php if ( is_wp_error( $session ) ) : ?>
                    <div class="psy-notice psy-notice--error" role="alert"><?php echo esc_html( $session->get_error_message() ); ?></div>
                <?php elseif ( 'in_progress' === $session->status ) : ?>
                    <p>آزمون شما هنوز کامل نشده است. پاسخ‌های ذخیره‌شده شما محفوظ است و می‌توانید از همان‌جا ادامه دهید.</p>
                    <div class="psy-hero-actions">
                        <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( PSY_Frontend::session_url( $session->uuid ) ); ?>">ادامه آزمون</a>
                        <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( $status_url ); ?>">مشاهده وضعیت</a>
                    </div>
                <?php else : ?>
                    <p>آزمون شما تکمیل شده است. گزارش مشترک پس از بررسی رضایت دو طرف و تکمیل آزمون توسط هر دو نفر آماده می‌شود.</p>
                    <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( $status_url ); ?>">مشاهده وضعیت آزمون مشترک</a>
                <?php endif; ?>
            </div>
            <?php
            return;
        }

        if ( 'pending' !== $invite->status ) {
            echo '<div class="psy-empty"><h2>این دعوت‌نامه دیگر قابل پذیرش نیست</h2><p>وضعیت فعلی دعوت: ' . esc_html( PSY_Couples_Repository::invitation_status_label( $invite->status ) ) . '</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( psy_page_url( 'couples' ) ) . '">بازگشت به دعوت از همسر</a></div>';
            return;
        }

        $creator     = get_userdata( (int) $invite->creator_id );
        $definition  = PSY_Assessments_Repository::get_version_definition( (int) $invite->version_id );
        $title       = ! is_wp_error( $definition ) ? $definition['title'] : 'آزمون مشترک';
        $settings    = PSY_Couples_Repository::settings();
        $is_demo     = ! is_wp_error( $definition ) && ! empty( $definition['is_demo'] );
        ?>
        <div class="psy-invite-layout">
            <div class="psy-invite-main">
                <p class="psy-eyebrow">دعوت به آزمون مشترک</p>
                <h1><?php echo esc_html( $creator ? $creator->display_name . ' شما را به یک آزمون مشترک دعوت کرده است.' : 'شما به یک آزمون مشترک دعوت شده‌اید.' ); ?></h1>
                <p class="psy-invite-lead">آزمون «<?php echo esc_html( $title ); ?>» برای شناخت بهتر شباهت‌ها و تفاوت‌های دو نفر طراحی شده است. برای ساخت گزارش مشترک، هر دو نفر باید همان نسخه آزمون را کامل کنند و رضایت صریح خود را ثبت نمایند.</p>

                <?php if ( $is_demo ) : ?>
                    <div class="psy-callout psy-callout--warning"><strong>محتوای نمونه</strong>این آزمون نمونه آموزشی است و به‌عنوان ابزار بالینی یا تشخیصی معتبر نیست.</div>
                <?php endif; ?>

                <div class="psy-consent-box">
                    <h2>رضایت‌نامه اشتراک‌گذاری گزارش مشترک</h2>
                    <div class="psy-consent-text">
                        <?php echo wp_kses_post( wpautop( esc_html( $settings['consent_text'] ) ) ); ?>
                    </div>
                    <ul class="psy-list psy-list--check">
                        <li>پاسخ‌های خام شما در گزارش مشترک نمایش داده نمی‌شود.</li>
                        <li>گزارش فردی شما فقط برای خودتان باقی می‌ماند.</li>
                        <li>گزارش مشترک هیچ «نمره سازگاری» یا پیش‌بینی درباره آینده رابطه ارائه نمی‌دهد.</li>
                        <li>هر زمان بخواهید می‌توانید اشتراک‌گذاری گزارش مشترک را لغو کنید؛ با این کار گزارش مشترک برای هر دو نفر حذف می‌شود.</li>
                    </ul>
                </div>
            </div>

            <aside class="psy-invite-aside">
                <div class="psy-action-card">
                    <p class="psy-action-card__label">دعوت‌نامه زمان‌دار</p>
                    <h2><?php echo esc_html( $title ); ?></h2>
                    <dl class="psy-fact-list">
                        <div><dt>دعوت‌کننده</dt><dd><?php echo esc_html( $creator ? $creator->display_name : 'نامشخص' ); ?></dd></div>
                        <div><dt>مهلت پذیرش</dt><dd><?php echo esc_html( psy_jalali_date( $invite->expires_at, true ) ); ?></dd></div>
                        <div><dt>وضعیت</dt><dd>در انتظار پذیرش شما</dd></div>
                    </dl>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-accept-form">
                        <input type="hidden" name="action" value="psy_couples_accept">
                        <input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
                        <?php wp_nonce_field( 'psy_couples_accept_' . $token ); ?>
                        <label class="psy-consent-check">
                            <input type="checkbox" name="consent" value="1" required>
                            <span>رضایت‌نامه بالا را خواندم و با استفاده از امتیازهای آزمون من و همسرم برای تولید گزارش مشترک موافقم.</span>
                        </label>
                        <button type="submit" class="psy-btn psy-btn--primary psy-btn--block">پذیرش دعوت و شروع آزمون</button>
                    </form>
                    <p class="psy-action-card__hint">پس از پذیرش، به آزمون منتقل می‌شوید. پاسخ‌ها به‌صورت خودکار ذخیره می‌شوند و می‌توانید بعداً ادامه دهید.</p>
                </div>
            </aside>
        </div>
        <?php
    }

    /**
     * Render couple status or shared report page.
     *
     * @param string $uuid Invitation UUID.
     * @param string $view status|report.
     */
    private static function render_couple( $uuid, $view ) {
        $target = 'report' === $view
            ? psy_page_url( 'couples', array( 'psy_couple' => $uuid, 'psy_view' => 'report' ) )
            : psy_page_url( 'couples', array( 'psy_couple' => $uuid ) );

        if ( ! is_user_logged_in() ) {
            echo '<div class="psy-empty"><h2>برای مشاهده این بخش وارد شوید</h2><p>وضعیت آزمون مشترک و گزارش آن فقط برای دو نفر شرکت‌کننده در دسترس است.</p><a class="psy-btn psy-btn--primary" href="' . esc_url( psy_page_url( 'login', array( 'redirect_to' => $target ) ) ) . '">ورود به حساب کاربری</a></div>';
            return;
        }
        $user_id = get_current_user_id();
        $invite  = $uuid ? PSY_Couples_Repository::get_by_uuid( $uuid ) : null;
        $allowed = $invite && ( (int) $invite->creator_id === $user_id || ( (int) $invite->accepted_by === $user_id && (int) $invite->accepted_by > 0 ) );
        if ( ! $allowed ) {
            echo '<div class="psy-empty"><h2>این صفحه در دسترس نیست</h2><p>وضعیت و گزارش آزمون مشترک فقط برای دو نفر شرکت‌کننده نمایش داده می‌شود.</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( psy_page_url( 'couples' ) ) . '">بازگشت به دعوت از همسر</a></div>';
            return;
        }

        $couple = PSY_Couples_Repository::get_couple_by_invitation( (int) $invite->id );
        if ( 'report' === $view ) {
            self::render_report_view( $invite, $couple, $user_id );
            return;
        }
        self::render_status_view( $invite, $couple, $user_id );
    }

    /**
     * Render the shared report with consent and membership checks.
     *
     * @param object      $invite  Invitation.
     * @param object|null $couple  Couple.
     * @param int         $user_id Current user.
     */
    private static function render_report_view( $invite, $couple, $user_id ) {
        $status_url = self::status_url( $invite );
        if ( ! $couple ) {
            echo '<div class="psy-empty"><h2>گزارش مشترک هنوز آماده نیست</h2><p>همسر شما هنوز این دعوت را نپذیرفته است.</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( $status_url ) . '">مشاهده وضعیت دعوت</a></div>';
            return;
        }
        if ( 'revoked' === $couple->status || 'revoked' === $invite->status ) {
            echo '<div class="psy-empty"><h2>این گزارش مشترک لغو شده است</h2><p>اشتراک‌گذاری گزارش مشترک لغو شده و داده‌های آن حذف شده است. گزارش‌های فردی هر نفر نزد خود او باقی است.</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( $status_url ) . '">مشاهده وضعیت</a></div>';
            return;
        }
        if ( 'completed' !== $couple->status ) {
            echo '<div class="psy-empty"><h2>گزارش مشترک هنوز آماده نیست</h2><p>پس از تکمیل آزمون توسط همسر شما و وجود رضایت هر دو طرف، گزارش مشترک ساخته می‌شود.</p><a class="psy-btn psy-btn--primary" href="' . esc_url( $status_url ) . '">مشاهده وضعیت آزمون مشترک</a></div>';
            return;
        }
        if ( ! PSY_Consents::is_granted( (int) $couple->user_a, PSY_Couples_Repository::PURPOSE_SHARE, (int) $invite->id )
            || ! PSY_Consents::is_granted( (int) $couple->user_b, PSY_Couples_Repository::PURPOSE_SHARE, (int) $invite->id ) ) {
            echo '<div class="psy-notice psy-notice--warning" role="alert">رضایت هر دو طرف برای اشتراک‌گذاری گزارش مشترک فعال نیست؛ بنابراین گزارش نمایش داده نمی‌شود.</div>';
            echo '<a class="psy-btn psy-btn--secondary" href="' . esc_url( $status_url ) . '">بازگشت به وضعیت</a>';
            return;
        }

        $report = PSY_Couples_Report_Engine::get_for_couple( (int) $couple->id );
        if ( is_wp_error( $report ) ) {
            echo '<div class="psy-empty"><h2>گزارش مشترک پیدا نشد</h2><p>ممکن است گزارش حذف شده باشد. اگر همچنان باید در دسترس باشد، با پشتیبانی تماس بگیرید.</p><a class="psy-btn psy-btn--secondary" href="' . esc_url( $status_url ) . '">بازگشت به وضعیت</a></div>';
            return;
        }

        PSY_Audit_Log::log( 'couples_report_viewed', 'couple', (int) $couple->id, array( 'invitation_id' => (int) $invite->id ) );
        self::render_couple_report_template( $report, $user_id, false, $status_url );
    }

    /**
     * Render status timeline and actions.
     *
     * @param object      $invite  Invitation.
     * @param object|null $couple  Couple.
     * @param int         $user_id Current user.
     */
    private static function render_status_view( $invite, $couple, $user_id ) {
        $is_creator = (int) $invite->creator_id === $user_id;
        $is_partner = (int) $invite->accepted_by === $user_id && (int) $invite->accepted_by > 0;
        $creator    = get_userdata( (int) $invite->creator_id );
        $partner    = (int) $invite->accepted_by ? get_userdata( (int) $invite->accepted_by ) : null;
        $definition = PSY_Assessments_Repository::get_version_definition( (int) $invite->version_id );
        $assessment_title = ! is_wp_error( $definition ) ? $definition['title'] : 'آزمون مشترک';
        $copy_url   = ( 'pending' === $invite->status && $is_creator ) ? PSY_Couples_Repository::invitation_url( $invite ) : '';
        $accepted   = (int) $invite->accepted_by > 0 && in_array( $invite->status, array( 'accepted', 'completed' ), true );
        $completed  = 'completed' === $invite->status && $couple && 'completed' === $couple->status && PSY_Couples_Repository::get_report_by_couple( (int) $couple->id );
        $revoked    = 'revoked' === $invite->status || ( $couple && 'revoked' === $couple->status );
        $expired    = 'expired' === $invite->status;
        $partner_session = ( $is_partner && $couple && 'in_progress' === $couple->status ) ? self::partner_session( $couple, $invite, $user_id, true ) : null;
        $consent_ok = $couple
            ? ( PSY_Consents::is_granted( (int) $couple->user_a, PSY_Couples_Repository::PURPOSE_SHARE, (int) $invite->id ) && PSY_Consents::is_granted( (int) $couple->user_b, PSY_Couples_Repository::PURPOSE_SHARE, (int) $invite->id ) )
            : true;
        ?>
        <nav class="psy-breadcrumb" aria-label="مسیر صفحه">
            <a href="<?php echo esc_url( psy_page_url( 'couples' ) ); ?>">دعوت از همسر</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">وضعیت آزمون مشترک</span>
        </nav>

        <header class="psy-couples-header">
            <div>
                <p class="psy-eyebrow">آزمون مشترک</p>
                <h1>وضعیت آزمون مشترک</h1>
                <p><?php echo esc_html( 'آزمون «' . $assessment_title . '» — ' . ( $is_creator ? 'شما سازنده دعوت هستید' : 'شما دعوت را پذیرفته‌اید' ) ); ?></p>
            </div>
            <a class="psy-btn psy-btn--ghost psy-btn--sm" href="<?php echo esc_url( psy_page_url( 'couples' ) ); ?>">بازگشت به فهرست</a>
        </header>

        <?php if ( $revoked ) : ?>
            <div class="psy-callout psy-callout--warning"><strong>این آزمون مشترک لغو شده است.</strong> گزارش مشترک حذف شده و لینک دعوت دیگر قابل استفاده نیست. گزارش‌های فردی هر نفر نزد خود او باقی است.</div>
        <?php elseif ( $expired ) : ?>
            <div class="psy-callout psy-callout--warning"><strong>مهلت پذیرش دعوت‌نامه به پایان رسیده است.</strong> برای شروع دوباره، از بخش «دعوت از همسر» دعوت‌نامه تازه‌ای بسازید.</div>
        <?php endif; ?>

        <div class="psy-invite-layout">
            <div class="psy-invite-main">
                <section class="psy-timeline-card" aria-labelledby="psy-timeline-title">
                    <h2 id="psy-timeline-title">مسیر پیشرفت</h2>
                    <ol class="psy-timeline">
                        <li class="is-done">
                            <span class="psy-timeline__marker" aria-hidden="true"></span>
                            <div>
                                <strong>دعوت‌نامه ساخته شد</strong>
                                <p><?php echo esc_html( psy_jalali_date( $invite->created_at, true ) ); ?><?php echo ! $revoked && ! $expired ? ' — مهلت پذیرش تا ' . esc_html( psy_jalali_date( $invite->expires_at, true ) ) : ''; ?></p>
                            </div>
                        </li>
                        <li class="<?php echo $accepted ? 'is-done' : ( $revoked || $expired ? 'is-muted' : 'is-active' ); ?>">
                            <span class="psy-timeline__marker" aria-hidden="true"></span>
                            <div>
                                <strong>پذیرش دعوت توسط همسر</strong>
                                <?php if ( $accepted && $partner ) : ?>
                                    <p><?php echo esc_html( $partner->display_name ); ?> در <?php echo esc_html( psy_jalali_date( $invite->accepted_at, true ) ); ?> دعوت را پذیرفت و رضایت خود را ثبت کرد.</p>
                                <?php elseif ( $revoked ) : ?>
                                    <p>این مرحله لغو شده است.</p>
                                <?php elseif ( $expired ) : ?>
                                    <p>مهلت پذیرش به پایان رسید.</p>
                                <?php else : ?>
                                    <p>هنوز پذیرفته نشده است. <?php echo $is_creator ? 'لینک دعوت را برای همسرتان بفرستید.' : 'در انتظار پذیرش هستید.'; ?></p>
                                <?php endif; ?>
                            </div>
                        </li>
                        <li class="<?php echo $completed ? 'is-done' : ( $accepted && ! $revoked ? 'is-active' : 'is-muted' ); ?>">
                            <span class="psy-timeline__marker" aria-hidden="true"></span>
                            <div>
                                <strong>تکمیل آزمون توسط هر دو نفر</strong>
                                <?php if ( $completed ) : ?>
                                    <p>آزمون شما و همسرتان تکمیل شده است.</p>
                                <?php elseif ( $accepted && ! $revoked ) : ?>
                                    <p>آزمون سازنده دعوت پیش‌تر تکمیل شده است. <?php echo ( $couple && ! empty( $couple->result_b ) ) ? 'آزمون همسر نیز تکمیل شده است.' : 'هنوز آزمون همسر کامل نشده است.'; ?></p>
                                <?php else : ?>
                                    <p>پس از پذیرش دعوت، آزمون همسر آغاز می‌شود.</p>
                                <?php endif; ?>
                            </div>
                        </li>
                        <li class="<?php echo $completed ? 'is-done' : ( $accepted && ! $revoked ? 'is-active' : 'is-muted' ); ?>">
                            <span class="psy-timeline__marker" aria-hidden="true"></span>
                            <div>
                                <strong>گزارش تحلیلی مشترک</strong>
                                <?php if ( $completed ) : ?>
                                    <p>گزارش مشترک با رضایت هر دو طرف آماده است.</p>
                                <?php elseif ( $revoked ) : ?>
                                    <p>گزارش مشترک به دلیل لغو اشتراک‌گذاری در دسترس نیست.</p>
                                <?php elseif ( $accepted && $couple && ! $consent_ok ) : ?>
                                    <p>رضایت هر دو طرف برای ساخت گزارش فعال نیست؛ گزارش ساخته نمی‌شود.</p>
                                <?php elseif ( $accepted ) : ?>
                                    <p>پس از تکمیل آزمون همسر و بررسی رضایت دوطرفه، گزارش مشترک آماده می‌شود.</p>
                                <?php else : ?>
                                    <p>پس از پذیرش و تکمیل آزمون، این مرحله فعال می‌شود.</p>
                                <?php endif; ?>
                            </div>
                        </li>
                    </ol>
                </section>

                <?php if ( $completed ) : ?>
                    <section class="psy-completed-card">
                        <span class="psy-completed-card__icon" aria-hidden="true"><?php echo psy_inline_icon( 'heart-pulse', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <div>
                            <h2>گزارش مشترک شما آماده است</h2>
                            <p>شباهت‌ها و تفاوت‌های امتیازهای شما و همسرتان را در کنار هم ببینید. این گزارش برای گفت‌وگوی سازنده است، نه قضاوت درباره رابطه.</p>
                        </div>
                        <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( self::report_url( $invite ) ); ?>">مشاهده گزارش مشترک</a>
                    </section>
                <?php endif; ?>

                <?php if ( $is_partner && $couple && 'in_progress' === $couple->status ) : ?>
                    <section class="psy-couple-action-card">
                        <h2>آزمون شما</h2>
                        <?php if ( is_wp_error( $partner_session ) ) : ?>
                            <div class="psy-notice psy-notice--error" role="alert"><?php echo esc_html( $partner_session->get_error_message() ); ?></div>
                        <?php elseif ( $partner_session && 'in_progress' === $partner_session->status ) : ?>
                            <p>برای ساخت گزارش مشترک، لطفاً آزمون را کامل کنید. پاسخ‌های ذخیره‌شده شما محفوظ است.</p>
                            <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( PSY_Frontend::session_url( $partner_session->uuid ) ); ?>">ادامه آزمون</a>
                        <?php else : ?>
                            <p>آزمون شما تکمیل شده است. <?php echo ! $consent_ok ? 'رضایت هر دو طرف برای ساخت گزارش فعال نیست.' : 'در انتظار تکمیل مراحل گزارش مشترک باشید.'; ?></p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if ( $couple && ! $revoked && in_array( $couple->status, array( 'in_progress', 'completed' ), true ) ) : ?>
                    <section class="psy-withdraw-card">
                        <h2>لغو اشتراک‌گذاری گزارش مشترک</h2>
                        <p>هر یک از دو طرف می‌تواند با لغو اشتراک‌گذاری، گزارش مشترک را برای هر دو نفر حذف کند. این کار قابل بازگشت نیست؛ اما گزارش فردی و پاسخ‌های شخصی شما حذف نمی‌شود.</p>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="psy_couples_withdraw">
                            <input type="hidden" name="couple_id" value="<?php echo esc_attr( (string) $couple->id ); ?>">
                            <?php wp_nonce_field( 'psy_couples_withdraw_' . (int) $couple->id ); ?>
                            <button type="submit" class="psy-btn psy-btn--danger-outline psy-btn--sm" data-confirm="با لغو اشتراک‌گذاری، گزارش مشترک برای هر دو نفر حذف می‌شود و دیگر قابل بازیابی نیست. ادامه می‌دهید؟">لغو اشتراک‌گذاری گزارش مشترک</button>
                        </form>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="psy-invite-aside">
                <div class="psy-action-card">
                    <p class="psy-action-card__label">جزئیات دعوت</p>
                    <h2><?php echo esc_html( $creator ? 'دعوت از طرف ' . $creator->display_name : 'آزمون مشترک' ); ?></h2>
                    <dl class="psy-fact-list">
                        <div><dt>عنوان آزمون</dt><dd><?php echo esc_html( $assessment_title ); ?></dd></div>
                        <div><dt>وضعیت</dt><dd><?php echo esc_html( PSY_Couples_Repository::invitation_status_label( $invite->status ) ); ?></dd></div>
                        <div><dt>سازنده دعوت</dt><dd><?php echo esc_html( $creator ? $creator->display_name : 'نامشخص' ); ?></dd></div>
                        <div><dt>همسر</dt><dd><?php echo esc_html( $partner ? $partner->display_name : 'هنوز پذیرفته نشده' ); ?></dd></div>
                        <div><dt>مهلت پذیرش</dt><dd><?php echo esc_html( psy_jalali_date( $invite->expires_at, true ) ); ?></dd></div>
                    </dl>

                    <?php if ( $copy_url ) : ?>
                        <?php self::render_copy_box( $copy_url ); ?>
                        <p class="psy-action-card__hint">این لینک فقط تا مهلت تعیین‌شده و تا نخستین پذیرش معتبر است. آن را در جای عمومی منتشر نکنید.</p>
                    <?php endif; ?>

                    <?php if ( $is_creator && 'pending' === $invite->status ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-side-form">
                            <input type="hidden" name="action" value="psy_couples_revoke">
                            <input type="hidden" name="uuid" value="<?php echo esc_attr( $invite->uuid ); ?>">
                            <?php wp_nonce_field( 'psy_couples_revoke_' . $invite->uuid ); ?>
                            <button type="submit" class="psy-btn psy-btn--ghost-light psy-btn--sm psy-btn--block" data-confirm="با لغو دعوت‌نامه، لینک ارسال‌شده دیگر قابل استفاده نخواهد بود. ادامه می‌دهید؟">لغو دعوت‌نامه</button>
                        </form>
                    <?php endif; ?>

                    <p class="psy-privacy-note"><?php echo psy_inline_icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> پاسخ‌های خام و گزارش فردی هر نفر فقط برای خود او قابل مشاهده است.</p>
                </div>
            </aside>
        </div>
        <?php
    }

    /**
     * Render the couples report template.
     *
     * @param array  $report     Report data.
     * @param int    $viewer_id  Viewer user ID (0 for admin preview).
     * @param bool   $in_admin   Admin context.
     * @param string $back_url   Back/status URL.
     */
    public static function render_couple_report_template( $report, $viewer_id = 0, $in_admin = false, $back_url = '' ) {
        $viewer_id = absint( $viewer_id );
        $in_admin  = (bool) $in_admin;
        $back_url  = (string) $back_url;
        $template  = locate_template( 'psychology/couple-report.php' );
        $template  = $template ? $template : PSY_COUPLES_DIR . 'templates/couple-report.php';
        if ( file_exists( $template ) ) {
            include $template;
        }
    }

    /**
     * Copy-link control.
     *
     * @param string $url Invitation URL.
     */
    private static function render_copy_box( $url ) {
        ?>
        <div class="psy-copy-box">
            <label class="screen-reader-text" for="psy-invite-link-<?php echo esc_attr( substr( md5( $url ), 0, 8 ) ); ?>">لینک دعوت‌نامه</label>
            <input id="psy-invite-link-<?php echo esc_attr( substr( md5( $url ), 0, 8 ) ); ?>" type="text" readonly dir="ltr" value="<?php echo esc_attr( $url ); ?>" class="psy-copy-box__input">
            <button type="button" class="psy-btn psy-btn--secondary psy-btn--sm" data-psy-copy="<?php echo esc_attr( $url ); ?>">کپی لینک دعوت</button>
            <button type="button" class="psy-btn psy-btn--ghost psy-btn--sm" data-psy-share="<?php echo esc_attr( $url ); ?>">اشتراک‌گذاری</button>
            <span class="psy-copy-status" role="status" aria-live="polite"></span>
        </div>
        <?php
    }

    /**
     * Get or create the partner's session bound to a couple.
     *
     * @param object $couple   Couple.
     * @param object $invite   Invitation.
     * @param int    $user_id  User ID.
     * @param bool   $create   Create when missing.
     * @return object|WP_Error|null
     */
    private static function partner_session( $couple, $invite, $user_id, $create = true ) {
        global $wpdb;
        $existing = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . psy_table( 'sessions' ) . ' WHERE couple_id = %d AND user_id = %d ORDER BY id DESC LIMIT 1',
                (int) $couple->id,
                absint( $user_id )
            )
        );
        if ( $existing ) {
            return $existing;
        }
        if ( ! $create ) {
            return null;
        }
        $definition = PSY_Assessments_Repository::get_version_definition( (int) $invite->version_id );
        if ( is_wp_error( $definition ) ) {
            return $definition;
        }
        $session_id = PSY_Session_Service::start_for_definition( $definition, $user_id, 'partner', (int) $couple->id );
        if ( is_wp_error( $session_id ) ) {
            return $session_id;
        }
        return PSY_Sessions_Repository::get( $session_id );
    }

    /**
     * Status URL for a couple page.
     *
     * @param object $invite Invitation.
     * @return string
     */
    private static function status_url( $invite ) {
        return psy_page_url( 'couples', array( 'psy_couple' => $invite->uuid ) );
    }

    /**
     * Report URL for a couple page.
     *
     * @param object $invite Invitation.
     * @return string
     */
    private static function report_url( $invite ) {
        return psy_page_url( 'couples', array( 'psy_couple' => $invite->uuid, 'psy_view' => 'report' ) );
    }
}
