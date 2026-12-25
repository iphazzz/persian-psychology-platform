<?php
/**
 * Custom Persian user dashboard.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Dashboard tabs.
 *
 * @return array<string, array{label:string,icon:string}>
 */
function psy_dashboard_tabs() {
    return array(
        'overview'      => array( 'label' => 'نمای کلی', 'icon' => 'home' ),
        'assessments'   => array( 'label' => 'آزمون‌های من', 'icon' => 'clipboard' ),
        'reports'       => array( 'label' => 'نتایج و گزارش‌ها', 'icon' => 'chart' ),
        'packages'      => array( 'label' => 'پکیج‌های خریداری‌شده', 'icon' => 'book' ),
        'orders'        => array( 'label' => 'سوابق سفارش‌ها', 'icon' => 'file' ),
        'invitations'   => array( 'label' => 'دعوت‌نامه‌های همسر', 'icon' => 'users' ),
        'notifications' => array( 'label' => 'اعلان‌ها', 'icon' => 'bell' ),
        'settings'      => array( 'label' => 'پروفایل و تنظیمات حساب', 'icon' => 'settings' ),
        'privacy'       => array( 'label' => 'حریم خصوصی', 'icon' => 'shield' ),
    );
}

/**
 * Dashboard tab URL.
 *
 * @param string $tab  Tab.
 * @param array  $args Extra args.
 * @return string
 */
function psy_dashboard_url( $tab = 'overview', $args = array() ) {
    return psy_theme_url( 'dashboard', array_merge( array( 'psy_tab' => $tab ), $args ) );
}

/**
 * Register shortcode and form handlers.
 */
function psy_dashboard_init() {
    add_shortcode( 'psy_dashboard', 'psy_render_dashboard' );
}
add_action( 'init', 'psy_dashboard_init' );

add_action( 'admin_post_psy_update_profile', 'psy_handle_update_profile' );
add_action( 'admin_post_psy_change_password', 'psy_handle_change_password' );
add_action( 'admin_post_psy_mark_notifications_read', 'psy_handle_mark_notifications_read' );
add_action( 'admin_post_psy_privacy_request', 'psy_handle_privacy_request' );

/**
 * Render dashboard shortcode.
 *
 * @return string
 */
