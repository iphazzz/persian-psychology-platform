<?php
/**
 * Couples tables and settings.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Couples_Install {

    const DB_VERSION = '1.0.0';
    const OPTION     = 'psy_couples_settings';

    /**
     * Activation.
     */
    public static function activate() {
        self::install();
        if ( class_exists( 'PSY_Capabilities' ) ) {
            PSY_Capabilities::add_cap_to_role( 'administrator', 'manage_psy_couples' );
        }
        if ( false === get_option( self::OPTION, false ) ) {
            add_option( self::OPTION, self::default_settings() );
        }
    }

    /**
     * Run schema upgrade when needed.
     */
    public static function maybe_upgrade() {
        if ( self::DB_VERSION !== get_option( 'psy_couples_db_version' ) ) {
            self::install();
        }
    }

    /**
     * Default couples settings.
     *
     * @return array
     */
    public static function default_settings() {
        return array(
            'expiry_days' => 7,
            'policy_version' => '1.0',
            'consent_text' => 'با پذیرش این دعوت، تأیید می‌کنم که آزمون را با همان نسخه‌ای که همسرم انجام داده تکمیل می‌کنم و موافقم نتیجه امتیازهای من و همسرم به‌صورت خلاصه و مقایسه‌ای، فقط برای تولید گزارش مشترک و فقط برای دو نفر ما استفاده شود. پاسخ‌های خام من در گزارش مشترک نمایش داده نمی‌شود. می‌دانم که هر زمان بخواهم می‌توانم با لغو اشتراک‌گذاری، گزارش مشترک را برای هر دو نفر غیرفعال کنم.',
            'report_intro' => 'این گزارش حاصل کنار هم گذاشتن دو خودارزیابی است. هدف آن قضاوت درباره رابطه یا پیش‌بینی آینده آن نیست؛ بلکه ایجاد زبانی مشترک برای گفت‌وگویی محترمانه درباره شباهت‌ها و تفاوت‌هاست.',
            'disclaimer' => 'این گزارش یک ابزار آموزشی برای گفت‌وگوی سازنده است و جایگزین مشاوره زوجین، تشخیص یا درمان تخصصی نیست. هیچ امتیاز سازگاری یا پیش‌بینی قطعی برای رابطه ارائه نمی‌شود. در صورت تجربه تنش پایدار یا ناامنی، از یک متخصص واجد صلاحیت کمک بگیرید.',
            'footer_note' => '',
            'default_package_ids' => array(),
        );
    }

    /**
     * Create or update tables.
     */
    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $prefix  = $wpdb->prefix . 'psy_';

        $queries = array();

        $queries[] = "CREATE TABLE {$prefix}invitations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            uuid CHAR(36) NOT NULL,
            creator_id BIGINT UNSIGNED NOT NULL,
            assessment_id BIGINT UNSIGNED NOT NULL,
            version_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            result_id BIGINT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL,
            token_enc TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            expires_at DATETIME NOT NULL,
            accepted_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            accepted_at DATETIME NULL DEFAULT NULL,
            couple_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            policy_version VARCHAR(20) NOT NULL DEFAULT '1.0',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            revoked_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY uuid (uuid),
            UNIQUE KEY token_hash (token_hash),
            KEY creator_status (creator_id,status),
            KEY accepted_by (accepted_by),
            KEY result_id (result_id),
            KEY couple_id (couple_id)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}couples (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            invitation_id BIGINT UNSIGNED NOT NULL,
            user_a BIGINT UNSIGNED NOT NULL,
            user_b BIGINT UNSIGNED NOT NULL,
            assessment_id BIGINT UNSIGNED NOT NULL,
            result_a BIGINT UNSIGNED NOT NULL DEFAULT 0,
            result_b BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(24) NOT NULL DEFAULT 'in_progress',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            completed_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY invitation_id (invitation_id),
            KEY user_a (user_a),
            KEY user_b (user_b),
            KEY assessment_id (assessment_id),
            KEY status (status)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}couple_reports (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            couple_id BIGINT UNSIGNED NOT NULL,
            report_data LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY couple_id (couple_id)
        ) {$charset};";

        foreach ( $queries as $sql ) {
            dbDelta( $sql );
        }

        update_option( 'psy_couples_db_version', self::DB_VERSION );

        if ( false === get_option( self::OPTION, false ) ) {
            add_option( self::OPTION, self::default_settings() );
        }
    }
}
