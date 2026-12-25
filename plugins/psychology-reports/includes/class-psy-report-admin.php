<?php
/**
 * Report administration and clinician preview.
 *
 * @package PsychologyReports
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Report_Admin {

    const PAGE = 'psy-reports';

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_post_psy_save_report_settings', array( __CLASS__, 'save_settings' ) );
    }

    /**
     * Add submenu under assessments.
     */
    public static function menu() {
        add_submenu_page(
            'psy-assessments',
            'گزارش‌های تحلیلی',
            'گزارش‌های تحلیلی',
            'manage_psy_reports',
            self::PAGE,
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Enqueue report styles for the preview page.
     *
     * @param string $hook_suffix Current admin page.
     */
    public static function assets( $hook_suffix ) {
        if ( false === strpos( (string) $hook_suffix, self::PAGE ) ) {
            return;
        }
        $style_deps = array();
        if ( defined( 'PSY_ASSESSMENTS_URL' ) ) {
            wp_enqueue_style( 'psy-assessments-base', PSY_ASSESSMENTS_URL . 'assets/frontend/assessment.css', array(), defined( 'PSY_ASSESSMENTS_VERSION' ) ? PSY_ASSESSMENTS_VERSION : null );
            $style_deps[] = 'psy-assessments-base';
        }
        wp_enqueue_style( 'psy-reports-admin', PSY_REPORTS_URL . 'assets/css/report.css', $style_deps, PSY_REPORTS_VERSION );
        wp_enqueue_style( 'psy-reports-admin-ui', PSY_REPORTS_URL . 'assets/css/admin.css', array( 'psy-reports-admin' ), PSY_REPORTS_VERSION );
        wp_enqueue_script( 'psy-reports', PSY_REPORTS_URL . 'assets/js/report.js', array(), PSY_REPORTS_VERSION, true );
    }

    /**
     * Render the report admin page (results, settings or a gated preview).
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_psy_reports' ) && ! current_user_can( 'view_psy_sensitive_reports' ) ) {
            wp_die( 'شما اجازه دسترسی به این صفحه را ندارید.' );
        }

        $preview_id = isset( $_GET['result'] ) ? absint( $_GET['result'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $preview_id ) {
            self::render_preview( $preview_id );
            return;
        }

        $can_view   = current_user_can( 'view_psy_sensitive_reports' );
        $can_manage = current_user_can( 'manage_psy_reports' );
        $tab        = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ( $can_view ? 'results' : 'settings' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 'results' === $tab && ! $can_view ) {
            $tab = 'settings';
        }
        if ( 'settings' === $tab && ! $can_manage ) {
            $tab = 'results';
        }

        echo '<div class="wrap psy-admin-wrap">';
        echo '<h1>گزارش‌های تحلیلی روان‌شناسی</h1>';

        if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            echo '<div class="notice notice-success is-dismissible"><p>تنظیمات گزارش ذخیره شد.</p></div>';
        }

        echo '<nav class="nav-tab-wrapper psy-admin-tabs" aria-label="بخش‌های گزارش‌ها">';
        if ( $can_view ) {
            printf(
                '<a class="nav-tab %1$s" href="%2$s">نتایج کاربران</a>',
                'results' === $tab ? 'nav-tab-active' : '',
                esc_url( add_query_arg( array( 'page' => self::PAGE, 'tab' => 'results' ), admin_url( 'admin.php' ) ) )
            );
        }
        if ( $can_manage ) {
            printf(
                '<a class="nav-tab %1$s" href="%2$s">متن‌ها و تنظیمات گزارش</a>',
                'settings' === $tab ? 'nav-tab-active' : '',
                esc_url( add_query_arg( array( 'page' => self::PAGE, 'tab' => 'settings' ), admin_url( 'admin.php' ) ) )
            );
        }
        echo '</nav>';

        if ( 'results' === $tab ) {
            self::render_results();
        } else {
            self::render_settings();
        }

        echo '</div>';
    }

    /**
     * Render the results table (metadata only).
     */
    private static function render_results() {
        $assessment_id = isset( $_GET['assessment_id'] ) ? absint( $_GET['assessment_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged         = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $per_page      = 30;
        $total         = PSY_Sessions_Repository::count_results( $assessment_id );
        $results       = PSY_Sessions_Repository::query_results( array(
            'assessment_id' => $assessment_id,
            'limit'         => $per_page,
            'offset'        => ( $paged - 1 ) * $per_page,
        ) );
        $assessments   = PSY_Assessments_Repository::query( array( 'limit' => 200 ) );

        echo '<p class="description">در این فهرست فقط اطلاعات خلاصه نتیجه نمایش داده می‌شود. مشاهده متن کامل گزارش در گزارش ممیزی ثبت می‌شود و پاسخ‌های خام در این بخش قابل مشاهده نیستند.</p>';
        echo '<form method="get" class="psy-admin-filter"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '"><input type="hidden" name="tab" value="results">';
        echo '<label for="psy-filter-assessment">آزمون:</label><select id="psy-filter-assessment" name="assessment_id"><option value="0">همه آزمون‌ها</option>';
        foreach ( $assessments as $assessment ) {
            printf( '<option value="%d" %s>%s</option>', (int) $assessment->id, selected( $assessment_id, (int) $assessment->id, false ), esc_html( $assessment->title ) );
        }
        echo '</select><button type="submit" class="button">پالایش</button></form>';

        echo '<table class="widefat striped psy-admin-table"><thead><tr>';
        echo '<th>شناسه</th><th>آزمون</th><th>کاربر</th><th>امتیاز نسبی</th><th>سطح تفسیری</th><th>تاریخ</th><th>عملیات</th>';
        echo '</tr></thead><tbody>';

        if ( ! $results ) {
            echo '<tr><td colspan="7">هنوز نتیجه‌ای ثبت نشده است.</td></tr>';
        }

        foreach ( $results as $result ) {
            $user = get_userdata( (int) $result->user_id );
            $data = json_decode( (string) $result->report_data, true );
            $band = is_array( $data ) && ! empty( $data['band']['label'] ) ? $data['band']['label'] : $result->band_key;
            $url  = add_query_arg( array( 'page' => self::PAGE, 'result' => (int) $result->id ), admin_url( 'admin.php' ) );
            echo '<tr>';
            printf( '<td>%d</td>', (int) $result->id );
            printf( '<td>%s%s</td>', esc_html( $result->assessment_title ), ! empty( $result->is_demo ) ? ' <span class="psy-admin-badge">نمونه</span>' : '' );
            printf( '<td>%s</td>', esc_html( $user ? $user->display_name : 'کاربر حذف‌شده' ) );
            printf( '<td>%s٪</td>', esc_html( psy_persian_digits( (int) round( (float) $result->normalized_score ) ) ) );
            printf( '<td>%s</td>', esc_html( $band ) );
            printf( '<td>%s</td>', esc_html( psy_jalali_date( $result->created_at ) ) );
            printf( '<td><a class="button button-small" href="%s">مشاهده گزارش</a></td>', esc_url( $url ) );
            echo '</tr>';
        }
        echo '</tbody></table>';

        $pages = (int) ceil( $total / $per_page );
        if ( $pages > 1 ) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            echo wp_kses_post( paginate_links( array(
                'base'      => add_query_arg( array( 'page' => self::PAGE, 'tab' => 'results', 'assessment_id' => $assessment_id, 'paged' => '%#%' ), admin_url( 'admin.php' ) ),
                'format'    => '',
                'prev_text' => 'قبلی',
                'next_text' => 'بعدی',
                'total'     => $pages,
                'current'   => $paged,
                'type'      => 'plain',
            ) ) );
            echo '</div></div>';
        }
    }

    /**
     * Render the gated clinical preview.
     *
     * @param int $result_id Result ID.
     */
    private static function render_preview( $result_id ) {
        if ( ! current_user_can( 'view_psy_sensitive_reports' ) ) {
            wp_die( 'مشاهده گزارش‌های کاربران فقط برای نقش‌های مجاز فعال است.' );
        }
        $result = PSY_Sessions_Repository::get_result( $result_id );
        if ( ! $result ) {
            echo '<div class="wrap"><div class="notice notice-error"><p>نتیجه موردنظر پیدا نشد.</p></div></div>';
            return;
        }
        if ( ! current_user_can( 'manage_psy_reports' ) && ! current_user_can( 'view_psy_sensitive_reports' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }

        PSY_Audit_Log::log( 'clinical_report_viewed', 'result', $result_id, array( 'user_id' => (int) $result->user_id, 'context' => 'admin' ) );
        $report = PSY_Report_Engine::get( $result_id );

        $back = add_query_arg( array( 'page' => self::PAGE, 'tab' => 'results' ), admin_url( 'admin.php' ) );
        echo '<div class="wrap psy-admin-wrap psy-admin-report-preview">';
        printf( '<a class="button" href="%s">بازگشت به فهرست نتایج</a>', esc_url( $back ) );
        echo '<p class="description">نمایش مدیریتی برای نقش مجاز. این مشاهده با شناسه کاربر شما در گزارش ممیزی ثبت شد.</p>';
        if ( is_wp_error( $report ) ) {
            echo '<div class="notice notice-error"><p>ساخت گزارش ممکن نشد.</p></div></div>';
            return;
        }
        PSY_Report_Renderer::render( $report, array(
            'print_mode'     => false,
            'pdf_url'        => '',
            'back_url'       => '',
            'clinical'       => true,
            'show_print_btn' => true,
            'in_admin'       => true,
        ) );
        echo '</div>';
    }

    /**
     * Render global report settings form.
     */
    private static function render_settings() {
        if ( ! current_user_can( 'manage_psy_reports' ) ) {
            wp_die( 'دسترسی به تنظیمات گزارش مجاز نیست.' );
        }
        $settings = PSY_Report_Engine::settings();
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-admin-form">
            <input type="hidden" name="action" value="psy_save_report_settings">
            <?php wp_nonce_field( 'psy_save_report_settings' ); ?>
            <p class="description">این متن‌ها پیش‌فرض همه گزارش‌ها هستند. متن اختصاصی هر آزمون در بخش «گزارش» همان آزمون قابل تنظیم است. از ادعای تشخیصی، درمانی یا وعده نتیجه قطعی استفاده نکنید.</p>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="psy-report-intro">مقدمه پیش‌فرض گزارش</label></th>
                    <td><textarea id="psy-report-intro" name="report_intro" rows="3" class="large-text"><?php echo esc_textarea( $settings['report_intro'] ); ?></textarea></td>
                </tr>
                <tr>
                    <th scope="row"><label for="psy-report-disclaimer">سلب مسئولیت</label></th>
                    <td><textarea id="psy-report-disclaimer" name="disclaimer" rows="4" class="large-text"><?php echo esc_textarea( $settings['disclaimer'] ); ?></textarea>
                    <p class="description">در همه گزارش‌ها نمایش داده می‌شود. صراحتاً بیان کنید که گزارش جایگزین ارزیابی تخصصی نیست.</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="psy-report-crisis">اطلاعیه شرایط بحرانی (اختیاری)</label></th>
                    <td><textarea id="psy-report-crisis" name="crisis_notice" rows="3" class="large-text"><?php echo esc_textarea( $settings['crisis_notice'] ); ?></textarea>
                    <p class="description">در صورت فعال‌بودن، در گزارش نمایش داده می‌شود. شماره‌های واقعی و تأییدشده خدمات اورژانس را وارد کنید؛ از شماره ساختگی استفاده نکنید.</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="psy-report-footer">یادداشت پایانی گزارش</label></th>
                    <td><input type="text" id="psy-report-footer" name="footer_note" class="large-text" value="<?php echo esc_attr( $settings['footer_note'] ); ?>"></td>
                </tr>
                <tr>
                    <th scope="row">دکمه دریافت PDF</th>
                    <td><label><input type="checkbox" name="show_print_button" value="1" <?php checked( $settings['show_print_button'] ); ?>> نمایش دکمه «دریافت نسخه PDF» در گزارش‌ها</label>
                    <p class="description">نسخه PDF از موتور چاپ مرورگر استفاده می‌کند تا متن فارسی و راست‌به‌چپ بدون به‌هم‌ریختگی حروف نمایش داده شود.</p></td>
                </tr>
            </table>
            <?php submit_button( 'ذخیره تنظیمات گزارش' ); ?>
        </form>
        <?php
    }

    /**
     * Save global report settings.
     */
    public static function save_settings() {
        if ( ! current_user_can( 'manage_psy_reports' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        check_admin_referer( 'psy_save_report_settings' );

        $old = PSY_Report_Engine::settings();
        $new = array(
            'report_intro'      => sanitize_textarea_field( wp_unslash( $_POST['report_intro'] ?? '' ) ),
            'disclaimer'        => sanitize_textarea_field( wp_unslash( $_POST['disclaimer'] ?? '' ) ),
            'crisis_notice'     => sanitize_textarea_field( wp_unslash( $_POST['crisis_notice'] ?? '' ) ),
            'footer_note'       => sanitize_text_field( wp_unslash( $_POST['footer_note'] ?? '' ) ),
            'show_print_button' => ! empty( $_POST['show_print_button'] ) ? 1 : 0,
        );
        if ( '' === trim( $new['disclaimer'] ) ) {
            $new['disclaimer'] = $old['disclaimer'];
        }
        update_option( 'psy_report_settings', $new );
        PSY_Audit_Log::log( 'report_settings_updated', 'settings', 0 );

        wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'tab' => 'settings', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }
}
