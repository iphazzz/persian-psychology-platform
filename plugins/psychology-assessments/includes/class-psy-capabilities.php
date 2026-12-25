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
