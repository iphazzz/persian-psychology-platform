<?php
/**
 * Plugin Name:       دعوت از همسر و گزارش مشترک زوجین
 * Plugin URI:        https://example.invalid/psychology-platform
 * Description:       دعوت‌نامه امن و زمان‌دار برای آزمون همسر، مدیریت رضایت دوطرفه و تولید گزارش تحلیلی مشترک بر پایه تنظیمات تأییدشده.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Psychology Platform Team
 * Text Domain:       psychology-couples
 * License:           GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PSY_COUPLES_VERSION', '1.0.0' );
define( 'PSY_COUPLES_FILE', __FILE__ );
define( 'PSY_COUPLES_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSY_COUPLES_URL', plugin_dir_url( __FILE__ ) );

require_once PSY_COUPLES_DIR . 'includes/class-psy-couples-install.php';
require_once PSY_COUPLES_DIR . 'includes/class-psy-couples-repository.php';
require_once PSY_COUPLES_DIR . 'includes/class-psy-couples-report-engine.php';
require_once PSY_COUPLES_DIR . 'includes/class-psy-couples-workflow.php';
require_once PSY_COUPLES_DIR . 'includes/class-psy-couples-frontend.php';

if ( is_admin() ) {
    require_once PSY_COUPLES_DIR . 'includes/class-psy-couples-admin.php';
}

register_activation_hook( __FILE__, array( 'PSY_Couples_Install', 'activate' ) );

/**
 * Couples plugin bootstrap.
 */
final class PSY_Couples_Plugin {

    /** @var self|null */
    private static $instance = null;

    /**
     * @return self
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'plugins_loaded', array( $this, 'init' ), 12 );
    }

    /**
     * Initialize once dependencies are loaded.
     */
    public function init() {
        PSY_Couples_Install::maybe_upgrade();

        if ( ! class_exists( 'PSY_Sessions_Repository' ) || ! class_exists( 'PSY_Report_Engine' ) ) {
            add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
            return;
        }

        PSY_Couples_Workflow::init();
        PSY_Couples_Frontend::init();

        if ( is_admin() ) {
            PSY_Couples_Admin::init();
        }

        add_filter( 'psy_privacy_erase_user', array( __CLASS__, 'privacy_erase' ) );
        add_filter( 'psy_privacy_export_user', array( __CLASS__, 'privacy_export' ), 10, 2 );
        add_action( 'psy_after_result_report', array( __CLASS__, 'after_individual_report' ), 10, 2 );

        do_action( 'psy_couples_loaded' );
    }

    /**
     * Remove couples data during a verified privacy erasure.
     *
     * @param int $user_id User ID.
     */
    public static function privacy_erase( $user_id ) {
        PSY_Couples_Repository::delete_user_data( absint( $user_id ) );
    }