function psy_render_dashboard() {
    ob_start();
    echo '<div class="psy-app psy-dashboard">';
    psy_theme_flash();

    if ( ! is_user_logged_in() ) {
        $login_url = psy_theme_url( 'login', array( 'redirect_to' => psy_theme_url( 'dashboard' ) ) );
        echo '<div class="psy-empty"><h2>برای ورود به داشبورد وارد شوید</h2><p>آزمون‌ها، گزارش‌ها، پکیج‌ها و تنظیمات حساب شما در داشبورد نمایش داده می‌شود.</p><a class="psy-btn psy-btn--primary" href="' . esc_url( $login_url ) . '">ورود به حساب کاربری</a></div>';
        echo '</div>';
        return ob_get_clean();
    }

    $user_id = get_current_user_id();
    $tabs    = psy_dashboard_tabs();
    $tab     = isset( $_GET['psy_tab'] ) ? sanitize_key( wp_unslash( $_GET['psy_tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( ! isset( $tabs[ $tab ] ) ) {
        $tab = 'overview';
    }

    echo '<div class="dashboard-shell">';
    psy_dashboard_sidebar( $user_id, $tab );
    echo '<div class="dashboard-main">';
    switch ( $tab ) {
        case 'assessments':
            psy_dashboard_assessments( $user_id );
            break;
        case 'reports':
            psy_dashboard_reports( $user_id );
            break;
        case 'packages':
            psy_dashboard_packages( $user_id );
            break;
        case 'orders':
            psy_dashboard_orders( $user_id );
            break;
        case 'invitations':
            psy_dashboard_invitations();
            break;
        case 'notifications':
            psy_dashboard_notifications( $user_id );
            break;
        case 'settings':
            psy_dashboard_settings( $user_id );
            break;
        case 'privacy':
            psy_dashboard_privacy( $user_id );
            break;
        default:
            psy_dashboard_overview( $user_id );
    }
    echo '</div></div></div>';
    return ob_get_clean();
}

/**
 * Sidebar navigation.
 *
 * @param int    $user_id User ID.
 * @param string $active  Active tab.
 */
function psy_dashboard_sidebar( $user_id, $active ) {
    $user     = get_userdata( $user_id );
    $name     = $user ? $user->display_name : '';
    $initial  = $name ? mb_substr( $name, 0, 1 ) : 'ک';
    $unread   = class_exists( 'PSY_Notifications' ) ? PSY_Notifications::unread_count( $user_id ) : 0;
    $tabs     = psy_dashboard_tabs();
    ?>
    <aside class="dashboard-side" aria-label="منوی داشبورد">
        <div class="dashboard-user">
            <span class="dashboard-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
            <div>
                <strong><?php echo esc_html( $name ); ?></strong>
                <span><?php echo esc_html( $user ? $user->user_email : '' ); ?></span>
            </div>
        </div>
        <nav class="dashboard-nav">
            <?php foreach ( $tabs as $key => $tab ) : ?>
                <a class="dashboard-nav__item<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( psy_dashboard_url( $key ) ); ?>" <?php echo $key === $active ? 'aria-current="page"' : ''; ?>>
                    <span class="dashboard-nav__icon" aria-hidden="true"><?php echo psy_icon( $tab['icon'], 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <span><?php echo esc_html( $tab['label'] ); ?></span>
                    <?php if ( 'notifications' === $key && $unread ) : ?>
                        <span class="dashboard-nav__badge" aria-label="<?php echo esc_attr( psy_persian_digits( $unread ) . ' اعلان خوانده‌نشده' ); ?>"><?php echo esc_html( psy_persian_digits( $unread ) ); ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a class="dashboard-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
            <span aria-hidden="true"><?php echo psy_icon( 'logout', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            خروج از حساب
        </a>
    </aside>
    <?php
}

/**
 * Overview tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_overview( $user_id ) {
    $results   = class_exists( 'PSY_Sessions_Repository' ) ? PSY_Sessions_Repository::get_user_results( $user_id, 200 ) : array();
    $active    = class_exists( 'PSY_Sessions_Repository' ) ? PSY_Sessions_Repository::active_sessions( $user_id ) : array();
    $packages  = class_exists( 'PSY_WooCommerce' ) ? PSY_WooCommerce::get_purchased_product_ids( $user_id ) : array();
    $unread    = class_exists( 'PSY_Notifications' ) ? PSY_Notifications::unread_count( $user_id ) : 0;
    $user      = get_userdata( $user_id );
    $notes     = class_exists( 'PSY_Notifications' ) ? PSY_Notifications::for_user( $user_id, 3 ) : array();
    $first     = $user && $user->first_name ? $user->first_name : ( $user ? $user->display_name : '' );
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">داشبورد کاربری</p>
            <h1>سلام، <?php echo esc_html( $first ); ?></h1>
            <p>این نمای کلی از مسیر یادگیری، آزمون‌ها و خریدهای شماست.</p>
        </div>
        <a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">شروع آزمون روانشناسی</a>
    </header>

    <div class="dash-stat-grid">
        <a class="dash-stat" href="<?php echo esc_url( psy_dashboard_url( 'reports' ) ); ?>">
            <span class="dash-stat__icon" aria-hidden="true"><?php echo psy_icon( 'chart', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <strong><?php echo esc_html( psy_persian_digits( count( $results ) ) ); ?></strong>
            <span>گزارش و نتیجه</span>
        </a>
        <a class="dash-stat" href="<?php echo esc_url( psy_dashboard_url( 'assessments' ) ); ?>">
            <span class="dash-stat__icon" aria-hidden="true"><?php echo psy_icon( 'clock', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <strong><?php echo esc_html( psy_persian_digits( count( $active ) ) ); ?></strong>
            <span>آزمون نیمه‌تمام</span>
        </a>
        <a class="dash-stat" href="<?php echo esc_url( psy_dashboard_url( 'packages' ) ); ?>">
            <span class="dash-stat__icon" aria-hidden="true"><?php echo psy_icon( 'book', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <strong><?php echo esc_html( psy_persian_digits( count( $packages ) ) ); ?></strong>
            <span>پکیج خریداری‌شده</span>
        </a>
        <a class="dash-stat" href="<?php echo esc_url( psy_dashboard_url( 'notifications' ) ); ?>">
            <span class="dash-stat__icon" aria-hidden="true"><?php echo psy_icon( 'bell', 21 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <strong><?php echo esc_html( psy_persian_digits( $unread ) ); ?></strong>
            <span>اعلان خوانده‌نشده</span>
        </a>
    </div>

    <div class="dash-columns">
        <section class="dash-panel" aria-labelledby="dash-recent-results">
            <div class="dash-panel__head">
                <h2 id="dash-recent-results">آخرین نتایج شما</h2>
                <a class="psy-link" href="<?php echo esc_url( psy_dashboard_url( 'reports' ) ); ?>">همه گزارش‌ها</a>
            </div>
            <?php if ( ! $results ) : ?>
                <div class="psy-empty psy-empty--compact"><p>هنوز آزمونی را کامل نکرده‌اید.</p><a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">مشاهده آزمون‌ها</a></div>
            <?php else : ?>
                <div class="psy-row-list">
                    <?php foreach ( array_slice( $results, 0, 3 ) as $result ) : ?>
                        <article class="psy-row-card">
                            <div class="psy-row-card__main">
                                <span class="psy-row-card__icon" aria-hidden="true"><?php echo psy_icon( 'chart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <div>
                                    <h3><?php echo esc_html( $result->assessment_title ); ?></h3>
                                    <p><?php echo esc_html( psy_date( $result->created_at, true ) ); ?></p>
                                </div>
                            </div>
                            <a class="psy-btn psy-btn--ghost psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'assessments', array( 'psy_result' => (int) $result->id ) ) ); ?>">مشاهده گزارش</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="dash-panel" aria-labelledby="dash-shortcuts">
            <div class="dash-panel__head"><h2 id="dash-shortcuts">دسترسی سریع</h2></div>
            <div class="dash-shortcuts">
                <a href="<?php echo esc_url( psy_theme_url( 'couples' ) ); ?>"><span aria-hidden="true"><?php echo psy_icon( 'heart-pulse', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><div><strong>دعوت از همسر</strong><small>گزارش مشترک و وضعیت دعوت</small></div></a>
                <a href="<?php echo esc_url( psy_store_url() ); ?>"><span aria-hidden="true"><?php echo psy_icon( 'book', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><div><strong>فروشگاه پکیج‌ها</strong><small>مشاهده پکیج‌های آموزشی</small></div></a>
                <a href="<?php echo esc_url( psy_dashboard_url( 'settings' ) ); ?>"><span aria-hidden="true"><?php echo psy_icon( 'settings', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><div><strong>تنظیمات حساب</strong><small>نام نمایشی و رمز عبور</small></div></a>
                <a href="<?php echo esc_url( psy_dashboard_url( 'privacy' ) ); ?>"><span aria-hidden="true"><?php echo psy_icon( 'shield', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><div><strong>حریم خصوصی</strong><small>دریافت یا حذف داده‌های من</small></div></a>
            </div>
        </section>
    </div>

    <?php if ( $notes ) : ?>
        <section class="dash-panel" aria-labelledby="dash-recent-notes">
            <div class="dash-panel__head">
                <h2 id="dash-recent-notes">آخرین اعلان‌ها</h2>
                <a class="psy-link" href="<?php echo esc_url( psy_dashboard_url( 'notifications' ) ); ?>">همه اعلان‌ها</a>
            </div>
            <ul class="dash-note-list">
                <?php foreach ( $notes as $note ) : ?>
                    <li class="<?php echo empty( $note->read_at ) ? 'is-unread' : ''; ?>">
                        <span class="dash-note-dot" aria-hidden="true"></span>
                        <div>
                            <strong><?php echo esc_html( $note->title ); ?></strong>
                            <p><?php echo esc_html( $note->message ); ?></p>
                            <span class="dash-note-date"><?php echo esc_html( psy_date( $note->created_at, true ) ); ?></span>
                        </div>
                        <?php if ( ! empty( $note->url ) ) : ?>
                            <a class="psy-link" href="<?php echo esc_url( $note->url ); ?>">مشاهده</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
    <?php
}

/**
 * Assessments tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_assessments( $user_id ) {
    echo '<header class="dashboard-heading"><div><p class="psy-eyebrow">مسیر شما</p><h1>آزمون‌های من</h1><p>آزمون‌های نیمه‌تمام را ادامه دهید یا سوابق آزمون‌های کامل‌شده را ببینید.</p></div><a class="psy-btn psy-btn--primary" href="' . esc_url( psy_theme_url( 'assessments' ) ) . '">شروع آزمون جدید</a></header>';
    if ( class_exists( 'PSY_Frontend' ) ) {
        PSY_Frontend::render_history( $user_id );
    } else {
        echo '<div class="psy-notice psy-notice--warning">افزونه آزمون‌های روان‌شناسی فعال نیست.</div>';
    }
}

/**
 * Reports tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_reports( $user_id ) {
    $results  = class_exists( 'PSY_Sessions_Repository' ) ? PSY_Sessions_Repository::get_user_results( $user_id, 100 ) : array();
    $couples  = class_exists( 'PSY_Couples_Repository' ) ? PSY_Couples_Repository::get_couples_for_user( $user_id ) : array();
    $couples  = array_values( array_filter( $couples, static function ( $couple ) {
        return 'completed' === $couple->status && PSY_Couples_Repository::get_report_by_couple( (int) $couple->id );
    } ) );
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">آرشیو تحلیل‌ها</p>
            <h1>نتایج و گزارش‌ها</h1>
            <p>گزارش‌های فردی و مشترک شما اینجا نگهداری می‌شود. هر گزارش فقط برای حساب‌های مجاز در دسترس است.</p>
        </div>
    </header>

    <section class="dash-panel" aria-labelledby="dash-individual-reports">
        <div class="dash-panel__head"><h2 id="dash-individual-reports">گزارش‌های فردی</h2></div>
        <?php if ( ! $results ) : ?>
            <div class="psy-empty psy-empty--compact"><p>هنوز گزارش فردی ندارید.</p><a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'assessments' ) ); ?>">شروع آزمون</a></div>
        <?php else : ?>
            <div class="psy-row-list">
                <?php foreach ( $results as $result ) : ?>
                    <?php
                    $data = json_decode( (string) $result->report_data, true );
                    $band = is_array( $data ) && ! empty( $data['band']['label'] ) ? $data['band']['label'] : '';
                    ?>
                    <article class="psy-row-card">
                        <div class="psy-row-card__main">
                            <span class="psy-row-card__icon" aria-hidden="true"><?php echo psy_icon( 'chart', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                            <div>
                                <h3><?php echo esc_html( $result->assessment_title ); ?><?php echo ! empty( $result->is_demo ) ? ' <span class="psy-badge psy-badge--warning">نمونه</span>' : ''; ?></h3>
                                <p><?php echo esc_html( psy_date( $result->created_at, true ) ); ?><?php echo $band ? ' — ' . esc_html( $band ) : ''; ?></p>
                            </div>
                        </div>
                        <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'assessments', array( 'psy_result' => (int) $result->id ) ) ); ?>">مشاهده گزارش</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-panel" aria-labelledby="dash-shared-reports">
        <div class="dash-panel__head"><h2 id="dash-shared-reports">گزارش‌های مشترک زوجین</h2></div>
        <?php if ( ! $couples ) : ?>
            <div class="psy-empty psy-empty--compact"><p>هنوز گزارش مشترک فعالی ندارید.</p><a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'couples' ) ); ?>">بخش دعوت از همسر</a></div>
        <?php else : ?>
            <div class="psy-row-list">
                <?php foreach ( $couples as $couple ) : ?>
                    <article class="psy-row-card">
                        <div class="psy-row-card__main">
                            <span class="psy-row-card__icon" aria-hidden="true"><?php echo psy_icon( 'heart-pulse', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                            <div>
                                <h3><?php echo esc_html( $couple->assessment_title ); ?></h3>
                                <p>گزارش مشترک آماده — <?php echo esc_html( psy_date( $couple->completed_at, true ) ); ?></p>
                            </div>
                        </div>
                        <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_theme_url( 'couples', array( 'psy_couple' => $couple->invitation_uuid, 'psy_view' => 'report' ) ) ); ?>">مشاهده گزارش مشترک</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

/**
 * Packages tab and secure viewer.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_packages( $user_id ) {
    $view_id = isset( $_GET['psy_package'] ) ? absint( $_GET['psy_package'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( $view_id ) {
        if ( class_exists( 'PSY_WooCommerce' ) ) {
            PSY_WooCommerce::render_package_viewer( $view_id );
        } else {
            echo '<div class="psy-notice psy-notice--warning">افزونه فروشگاهی فعال نیست.</div>';
        }
        return;
    }

    $product_ids = class_exists( 'PSY_WooCommerce' ) ? PSY_WooCommerce::get_purchased_product_ids( $user_id ) : array();
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">کتابخانه شما</p>
            <h1>پکیج‌های خریداری‌شده</h1>
            <p>محتوای پکیج‌هایی که سفارش پرداخت‌شده دارند، از مسیر امن و فقط برای حساب شما ارائه می‌شود.</p>
        </div>
        <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_store_url() ); ?>">فروشگاه پکیج‌ها</a>
    </header>

    <?php if ( ! function_exists( 'wc_get_product' ) ) : ?>
        <div class="psy-notice psy-notice--warning">ووکامرس فعال نیست؛ پکیج‌ها در دسترس نیستند.</div>
    <?php elseif ( ! $product_ids ) : ?>
        <div class="psy-empty"><h2>هنوز پکیجی نخریده‌اید</h2><p>پکیج‌های آموزشی برای ادامه یادگیری در زمینه خودشناسی و روابط در فروشگاه در دسترس‌اند.</p><a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_store_url() ); ?>">مشاهده فروشگاه</a></div>
    <?php else : ?>
        <div class="dash-package-grid">
            <?php foreach ( $product_ids as $product_id ) : ?>
                <?php $product = wc_get_product( $product_id ); ?>
                <?php if ( ! $product || 'publish' !== $product->get_status() ) : ?>
                    <?php continue; ?>
                <?php endif; ?>
                <article class="dash-package-card">
                    <span class="dash-package-card__icon" aria-hidden="true"><?php echo psy_icon( 'book', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <h2><?php echo esc_html( $product->get_name() ); ?></h2>
                    <p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 20, '…' ) ); ?></p>
                    <div class="dash-package-card__footer">
                        <span class="dash-package-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
                        <a class="psy-btn psy-btn--primary psy-btn--sm" href="<?php echo esc_url( psy_dashboard_url( 'packages', array( 'psy_package' => (int) $product_id ) ) ); ?>">ورود به پکیج</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php
}

/**
 * Orders tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_orders( $user_id ) {
    if ( ! function_exists( 'wc_get_orders' ) ) {
        echo '<div class="psy-notice psy-notice--warning">ووکامرس فعال نیست؛ سوابق سفارش در دسترس نیست.</div>';
        return;
    }
    $order_id = isset( $_GET['psy_order'] ) ? absint( $_GET['psy_order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order || (int) $order->get_customer_id() !== (int) $user_id ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">این سفارش برای حساب شما در دسترس نیست.</div><a class="psy-btn psy-btn--ghost" href="' . esc_url( psy_dashboard_url( 'orders' ) ) . '">بازگشت به سفارش‌ها</a>';
            return;
        }
        ?>
        <header class="dashboard-heading">
            <div>
                <p class="psy-eyebrow">جزئیات سفارش</p>
                <h1>سفارش شماره <?php echo esc_html( $order->get_order_number() ); ?></h1>
                <p>ثبت‌شده در <?php echo esc_html( $order->get_date_created() ? psy_date( $order->get_date_created()->getTimestamp(), true ) : '—' ); ?> — وضعیت: <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>
            </div>
            <a class="psy-btn psy-btn--ghost" href="<?php echo esc_url( psy_dashboard_url( 'orders' ) ); ?>">بازگشت به سفارش‌ها</a>
        </header>
        <section class="dash-panel">
            <div class="order-items">
                <?php foreach ( $order->get_items() as $item ) : ?>
                    <div class="order-item">
                        <div>
                            <strong><?php echo esc_html( $item->get_name() ); ?></strong>
                            <span>تعداد: <?php echo esc_html( psy_persian_digits( (int) $item->get_quantity() ) ); ?></span>
                        </div>
                        <span><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <dl class="order-totals">
                <div><dt>جمع اقلام</dt><dd><?php echo wp_kses_post( wc_price( (float) $order->get_subtotal() ) ); ?></dd></div>
                <?php if ( (float) $order->get_discount_total() > 0 ) : ?>
                    <div><dt>تخفیف</dt><dd>− <?php echo wp_kses_post( wc_price( (float) $order->get_discount_total() ) ); ?></dd></div>
                <?php endif; ?>
                <?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
                    <div><dt>هزینه ارسال</dt><dd><?php echo wp_kses_post( wc_price( (float) $order->get_shipping_total() ) ); ?></dd></div>
                <?php endif; ?>
                <div class="order-totals__grand"><dt>مبلغ نهایی</dt><dd><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd></div>
            </dl>
            <div class="order-meta">
                <p><strong>روش پرداخت:</strong> <?php echo esc_html( $order->get_payment_method_title() ?: 'ثبت نشده' ); ?></p>
                <?php if ( $order->needs_payment() ) : ?>
                    <a class="psy-btn psy-btn--primary psy-btn--sm" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">پرداخت سفارش</a>
                <?php endif; ?>
                <?php if ( 'completed' === $order->get_status() || 'processing' === $order->get_status() ) : ?>
                    <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( psy_dashboard_url( 'packages' ) ); ?>">مشاهده پکیج‌های خریداری‌شده</a>
                <?php endif; ?>
            </div>
        </section>
        <?php
        return;
    }

    $orders = wc_get_orders( array(
        'customer_id' => $user_id,
        'limit'       => 50,
        'orderby'     => 'date',
        'order'       => 'DESC',
    ) );
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">مالی و خریدها</p>
            <h1>سوابق سفارش‌ها</h1>
            <p>وضعیت سفارش‌ها و جزئیات اقلام خریداری‌شده.</p>
        </div>
    </header>
    <?php if ( ! $orders ) : ?>
        <div class="psy-empty"><h2>هنوز سفارشی ثبت نشده است</h2><p>پس از خرید اولین پکیج، سوابق آن اینجا نمایش داده می‌شود.</p><a class="psy-btn psy-btn--primary" href="<?php echo esc_url( psy_store_url() ); ?>">مشاهده فروشگاه</a></div>
    <?php else : ?>
        <div class="dash-order-list">
            <?php foreach ( $orders as $order ) : ?>
                <article class="dash-order-card">
                    <div class="dash-order-card__main">
                        <span class="dash-order-card__icon" aria-hidden="true"><?php echo psy_icon( 'file', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <div>
                            <h2>سفارش شماره <?php echo esc_html( $order->get_order_number() ); ?></h2>
                            <p><?php echo esc_html( $order->get_date_created() ? psy_date( $order->get_date_created()->getTimestamp(), true ) : '—' ); ?> — <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>
                        </div>
                    </div>
                    <div class="dash-order-card__side">
                        <strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
                        <a class="psy-btn psy-btn--ghost psy-btn--sm" href="<?php echo esc_url( psy_dashboard_url( 'orders', array( 'psy_order' => (int) $order->get_id() ) ) ); ?>">جزئیات سفارش</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php
}

/**
 * Invitations tab embeds the couples app.
 */
function psy_dashboard_invitations() {
    if ( shortcode_exists( 'psy_couples_app' ) ) {
        echo do_shortcode( '[psy_couples_app]' );
    } else {
        echo '<div class="psy-notice psy-notice--warning">افزونه دعوت از همسر فعال نیست.</div>';
    }
}

/**
 * Notifications tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_notifications( $user_id ) {
    $notes  = class_exists( 'PSY_Notifications' ) ? PSY_Notifications::for_user( $user_id, 80 ) : array();
    $unread = class_exists( 'PSY_Notifications' ) ? PSY_Notifications::unread_count( $user_id ) : 0;
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">پیام‌های سامانه</p>
            <h1>اعلان‌ها</h1>
            <p>خبر آماده‌شدن گزارش‌ها، وضعیت دعوت همسر و رویدادهای حساب شما.</p>
        </div>
        <?php if ( $unread ) : ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="psy_mark_notifications_read">
                <?php wp_nonce_field( 'psy_mark_notifications_read' ); ?>
                <button type="submit" class="psy-btn psy-btn--ghost psy-btn--sm">علامت‌گذاری همه به‌عنوان خوانده‌شده</button>
            </form>
        <?php endif; ?>
    </header>
    <?php if ( ! $notes ) : ?>
        <div class="psy-empty"><h2>اعلان تازه‌ای ندارید</h2><p>هر زمان آزمون یا گزارش تازه‌ای آماده شود، اینجا به شما اطلاع می‌دهیم.</p></div>
    <?php else : ?>
        <ul class="dash-note-list dash-note-list--full">
            <?php foreach ( $notes as $note ) : ?>
                <li class="<?php echo empty( $note->read_at ) ? 'is-unread' : ''; ?>">
                    <span class="dash-note-dot" aria-hidden="true"></span>
                    <div>
                        <strong><?php echo esc_html( $note->title ); ?><?php echo empty( $note->read_at ) ? ' <span class="psy-badge psy-badge--sage">تازه</span>' : ''; ?></strong>
                        <p><?php echo esc_html( $note->message ); ?></p>
                        <span class="dash-note-date"><?php echo esc_html( psy_date( $note->created_at, true ) ); ?></span>
                    </div>
                    <?php if ( ! empty( $note->url ) ) : ?>
                        <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( $note->url ); ?>">مشاهده</a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php
}

/**
 * Settings tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_settings( $user_id ) {
    $user = get_userdata( $user_id );
    if ( ! $user ) {
        return;
    }
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">حساب کاربری</p>
            <h1>پروفایل و تنظیمات حساب</h1>
            <p>نام نمایشی و رمز عبور خود را تغییر دهید. نشانی ایمیل برای ورود و بازیابی رمز استفاده می‌شود.</p>
        </div>
    </header>

    <div class="dash-columns">
        <section class="dash-panel" aria-labelledby="dash-profile-title">
            <div class="dash-panel__head"><h2 id="dash-profile-title">اطلاعات پروفایل</h2></div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                <input type="hidden" name="action" value="psy_update_profile">
                <?php wp_nonce_field( 'psy_update_profile' ); ?>
                <div class="psy-field">
                    <label for="psy-display-name">نام نمایشی <span class="psy-required">*</span></label>
                    <input type="text" id="psy-display-name" name="display_name" class="psy-input" required maxlength="80" value="<?php echo esc_attr( $user->display_name ); ?>">
                </div>
                <div class="psy-field-row">
                    <div class="psy-field">
                        <label for="psy-first-name">نام</label>
                        <input type="text" id="psy-first-name" name="first_name" class="psy-input" maxlength="60" value="<?php echo esc_attr( $user->first_name ); ?>">
                    </div>
                    <div class="psy-field">
                        <label for="psy-last-name">نام خانوادگی</label>
                        <input type="text" id="psy-last-name" name="last_name" class="psy-input" maxlength="60" value="<?php echo esc_attr( $user->last_name ); ?>">
                    </div>
                </div>
                <div class="psy-field">
                    <label for="psy-email-readonly">نشانی ایمیل</label>
                    <input type="email" id="psy-email-readonly" class="psy-input" value="<?php echo esc_attr( $user->user_email ); ?>" readonly dir="ltr">
                    <small>برای تغییر نشانی ایمیل، از طریق صفحه تماس با پشتیبانی در ارتباط باشید تا پس از بررسی هویت انجام شود.</small>
                </div>
                <button type="submit" class="psy-btn psy-btn--primary">ذخیره پروفایل</button>
            </form>
        </section>

        <section class="dash-panel" aria-labelledby="dash-password-title">
            <div class="dash-panel__head"><h2 id="dash-password-title">تغییر رمز عبور</h2></div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-form">
                <input type="hidden" name="action" value="psy_change_password">
                <?php wp_nonce_field( 'psy_change_password' ); ?>
                <div class="psy-field">
                    <label for="psy-current-pass">رمز عبور فعلی <span class="psy-required">*</span></label>
                    <input type="password" id="psy-current-pass" name="current_password" class="psy-input" required autocomplete="current-password" dir="ltr">
                </div>
                <div class="psy-field">
                    <label for="psy-new-pass">رمز عبور جدید <span class="psy-required">*</span></label>
                    <input type="password" id="psy-new-pass" name="new_password" class="psy-input" required minlength="10" autocomplete="new-password" dir="ltr">
                    <small>حداقل ۱۰ نویسه. از رمز تکراری یا قابل حدس استفاده نکنید.</small>
                </div>
                <div class="psy-field">
                    <label for="psy-confirm-pass">تکرار رمز عبور جدید <span class="psy-required">*</span></label>
                    <input type="password" id="psy-confirm-pass" name="confirm_password" class="psy-input" required minlength="10" autocomplete="new-password" dir="ltr">
                </div>
                <button type="submit" class="psy-btn psy-btn--primary">تغییر رمز عبور</button>
            </form>
        </section>
    </div>

    <section class="dash-panel dash-meta-panel">
        <p><strong>عضویت از:</strong> <?php echo esc_html( psy_date( $user->user_registered ) ); ?></p>
        <p><strong>نقش حساب:</strong> کاربر سامانه</p>
    </section>
    <?php
}

/**
 * Privacy tab.
 *
 * @param int $user_id User ID.
 */
function psy_dashboard_privacy( $user_id ) {
    $consents = class_exists( 'PSY_Consents' ) ? PSY_Consents::for_user( $user_id ) : array();
    $labels   = array(
        'terms_and_privacy'    => 'پذیرش قوانین و حریم خصوصی',
        'couples_share_report' => 'اشتراک‌گذاری گزارش مشترک زوجین',
    );
    ?>
    <header class="dashboard-heading">
        <div>
            <p class="psy-eyebrow">کنترل داده‌های شما</p>
            <h1>حریم خصوصی</h1>
            <p>درباره داده‌هایی که نگهداری می‌شود بدانید و درخواست دریافت یا حذف آن‌ها را ثبت کنید.</p>
        </div>
    </header>

    <section class="dash-panel" aria-labelledby="dash-privacy-policy">
        <div class="dash-panel__head"><h2 id="dash-privacy-policy">داده‌های شما</h2></div>
        <p>پاسخ‌های آزمون، نتیجه‌ها، گزارش‌ها، رضایت‌نامه‌ها و اطلاعات حساب شما برای ارائه خدمات نگهداری می‌شود. پاسخ‌های متنی آزاد به‌صورت رمزنگاری‌شده ذخیره می‌شوند و دسترسی به پاسخ‌های خام فقط برای نقش مسئول حریم خصوصی با ثبت در گزارش ممیزی ممکن است.</p>
        <p><a class="psy-link" href="<?php echo esc_url( psy_theme_url( 'privacy' ) ); ?>">مطالعه سیاست حریم خصوصی</a> · <a class="psy-link" href="<?php echo esc_url( psy_theme_url( 'terms' ) ); ?>">قوانین و مقررات</a></p>
    </section>

    <div class="dash-columns">
        <section class="dash-panel" aria-labelledby="dash-export-title">
            <div class="dash-panel__head"><h2 id="dash-export-title">دریافت نسخه‌ای از داده‌ها</h2></div>
            <p>با ثبت درخواست، پیوند تأیید به ایمیل حساب شما ارسال می‌شود. پس از تأیید، فایل ساختارمند داده‌های شما شامل نتایج، پاسخ‌ها، رضایت‌ها و گزارش‌های مشترک از طریق همان ایمیل در اختیارتان قرار می‌گیرد.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="psy_privacy_request">
                <input type="hidden" name="request_type" value="export">
                <?php wp_nonce_field( 'psy_privacy_request' ); ?>
                <button type="submit" class="psy-btn psy-btn--secondary">ثبت درخواست دریافت داده‌ها</button>
            </form>
        </section>

        <section class="dash-panel dash-danger-panel" aria-labelledby="dash-erase-title">
            <div class="dash-panel__head"><h2 id="dash-erase-title">حذف داده‌های من</h2></div>
            <p>با ثبت درخواست حذف و تأیید آن از طریق ایمیل، داده‌های آزمون‌ها، پاسخ‌ها، گزارش‌ها، اعلان‌ها و رضایت‌نامه‌های شما حذف می‌شود و پیوند مشارکت در گزارش‌های مشترک نیز لغو می‌گردد. این عملیات قابل بازگشت نیست. سفارش‌های فروشگاهی و حساب کاربری وردپرس فرایند جداگانه‌ای دارند.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="psy_privacy_request">
                <input type="hidden" name="request_type" value="erase">
                <?php wp_nonce_field( 'psy_privacy_request' ); ?>
                <button type="submit" class="psy-btn psy-btn--danger-outline" data-confirm="با تأیید درخواست از طریق ایمیل، داده‌های روان‌شناسی شما حذف می‌شود و قابل بازیابی نیست. ادامه می‌دهید؟">ثبت درخواست حذف داده‌ها</button>
            </form>
        </section>
    </div>

    <section class="dash-panel" aria-labelledby="dash-consents-title">
        <div class="dash-panel__head"><h2 id="dash-consents-title">سوابق رضایت و مجوز</h2></div>
        <?php if ( ! $consents ) : ?>
            <p>سابقه رضایتی برای حساب شما ثبت نشده است.</p>
        <?php else : ?>
            <div class="consent-list">
                <?php foreach ( $consents as $consent ) : ?>
                    <div class="consent-row">
                        <div>
                            <strong><?php echo esc_html( $labels[ $consent->purpose ] ?? $consent->purpose ); ?></strong>
                            <span>نسخه <?php echo esc_html( $consent->policy_version ); ?><?php echo $consent->granted_at ? ' — ثبت ' . esc_html( psy_date( $consent->granted_at, true ) ) : ''; ?><?php echo $consent->revoked_at ? ' — لغو ' . esc_html( psy_date( $consent->revoked_at, true ) ) : ''; ?></span>
                        </div>
                        <span class="psy-badge <?php echo $consent->granted ? 'psy-badge--success' : 'psy-badge--neutral'; ?>"><?php echo $consent->granted ? 'فعال' : 'لغو‌شده'; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="description">برای لغو اشتراک‌گذاری گزارش مشترک، به بخش «دعوت از همسر» مراجعه کنید؛ با لغو آن، گزارش مشترک برای هر دو نفر حذف می‌شود.</p>
        <?php endif; ?>
    </section>
    <?php
}

/**
 * Update profile fields.
 */
function psy_handle_update_profile() {
    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( psy_theme_url( 'login' ) );
        exit;
    }
    check_admin_referer( 'psy_update_profile' );
    $user_id      = get_current_user_id();
    $display_name = trim( sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) ) );
    $first_name   = trim( sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ) );
    $last_name    = trim( sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ) );

    if ( '' === $display_name ) {
        psy_redirect_flash( psy_dashboard_url( 'settings' ), 'نام نمایشی نمی‌تواند خالی باشد.', 'error' );
    }

    $result = wp_update_user( array(
        'ID'           => $user_id,
        'display_name' => $display_name,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
    ) );
    if ( is_wp_error( $result ) ) {
        psy_redirect_flash( psy_dashboard_url( 'settings' ), 'ذخیره پروفایل ممکن نشد.', 'error' );
    }
    psy_redirect_flash( psy_dashboard_url( 'settings' ), 'پروفایل شما ذخیره شد.', 'success' );
}

