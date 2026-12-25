<?php
/**
 * Plugin Name:       ارزیابی‌های روان‌شناسی
 * Plugin URI:        https://example.invalid/psychology-platform
 * Description:       موتور ساخت آزمون‌های روان‌شناسی، پاسخ‌گویی مرحله‌ای، نمره‌دهی، تاریخچه، حریم خصوصی و دسترسی امن به پکیج‌های آموزشی.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Psychology Platform Team
 * Text Domain:       psychology-assessments
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PSY_ASSESSMENTS_VERSION', '1.0.0' );
define( 'PSY_ASSESSMENTS_FILE', __FILE__ );
define( 'PSY_ASSESSMENTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSY_ASSESSMENTS_URL', plugin_dir_url( __FILE__ ) );

require_once PSY_ASSESSMENTS_DIR . 'includes/helpers.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-install.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-capabilities.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-encryption.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-audit-log.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-consents.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-notifications.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-rate-limiter.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-jalali.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-icons.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-assessments-repository.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-sessions-repository.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-scoring-engine.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-session-service.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-woocommerce.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-secure-files.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-privacy.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-retention.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-frontend.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-rest-controller.php';
require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-demo-seeder.php';

PSY_Capabilities::init();

if ( is_admin() ) {
    require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-admin-builder.php';
    require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-admin.php';
}

register_activation_hook( __FILE__, array( 'PSY_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PSY_Retention', 'unschedule' ) );

/**
 * Main plugin bootstrap.
 */
final class PSY_Assessments_Plugin {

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
        add_action( 'plugins_loaded', array( $this, 'init' ), 5 );
    }

    /**
     * Initialize modules once all plugins are loaded.
     */
    public function init() {
        PSY_Install::maybe_upgrade();

        add_action( 'init', array( 'PSY_Assessments_Repository', 'register_taxonomy' ), 5 );

        PSY_Frontend::init();
        PSY_Rest_Controller::init();
        PSY_WooCommerce::init();
        PSY_Privacy::init();

        add_action( 'psy_retention_cleanup', array( 'PSY_Retention', 'run' ) );
        PSY_Retention::maybe_schedule();

        if ( is_admin() ) {
            PSY_Admin::init();
            PSY_Demo_Seeder::init();
        }

        /**
         * Fires after the assessment platform dependencies are available.
         */
        do_action( 'psy_assessments_loaded' );
    }
}

PSY_Assessments_Plugin::instance();