    /**
     * Add couples invitations and reports to privacy exports.
     *
     * @param array $data    Export data.
     * @param int   $user_id User ID.
     * @return array
     */
    public static function privacy_export( $data, $user_id ) {
        $groups    = isset( $data['groups'] ) && is_array( $data['groups'] ) ? $data['groups'] : array();
        $couples   = PSY_Couples_Repository::get_couples_for_user( $user_id );
        $items     = array();
        foreach ( $couples as $couple ) {
            $other_id = ( (int) $couple->user_a === (int) $user_id ) ? (int) $couple->user_b : (int) $couple->user_a;
            $fields   = array(
                'آزمون'               => $couple->assessment_title,
                'وضعیت'               => PSY_Couples_Repository::status_label( $couple->status ),
                'تاریخ پذیرش دعوت'    => $couple->accepted_at ? psy_jalali_date( $couple->accepted_at, true ) : '',
                'تاریخ تکمیل'         => $couple->completed_at ? psy_jalali_date( $couple->completed_at, true ) : '',
                'نقش شما'             => (int) $couple->user_a === (int) $user_id ? 'سازنده دعوت' : 'پذیرنده دعوت',
            );
            unset( $other_id ); // Never export another participant's identity or data.
            $report = PSY_Couples_Repository::get_report_by_couple( (int) $couple->id );
            if ( $report ) {
                $body = json_decode( (string) $report->report_data, true );
                if ( is_array( $body ) ) {
                    if ( ! empty( $body['intro'] ) ) {
                        $fields['مقدمه گزارش مشترک'] = $body['intro'];
                    }
                    $section_labels = array(
                        'shared'      => 'نقاط اشتراک',
                        'differences' => 'تفاوت‌های ارتباطی',
                        'needs'       => 'نیازهای عاطفی',
                        'strengths'   => 'نقاط قوت رابطه',
                        'conflict'    => 'زمینه‌های احتمالی تعارض',
                        'patterns'    => 'الگوهای ارتباطی',
                    );
                    foreach ( (array) ( $body['sections'] ?? array() ) as $key => $section ) {
                        if ( is_array( $section ) && $section ) {
                            $fields[ $section_labels[ $key ] ?? ( 'بخش ' . $key ) ] = implode( '؛ ', array_map( 'sanitize_text_field', $section ) );
                        }
                    }
                }
            }
            $items[] = array(
                'group_id'    => 'psy-couples',
                'group_label' => 'دعوت‌ها و گزارش‌های مشترک زوجین',
                'item_id'     => 'psy-couple-' . (int) $couple->id,
                'data'        => self::format_fields( $fields ),
            );
        }
        if ( $items ) {
            $groups[] = array(
                'group_id'    => 'psy-couples',
                'group_label' => 'دعوت‌ها و گزارش‌های مشترک زوجین',
                'items'       => $items,
            );
        }
        $data['groups'] = $groups;
        return $data;
    }

    /**
     * Export helper.
     *
     * @param array $fields Fields.
     * @return array
     */
    private static function format_fields( $fields ) {
        $out = array();
        foreach ( $fields as $name => $value ) {
            $value = (string) $value;
            if ( '' !== $value ) {
                $out[] = array( 'name' => sanitize_text_field( (string) $name ), 'value' => sanitize_textarea_field( $value ) );
            }
        }
        return $out;
    }

    /**
     * Show a link back to the shared report after a partner completes the assessment.
     *
     * @param int   $result_id Result ID.
     * @param array $report    Report data.
     */
    public static function after_individual_report( $result_id, $report ) {
        if ( ! is_user_logged_in() ) {
            return;
        }
        $result = PSY_Sessions_Repository::get_result( (int) $result_id );
        if ( ! $result ) {
            return;
        }
        $session = PSY_Sessions_Repository::get( (int) $result->session_id );
        if ( ! $session || empty( $session->couple_id ) ) {
            return;
        }
        $couple = PSY_Couples_Repository::get_couple( (int) $session->couple_id );
        if ( ! $couple || ! in_array( (int) get_current_user_id(), array( (int) $couple->user_a, (int) $couple->user_b ), true ) ) {
            return;
        }
        $invitation = PSY_Couples_Repository::get( (int) $couple->invitation_id );
        if ( ! $invitation ) {
            return;
        }
        $url = psy_page_url( 'couples', array( 'psy_couple' => $invitation->uuid, 'psy_view' => 'report' ) );
        ?>
        <aside class="psy-couple-cta" aria-label="گزارش مشترک زوجین">
            <div>
                <strong>گزارش مشترک شما و همسرتان</strong>
                <p><?php echo esc_html( 'پس از تکمیل آزمون توسط هر دو نفر و با رضایت شما، گزارش تحلیلی مشترک در بخش «دعوت از همسر» آماده می‌شود.' ); ?></p>
            </div>
            <a class="psy-btn psy-btn--primary psy-btn--sm" href="<?php echo esc_url( $url ); ?>">مشاهده وضعیت و گزارش مشترک</a>
        </aside>
        <?php
    }

    /**
     * Dependency notice.
     */
    public function dependency_notice() {
        if ( current_user_can( 'activate_plugins' ) ) {
            echo '<div class="notice notice-error"><p>برای فعال‌شدن افزونه «دعوت از همسر و گزارش مشترک زوجین»، ابتدا افزونه‌های «ارزیابی‌های روان‌شناسی» و «گزارش‌های تحلیلی روان‌شناسی» را فعال کنید.</p></div>';
        }
    }
}

PSY_Couples_Plugin::instance();