/**
 * Change password with current-password verification.
 */
function psy_handle_change_password() {
    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( psy_theme_url( 'login' ) );
        exit;
    }
    check_admin_referer( 'psy_change_password' );
    if ( ! psy_theme_rate_limit( 'change_password', 5, HOUR_IN_SECONDS, (string) get_current_user_id() ) ) {
        psy_redirect_flash( psy_dashboard_url( 'settings' ), 'تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.', 'warning' );
    }

    $user_id = get_current_user_id();
    $user    = get_userdata( $user_id );
    $current = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : '';
    $new     = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
    $confirm = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : '';

    if ( ! $user || ! wp_check_password( $current, $user->user_pass, $user_id ) ) {
        psy_redirect_flash( psy_dashboard_url( 'settings' ), 'رمز عبور فعلی نادرست است.', 'error' );
    }
    if ( mb_strlen( $new ) < 10 ) {
        psy_redirect_flash( psy_dashboard_url( 'settings' ), 'رمز عبور جدید باید حداقل ۱۰ نویسه باشد.', 'error' );
    }
    if ( ! hash_equals( $new, $confirm ) ) {
        psy_redirect_flash( psy_dashboard_url( 'settings' ), 'رمز عبور جدید و تکرار آن یکسان نیستند.', 'error' );
    }

    wp_set_password( $new, $user_id );
    if ( class_exists( 'WP_Session_Tokens' ) ) {
        WP_Session_Tokens::get_instance( $user_id )->destroy_all();
    }
    wp_set_current_user( $user_id );
    wp_set_auth_cookie( $user_id, true, is_ssl() );
    psy_redirect_flash( psy_dashboard_url( 'settings' ), 'رمز عبور تغییر کرد. نشست‌های قبلی بسته شدند.', 'success' );
}

