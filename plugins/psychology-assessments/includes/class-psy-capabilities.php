<?php
/**
 * Roles and capabilities.
 *
 * Sensitive raw answers are intentionally not available to the standard
 * administrator role. Site owners must explicitly assign a privacy officer role.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Capabilities {

    const CLINICIAN_ROLE = 'psy_clinician';
    const PRIVACY_ROLE   = 'psy_privacy_officer';

    /**
     * Register capability filters.
     *
     * WordPress maps export_others_personal_data, erase_others_personal_data
     * and manage_privacy_options to manage_options. The privacy officer role
     * intentionally does not hold manage_options, so map those three checks to
     * its manage_psy_privacy capability instead.
     */
    public static function init() {
        add_filter( 'map_meta_cap', array( __CLASS__, 'map_privacy_caps' ), 10, 4 );
        add_filter( 'woocommerce_prevent_admin_access', array( __CLASS__, 'allow_staff_admin_access' ) );
    }

    /**
     * Keep platform staff roles able to open wp-admin screens.
     *
     * WooCommerce redirects wp-admin users without edit_posts (or shop
     * capabilities) to the My Account page. Clinicians and privacy officers
     * need wp-admin for the assessment builder, report previews and privacy
     * tools, so they are exempted from that lock-down.
     *
     * @param bool $prevent Whether WooCommerce should block wp-admin access.
     * @return bool
     */
    public static function allow_staff_admin_access( $prevent ) {
        if ( current_user_can( 'manage_psy_assessments' ) || current_user_can( 'manage_psy_reports' ) || current_user_can( 'view_psy_answers' ) ) {
            return false;
        }
        return $prevent;
    }

    /**
     * Allow the privacy officer role to use WordPress privacy tools.
     *
     * @param string[] $caps    Required primitive capabilities.
     * @param string   $cap     Capability being checked.
     * @param int      $user_id User ID.
     * @param array    $args    Extra arguments.
     * @return string[]
     */
    public static function map_privacy_caps( $caps, $cap, $user_id, $args ) {
        unset( $args );
        $privacy_caps = array( 'export_others_personal_data', 'erase_others_personal_data', 'manage_privacy_options' );
        if ( ! in_array( $cap, $privacy_caps, true ) ) {
            return $caps;
        }
        if ( user_can( (int) $user_id, 'manage_psy_privacy' ) ) {
            return array( 'manage_psy_privacy' );
        }
        return $caps;
    }

    /**
     * Register roles and baseline capabilities.
     */
    public static function install() {
        self::add_cap_to_role( 'administrator', 'manage_psy_assessments' );
        self::add_cap_to_role( 'administrator', 'manage_psy_reports' );
        self::add_cap_to_role( 'administrator', 'manage_psy_couples' );
        self::add_cap_to_role( 'administrator', 'manage_psy_settings' );

        add_role(
            self::CLINICIAN_ROLE,
            'کارشناس روان‌شناسی (مدیریت محتوا)',
            array(
                'read'                       => true,
                // Required for wp-admin access (WordPress menus and WooCommerce's
                // prevent_admin_access lock-down both check edit_posts).
                'edit_posts'                 => true,
                'manage_psy_assessments'     => true,
                'manage_psy_reports'         => true,
                'view_psy_sensitive_reports' => true,
            )
        );

        add_role(
            self::PRIVACY_ROLE,
            'مسئول حریم خصوصی و داده‌ها',
            array(
                'read'                       => true,
                // edit_posts is required by WordPress to display the Tools menu
                // where the personal data export/erase screens live.
                'edit_posts'                 => true,
                'view_psy_answers'           => true,
                'view_psy_audit_log'         => true,
                'export_psy_data'            => true,
                'manage_psy_privacy'         => true,
                'manage_psy_settings'        => true,
                // Needed to process data-subject requests in Tools → Export/Erase Personal Data.
                'export_others_personal_data' => true,
                'erase_others_personal_data'  => true,
                'manage_privacy_options'      => true,
            )
        );

        // Ensure capabilities survive upgrades if a role already exists.
        self::add_cap_to_role( self::CLINICIAN_ROLE, 'edit_posts' );
        self::add_cap_to_role( self::CLINICIAN_ROLE, 'manage_psy_assessments' );
        self::add_cap_to_role( self::CLINICIAN_ROLE, 'manage_psy_reports' );
        self::add_cap_to_role( self::CLINICIAN_ROLE, 'view_psy_sensitive_reports' );

        self::add_cap_to_role( self::PRIVACY_ROLE, 'edit_posts' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'view_psy_answers' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'view_psy_audit_log' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'export_psy_data' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'manage_psy_privacy' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'manage_psy_settings' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'export_others_personal_data' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'erase_others_personal_data' );
        self::add_cap_to_role( self::PRIVACY_ROLE, 'manage_privacy_options' );
    }

    /**
     * Add a capability to a role if the role exists.
     *
     * @param string $role Role slug.
     * @param string $cap  Capability.
     */
    public static function add_cap_to_role( $role, $cap ) {
        $object = get_role( $role );
        if ( $object && ! $object->has_cap( $cap ) ) {
            $object->add_cap( $cap );
        }
    }
}
