<?php
/**
 * Report renderer with ownership and clinical-preview authorization.
 *
 * @package PsychologyReports
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Report_Renderer {

    /**
     * Render a result for the current user or authorized clinician.
     *
     * @param int   $result_id Result ID.
     * @param array $args      Optional print argument.
     */
    public static function render_for_current_user( $result_id, $args = array() ) {
        if ( ! is_user_logged_in() ) {
            echo '<div class="psy-notice psy-notice--info" role="status">برای مشاهده گزارش، ابتدا وارد حساب کاربری شوید.</div>';
            return;
        }

        $result_id  = absint( $result_id );
        $user_id    = get_current_user_id();
        $result     = PSY_Sessions_Repository::get_owned_result( $result_id, $user_id );
        $clinical   = false;

        if ( ! $result && current_user_can( 'view_psy_sensitive_reports' ) ) {
            $result   = PSY_Sessions_Repository::get_result( $result_id );
            $clinical = true;
        }

        if ( ! $result ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">این گزارش برای حساب کاربری شما در دسترس نیست.</div>';
            return;
        }

        if ( $clinical ) {
            PSY_Audit_Log::log( 'clinical_report_viewed', 'result', $result_id, array( 'user_id' => (int) $result->user_id ) );
        }

        $report = PSY_Report_Engine::get( $result_id );
        if ( is_wp_error( $report ) ) {
            echo '<div class="psy-notice psy-notice--error" role="alert">ساخت گزارش ممکن نشد. لطفاً دوباره تلاش کنید.</div>';
            return;
        }

        $print_mode = ! empty( $args['print'] ) || ( isset( $_GET['psy_report_print'] ) && '1' === (string) $_GET['psy_report_print'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current    = remove_query_arg( array( 'psy_report_print', 'autoprint' ) );
        $pdf_url    = add_query_arg( 'psy_report_print', '1', $current );

        self::render( $report, array(
            'print_mode'     => $print_mode,
            'pdf_url'        => $pdf_url,
            'back_url'       => $clinical ? '' : psy_page_url( 'dashboard', array( 'psy_tab' => 'reports' ) ),
            'clinical'       => $clinical,
            'show_print_btn' => ! empty( $report['show_print'] ) || $clinical,
        ) );

        if ( ! $print_mode ) {
            /**
             * Fires after an individual result report is rendered on screen.
             *
             * @param int   $result_id Result ID.
             * @param array $report    Report data.
             */
            do_action( 'psy_after_result_report', $result_id, $report );
        }
    }

    /**
     * Render report template.
     *
     * @param array $report Report data.
     * @param array $args   Render arguments.
     */
    public static function render( $report, $args = array() ) {
        $args = wp_parse_args( $args, array(
            'print_mode'     => false,
            'pdf_url'        => '',
            'back_url'       => '',
            'clinical'       => false,
            'show_print_btn' => true,
            'in_admin'       => false,
        ) );

        $theme_template = locate_template( 'psychology/report.php' );
        $template       = $theme_template ? $theme_template : PSY_REPORTS_DIR . 'templates/report.php';

        /**
         * Allow a site to override the report template path.
         *
         * @param string $template Template path.
         * @param array  $report   Report data.
         * @param array  $args     Render args.
         */
        $template = apply_filters( 'psy_report_template', $template, $report, $args );

        if ( $template && file_exists( $template ) ) {
            include $template;
        }
    }

    /**
     * Render textarea-like content as safe paragraphs.
     *
     * @param string $text Text.
     * @return string
     */
    public static function paragraphs( $text ) {
        $text = trim( (string) $text );
        if ( '' === $text ) {
            return '';
        }
        $lines = preg_split( '/\r\n|\r|\n/', $text );
        $html  = '';
        foreach ( (array) $lines as $line ) {
            $line = trim( $line );
            if ( '' !== $line ) {
                $html .= '<p>' . esc_html( $line ) . '</p>';
            }
        }
        return $html;
    }
}