/**
 * Mark all notifications read.
 */
function psy_handle_mark_notifications_read() {
    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( psy_theme_url( 'login' ) );
        exit;
    }
    check_admin_referer( 'psy_mark_notifications_read' );
    if ( class_exists( 'PSY_Notifications' ) ) {
        PSY_Notifications::mark_all_read( get_current_user_id() );
    }
    psy_redirect_flash( psy_dashboard_url( 'notifications' ), 'همه اعلان‌ها خوانده‌شده علامت زدند.', 'success' );
}

/**
 * Create a WordPress privacy request for export or erasure.
 */
function psy_handle_privacy_request() {
    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( psy_theme_url( 'login' ) );
        exit;
    }
    check_admin_referer( 'psy_privacy_request' );
    $user_id = get_current_user_id();
    if ( ! psy_theme_rate_limit( 'privacy_request', 3, DAY_IN_SECONDS, (string) $user_id ) ) {
        psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'تعداد درخواست‌های حریم خصوصی شما زیاد است. فردا دوباره تلاش کنید.', 'warning' );
    }

    $type = isset( $_POST['request_type'] ) ? sanitize_key( wp_unslash( $_POST['request_type'] ) ) : '';
    if ( ! in_array( $type, array( 'export', 'erase' ), true ) ) {
        psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'نوع درخواست معتبر نیست.', 'error' );
    }
    $user = get_userdata( $user_id );
    if ( ! $user || ! is_email( $user->user_email ) ) {
        psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'نشانی ایمیل معتبر برای حساب شما پیدا نشد.', 'error' );
    }
    if ( ! function_exists( 'wp_create_user_request' ) || ! function_exists( 'wp_send_user_request' ) ) {
        psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'ابزار درخواست حریم خصوصی در دسترس نیست.', 'error' );
    }

    $action = 'erase' === $type ? 'remove_personal_data' : 'export_personal_data';
    $request_id = wp_create_user_request( $user->user_email, $action );
    if ( is_wp_error( $request_id ) ) {
        $code = $request_id->get_error_code();
        if ( 'existing_user_request' === $code ) {
            psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'درخواست مشابهی از قبل ثبت شده است. ایمیل خود را برای پیوند تأیید بررسی کنید.', 'info' );
        }
        psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'ثبت درخواست ممکن نشد. لطفاً کمی بعد دوباره تلاش کنید.', 'error' );
    }

    $sent = wp_send_user_request( $request_id );
    if ( ! $sent ) {
        psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'درخواست ثبت شد، اما ارسال ایمیل تأیید در حال حاضر ممکن نشد. از مدیر سایت بخواهید ایمیل تأیید را دوباره ارسال کند.', 'warning' );
    }
    psy_redirect_flash( psy_dashboard_url( 'privacy' ), 'درخواست ثبت شد. پیوند تأیید به ایمیل حساب شما ارسال شد؛ برای پردازش نهایی، آن را تأیید کنید.', 'success' );
}
