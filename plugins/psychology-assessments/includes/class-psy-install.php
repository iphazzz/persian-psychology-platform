<?php
/**
 * Installation and database migrations.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Install {

    const DB_VERSION = '1.0.0';

    /**
     * Plugin activation callback.
     */
    public static function activate() {
        self::install();
        PSY_Capabilities::install();
        PSY_Secure_Files::prepare_directory();

        if ( ! get_option( 'psy_currency_unit' ) ) {
            add_option( 'psy_currency_unit', 'toman' );
        }
        if ( false === get_option( 'psy_core_pages', false ) ) {
            add_option( 'psy_core_pages', array() );
        }
        if ( false === get_option( 'psy_retention_settings', false ) ) {
            add_option( 'psy_retention_settings', PSY_Retention::defaults() );
        }

        do_action( 'psy_assessments_activated' );
    }

    /**
     * Run migrations when the stored version is behind.
     */
    public static function maybe_upgrade() {
        $installed = get_option( 'psy_db_version' );
        if ( self::DB_VERSION !== $installed ) {
            self::install();
        }
    }

    /**
     * Create or update tables and options.
     */
    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $prefix  = $wpdb->prefix . 'psy_';

        $queries = array();

        $queries[] = "CREATE TABLE {$prefix}assessments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            slug VARCHAR(100) NOT NULL,
            title VARCHAR(255) NOT NULL,
            description LONGTEXT NULL,
            category_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            is_demo TINYINT(1) NOT NULL DEFAULT 0,
            estimated_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
            version INT UNSIGNED NOT NULL DEFAULT 0,
            settings LONGTEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug),
            KEY status (status),
            KEY category_id (category_id)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}assessment_versions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            assessment_id BIGINT UNSIGNED NOT NULL,
            version INT UNSIGNED NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'published',
            snapshot LONGTEXT NOT NULL,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            published_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY assessment_version (assessment_id,version),
            KEY assessment_status (assessment_id,status)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}questions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            assessment_id BIGINT UNSIGNED NOT NULL,
            question_key VARCHAR(64) NOT NULL,
            type VARCHAR(30) NOT NULL DEFAULT 'single_choice',
            prompt TEXT NOT NULL,
            help_text TEXT NULL,
            required TINYINT(1) NOT NULL DEFAULT 1,
            reverse_scored TINYINT(1) NOT NULL DEFAULT 0,
            dimension VARCHAR(64) NOT NULL DEFAULT 'general',
            weight DECIMAL(8,3) NOT NULL DEFAULT 1.000,
            sort_order INT NOT NULL DEFAULT 0,
            config LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY assessment_question_key (assessment_id,question_key),
            KEY assessment_sort (assessment_id,sort_order)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}options (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            question_id BIGINT UNSIGNED NOT NULL,
            option_key VARCHAR(64) NOT NULL,
            label VARCHAR(500) NOT NULL,
            value VARCHAR(100) NULL,
            score DECIMAL(10,3) NOT NULL DEFAULT 0.000,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            UNIQUE KEY question_option_key (question_id,option_key),
            KEY question_sort (question_id,sort_order)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}sessions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            uuid CHAR(36) NOT NULL,
            assessment_id BIGINT UNSIGNED NOT NULL,
            version_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            context VARCHAR(30) NOT NULL DEFAULT 'self',
            couple_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
            current_index INT UNSIGNED NOT NULL DEFAULT 0,
            started_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            completed_at DATETIME NULL DEFAULT NULL,
            ip_hash CHAR(64) NOT NULL DEFAULT '',
            user_agent_hash CHAR(64) NOT NULL DEFAULT '',
            PRIMARY KEY  (id),
            UNIQUE KEY uuid (uuid),
            KEY user_status (user_id,status),
            KEY assessment_id (assessment_id),
            KEY couple_id (couple_id)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}responses (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id BIGINT UNSIGNED NOT NULL,
            question_id BIGINT UNSIGNED NOT NULL,
            option_id BIGINT UNSIGNED NULL DEFAULT NULL,
            answer_text LONGTEXT NULL,
            score DECIMAL(12,3) NULL DEFAULT NULL,
            answered_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY session_question (session_id,question_id),
            KEY session_id (session_id)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}results (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            uuid CHAR(36) NOT NULL,
            session_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            assessment_id BIGINT UNSIGNED NOT NULL,
            version_id BIGINT UNSIGNED NOT NULL,
            total_score DECIMAL(12,3) NOT NULL DEFAULT 0.000,
            max_score DECIMAL(12,3) NOT NULL DEFAULT 0.000,
            min_score DECIMAL(12,3) NOT NULL DEFAULT 0.000,
            normalized_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            band_key VARCHAR(64) NOT NULL DEFAULT '',
            dimension_scores LONGTEXT NULL,
            report_data LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY session_id (session_id),
            UNIQUE KEY uuid (uuid),
            KEY user_assessment (user_id,assessment_id),
            KEY created_at (created_at)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}audit_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            actor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            action VARCHAR(80) NOT NULL,
            object_type VARCHAR(40) NOT NULL DEFAULT '',
            object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            meta LONGTEXT NULL,
            ip_hash CHAR(64) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY actor_id (actor_id),
            KEY action (action),
            KEY object_ref (object_type,object_id),
            KEY created_at (created_at)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}consents (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            purpose VARCHAR(60) NOT NULL,
            context_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            policy_version VARCHAR(20) NOT NULL DEFAULT '1.0',
            granted TINYINT(1) NOT NULL DEFAULT 0,
            granted_at DATETIME NULL DEFAULT NULL,
            revoked_at DATETIME NULL DEFAULT NULL,
            ip_hash CHAR(64) NOT NULL DEFAULT '',
            meta LONGTEXT NULL,
            PRIMARY KEY  (id),
            KEY user_purpose (user_id,purpose,context_id),
            KEY context_id (context_id)
        ) {$charset};";

        $queries[] = "CREATE TABLE {$prefix}notifications (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            type VARCHAR(40) NOT NULL DEFAULT '',
            title VARCHAR(255) NOT NULL,
            message TEXT NULL,
            url TEXT NULL,
            read_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY user_read (user_id,read_at),
            KEY created_at (created_at)
        ) {$charset};";

        foreach ( $queries as $sql ) {
            dbDelta( $sql );
        }

        update_option( 'psy_db_version', self::DB_VERSION );
        update_option( 'psy_platform_version', PSY_ASSESSMENTS_VERSION );
    }
}
