<?php
/**
 * Plugin Name:       گزارش‌های تحلیلی روان‌شناسی
 * Plugin URI:        https://example.invalid/psychology-platform
 * Description:       موتور گزارش قاعده‌محور برای نتایج آزمون‌ها؛ تفسیر، نقاط قوت، تمرین‌ها، پیشنهادها، نمودارها و نسخه چاپی/PDF فارسی.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Psychology Platform Team
 * Text Domain:       psychology-reports
 * License:           GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PSY_REPORTS_VERSION', '1.0.0' );
define( 'PSY_REPORTS_FILE', __FILE__ );
define( 'PSY_REPORTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSY_REPORTS_URL', plugin_dir_url( __FILE__ ) );

require_once PSY_REPORTS_DIR . 'includes/class-psy-report-engine.php';
require_once PSY_REPORTS_DIR . 'includes/class-psy-report-renderer.php';

if ( is_admin() ) {
    require_once PSY_REPORTS_DIR . 'includes/class-psy-report-admin.php';
}

/**
 * Reports plugin bootstrap.
 */
final class PSY_Reports_Plugin {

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
        add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
    }

    /**
     * Initialize when the assessments plugin is available.
     */
    public function init() {
        if ( ! class_exists( 'PSY_Assessments_Repository' ) ) {
            add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
            return;
        }

        add_action( 'psy_assessment_completed', array( $this, 'generate_for_completed_session' ), 10, 3 );
        add_action( 'psy_render_result_report', array( 'PSY_Report_Renderer', 'render_for_current_user' ), 10, 2 );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_filter( 'psy_privacy_export_user', array( $this, 'privacy_export' ), 10, 2 );
        add_filter( 'psy_privacy_erase_user', array( $this, 'privacy_erase' ), 10, 2 );
        add_filter( 'body_class', array( $this, 'body_class' ) );

        if ( is_admin() ) {
            PSY_Report_Admin::init();
        }
    }

    /**
     * Generate and freeze report data when a result is completed.
     *
     * @param object $session    Session.
     * @param array  $definition Definition.
     * @param int    $result_id  Result ID.
     */
    public function generate_for_completed_session( $session, $definition, $result_id ) {
        PSY_Report_Engine::build( (int) $result_id );
    }

    /**
     * Enqueue report styles only where app shortcodes or report query vars exist.
     */
    public function enqueue_assets() {
        if ( ! is_singular() ) {
            return;
        }
        $post = get_post();
        if ( ! $post ) {
            return;
        }
        $needs = has_shortcode( (string) $post->post_content, 'psy_assessment_app' )
            || has_shortcode( (string) $post->post_content, 'psy_results_history' )
            || has_shortcode( (string) $post->post_content, 'psy_couples_app' )
            || has_shortcode( (string) $post->post_content, 'psy_dashboard' )
            || isset( $_GET['psy_result'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            || isset( $_GET['psy_couple_report'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ( $needs ) {
            wp_enqueue_style( 'psy-reports', PSY_REPORTS_URL . 'assets/css/report.css', array(), PSY_REPORTS_VERSION );
            wp_enqueue_script( 'psy-reports', PSY_REPORTS_URL . 'assets/js/report.js', array(), PSY_REPORTS_VERSION, true );
        }
    }

    /**
     * Add report metadata to platform privacy export.
     *
     * @param array $data    Export data.
     * @param int   $user_id User ID.
     * @return array
     */
    public function privacy_export( $data, $user_id ) {
        $results = PSY_Sessions_Repository::get_user_results( $user_id, 200 );
        $data['reports'] = array();
        foreach ( $results as $result ) {
            $report = PSY_Report_Engine::get( (int) $result->id );
            if ( is_wp_error( $report ) || ! $report ) {
                continue;
            }
            $data['reports'][] = array(
                'result_id'      => (int) $result->id,
                'assessment'     => $report['assessment']['title'] ?? '',
                'date'           => $report['generated_at'] ?? $result->created_at,
                'band'           => $report['band']['label'] ?? '',
                'normalized'     => $report['score']['normalized'] ?? 0,
                'sections'       => $report['sections'] ?? array(),
            );
        }
        return $data;
    }

    /**
     * Report data is removed together with results by the assessments eraser.
     *
     * @param array $data    Export/erase summary.
     * @param int   $user_id User ID.
     * @return array
     */
    public function privacy_erase( $data, $user_id ) {
        $data['reports_removed'] = true;
        return $data;
    }

    /**
     * Add a body class for the dedicated print/PDF view.
     *
     * @param string[] $classes Body classes.
     * @return string[]
     */
    public function body_class( $classes ) {
        if ( isset( $_GET['psy_report_print'] ) && '1' === (string) $_GET['psy_report_print'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $classes[] = 'psy-report-print';
        }
        return $classes;
    }

    /**
     * Dependency notice.
     */
    public function dependency_notice() {
        if ( current_user_can( 'activate_plugins' ) ) {
            echo '<div class="notice notice-error"><p>برای فعال‌شدن افزونه «گزارش‌های تحلیلی روان‌شناسی»، ابتدا افزونه «ارزیابی‌های روان‌شناسی» را فعال کنید.</p></div>';
        }
    }
}

PSY_Reports_Plugin::instance();
