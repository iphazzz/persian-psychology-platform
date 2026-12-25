<?php
/**
 * WordPress privacy export and erasure integration.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Privacy {

    /**
     * Register WordPress privacy tools callbacks.
     */
    public static function init() {
        add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
        add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
    }

    /**
     * Register the platform data exporter.
     *
     * @param array $exporters Existing exporters.
     * @return array
     */
    public static function register_exporter( $exporters ) {
        $exporters['psy-platform-assessments'] = array(
            'exporter_friendly_name' => 'داده‌های آزمون‌های روان‌شناسی و رضایت‌ها',
            'callback'               => array( __CLASS__, 'export' ),
        );
        return $exporters;
    }

    /**
     * Register the platform data eraser.
     *
     * @param array $erasers Existing erasers.
     * @return array
     */
    public static function register_eraser( $erasers ) {
        $erasers['psy-platform-assessments'] = array(
            'eraser_friendly_name' => 'حذف داده‌های آزمون‌های روان‌شناسی و رضایت‌ها',
            'callback'             => array( __CLASS__, 'erase' ),
        );
        return $erasers;
    }

    /**
     * Export a user's platform data in structured groups.
     *
     * @param string $email User email.
     * @param int    $page  Page number.
     * @return array
     */
    public static function export( $email, $page = 1 ) {
        $user = get_user_by( 'email', $email );
        if ( ! $user ) {
            return array( 'data' => array(), 'done' => true );
        }
        $user_id = (int) $user->ID;

        // Platform psychology data (including the user's own answers) is only
        // exported for roles explicitly granted export_psy_data. Standard
        // administrators do not receive this capability by default.
        $can_export = current_user_can( 'export_psy_data' ) || ( defined( 'WP_CLI' ) && WP_CLI );
        if ( ! $can_export ) {
            return array(
                'data' => array(
                    array(
                        'group_id'    => 'psy-access',
                        'group_label' => 'دسترسی به داده‌های روان‌شناسی',
                        'items'       => array(
                            array(
                                'group_id'    => 'psy-access',
                                'group_label' => 'دسترسی به داده‌های روان‌شناسی',
                                'item_id'     => 'psy-access-note',
                                'data'        => array(
                                    array(
                                        'name'  => 'یادداشت دسترسی',
                                        'value' => 'خروجی داده‌های آزمون‌ها و پاسخ‌های روان‌شناسی فقط با نقش «مسئول حریم خصوصی و داده‌ها» (قابلیت export_psy_data) در دسترس است. برای تکمیل این خروجی، آن نقش را به کاربر پردازش‌کننده بدهید.',
                                    ),
                                ),
                            ),
                        ),
                    ),
                ),
                'done' => true,
            );
        }

        $groups  = array();

        $result_items = array();
        $results      = PSY_Sessions_Repository::get_user_results( $user_id, 200 );
        foreach ( $results as $result ) {
            $data_fields = array(
                'آزمون'       => $result->assessment_title,
                'تاریخ'       => psy_jalali_date( $result->created_at, true ),
                'وضعیت محتوا' => ! empty( $result->is_demo ) ? 'محتوای نمونه (غیربالینی)' : 'محتوای سامانه',
            );
            if ( (float) $result->max_score > (float) $result->min_score ) {
                $data_fields['امتیاز نسبی'] = psy_persian_digits( (int) round( (float) $result->normalized_score ) ) . '٪';
            }

            $report = json_decode( (string) $result->report_data, true );
            if ( is_array( $report ) ) {
                if ( ! empty( $report['band']['label'] ) ) {
                    $data_fields['سطح نتیجه'] = $report['band']['label'];
                }
                if ( ! empty( $report['band']['summary'] ) ) {
                    $data_fields['خلاصه'] = $report['band']['summary'];
                }
                if ( ! empty( $report['band']['interpretation'] ) ) {
                    $data_fields['تفسیر'] = $report['band']['interpretation'];
                }
                $sections = $report['sections'] ?? array();
                foreach ( array( 'strengths' => 'نقاط قوت', 'growth' => 'زمینه‌های نیازمند توجه', 'relationship' => 'وضعیت ارتباطی', 'patterns' => 'الگوهای رفتاری', 'recommendations' => 'راهکارها' ) as $key => $label ) {
                    if ( ! empty( $sections[ $key ] ) && is_array( $sections[ $key ] ) ) {
                        $data_fields[ $label ] = implode( '؛ ', array_map( 'sanitize_text_field', $sections[ $key ] ) );
                    }
                }
                if ( ! empty( $sections['exercises'] ) && is_array( $sections['exercises'] ) ) {
                    $exercises = array();
                    foreach ( $sections['exercises'] as $exercise ) {
                        $exercises[] = trim( ( $exercise['title'] ?? '' ) . ': ' . ( $exercise['description'] ?? '' ) );
                    }
                    $data_fields['تمرین‌ها'] = implode( '؛ ', $exercises );
                }
            }

            // Include the user's own answers. This export is only produced through
            // the verified WordPress privacy request workflow.
            $session = PSY_Sessions_Repository::get( (int) $result->session_id );
            $definition = $session ? PSY_Assessments_Repository::get_version_definition( (int) $session->version_id ) : null;
            if ( $session && ! is_wp_error( $definition ) ) {
                $responses = PSY_Sessions_Repository::get_responses( (int) $session->id );
                foreach ( (array) $definition['questions'] as $question ) {
                    $qid      = (int) $question['id'];
                    $response = $responses[ $qid ] ?? null;
                    if ( ! $response ) {
                        continue;
                    }
                    $answer = '';
                    if ( ! empty( $response->option_id ) ) {
                        foreach ( (array) $question['options'] as $option ) {
                            if ( (int) $option->id === (int) $response->option_id ) {
                                $answer = $option->label;
                                break;
                            }
                        }
                    } elseif ( ! empty( $response->answer_text ) ) {
                        $answer = PSY_Encryption::decrypt( (string) $response->answer_text, 'response-text' );
                    }
                    if ( '' !== $answer ) {
                        $data_fields[ 'پاسخ — ' . wp_strip_all_tags( (string) $question['prompt'] ) ] = $answer;
                    }
                }
            }

            $result_items[] = array(
                'group_id'    => 'psy-assessments-results',
                'group_label' => 'نتایج آزمون‌ها',
                'item_id'     => 'psy-result-' . (int) $result->id,
                'data'        => self::format_fields( $data_fields ),
            );
        }

        if ( $result_items ) {
            $groups[] = array( 'group_id' => 'psy-assessments-results', 'group_label' => 'نتایج آزمون‌ها', 'items' => $result_items );
        }

        $consent_items = array();
        foreach ( PSY_Consents::for_user( $user_id ) as $consent ) {
            $consent_items[] = array(
                'group_id'    => 'psy-consents',
                'group_label' => 'رضایت‌نامه‌ها و مجوزها',
                'item_id'     => 'psy-consent-' . (int) $consent->id,
                'data'        => self::format_fields( array(
                    'هدف'           => $consent->purpose,
                    'وضعیت'         => $consent->granted ? 'اعطا شده' : 'لغو شده',
                    'نسخه سیاست'    => $consent->policy_version,
                    'تاریخ موافقت'  => $consent->granted_at ? psy_jalali_date( $consent->granted_at, true ) : '',
                    'تاریخ لغو'     => $consent->revoked_at ? psy_jalali_date( $consent->revoked_at, true ) : '',
                    'شناسه زمینه'   => (string) $consent->context_id,
                ) ),
            );
        }
        if ( $consent_items ) {
            $groups[] = array( 'group_id' => 'psy-consents', 'group_label' => 'رضایت‌نامه‌ها و مجوزها', 'items' => $consent_items );
        }

        /**
         * Add structured export groups from platform modules (e.g. couples data).
         *
         * Each group: ['group_id'=>string, 'group_label'=>string, 'items'=>[['item_id'=>string,'data'=>[['name'=>...,'value'=>...]]]]]
         */
        $extra = apply_filters( 'psy_privacy_export_user', array( 'groups' => array() ), $user_id );
        if ( is_array( $extra ) && ! empty( $extra['groups'] ) && is_array( $extra['groups'] ) ) {
            foreach ( $extra['groups'] as $group ) {
                if ( ! empty( $group['group_id'] ) && ! empty( $group['items'] ) ) {
                    $groups[] = array(
                        'group_id'    => sanitize_key( $group['group_id'] ),
                        'group_label' => sanitize_text_field( $group['group_label'] ?? $group['group_id'] ),
                        'items'       => $group['items'],
                    );
                }
            }
        }

        return array( 'data' => $groups, 'done' => true );
    }

    /**
     * Normalize an associative field array for the WordPress exporter.
     *
     * @param array $fields Name => value.
     * @return array<int, array{name:string,value:string}>
     */
    private static function format_fields( $fields ) {
        $data = array();
        foreach ( $fields as $name => $value ) {
            $value = (string) $value;
            if ( '' === $value ) {
                continue;
            }
            $data[] = array(
                'name'  => sanitize_text_field( (string) $name ),
                'value' => sanitize_textarea_field( $value ),
            );
        }
        return $data;
    }

    /**
     * Erase a user's platform data.
     *
     * @param string $email User email.
     * @param int    $page  Page.
     * @return array
     */
    public static function erase( $email, $page = 1 ) {
        $user = get_user_by( 'email', $email );
        if ( ! $user ) {
            return array(
                'items_removed'  => false,
                'items_retained' => false,
                'messages'       => array(),
                'done'           => true,
            );
        }
        $user_id = (int) $user->ID;

        // Erasing platform psychology records is restricted to the privacy role
        // so an ordinary administrator cannot silently remove sensitive records.
        $can_erase = current_user_can( 'manage_psy_privacy' ) || ( defined( 'WP_CLI' ) && WP_CLI );
        if ( ! $can_erase ) {
            return array(
                'items_removed'  => false,
                'items_retained' => true,
                'messages'       => array( 'حذف داده‌های روان‌شناسی نیازمند نقش «مسئول حریم خصوصی و داده‌ها» (قابلیت manage_psy_privacy) است؛ داده‌های پلتفرم حذف نشد.' ),
                'done'           => true,
            );
        }

        $deleted = PSY_Sessions_Repository::delete_user_data( $user_id );
        PSY_Audit_Log::anonymize_user( $user_id );

        /**
         * Let modules remove their own user data (couples records, reports).
         */
        do_action( 'psy_privacy_erase_user', $user_id );

        $removed = ( $deleted['results'] + $deleted['sessions'] + $deleted['responses'] ) > 0;
        $messages = array(
            'داده‌های آزمون‌ها، پاسخ‌ها، گزارش‌ها و رضایت‌نامه‌های این حساب از سامانه روان‌شناسی حذف شد.',
            'سوابق ممیزی برای پاسخ‌گویی نگهداری می‌شوند، اما پیوند شناسه کاربر و نشانی شبکه آن‌ها حذف شده است.',
            'سفارش‌ها و داده‌های فروشگاهی توسط ووکامرس مدیریت می‌شوند و در فرایند حذف حریم خصوصی ووکامرس پردازش می‌شوند.',
        );

        return array(
            'items_removed'  => $removed,
            'items_retained' => false,
            'messages'       => $messages,
            'done'           => true,
        );
    }
}
