<?php
/**
 * Couples settings and authorized shared-report review.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Couples_Admin {

    const PAGE_SETTINGS = 'psy-couples-settings';
    const PAGE_REPORTS  = 'psy-couples-reports';

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_post_psy_save_couples_settings', array( __CLASS__, 'save_settings' ) );
    }

    /**
     * Add submenus under the assessments menu.
     */
    public static function menu() {
        add_submenu_page( 'psy-assessments', 'تنظیمات دعوت زوجین', 'تنظیمات دعوت زوجین', 'manage_psy_couples', self::PAGE_SETTINGS, array( __CLASS__, 'render_settings_page' ) );
        add_submenu_page( 'psy-assessments', 'گزارش‌های مشترک زوجین', 'گزارش‌های مشترک زوجین', 'view_psy_sensitive_reports', self::PAGE_REPORTS, array( __CLASS__, 'render_reports_page' ) );
    }

    /**
     * Enqueue report preview styling on the shared report screen.
     *
     * @param string $hook_suffix Hook.
     */
    public static function assets( $hook_suffix ) {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( self::PAGE_REPORTS !== $page ) {
            return;
        }
        $style_deps = array();
        if ( defined( 'PSY_ASSESSMENTS_URL' ) ) {
            wp_enqueue_style( 'psy-assessments-base', PSY_ASSESSMENTS_URL . 'assets/frontend/assessment.css', array(), defined( 'PSY_ASSESSMENTS_VERSION' ) ? PSY_ASSESSMENTS_VERSION : null );
            $style_deps[] = 'psy-assessments-base';
        }
        if ( defined( 'PSY_REPORTS_URL' ) ) {
            wp_enqueue_style( 'psy-reports', PSY_REPORTS_URL . 'assets/css/report.css', array(), defined( 'PSY_REPORTS_VERSION' ) ? PSY_REPORTS_VERSION : null );
            wp_enqueue_script( 'psy-reports', PSY_REPORTS_URL . 'assets/js/report.js', array(), defined( 'PSY_REPORTS_VERSION' ) ? PSY_REPORTS_VERSION : null, true );
        }
        wp_enqueue_style( 'psy-couples-admin', PSY_COUPLES_URL . 'assets/frontend/couples.css', $style_deps, PSY_COUPLES_VERSION );
    }

    /**
     * Settings screen.
     */
    public static function render_settings_page() {
        if ( ! current_user_can( 'manage_psy_couples' ) ) {
            wp_die( 'دسترسی به تنظیمات دعوت زوجین مجاز نیست.' );
        }
        $settings = PSY_Couples_Repository::settings();
        $ids      = implode( '، ', $settings['default_package_ids'] );
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>تنظیمات دعوت از همسر و گزارش مشترک</h1>
            <?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                <div class="notice notice-success is-dismissible"><p>تنظیمات دعوت زوجین ذخیره شد.</p></div>
            <?php endif; ?>
            <p class="description">این تنظیمات بر دعوت‌نامه‌های جدید و گزارش‌های مشترک آینده اعمال می‌شود. محتوای اختصاصی هر آزمون (متن‌های ابعاد، بخش‌ها، تمرین‌ها و پکیج‌ها) در بخش «JSON پیشرفته» همان آزمون تنظیم می‌شود.</p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-admin-form">
                <input type="hidden" name="action" value="psy_save_couples_settings">
                <?php wp_nonce_field( 'psy_save_couples_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="psy-c-expiry">مدت اعتبار دعوت‌نامه (روز)</label></th>
                        <td><input type="number" id="psy-c-expiry" name="expiry_days" min="1" max="60" value="<?php echo esc_attr( (string) $settings['expiry_days'] ); ?>" class="small-text">
                        <p class="description">پس از این مدت، لینک دعوت منقضی می‌شود. مقدار پیشنهادی: ۷ روز.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-c-version">نسخه رضایت‌نامه</label></th>
                        <td><input type="text" id="psy-c-version" name="policy_version" value="<?php echo esc_attr( $settings['policy_version'] ); ?>" class="regular-text" dir="ltr" maxlength="20">
                        <p class="description">هر زمان متن رضایت‌نامه را به‌طور معنادار تغییر دادید، نسخه را افزایش دهید (مثلاً ۱.۰ به ۱.۱). نسخه هر رضایت در پایگاه داده ثبت می‌شود.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-c-consent">متن رضایت‌نامه پذیرش دعوت</label></th>
                        <td><textarea id="psy-c-consent" name="consent_text" rows="7" class="large-text"><?php echo esc_textarea( $settings['consent_text'] ); ?></textarea>
                        <p class="description">این متن پیش از دکمه پذیرش به همسر نمایش داده می‌شود. صراحتاً بنویسید چه داده‌ای به اشتراک گذاشته می‌شود، چه داده‌ای محرمانه می‌ماند و چگونه می‌توان رضایت را پس گرفت.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-c-intro">مقدمه پیش‌فرض گزارش مشترک</label></th>
                        <td><textarea id="psy-c-intro" name="report_intro" rows="3" class="large-text"><?php echo esc_textarea( $settings['report_intro'] ); ?></textarea></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-c-disclaimer">سلب مسئولیت گزارش مشترک</label></th>
                        <td><textarea id="psy-c-disclaimer" name="disclaimer" rows="4" class="large-text"><?php echo esc_textarea( $settings['disclaimer'] ); ?></textarea>
                        <p class="description">در پایان همه گزارش‌های مشترک نمایش داده می‌شود. تأکید کنید که گزارش جایگزین مشاوره تخصصی نیست و نمره سازگاری یا پیش‌بینی رابطه ارائه نمی‌دهد.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-c-footer">یادداشت پایانی گزارش مشترک</label></th>
                        <td><input type="text" id="psy-c-footer" name="footer_note" value="<?php echo esc_attr( $settings['footer_note'] ); ?>" class="large-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-c-packages">شناسه پکیج‌های پیشنهادی پیش‌فرض</label></th>
                        <td><input type="text" id="psy-c-packages" name="default_package_ids" value="<?php echo esc_attr( $ids ); ?>" class="regular-text" dir="ltr" placeholder="۱۲، ۱۵">
                        <p class="description">شناسه عددی محصولات ووکامرس که در همه گزارش‌های مشترک پیشنهاد شوند (علاوه بر پکیج‌های اختصاصی هر آزمون).</p></td>
                    </tr>
                </table>
                <?php submit_button( 'ذخیره تنظیمات دعوت زوجین' ); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Save settings.
     */
    public static function save_settings() {
        if ( ! current_user_can( 'manage_psy_couples' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        check_admin_referer( 'psy_save_couples_settings' );

        $settings = array(
            'expiry_days'         => max( 1, min( 60, absint( $_POST['expiry_days'] ?? 7 ) ) ),
            'policy_version'      => PSY_Couples_Repository::sanitize_version( sanitize_text_field( wp_unslash( $_POST['policy_version'] ?? '1.0' ) ) ),
            'consent_text'        => sanitize_textarea_field( wp_unslash( $_POST['consent_text'] ?? '' ) ),
            'report_intro'        => sanitize_textarea_field( wp_unslash( $_POST['report_intro'] ?? '' ) ),
            'disclaimer'          => sanitize_textarea_field( wp_unslash( $_POST['disclaimer'] ?? '' ) ),
            'footer_note'         => sanitize_text_field( wp_unslash( $_POST['footer_note'] ?? '' ) ),
            'default_package_ids' => psy_parse_id_list( sanitize_text_field( wp_unslash( $_POST['default_package_ids'] ?? '' ) ) ),
        );
        update_option( PSY_Couples_Install::OPTION, $settings );
        PSY_Audit_Log::log( 'couples_settings_updated', 'settings', 0 );

        wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SETTINGS, 'updated' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Shared-report list and gated preview.
     */
    public static function render_reports_page() {
        if ( ! current_user_can( 'view_psy_sensitive_reports' ) ) {
            wp_die( 'مشاهده گزارش‌های مشترک فقط برای نقش‌های مجاز فعال است.' );
        }

        $couple_id = isset( $_GET['couple'] ) ? absint( $_GET['couple'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $couple_id ) {
            self::render_preview( $couple_id );
            return;
        }

        $paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $limit  = 30;
        $total  = PSY_Couples_Repository::count_couples_admin();
        $rows   = PSY_Couples_Repository::query_couples_admin( $limit, ( $paged - 1 ) * $limit );
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>گزارش‌های مشترک زوجین</h1>
            <p class="description">این فهرست برای نقش‌های مجاز نمایش داده می‌شود. مشاهده متن کامل هر گزارش در گزارش ممیزی ثبت می‌شود و پاسخ‌های خام افراد در این بخش نمایش داده نمی‌شود.</p>
            <table class="widefat striped psy-admin-table">
                <thead><tr><th>شناسه</th><th>آزمون</th><th>طرف اول</th><th>طرف دوم</th><th>وضعیت</th><th>پذیرش دعوت</th><th>تکمیل</th><th>عملیات</th></tr></thead>
                <tbody>
                <?php if ( ! $rows ) : ?>
                    <tr><td colspan="8">هنوز آزمون مشترکی ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ( $rows as $row ) : ?>
                    <?php
                    $user_a  = get_userdata( (int) $row->user_a );
                    $user_b  = get_userdata( (int) $row->user_b );
                    $report  = PSY_Couples_Repository::get_report_by_couple( (int) $row->id );
                    $preview = add_query_arg( array( 'page' => self::PAGE_REPORTS, 'couple' => (int) $row->id ), admin_url( 'admin.php' ) );
                    ?>
                    <tr>
                        <td><?php echo esc_html( psy_persian_digits( (int) $row->id ) ); ?></td>
                        <td><?php echo esc_html( $row->assessment_title ); ?><?php echo ! empty( $row->is_demo ) ? ' <span class="psy-admin-badge">نمونه</span>' : ''; ?></td>
                        <td><?php echo esc_html( $user_a ? $user_a->display_name . ' (#' . $user_a->ID . ')' : 'کاربر حذف‌شده' ); ?></td>
                        <td><?php echo esc_html( $user_b ? $user_b->display_name . ' (#' . $user_b->ID . ')' : 'کاربر حذف‌شده' ); ?></td>
                        <td><?php echo esc_html( PSY_Couples_Repository::status_label( $row->status ) ); ?></td>
                        <td><?php echo esc_html( $row->accepted_at ? psy_jalali_date( $row->accepted_at, true ) : '—' ); ?></td>
                        <td><?php echo esc_html( $row->completed_at ? psy_jalali_date( $row->completed_at, true ) : '—' ); ?></td>
                        <td><?php echo $report ? '<a class="button button-small" href="' . esc_url( $preview ) . '">مشاهده گزارش</a>' : '—'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            $pages = (int) ceil( $total / $limit );
            if ( $pages > 1 ) {
                echo '<div class="tablenav"><div class="tablenav-pages">';
                echo wp_kses_post( paginate_links( array(
                    'base'      => add_query_arg( array( 'page' => self::PAGE_REPORTS, 'paged' => '%#%' ), admin_url( 'admin.php' ) ),
                    'format'    => '',
                    'prev_text' => 'قبلی',
                    'next_text' => 'بعدی',
                    'total'     => $pages,
                    'current'   => $paged,
                    'type'      => 'plain',
                ) ) );
                echo '</div></div>';
            }
            ?>
        </div>
        <?php
    }

    /**
     * Preview a shared report for an authorized role.
     *
     * @param int $couple_id Couple ID.
     */
    private static function render_preview( $couple_id ) {
        $couple = PSY_Couples_Repository::get_couple( $couple_id );
        $back   = add_query_arg( array( 'page' => self::PAGE_REPORTS ), admin_url( 'admin.php' ) );
        echo '<div class="wrap psy-admin-wrap psy-admin-report-preview">';
        printf( '<a class="button" href="%s">بازگشت به فهرست گزارش‌های مشترک</a>', esc_url( $back ) );
        if ( ! $couple ) {
            echo '<div class="notice notice-error"><p>پرونده مشترک پیدا نشد.</p></div></div>';
            return;
        }
        PSY_Audit_Log::log( 'clinical_couples_report_viewed', 'couple', $couple_id, array(
            'user_a' => (int) $couple->user_a,
            'user_b' => (int) $couple->user_b,
        ) );
        $report = PSY_Couples_Report_Engine::get_for_couple( $couple_id );
        if ( is_wp_error( $report ) ) {
            echo '<div class="notice notice-error"><p>گزارش مشترک برای این پرونده در دسترس نیست.</p></div></div>';
            return;
        }
        echo '<p class="description">نمای مدیریتی گزارش مشترک. این مشاهده با شناسه کاربر شما در گزارش ممیزی ثبت شد؛ متن گزارش را در کانال‌های غیرضروری بازنشر نکنید.</p>';
        PSY_Couples_Frontend::render_couple_report_template( $report, 0, true, '' );
        echo '</div>';
    }
}
