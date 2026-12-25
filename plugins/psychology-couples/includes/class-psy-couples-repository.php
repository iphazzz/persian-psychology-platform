<?php
/**
 * Couples invitation, consent, couple and report persistence.
 *
 * @package PsychologyCouples
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Couples_Repository {

    const PURPOSE_SHARE = 'couples_share_report';

    /**
     * Table helper.
     *
     * @param string $name invitations|couples|couple_reports.
     * @return string
     */
    private static function table( $name ) {
        global $wpdb;
        return $wpdb->prefix . 'psy_' . $name;
    }

    /**
     * Sanitized plugin settings merged with defaults.
     *
     * @return array
     */
    public static function settings() {
        $defaults = PSY_Couples_Install::default_settings();
        $saved    = get_option( PSY_Couples_Install::OPTION, array() );
        $saved    = is_array( $saved ) ? $saved : array();
        $settings = wp_parse_args( $saved, $defaults );
        $settings['expiry_days'] = max( 1, min( 60, absint( $settings['expiry_days'] ) ) );
        $settings['policy_version'] = self::sanitize_version( $settings['policy_version'] );
        $settings['default_package_ids'] = array_values( array_filter( array_map( 'absint', (array) $settings['default_package_ids'] ) ) );
        return $settings;
    }

    /**
     * Sanitize a policy version string.
     *
     * @param string $version Version.
     * @return string
     */
    public static function sanitize_version( $version ) {
        $version = preg_replace( '/[^A-Za-z0-9._-]/', '', (string) $version );
        return '' !== $version ? substr( $version, 0, 20 ) : '1.0';
    }

    /**
     * Create a partner invitation after verifying ownership and eligibility.
     *
     * @param int $creator_id Creator user ID.
     * @param int $result_id  Creator's completed result ID.
     * @return object|WP_Error Invitation row.
     */
    public static function create_invitation( $creator_id, $result_id ) {
        global $wpdb;
        $creator_id = absint( $creator_id );
        $result_id  = absint( $result_id );

        $result = PSY_Sessions_Repository::get_owned_result( $result_id, $creator_id );
        if ( ! $result ) {
            return new WP_Error( 'psy_couple_result_missing', 'نتیجه انتخاب‌شده برای حساب شما پیدا نشد.' );
        }
        $session = PSY_Sessions_Repository::get( (int) $result->session_id );
        if ( ! $session || 'self' !== $session->context || ! empty( $session->couple_id ) ) {
            return new WP_Error( 'psy_couple_result_used', 'این نتیجه در یک آزمون مشترک استفاده شده و برای ساخت دعوت‌نامه تازه مناسب نیست.' );
        }
        $definition = PSY_Assessments_Repository::get_version_definition( (int) $result->version_id );
        if ( is_wp_error( $definition ) ) {
            return new WP_Error( 'psy_couple_definition', 'نسخه آزمون این نتیجه در دسترس نیست.' );
        }
        if ( empty( $definition['settings']['couples']['enabled'] ) ) {
            return new WP_Error( 'psy_couple_not_enabled', 'این آزمون قابلیت دعوت از همسر و گزارش مشترک ندارد.' );
        }

        $existing = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT id FROM ' . self::table( 'invitations' ) . " WHERE result_id = %d AND status IN ('pending','accepted','completed') LIMIT 1",
                $result_id
            )
        );
        if ( $existing ) {
            return new WP_Error( 'psy_couple_exists', 'برای این نتیجه قبلاً دعوت‌نامه یا گزارش مشترک ساخته شده است.' );
        }
        $creator_active = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT id FROM ' . self::table( 'invitations' ) . " WHERE creator_id = %d AND assessment_id = %d AND status IN ('pending','accepted','completed') LIMIT 1",
                $creator_id,
                (int) $result->assessment_id
            )
        );
        if ( $creator_active ) {
            return new WP_Error( 'psy_couple_creator_active', 'شما برای این آزمون یک دعوت‌نامه فعال یا گزارش مشترک دارید. برای دعوت تازه، ابتدا وضعیت دعوت فعلی را بررسی کنید یا آن را لغو کنید.' );
        }
        $creator_in_couple = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT id FROM ' . self::table( 'couples' ) . " WHERE assessment_id = %d AND (user_a = %d OR user_b = %d) AND status IN ('in_progress','awaiting_partner') LIMIT 1",
                (int) $result->assessment_id,
                $creator_id,
                $creator_id
            )
        );
        if ( $creator_in_couple ) {
            return new WP_Error( 'psy_couple_creator_active', 'شما هم‌اکنون در یک آزمون مشترک فعال برای این آزمون هستید. ابتدا آن را تکمیل یا لغو کنید.' );
        }
        $existing_couple = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT id FROM ' . self::table( 'couples' ) . " WHERE (result_a = %d OR result_b = %d) AND status IN ('in_progress','awaiting_partner','completed') LIMIT 1",
                $result_id,
                $result_id
            )
        );
        if ( $existing_couple ) {
            return new WP_Error( 'psy_couple_exists', 'این نتیجه در یک رابطه مشترک فعال یا تکمیل‌شده استفاده شده است.' );
        }

        $token = PSY_Encryption::generate_token();
        $enc   = PSY_Encryption::encrypt( $token, 'invite-token' );
        if ( '' === $enc ) {
            return new WP_Error( 'psy_couple_encryption', 'رمزگذاری امن دعوت‌نامه در حال حاضر در دسترس نیست. وجود افزونه OpenSSL را بررسی کنید.' );
        }

        $settings = self::settings();
        $now      = psy_now_mysql();
        $expires  = wp_date( 'Y-m-d H:i:s', time() + ( (int) $settings['expiry_days'] * DAY_IN_SECONDS ), wp_timezone() );
        $uuid     = wp_generate_uuid4();

        $ok = $wpdb->insert(
            self::table( 'invitations' ),
            array(
                'uuid'           => $uuid,
                'creator_id'     => $creator_id,
                'assessment_id'  => (int) $result->assessment_id,
                'version_id'     => (int) $result->version_id,
                'result_id'      => $result_id,
                'token_hash'     => PSY_Encryption::hash_token( $token ),
                'token_enc'      => $enc,
                'status'         => 'pending',
                'expires_at'     => $expires,
                'accepted_by'    => 0,
                'accepted_at'    => null,
                'couple_id'      => 0,
                'policy_version' => $settings['policy_version'],
                'created_at'     => $now,
                'updated_at'     => $now,
                'revoked_at'     => null,
            ),
            array( '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s' )
        );
        if ( ! $ok ) {
            return new WP_Error( 'psy_couple_db', 'ذخیره دعوت‌نامه ممکن نشد.' );
        }
        $invitation_id = (int) $wpdb->insert_id;

        $consent_id = PSY_Consents::record( $creator_id, self::PURPOSE_SHARE, true, $invitation_id, $settings['policy_version'], array(
            'role'          => 'creator',
            'assessment_id' => (int) $result->assessment_id,
        ) );
        if ( ! $consent_id ) {
            $wpdb->delete( self::table( 'invitations' ), array( 'id' => $invitation_id ), array( '%d' ) );
            return new WP_Error( 'psy_couple_consent', 'ثبت رضایت سازنده دعوت ممکن نشد.' );
        }

        PSY_Audit_Log::log( 'couples_invitation_created', 'invitation', $invitation_id, array(
            'assessment_id' => (int) $result->assessment_id,
            'expires_at'    => $expires,
        ) );

        return self::get( $invitation_id );
    }

    /**
     * Fetch invitation by ID.
     *
     * @param int $id Invitation ID.
     * @return object|null
     */
    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'invitations' ) . ' WHERE id = %d', absint( $id ) ) );
    }

    /**
     * Fetch invitation by public UUID.
     *
     * @param string $uuid UUID.
     * @return object|null
     */
    public static function get_by_uuid( $uuid ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'invitations' ) . ' WHERE uuid = %s', sanitize_text_field( $uuid ) ) );
        return $row ? self::maybe_expire( $row ) : null;
    }

    /**
     * Look up an invitation by plaintext token without storing the token.
     *
     * @param string $token 48-char hex token.
     * @return object|null
     */
    public static function get_by_token( $token ) {
        global $wpdb;
        $token = strtolower( trim( (string) $token ) );
        if ( ! preg_match( '/^[a-f0-9]{48}$/', $token ) ) {
            return null;
        }
        $row = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM ' . self::table( 'invitations' ) . ' WHERE token_hash = %s', PSY_Encryption::hash_token( $token ) )
        );
        return $row ? self::maybe_expire( $row ) : null;
    }

    /**
     * Expire a pending invitation whose deadline passed.
     *
     * @param object $invitation Invitation row.
     * @return object
     */
    public static function maybe_expire( $invitation ) {
        global $wpdb;
        if ( 'pending' === $invitation->status && $invitation->expires_at <= psy_now_mysql() ) {
            $wpdb->update(
                self::table( 'invitations' ),
                array( 'status' => 'expired', 'updated_at' => psy_now_mysql() ),
                array( 'id' => (int) $invitation->id, 'status' => 'pending' ),
                array( '%s', '%s' ),
                array( '%d', '%s' )
            );
            $invitation->status = 'expired';
            PSY_Audit_Log::log( 'couples_invitation_expired', 'invitation', (int) $invitation->id );
        }
        return $invitation;
    }

    /**
     * Recover the plaintext invitation token for the creator's copy button.
     *
     * @param object $invitation Invitation row.
     * @return string Token or empty string.
     */
    public static function decrypt_token( $invitation ) {
        if ( ! $invitation || empty( $invitation->token_enc ) ) {
            return '';
        }
        return PSY_Encryption::decrypt( (string) $invitation->token_enc, 'invite-token' );
    }

    /**
     * Build the public invitation URL.
     *
     * @param object $invitation Invitation row.
     * @return string Empty string when the token cannot be decrypted.
     */
    public static function invitation_url( $invitation ) {
        $token = self::decrypt_token( $invitation );
        if ( '' === $token ) {
            return '';
        }
        return psy_page_url( 'couples', array( 'psy_invite' => $token ) );
    }

    /**
     * Latest active invitation for a result.
     *
     * @param int $result_id Result ID.
     * @return object|null
     */
    public static function get_active_for_result( $result_id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . self::table( 'invitations' ) . " WHERE result_id = %d AND status IN ('pending','accepted','completed') ORDER BY id DESC LIMIT 1",
                absint( $result_id )
            )
        );
    }

    /**
     * Atomically accept an invitation, create the couple and record partner consent.
     *
     * @param int    $invitation_id Invitation ID.
     * @param int    $partner_id    Accepting user ID.
     * @param string $policy_version Policy version shown.
     * @return int|WP_Error New couple ID.
     */
    public static function accept_atomic( $invitation_id, $partner_id, $policy_version ) {
        global $wpdb;
        $invitation_id = absint( $invitation_id );
        $partner_id    = absint( $partner_id );
        $now           = psy_now_mysql();

        $wpdb->query( 'START TRANSACTION' );
        try {
            $invite = $wpdb->get_row(
                $wpdb->prepare( 'SELECT * FROM ' . self::table( 'invitations' ) . ' WHERE id = %d FOR UPDATE', $invitation_id )
            );
            if ( ! $invite || 'pending' !== $invite->status || (int) $invite->accepted_by > 0 ) {
                throw new RuntimeException( 'not_pending' );
            }
            if ( $invite->expires_at <= $now ) {
                throw new RuntimeException( 'expired' );
            }
            if ( (int) $invite->creator_id === $partner_id ) {
                throw new RuntimeException( 'self' );
            }

            $conflict = $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT id FROM ' . self::table( 'couples' ) . " WHERE assessment_id = %d AND status IN ('in_progress','awaiting_partner') AND (user_a IN (%d,%d) OR user_b IN (%d,%d)) LIMIT 1",
                    (int) $invite->assessment_id,
                    $partner_id,
                    (int) $invite->creator_id,
                    $partner_id,
                    (int) $invite->creator_id
                )
            );
            if ( $conflict ) {
                throw new RuntimeException( 'existing_couple' );
            }

            $inserted = $wpdb->insert(
                self::table( 'couples' ),
                array(
                    'invitation_id' => $invitation_id,
                    'user_a'        => (int) $invite->creator_id,
                    'user_b'        => $partner_id,
                    'assessment_id' => (int) $invite->assessment_id,
                    'result_a'      => (int) $invite->result_id,
                    'result_b'      => 0,
                    'status'        => 'in_progress',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                    'completed_at'  => null,
                ),
                array( '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
            );
            if ( ! $inserted ) {
                throw new RuntimeException( 'couple_insert' );
            }
            $couple_id = (int) $wpdb->insert_id;

            $updated = $wpdb->update(
                self::table( 'invitations' ),
                array(
                    'status'      => 'accepted',
                    'accepted_by' => $partner_id,
                    'accepted_at' => $now,
                    'couple_id'   => $couple_id,
                    'updated_at'  => $now,
                ),
                array( 'id' => $invitation_id, 'status' => 'pending' ),
                array( '%s', '%d', '%s', '%d', '%s' ),
                array( '%d', '%s' )
            );
            if ( ! $updated ) {
                throw new RuntimeException( 'invite_update' );
            }

            $consent_id = PSY_Consents::record( $partner_id, self::PURPOSE_SHARE, true, $invitation_id, self::sanitize_version( $policy_version ), array(
                'role'          => 'partner',
                'assessment_id' => (int) $invite->assessment_id,
            ) );
            if ( ! $consent_id ) {
                throw new RuntimeException( 'consent' );
            }

            $wpdb->query( 'COMMIT' );
        } catch ( Exception $e ) {
            $wpdb->query( 'ROLLBACK' );
            $code = $e->getMessage();
            if ( 'existing_couple' === $code ) {
                return new WP_Error( 'psy_couple_conflict', 'برای این آزمون یک رابطه مشترک فعال وجود دارد. ابتدا وضعیت آن را بررسی کنید.' );
            }
            if ( 'self' === $code ) {
                return new WP_Error( 'psy_couple_self', 'نمی‌توانید دعوت‌نامه خودتان را بپذیرید.' );
            }
            if ( 'expired' === $code ) {
                if ( $invite ) {
                    $wpdb->update( self::table( 'invitations' ), array( 'status' => 'expired', 'updated_at' => $now ), array( 'id' => $invitation_id ), array( '%s', '%s' ), array( '%d' ) );
                }
                return new WP_Error( 'psy_couple_expired', 'مهلت این دعوت‌نامه به پایان رسیده است.' );
            }
            return new WP_Error( 'psy_couple_accept_failed', 'پذیرش دعوت‌نامه ممکن نشد. ممکن است پیش‌تر پذیرفته شده باشد.' );
        }

        PSY_Audit_Log::log( 'couples_invitation_accepted', 'couple', $couple_id, array(
            'invitation_id' => $invitation_id,
            'assessment_id' => (int) $invite->assessment_id,
        ) );
        return $couple_id;
    }

    /**
     * Fetch a couple.
     *
     * @param int $id Couple ID.
     * @return object|null
     */
    public static function get_couple( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'couples' ) . ' WHERE id = %d', absint( $id ) ) );
    }

    /**
     * Fetch a couple by invitation ID.
     *
     * @param int $invitation_id Invitation ID.
     * @return object|null
     */
    public static function get_couple_by_invitation( $invitation_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'couples' ) . ' WHERE invitation_id = %d', absint( $invitation_id ) ) );
    }

    /**
     * Active or completed couple whose creator result is this ID.
     *
     * @param int $result_id Result ID.
     * @return object|null
     */
    public static function get_couple_by_result_a( $result_id ) {
        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . self::table( 'couples' ) . " WHERE result_a = %d AND status IN ('in_progress','awaiting_partner','completed') ORDER BY id DESC LIMIT 1",
                absint( $result_id )
            )
        );
    }

    /**
     * Update partner result reference.
     *
     * @param int $couple_id Couple ID.
     * @param int $result_id Partner result ID.
     * @return bool
     */
    public static function set_partner_result( $couple_id, $result_id ) {
        global $wpdb;
        return false !== $wpdb->update(
            self::table( 'couples' ),
            array( 'result_b' => absint( $result_id ), 'updated_at' => psy_now_mysql() ),
            array( 'id' => absint( $couple_id ) ),
            array( '%d', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Store the completed shared report and transition statuses atomically.
     *
     * @param int   $couple_id   Couple ID.
     * @param array $report_data Report payload.
     * @return true|WP_Error
     */
    public static function store_completed_report( $couple_id, $report_data ) {
        global $wpdb;
        $couple = self::get_couple( $couple_id );
        if ( ! $couple ) {
            return new WP_Error( 'psy_couple_missing', 'پرونده مشترک پیدا نشد.' );
        }
        $json = wp_json_encode( $report_data );
        if ( false === $json ) {
            return new WP_Error( 'psy_couple_report_json', 'تولید داده گزارش مشترک ممکن نشد.' );
        }
        $now = psy_now_mysql();
        $wpdb->query( 'START TRANSACTION' );
        try {
            $existing = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table( 'couple_reports' ) . ' WHERE couple_id = %d', absint( $couple_id ) ) );
            if ( ! $existing ) {
                $inserted = $wpdb->insert(
                    self::table( 'couple_reports' ),
                    array( 'couple_id' => absint( $couple_id ), 'report_data' => $json, 'created_at' => $now ),
                    array( '%d', '%s', '%s' )
                );
                if ( ! $inserted ) {
                    throw new RuntimeException( 'report_insert' );
                }
            }
            $wpdb->update(
                self::table( 'couples' ),
                array( 'status' => 'completed', 'completed_at' => $now, 'updated_at' => $now ),
                array( 'id' => absint( $couple_id ) ),
                array( '%s', '%s', '%s' ),
                array( '%d' )
            );
            $wpdb->update(
                self::table( 'invitations' ),
                array( 'status' => 'completed', 'updated_at' => $now ),
                array( 'id' => (int) $couple->invitation_id ),
                array( '%s', '%s' ),
                array( '%d' )
            );
            $wpdb->query( 'COMMIT' );
        } catch ( Exception $e ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'psy_couple_report_store', 'ذخیره گزارش مشترک ممکن نشد.' );
        }
        return true;
    }

    /**
     * Load a couple's shared report row.
     *
     * @param int $couple_id Couple ID.
     * @return object|null
     */
    public static function get_report_by_couple( $couple_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'couple_reports' ) . ' WHERE couple_id = %d', absint( $couple_id ) ) );
    }

    /**
     * Invitations created by a user.
     *
     * @param int $user_id User ID.
     * @return array<int, object>
     */
    public static function get_invitations_for_creator( $user_id ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT i.*, a.title AS assessment_title, a.is_demo
                 FROM ' . self::table( 'invitations' ) . ' i
                 LEFT JOIN ' . $wpdb->prefix . 'psy_assessments a ON a.id = i.assessment_id
                 WHERE i.creator_id = %d ORDER BY i.id DESC',
                absint( $user_id )
            )
        );
    }

    /**
     * Couples in which the user is either participant.
     *
     * @param int $user_id User ID.
     * @return array<int, object>
     */
    public static function get_couples_for_user( $user_id ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT c.*, i.uuid AS invitation_uuid, i.accepted_at, i.expires_at, a.title AS assessment_title, a.is_demo
                 FROM ' . self::table( 'couples' ) . ' c
                 INNER JOIN ' . self::table( 'invitations' ) . ' i ON i.id = c.invitation_id
                 LEFT JOIN ' . $wpdb->prefix . 'psy_assessments a ON a.id = c.assessment_id
                 WHERE c.user_a = %d OR c.user_b = %d
                 ORDER BY c.id DESC',
                absint( $user_id ),
                absint( $user_id )
            )
        );
    }

    /**
     * Couples in which the user accepted the creator's invitation.
     *
     * @param int $user_id User ID.
     * @return array<int, object>
     */
    public static function get_couples_for_partner( $user_id ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT c.*, i.uuid AS invitation_uuid, i.accepted_at, i.expires_at, a.title AS assessment_title, a.is_demo
                 FROM ' . self::table( 'couples' ) . ' c
                 INNER JOIN ' . self::table( 'invitations' ) . ' i ON i.id = c.invitation_id
                 LEFT JOIN ' . $wpdb->prefix . 'psy_assessments a ON a.id = c.assessment_id
                 WHERE c.user_b = %d ORDER BY c.id DESC',
                absint( $user_id )
            )
        );
    }

    /**
     * Admin list of couples.
     *
     * @param int $limit  Limit.
     * @param int $offset Offset.
     * @return array<int, object>
     */
    public static function query_couples_admin( $limit = 30, $offset = 0 ) {
        global $wpdb;
        return (array) $wpdb->get_results(
            $wpdb->prepare(
                'SELECT c.*, i.uuid AS invitation_uuid, i.status AS invitation_status, i.result_id AS result_a_invite, i.accepted_at, a.title AS assessment_title, a.is_demo
                 FROM ' . self::table( 'couples' ) . ' c
                 INNER JOIN ' . self::table( 'invitations' ) . ' i ON i.id = c.invitation_id
                 LEFT JOIN ' . $wpdb->prefix . 'psy_assessments a ON a.id = c.assessment_id
                 ORDER BY c.id DESC LIMIT %d OFFSET %d',
                min( 200, max( 1, (int) $limit ) ),
                max( 0, (int) $offset )
            )
        );
    }

    /**
     * Count couples.
     *
     * @return int
     */
    public static function count_couples_admin() {
        global $wpdb;
        return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table( 'couples' ) );
    }

    /**
     * Revoke a pending invitation by its creator.
     *
     * @param object $invitation Invitation.
     * @param int    $actor_id   Actor ID.
     * @return true|WP_Error
     */
    public static function revoke_pending( $invitation, $actor_id ) {
        global $wpdb;
        if ( ! $invitation || (int) $invitation->creator_id !== absint( $actor_id ) ) {
            return new WP_Error( 'psy_couple_forbidden', 'لغو این دعوت‌نامه مجاز نیست.' );
        }
        if ( 'pending' !== $invitation->status ) {
            return new WP_Error( 'psy_couple_not_pending', 'فقط دعوت‌نامه در انتظار پذیرش را می‌توان لغو کرد. برای توقف آزمون مشترک، اشتراک‌گذاری گزارش را لغو کنید.' );
        }
        $now = psy_now_mysql();
        $wpdb->update(
            self::table( 'invitations' ),
            array( 'status' => 'revoked', 'revoked_at' => $now, 'updated_at' => $now ),
            array( 'id' => (int) $invitation->id, 'status' => 'pending' ),
            array( '%s', '%s', '%s' ),
            array( '%d', '%s' )
        );
        PSY_Consents::record( $actor_id, self::PURPOSE_SHARE, false, (int) $invitation->id, $invitation->policy_version, array( 'reason' => 'invitation_revoked' ) );
        PSY_Audit_Log::log( 'couples_invitation_revoked', 'invitation', (int) $invitation->id );
        return true;
    }

    /**
     * Withdraw sharing of a completed or active couple.
     *
     * Deletes the shared report and revokes the relationship for both people.
     * Individual reports and responses stay with their owners.
     *
     * @param object $couple     Couple.
     * @param object $invitation Invitation.
     * @param int    $actor_id   Actor ID.
     * @return array|WP_Error Other participant ID.
     */
    public static function withdraw_shared( $couple, $invitation, $actor_id ) {
        global $wpdb;
        $actor_id = absint( $actor_id );
        if ( ! $couple || ! $invitation || ! in_array( $actor_id, array( (int) $couple->user_a, (int) $couple->user_b ), true ) ) {
            return new WP_Error( 'psy_couple_forbidden', 'این عملیات برای حساب شما مجاز نیست.' );
        }

        $other_id = ( (int) $couple->user_a === $actor_id ) ? (int) $couple->user_b : (int) $couple->user_a;
        $now      = psy_now_mysql();
        $wpdb->query( 'START TRANSACTION' );
        try {
            $wpdb->delete( self::table( 'couple_reports' ), array( 'couple_id' => (int) $couple->id ), array( '%d' ) );
            $wpdb->update(
                self::table( 'couples' ),
                array( 'status' => 'revoked', 'updated_at' => $now ),
                array( 'id' => (int) $couple->id ),
                array( '%s', '%s' ),
                array( '%d' )
            );
            $wpdb->update(
                self::table( 'invitations' ),
                array( 'status' => 'revoked', 'revoked_at' => $now, 'updated_at' => $now ),
                array( 'id' => (int) $invitation->id ),
                array( '%s', '%s', '%s' ),
                array( '%d' )
            );
            $wpdb->query( 'COMMIT' );
        } catch ( Exception $e ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'psy_couple_withdraw_failed', 'لغو اشتراک‌گذاری ممکن نشد.' );
        }

        PSY_Consents::record( $actor_id, self::PURPOSE_SHARE, false, (int) $invitation->id, $invitation->policy_version, array(
            'reason' => 'shared_report_withdrawn',
            'role'   => 'withdrawing_participant',
        ) );
        // The shared report no longer exists, so the other participant's consent
        // for this specific shared use is closed as well (their individual data
        // and other consents are untouched).
        PSY_Consents::record( $other_id, self::PURPOSE_SHARE, false, (int) $invitation->id, $invitation->policy_version, array(
            'reason'          => 'shared_report_withdrawn_by_other',
            'withdrawn_by_id' => $actor_id,
        ) );
        PSY_Audit_Log::log( 'couples_consent_withdrawn', 'couple', (int) $couple->id, array( 'invitation_id' => (int) $invitation->id ) );
        return array( 'other_user_id' => $other_id );
    }

    /**
     * Persian label for couple statuses.
     *
     * @param string $status Status.
     * @return string
     */
    public static function status_label( $status ) {
        $map = array(
            'in_progress'      => 'در حال انجام آزمون همسر',
            'awaiting_partner' => 'در انتظار همسر',
            'completed'        => 'گزارش مشترک آماده است',
            'revoked'          => 'لغو شده',
        );
        return $map[ $status ] ?? 'نامشخص';
    }

    /**
     * Persian label for invitation statuses.
     *
     * @param string $status Status.
     * @return string
     */
    public static function invitation_status_label( $status ) {
        $map = array(
            'pending'   => 'در انتظار پذیرش همسر',
            'accepted'  => 'پذیرفته‌شده — آزمون همسر در جریان است',
            'completed' => 'تکمیل‌شده',
            'expired'   => 'منقضی‌شده',
            'revoked'   => 'لغو‌شده',
        );
        return $map[ $status ] ?? 'نامشخص';
    }

    /**
     * Stable CSS modifier for a status.
     *
     * @param string $status Status.
     * @return string
     */
    public static function status_class( $status ) {
        $map = array(
            'pending'     => 'waiting',
            'accepted'    => 'active',
            'in_progress' => 'active',
            'completed'   => 'done',
            'expired'     => 'muted',
            'revoked'     => 'muted',
        );
        return $map[ $status ] ?? 'muted';
    }

    /**
     * Erase couples data for a user.
     *
     * @param int $user_id User ID.
     */
    public static function delete_user_data( $user_id ) {
        global $wpdb;
        $user_id = absint( $user_id );
        $now     = psy_now_mysql();

        $couples = (array) $wpdb->get_results(
            $wpdb->prepare( 'SELECT id, invitation_id FROM ' . self::table( 'couples' ) . ' WHERE user_a = %d OR user_b = %d', $user_id, $user_id )
        );
        if ( $couples ) {
            $couple_ids = array_map( 'intval', wp_list_pluck( $couples, 'id' ) );
            $invite_ids = array_map( 'intval', wp_list_pluck( $couples, 'invitation_id' ) );
            $cid_in     = implode( ',', $couple_ids );
            $iid_in     = implode( ',', $invite_ids );
            $wpdb->query( "DELETE FROM " . self::table( 'couple_reports' ) . " WHERE couple_id IN ({$cid_in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query( "DELETE FROM " . self::table( 'couples' ) . " WHERE id IN ({$cid_in})" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            // Invitations created by someone else are revoked so the other participant cannot access the shared data.
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE " . self::table( 'invitations' ) . " SET status = 'revoked', accepted_by = 0, accepted_at = NULL, couple_id = 0, revoked_at = %s, updated_at = %s WHERE id IN ({$iid_in}) AND creator_id != %d", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                    $now,
                    $now,
                    $user_id
                )
            );
        }

        // Remove invitations created by this user; this also removes any pending invitations.
        $wpdb->delete( self::table( 'invitations' ), array( 'creator_id' => $user_id ), array( '%d' ) );

        // Detach any invitation the user accepted where no couple row existed for any reason.
        $wpdb->update(
            self::table( 'invitations' ),
            array( 'status' => 'revoked', 'accepted_by' => 0, 'accepted_at' => null, 'couple_id' => 0, 'revoked_at' => $now, 'updated_at' => $now ),
            array( 'accepted_by' => $user_id ),
            array( '%s', '%d', '%s', '%d', '%s', '%s' ),
            array( '%d' )
        );
    }
}
