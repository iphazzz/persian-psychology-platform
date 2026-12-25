<?php
/**
 * WordPress administration for assessments, categories, sessions and audit log.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Admin {

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_notices', array( __CLASS__, 'environment_notices' ) );

        add_action( 'admin_post_psy_save_assessment', array( __CLASS__, 'handle_save_assessment' ) );
        add_action( 'admin_post_psy_delete_assessment', array( __CLASS__, 'handle_delete_assessment' ) );
        add_action( 'admin_post_psy_duplicate_assessment', array( __CLASS__, 'handle_duplicate_assessment' ) );
        add_action( 'admin_post_psy_duplicate_version', array( __CLASS__, 'handle_duplicate_version' ) );
        add_action( 'admin_post_psy_unpublish_assessment', array( __CLASS__, 'handle_unpublish_assessment' ) );
        add_action( 'admin_post_psy_save_category', array( __CLASS__, 'handle_save_category' ) );
        add_action( 'admin_post_psy_delete_category', array( __CLASS__, 'handle_delete_category' ) );
        add_action( 'admin_post_psy_save_retention_settings', array( __CLASS__, 'handle_save_retention_settings' ) );
    }

    /**
     * Register admin menus.
     */
    public static function menu() {
        add_menu_page(
            'آزمون‌های روان‌شناسی',
            'آزمون‌های روان‌شناسی',
            'manage_psy_assessments',
            'psy-assessments',
            array( __CLASS__, 'render_list_page' ),
            'dashicons-clipboard',
            26
        );
        add_submenu_page( 'psy-assessments', 'همه آزمون‌ها', 'همه آزمون‌ها', 'manage_psy_assessments', 'psy-assessments', array( __CLASS__, 'render_list_page' ) );
        add_submenu_page( null, 'ویرایش آزمون', 'ویرایش آزمون', 'manage_psy_assessments', 'psy-assessment-edit', array( __CLASS__, 'render_edit_page' ) );
        add_submenu_page( 'psy-assessments', 'دسته‌بندی آزمون‌ها', 'دسته‌بندی‌ها', 'manage_psy_assessments', 'psy-assessment-categories', array( __CLASS__, 'render_categories_page' ) );

        add_menu_page(
            'داده‌ها و حریم خصوصی',
            'داده‌ها و حریم خصوصی',
            'view_psy_answers',
            'psy-privacy-data',
            array( __CLASS__, 'render_sessions_page' ),
            'dashicons-lock',
            27
        );
        add_submenu_page( 'psy-privacy-data', 'نشست‌ها و پاسخ‌ها', 'نشست‌ها و پاسخ‌ها', 'view_psy_answers', 'psy-sessions', array( __CLASS__, 'render_sessions_page' ) );
        add_submenu_page( 'psy-privacy-data', 'گزارش ممیزی', 'گزارش ممیزی', 'view_psy_audit_log', 'psy-audit-log', array( __CLASS__, 'render_audit_page' ) );
        add_submenu_page( 'psy-privacy-data', 'نگهداری داده‌ها', 'نگهداری داده‌ها', 'manage_psy_privacy', 'psy-data-retention', array( __CLASS__, 'render_retention_page' ) );
    }

    /**
     * Enqueue admin assets on platform pages.
     *
     * @param string $hook_suffix Screen hook.
     */
    public static function assets( $hook_suffix ) {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 0 !== strpos( $page, 'psy-' ) ) {
            return;
        }
        wp_enqueue_style( 'psy-admin', PSY_ASSESSMENTS_URL . 'assets/admin/admin.css', array(), PSY_ASSESSMENTS_VERSION );
        wp_enqueue_script( 'psy-admin', PSY_ASSESSMENTS_URL . 'assets/admin/admin.js', array(), PSY_ASSESSMENTS_VERSION, true );
    }

    /**
     * Surface environment problems that affect sensitive data handling.
     */
    public static function environment_notices() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( ! PSY_Encryption::available() ) {
            echo '<div class="notice notice-error"><p>افزونه ارزیابی‌های روان‌شناسی: پسوند OpenSSL با رمز AES-256-GCM در PHP فعال نیست. ذخیره امن پاسخ‌های متنی و ساخت دعوت‌نامه زوجین تا رفع این مشکل ممکن نیست.</p></div>';
        }
        if ( ! is_dir( PSY_Secure_Files::private_dir() ) ) {
            echo '<div class="notice notice-warning"><p>پوشه خصوصی محتوای پکیج‌ها ساخته نشده است: <code>wp-content/uploads/psy-private</code>. برای فعال‌سازی دسترسی امن به فایل‌ها، افزونه را دوباره فعال کنید یا پوشه را با قواعد مسدودسازی وب‌سرور بسازید.</p></div>';
        }
    }

    /**
     * Assessment list page.
     */
    public static function render_list_page() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'شما اجازه دسترسی به این بخش را ندارید.' );
        }
        $status      = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $category_id = isset( $_GET['category_id'] ) ? absint( $_GET['category_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged       = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $per_page    = 20;
        $args        = array(
            'status'      => $status,
            'search'      => $search,
            'category_id' => $category_id,
            'limit'       => $per_page,
            'offset'      => ( $paged - 1 ) * $per_page,
        );
        $rows        = PSY_Assessments_Repository::query( $args );
        $total       = PSY_Assessments_Repository::count( $args );
        $categories  = PSY_Assessments_Repository::get_categories();
        $cat_map     = array();
        foreach ( $categories as $term ) {
            $cat_map[ (int) $term->term_id ] = $term->name;
        }
        $base        = add_query_arg( array( 'page' => 'psy-assessments' ), admin_url( 'admin.php' ) );
        $new_url     = add_query_arg( array( 'page' => 'psy-assessment-edit' ), admin_url( 'admin.php' ) );
        ?>
        <div class="wrap psy-admin-wrap">
            <h1 class="wp-heading-inline">آزمون‌های روان‌شناسی</h1>
            <a href="<?php echo esc_url( $new_url ); ?>" class="page-title-action">افزودن آزمون جدید</a>
            <hr class="wp-header-end">
            <?php psy_render_flash(); ?>

            <?php if ( ! has_action( 'psy_render_result_report' ) ) : ?>
                <div class="notice notice-warning"><p>افزونه «گزارش‌های تحلیلی روان‌شناسی» فعال نیست؛ نتایج کاربران فعلاً بدون گزارش کامل نمایش داده می‌شوند.</p></div>
            <?php endif; ?>

            <p class="description">آزمون‌های منتشرشده از نسخه ثبت‌شده و تغییرناپذیر استفاده می‌کنند. ویرایش و انتشار مجدد، نسخه جدید می‌سازد و سوابق قبلی را تغییر نمی‌دهد. محتوای نمونه با برچسب «غیربالینی» نمایش داده می‌شود.</p>

            <form method="get" class="psy-admin-filter">
                <input type="hidden" name="page" value="psy-assessments">
                <label for="psy-status-filter">وضعیت:</label>
                <select id="psy-status-filter" name="status">
                    <option value="">همه</option>
                    <option value="published" <?php selected( $status, 'published' ); ?>>منتشرشده</option>
                    <option value="draft" <?php selected( $status, 'draft' ); ?>>پیش‌نویس</option>
                </select>
                <label for="psy-cat-filter">دسته:</label>
                <select id="psy-cat-filter" name="category_id">
                    <option value="0">همه دسته‌ها</option>
                    <?php foreach ( $categories as $term ) : ?>
                        <option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php selected( $category_id, (int) $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="psy-search-filter">جست‌وجو:</label>
                <input type="search" id="psy-search-filter" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="عنوان آزمون">
                <button type="submit" class="button">پالایش</button>
                <?php if ( $status || $search || $category_id ) : ?>
                    <a class="button-link" href="<?php echo esc_url( $base ); ?>">حذف فیلترها</a>
                <?php endif; ?>
            </form>

            <table class="widefat striped psy-admin-table">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>دسته‌بندی</th>
                        <th>سؤالات</th>
                        <th>نسخه</th>
                        <th>وضعیت</th>
                        <th>نوع محتوا</th>
                        <th>آخرین ویرایش</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( ! $rows ) : ?>
                        <tr><td colspan="8">هنوز آزمونی ساخته نشده است. <a href="<?php echo esc_url( $new_url ); ?>">نخستین آزمون را بسازید</a> یا از بخش «نصب محتوای نمونه» شروع کنید.</td></tr>
                    <?php endif; ?>
                    <?php foreach ( $rows as $row ) : ?>
                        <?php
                        $edit_url = add_query_arg( array( 'page' => 'psy-assessment-edit', 'id' => (int) $row->id ), admin_url( 'admin.php' ) );
                        $settings = PSY_Assessments_Repository::normalize_settings( $row->settings );
                        $count    = PSY_Assessments_Repository::count_questions( (int) $row->id );
                        ?>
                        <tr>
                            <td>
                                <strong><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $row->title ); ?></a></strong>
                                <div class="row-actions"><span class="description"><?php echo esc_html( $row->slug ); ?></span></div>
                            </td>
                            <td><?php echo esc_html( $cat_map[ (int) $row->category_id ] ?? 'بدون دسته' ); ?></td>
                            <td><?php echo esc_html( psy_persian_digits( (int) $count ) ); ?></td>
                            <td><?php echo $row->version ? esc_html( psy_persian_digits( (int) $row->version ) ) : '—'; ?></td>
                            <td>
                                <?php if ( 'published' === $row->status ) : ?>
                                    <span class="psy-admin-pill psy-admin-pill--green">منتشرشده</span>
                                <?php else : ?>
                                    <span class="psy-admin-pill">پیش‌نویس</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( $settings['approval_status'] === 'approved' && empty( $row->is_demo ) ) : ?>
                                    <span class="psy-admin-pill psy-admin-pill--green">تأییدشده</span>
                                <?php else : ?>
                                    <span class="psy-admin-pill psy-admin-pill--amber"><?php echo ! empty( $row->is_demo ) ? 'نمونه غیربالینی' : 'تأییدنشده'; ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html( psy_jalali_date( $row->updated_at, true ) ); ?></td>
                            <td class="psy-row-actions-cell">
                                <a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>">ویرایش</a>
                                <?php if ( 'published' === $row->status ) : ?>
                                    <?php $view_url = psy_page_url( 'assessments', array( 'psy_assessment' => (int) $row->id ) ); ?>
                                    <a class="button button-small" href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener">نمایش</a>
                                <?php endif; ?>
                                <?php self::action_form( 'psy_duplicate_assessment', $row->id, 'رونوشت', 'button-small', '' ); ?>
                                <?php if ( 'published' === $row->status ) : ?>
                                    <?php self::action_form( 'psy_unpublish_assessment', $row->id, 'خروج از انتشار', 'button-small', 'آیا از انتشار این آزمون مطمئن هستید؟ سوابق و گزارش‌های قبلی حفظ می‌شوند.' ); ?>
                                <?php endif; ?>
                                <?php self::action_form( 'psy_delete_assessment', $row->id, 'حذف', 'button-small button-link-delete', 'حذف فقط برای آزمون‌های بدون سابقه ممکن است. ادامه می‌دهید؟' ); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php
            $pages = (int) ceil( $total / $per_page );
            if ( $pages > 1 ) {
                echo '<div class="tablenav"><div class="tablenav-pages">';
                echo wp_kses_post( paginate_links( array(
                    'base'      => add_query_arg( array( 'page' => 'psy-assessments', 'status' => $status, 'category_id' => $category_id, 's' => $search, 'paged' => '%#%' ), admin_url( 'admin.php' ) ),
                    'format'    => '',
                    'prev_text' => 'قبلی',
                    'next_text' => 'بعدی',
                    'total'     => $pages,
                    'current'   => $paged,
                    'type'      => 'plain',
                ) ) );
                echo '</div></div>';
            }
            ?>
        </div>
        <?php
    }

    /**
     * Inline POST action form for list rows.
     *
     * @param string $action  admin_post action.
     * @param int    $id      Assessment ID.
     * @param string $label   Button label.
     * @param string $class   Button class.
     * @param string $confirm Confirmation text.
     */
    private static function action_form( $action, $id, $label, $class = 'button-small', $confirm = '' ) {
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-inline-action">
            <input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
            <input type="hidden" name="assessment_id" value="<?php echo esc_attr( (string) $id ); ?>">
            <?php wp_nonce_field( $action . '_' . $id ); ?>
            <button type="submit" class="button <?php echo esc_attr( $class ); ?>" <?php echo $confirm ? 'data-confirm="' . esc_attr( $confirm ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></button>
        </form>
        <?php
    }

    /**
     * Assessment add/edit page.
     */
    public static function render_edit_page() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'شما اجازه دسترسی به این بخش را ندارید.' );
        }
        $id         = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $assessment = $id ? PSY_Assessments_Repository::get( $id ) : null;
        if ( $id && ! $assessment ) {
            echo '<div class="wrap"><div class="notice notice-error"><p>آزمون موردنظر پیدا نشد.</p></div></div>';
            return;
        }
        $questions = $id ? PSY_Assessments_Repository::get_questions( $id ) : array();
        $settings  = $assessment ? PSY_Assessments_Repository::normalize_settings( $assessment->settings ) : PSY_Assessments_Repository::default_settings();
        psy_render_flash();
        PSY_Admin_Builder::render_edit_page( $assessment, $questions, $settings );
    }

    /**
     * Handle assessment save/publish.
     */
    public static function handle_save_assessment() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        check_admin_referer( 'psy_save_assessment' );

        $id   = isset( $_POST['assessment_id'] ) ? absint( $_POST['assessment_id'] ) : 0;
        $back = add_query_arg( array( 'page' => 'psy-assessment-edit', 'id' => $id ), admin_url( 'admin.php' ) );
        if ( ! $id ) {
            $back = add_query_arg( array( 'page' => 'psy-assessment-edit' ), admin_url( 'admin.php' ) );
        }
        $fail = static function ( $message ) use ( &$back ) {
            PSY_Flash::add( $message, 'error' );
            wp_safe_redirect( $back );
            exit;
        };

        $title = trim( sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ) );
        if ( '' === $title ) {
            $fail( 'عنوان آزمون الزامی است.' );
        }

        $advanced_json = isset( $_POST['advanced_json'] ) ? wp_unslash( $_POST['advanced_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $advanced      = PSY_Admin_Builder::parse_advanced_json( $advanced_json );
        if ( is_wp_error( $advanced ) ) {
            $fail( $advanced->get_error_message() );
        }

        $bands_raw = isset( $_POST['bands'] ) && is_array( $_POST['bands'] ) ? $_POST['bands'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $bands     = PSY_Admin_Builder::parse_bands( $bands_raw );
        if ( is_wp_error( $bands ) ) {
            $fail( $bands->get_error_message() );
        }

        $questions_raw = isset( $_POST['questions'] ) && is_array( $_POST['questions'] ) ? $_POST['questions'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $questions     = PSY_Admin_Builder::parse_questions( $questions_raw );
        if ( is_wp_error( $questions ) ) {
            $fail( $questions->get_error_message() );
        }

        $status   = isset( $_POST['status'] ) && 'published' === $_POST['status'] ? 'published' : 'draft';
        $approval = isset( $_POST['approval_status'] ) && 'approved' === $_POST['approval_status'] ? 'approved' : 'unapproved';
        $is_demo  = ! empty( $_POST['is_demo'] ) ? 1 : 0;
        $approver = trim( sanitize_text_field( wp_unslash( $_POST['approved_by_name'] ?? '' ) ) );
        $basis    = isset( $_POST['band_basis'] ) && 'total' === $_POST['band_basis'] ? 'total' : 'percent';

        if ( empty( $_POST['acknowledge_no_diagnosis'] ) ) {
            $fail( 'تأیید عدم استفاده تشخیصی از آزمون الزامی است.' );
        }
        if ( $is_demo && 'approved' === $approval ) {
            $fail( 'محتوای نمونه نمی‌تواند به‌عنوان محتوای تأییدشده ثبت شود.' );
        }
        if ( 'approved' === $approval && '' === $approver ) {
            $fail( 'برای ثبت وضعیت تأییدشده، نام تأییدکننده محتوا را وارد کنید.' );
        }
        if ( 'published' === $status && empty( $bands ) ) {
            $fail( 'برای انتشار آزمون، حداقل یک سطح تفسیری معتبر لازم است.' );
        }

        $existing = $id ? PSY_Assessments_Repository::get( $id ) : null;
        if ( $id && ! $existing ) {
            $fail( 'آزمون موردنظر پیدا نشد.' );
        }
        $previous = $existing ? PSY_Assessments_Repository::normalize_settings( $existing->settings ) : PSY_Assessments_Repository::default_settings();

        $approved_at = '';
        if ( 'approved' === $approval ) {
            if ( 'approved' === $previous['approval_status'] && $previous['approved_by_name'] === $approver && ! empty( $previous['approved_at'] ) ) {
                $approved_at = $previous['approved_at'];
            } else {
                $approved_at = psy_now_mysql();
            }
        }

        $settings = array_merge(
            $advanced,
            array(
                'scoring'          => array( 'band_basis' => $basis ),
                'bands'            => $bands,
                'approval_status'  => $approval,
                'approved_by_name' => $approver,
                'approved_at'      => $approved_at,
            )
        );
        $settings = PSY_Assessments_Repository::normalize_settings( $settings );

        $slug = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
        if ( '' === $slug ) {
            $slug = sanitize_title( $title );
        }
        if ( '' === $slug ) {
            $slug = 'assessment-' . time();
        }

        $saved_id = PSY_Assessments_Repository::save( array(
            'id'                => $id,
            'slug'              => $slug,
            'title'             => $title,
            'description'       => wp_kses_post( wp_unslash( $_POST['description'] ?? '' ) ),
            'category_id'       => isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0,
            'status'            => 'draft', // Publishing happens only after questions/version succeed.
            'is_demo'           => $is_demo,
            'estimated_minutes' => isset( $_POST['estimated_minutes'] ) ? absint( $_POST['estimated_minutes'] ) : 10,
            'settings'          => $settings,
        ) );
        if ( is_wp_error( $saved_id ) ) {
            $fail( $saved_id->get_error_message() );
        }
        $id   = (int) $saved_id;
        $back = add_query_arg( array( 'page' => 'psy-assessment-edit', 'id' => $id ), admin_url( 'admin.php' ) );

        $replaced = PSY_Assessments_Repository::replace_questions( $id, $questions );
        if ( is_wp_error( $replaced ) ) {
            $fail( $replaced->get_error_message() );
        }

        if ( 'published' === $status ) {
            $version = PSY_Assessments_Repository::publish_version( $id );
            if ( is_wp_error( $version ) ) {
                $fail( 'انتشار آزمون ممکن نشد: ' . $version->get_error_message() );
            }
            PSY_Flash::add( 'آزمون با موفقیت ذخیره و نسخه جدید منتشر شد.', 'success' );
        } else {
            if ( $existing && 'published' === $existing->status ) {
                PSY_Assessments_Repository::unpublish( $id );
            }
            PSY_Flash::add( 'آزمون به‌صورت پیش‌نویس ذخیره شد و در سایت عمومی نمایش داده نمی‌شود.', 'success' );
        }

        wp_safe_redirect( $back );
        exit;
    }

    /**
     * Delete an assessment (repository refuses when sessions exist).
     */
    public static function handle_delete_assessment() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        $id = isset( $_POST['assessment_id'] ) ? absint( $_POST['assessment_id'] ) : 0;
        check_admin_referer( 'psy_delete_assessment_' . $id );
        $result = PSY_Assessments_Repository::delete( $id );
        if ( is_wp_error( $result ) ) {
            PSY_Flash::add( $result->get_error_message(), 'error' );
        } else {
            PSY_Flash::add( 'آزمون حذف شد.', 'success' );
        }
        wp_safe_redirect( add_query_arg( array( 'page' => 'psy-assessments' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Duplicate an assessment as draft.
     */
    public static function handle_duplicate_assessment() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        $id = isset( $_POST['assessment_id'] ) ? absint( $_POST['assessment_id'] ) : 0;
        check_admin_referer( 'psy_duplicate_assessment_' . $id );
        $new_id = PSY_Assessments_Repository::duplicate( $id );
        if ( is_wp_error( $new_id ) ) {
            PSY_Flash::add( $new_id->get_error_message(), 'error' );
            wp_safe_redirect( add_query_arg( array( 'page' => 'psy-assessments' ), admin_url( 'admin.php' ) ) );
            exit;
        }
        PSY_Flash::add( 'رونوشت پیش‌نویس آزمون ساخته شد.', 'success' );
        wp_safe_redirect( add_query_arg( array( 'page' => 'psy-assessment-edit', 'id' => (int) $new_id ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Create a new draft assessment from an immutable historical version.
     */
    public static function handle_duplicate_version() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        $version_id = isset( $_POST['version_id'] ) ? absint( $_POST['version_id'] ) : 0;
        check_admin_referer( 'psy_duplicate_version_' . $version_id );
        $new_id = PSY_Assessments_Repository::duplicate_version( $version_id );
        if ( is_wp_error( $new_id ) ) {
            PSY_Flash::add( $new_id->get_error_message(), 'error' );
            wp_safe_redirect( add_query_arg( array( 'page' => 'psy-assessments' ), admin_url( 'admin.php' ) ) );
            exit;
        }
        PSY_Flash::add( 'پیش‌نویس تازه‌ای از نسخه انتخاب‌شده ساخته شد. آزمون اصلی و گزارش‌های قبلی تغییری نکردند.', 'success' );
        wp_safe_redirect( add_query_arg( array( 'page' => 'psy-assessment-edit', 'id' => (int) $new_id ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Unpublish an assessment.
     */
    public static function handle_unpublish_assessment() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        $id = isset( $_POST['assessment_id'] ) ? absint( $_POST['assessment_id'] ) : 0;
        check_admin_referer( 'psy_unpublish_assessment_' . $id );
        PSY_Assessments_Repository::unpublish( $id );
        PSY_Flash::add( 'آزمون از فهرست عمومی خارج شد. سوابق کاربران حفظ می‌شوند.', 'success' );
        wp_safe_redirect( add_query_arg( array( 'page' => 'psy-assessments' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Categories page.
     */
    public static function render_categories_page() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'شما اجازه دسترسی به این بخش را ندارید.' );
        }
        $terms = PSY_Assessments_Repository::get_categories();
        $edit  = null;
        if ( isset( $_GET['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $term = get_term( absint( $_GET['edit'] ), PSY_Assessments_Repository::CATEGORY_TAXONOMY ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( $term && ! is_wp_error( $term ) ) {
                $edit = $term;
            }
        }
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>دسته‌بندی آزمون‌ها</h1>
            <?php psy_render_flash(); ?>
            <div class="psy-admin-two-col">
                <div>
                    <h2>دسته‌های موجود</h2>
                    <table class="widefat striped">
                        <thead><tr><th>نام</th><th>نامک</th><th>تعداد آزمون منتشرشده</th><th>عملیات</th></tr></thead>
                        <tbody>
                        <?php if ( ! $terms ) : ?>
                            <tr><td colspan="4">هنوز دسته‌بندی‌ای ساخته نشده است.</td></tr>
                        <?php endif; ?>
                        <?php foreach ( $terms as $term ) : ?>
                            <?php
                            $edit_url = add_query_arg( array( 'page' => 'psy-assessment-categories', 'edit' => (int) $term->term_id ), admin_url( 'admin.php' ) );
                            ?>
                            <tr>
                                <td><strong><?php echo esc_html( $term->name ); ?></strong><div class="description"><?php echo esc_html( $term->description ); ?></div></td>
                                <td><?php echo esc_html( $term->slug ); ?></td>
                                <td><?php echo esc_html( psy_persian_digits( PSY_Assessments_Repository::category_count( (int) $term->term_id ) ) ); ?></td>
                                <td>
                                    <a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>">ویرایش</a>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-inline-action">
                                        <input type="hidden" name="action" value="psy_delete_category">
                                        <input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $term->term_id ); ?>">
                                        <?php wp_nonce_field( 'psy_delete_category_' . (int) $term->term_id ); ?>
                                        <button type="submit" class="button button-small button-link-delete" data-confirm="با حذف دسته، آزمون‌های آن بدون دسته می‌شوند. ادامه می‌دهید؟">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="psy-admin-side-card">
                    <h2><?php echo $edit ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی'; ?></h2>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="psy_save_category">
                        <input type="hidden" name="term_id" value="<?php echo esc_attr( (string) ( $edit->term_id ?? 0 ) ); ?>">
                        <?php wp_nonce_field( 'psy_save_category' ); ?>
                        <p><label>نام دسته <b class="psy-required">*</b><br><input type="text" name="name" required class="widefat" value="<?php echo esc_attr( $edit->name ?? '' ); ?>"></label></p>
                        <p><label>نامک (اختیاری، لاتین)<br><input type="text" name="slug" class="widefat" dir="ltr" value="<?php echo esc_attr( $edit->slug ?? '' ); ?>"></label></p>
                        <p><label>توضیح کوتاه<br><textarea name="description" rows="3" class="widefat"><?php echo esc_textarea( $edit->description ?? '' ); ?></textarea></label></p>
                        <button type="submit" class="button button-primary"><?php echo $edit ? 'ذخیره تغییرات' : 'افزودن دسته'; ?></button>
                        <?php if ( $edit ) : ?>
                            <a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'psy-assessment-categories' ), admin_url( 'admin.php' ) ) ); ?>">انصراف</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Save a category term.
     */
    public static function handle_save_category() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        check_admin_referer( 'psy_save_category' );
        $term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
        $name    = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
        $slug    = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
        $desc    = trim( sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ) );
        $back    = add_query_arg( array( 'page' => 'psy-assessment-categories' ), admin_url( 'admin.php' ) );

        if ( '' === $name ) {
            PSY_Flash::add( 'نام دسته‌بندی الزامی است.', 'error' );
            wp_safe_redirect( $back );
            exit;
        }
        if ( '' === $slug ) {
            $slug = sanitize_title( $name );
        }
        $args = array( 'name' => $name, 'slug' => $slug, 'description' => $desc );
        $result = $term_id ? wp_update_term( $term_id, PSY_Assessments_Repository::CATEGORY_TAXONOMY, $args ) : wp_insert_term( $name, PSY_Assessments_Repository::CATEGORY_TAXONOMY, array( 'slug' => $slug, 'description' => $desc ) );
        if ( is_wp_error( $result ) ) {
            PSY_Flash::add( 'ذخیره دسته‌بندی ممکن نشد؛ ممکن است نامک تکراری باشد.', 'error' );
        } else {
            PSY_Flash::add( 'دسته‌بندی ذخیره شد.', 'success' );
        }
        wp_safe_redirect( $back );
        exit;
    }

    /**
     * Delete a category term and detach assessments.
     */
    public static function handle_delete_category() {
        if ( ! current_user_can( 'manage_psy_assessments' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        $term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
        check_admin_referer( 'psy_delete_category_' . $term_id );
        $back = add_query_arg( array( 'page' => 'psy-assessment-categories' ), admin_url( 'admin.php' ) );
        if ( $term_id ) {
            $deleted = wp_delete_term( $term_id, PSY_Assessments_Repository::CATEGORY_TAXONOMY );
            if ( true === $deleted ) {
                global $wpdb;
                $wpdb->update( psy_table( 'assessments' ), array( 'category_id' => 0 ), array( 'category_id' => $term_id ), array( '%d' ), array( '%d' ) );
                PSY_Flash::add( 'دسته‌بندی حذف شد و آزمون‌های آن بدون دسته شدند.', 'success' );
            } else {
                PSY_Flash::add( 'حذف دسته‌بندی ممکن نشد.', 'error' );
            }
        }
        wp_safe_redirect( $back );
        exit;
    }

    /**
     * Sensitive sessions/answers viewer for explicitly authorized roles.
     */
    public static function render_sessions_page() {
        if ( ! current_user_can( 'view_psy_answers' ) ) {
            wp_die( 'مشاهده پاسخ‌های خام فقط برای نقش حریم خصوصی مجاز است.' );
        }

        $session_id = isset( $_GET['session'] ) ? absint( $_GET['session'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $session_id ) {
            self::render_session_detail( $session_id );
            return;
        }

        $status        = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $assessment_id = isset( $_GET['assessment_id'] ) ? absint( $_GET['assessment_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged         = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $per_page      = 30;
        $args          = array(
            'status'        => $status,
            'assessment_id' => $assessment_id,
            'limit'         => $per_page,
            'offset'        => ( $paged - 1 ) * $per_page,
        );
        $sessions      = PSY_Sessions_Repository::query_sessions( $args );
        $total         = PSY_Sessions_Repository::count_sessions( $args );
        $assessments   = PSY_Assessments_Repository::query( array( 'limit' => 200 ) );
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>نشست‌ها و پاسخ‌های آزمون</h1>
            <div class="notice notice-warning inline"><p>این بخش حاوی پاسخ‌های خام و داده‌های حساس روان‌شناسی است. دسترسی فقط برای نقش «مسئول حریم خصوصی و داده‌ها» فعال است و هر مشاهده با شناسه شما در گزارش ممیزی ثبت می‌شود. داده‌ها را کپی، ارسال یا خارج از محیط امن پردازش نکنید.</p></div>

            <form method="get" class="psy-admin-filter">
                <input type="hidden" name="page" value="psy-sessions">
                <label for="psy-session-status">وضعیت:</label>
                <select id="psy-session-status" name="status">
                    <option value="">همه</option>
                    <option value="in_progress" <?php selected( $status, 'in_progress' ); ?>>در حال انجام</option>
                    <option value="completed" <?php selected( $status, 'completed' ); ?>>تکمیل‌شده</option>
                </select>
                <label for="psy-session-assessment">آزمون:</label>
                <select id="psy-session-assessment" name="assessment_id">
                    <option value="0">همه آزمون‌ها</option>
                    <?php foreach ( $assessments as $assessment ) : ?>
                        <option value="<?php echo esc_attr( (string) $assessment->id ); ?>" <?php selected( $assessment_id, (int) $assessment->id ); ?>><?php echo esc_html( $assessment->title ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button">پالایش</button>
            </form>

            <table class="widefat striped psy-admin-table">
                <thead><tr><th>شناسه</th><th>کاربر</th><th>آزمون</th><th>وضعیت</th><th>سؤال جاری</th><th>شروع</th><th>آخرین فعالیت</th><th>عملیات</th></tr></thead>
                <tbody>
                <?php if ( ! $sessions ) : ?>
                    <tr><td colspan="8">نشستی با این فیلترها پیدا نشد.</td></tr>
                <?php endif; ?>
                <?php foreach ( $sessions as $session ) : ?>
                    <?php
                    $user = get_userdata( (int) $session->user_id );
                    $url  = add_query_arg( array( 'page' => 'psy-sessions', 'session' => (int) $session->id ), admin_url( 'admin.php' ) );
                    ?>
                    <tr>
                        <td><?php echo esc_html( psy_persian_digits( (int) $session->id ) ); ?></td>
                        <td><?php echo esc_html( $user ? $user->display_name . ' (#' . $user->ID . ')' : 'کاربر حذف‌شده #' . (int) $session->user_id ); ?></td>
                        <td><?php echo esc_html( $session->assessment_title ); ?></td>
                        <td><?php echo esc_html( 'completed' === $session->status ? 'تکمیل‌شده' : ( 'in_progress' === $session->status ? 'در حال انجام' : $session->status ) ); ?></td>
                        <td><?php echo esc_html( psy_persian_digits( (int) $session->current_index + 1 ) ); ?></td>
                        <td><?php echo esc_html( psy_jalali_date( $session->started_at, true ) ); ?></td>
                        <td><?php echo esc_html( psy_jalali_date( $session->updated_at, true ) ); ?></td>
                        <td><a class="button button-small" href="<?php echo esc_url( $url ); ?>">مشاهده پاسخ‌ها</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            $pages = (int) ceil( $total / $per_page );
            if ( $pages > 1 ) {
                echo '<div class="tablenav"><div class="tablenav-pages">';
                echo wp_kses_post( paginate_links( array(
                    'base'      => add_query_arg( array( 'page' => 'psy-sessions', 'status' => $status, 'assessment_id' => $assessment_id, 'paged' => '%#%' ), admin_url( 'admin.php' ) ),
                    'format'    => '',
                    'prev_text' => 'قبلی',
                    'next_text' => 'بعدی',
                    'total'     => $pages,
                    'current'   => $paged,
                    'type'      => 'plain',
                ) ) );
                echo '</div></div>';
            }
            ?>
        </div>
        <?php
    }

    /**
     * Detailed raw answer view with audit logging.
     *
     * @param int $session_id Session ID.
     */
    private static function render_session_detail( $session_id ) {
        $session = PSY_Sessions_Repository::get( $session_id );
        $back    = add_query_arg( array( 'page' => 'psy-sessions' ), admin_url( 'admin.php' ) );
        echo '<div class="wrap psy-admin-wrap">';
        echo '<h1>پاسخ‌های نشست</h1>';
        echo '<p><a class="button" href="' . esc_url( $back ) . '">بازگشت به فهرست نشست‌ها</a></p>';
        if ( ! $session ) {
            echo '<div class="notice notice-error"><p>نشست پیدا نشد.</p></div></div>';
            return;
        }

        $definition = PSY_Assessments_Repository::get_version_definition( (int) $session->version_id );
        if ( is_wp_error( $definition ) ) {
            echo '<div class="notice notice-error"><p>نسخه آزمون این نشست در دسترس نیست.</p></div></div>';
            return;
        }

        PSY_Audit_Log::log( 'sensitive_answers_viewed', 'session', $session_id, array( 'user_id' => (int) $session->user_id, 'assessment_id' => (int) $session->assessment_id ) );

        $user      = get_userdata( (int) $session->user_id );
        $responses = PSY_Sessions_Repository::get_responses( (int) $session->id );
        $result    = PSY_Sessions_Repository::get_result_by_session( (int) $session->id );
        ?>
        <div class="notice notice-warning inline"><p>این مشاهده در گزارش ممیزی ثبت شد. داده‌های زیر را در گزارش‌های غیرضروری بازنشر نکنید.</p></div>
        <div class="psy-admin-side-card psy-admin-session-meta">
            <p><strong>آزمون:</strong> <?php echo esc_html( $definition['title'] ); ?> (نسخه <?php echo esc_html( psy_persian_digits( (int) $definition['version'] ) ); ?>)</p>
            <p><strong>کاربر:</strong> <?php echo esc_html( $user ? $user->display_name . ' (#' . $user->ID . ')' : 'کاربر حذف‌شده #' . (int) $session->user_id ); ?></p>
            <p><strong>وضعیت:</strong> <?php echo esc_html( 'completed' === $session->status ? 'تکمیل‌شده' : 'در حال انجام' ); ?><?php echo $result ? ' | شناسه نتیجه: ' . esc_html( (string) $result->id ) : ''; ?></p>
            <p><strong>شروع:</strong> <?php echo esc_html( psy_jalali_date( $session->started_at, true ) ); ?> | <strong>آخرین فعالیت:</strong> <?php echo esc_html( psy_jalali_date( $session->updated_at, true ) ); ?></p>
        </div>
        <table class="widefat striped psy-admin-table">
            <thead><tr><th>#</th><th>سؤال</th><th>نوع</th><th>پاسخ ذخیره‌شده</th></tr></thead>
            <tbody>
            <?php foreach ( array_values( (array) $definition['questions'] ) as $index => $question ) : ?>
                <?php
                $qid      = (int) $question['id'];
                $response = $responses[ $qid ] ?? null;
                $answer   = '';
                if ( $response ) {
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
                }
                ?>
                <tr>
                    <td><?php echo esc_html( psy_persian_digits( $index + 1 ) ); ?></td>
                    <td><?php echo esc_html( $question['prompt'] ); ?></td>
                    <td><?php echo esc_html( $question['type'] ); ?></td>
                    <td><?php echo $answer ? nl2br( esc_html( $answer ) ) : '<span class="description">بدون پاسخ</span>'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php
    }

    /**
     * Data-retention settings screen.
     */
    public static function render_retention_page() {
        if ( ! current_user_can( 'manage_psy_privacy' ) ) {
            wp_die( 'دسترسی به تنظیمات نگهداری داده مجاز نیست.' );
        }
        $settings = PSY_Retention::settings();
        $next_run = wp_next_scheduled( PSY_Retention::HOOK );
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>نگهداری داده‌ها</h1>
            <?php psy_render_flash(); ?>
            <p class="description">یک وظیفه روزانه وردپرس (WP-Cron) رکوردهای قدیمی‌تر از مدت تعیین‌شده را پاک می‌کند. مقدار صفر یعنی «نگهداری دائمی». این پاک‌سازی نتایج و گزارش‌های تکمیل‌شده را حذف نمی‌کند؛ آن‌ها تا زمان درخواست حذف کاربر یا حذف دستی توسط مسئول داده نگهداری می‌شوند.</p>
            <p class="description">اجرای بعدی زمان‌بندی‌شده: <strong><?php echo esc_html( $next_run ? psy_jalali_date( $next_run, true ) : 'هنوز زمان‌بندی نشده است؛ پس از نخستین بارگذاری پیشخوان یا اجرای کران زمان‌بندی می‌شود.' ); ?></strong></p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-admin-form">
                <input type="hidden" name="action" value="psy_save_retention_settings">
                <?php wp_nonce_field( 'psy_save_retention_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="psy-ret-audit">نگهداری گزارش ممیزی (روز)</label></th>
                        <td><input type="number" id="psy-ret-audit" name="audit_days" min="0" max="3650" value="<?php echo esc_attr( (string) $settings['audit_days'] ); ?>" class="small-text">
                        <p class="description">پیش‌فرض ۷۳۰ روز (دو سال). صفر = بدون حذف خودکار. گزارش ممیزی برای پاسخ‌گویی و بررسی دسترسی‌ها نگهداری می‌شود.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-ret-notes">نگهداری اعلان‌های درون‌برنامه‌ای (روز)</label></th>
                        <td><input type="number" id="psy-ret-notes" name="notification_days" min="0" max="3650" value="<?php echo esc_attr( (string) $settings['notification_days'] ); ?>" class="small-text">
                        <p class="description">پیش‌فرض ۱۸۰ روز. صفر = بدون حذف خودکار.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-ret-sessions">حذف نشست‌های فردی نیمه‌تمام رهاشده (روز)</label></th>
                        <td><input type="number" id="psy-ret-sessions" name="incomplete_days" min="0" max="3650" value="<?php echo esc_attr( (string) $settings['incomplete_days'] ); ?>" class="small-text">
                        <p class="description">پیش‌فرض ۹۰ روز. فقط نشست‌های «در حال انجام» فردی (بدون پرونده زوجین) که مدت زیادی به‌روزرسانی نشده‌اند حذف می‌شوند. صفر = بدون حذف خودکار.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="psy-ret-invites">حذف دعوت‌نامه‌های منقضی یا لغوشده (روز)</label></th>
                        <td><input type="number" id="psy-ret-invites" name="invitation_days" min="0" max="3650" value="<?php echo esc_attr( (string) $settings['invitation_days'] ); ?>" class="small-text">
                        <p class="description">پیش‌فرض ۹۰ روز. دعوت‌نامه‌های منقضی/لغوشده قدیمی به همراه پرونده‌های مشترک لغوشده و گزارش‌های مشترک آن‌ها حذف می‌شوند. گزارش‌های فردی دست‌نخورده می‌مانند. صفر = بدون حذف خودکار.</p></td>
                    </tr>
                </table>
                <?php submit_button( 'ذخیره تنظیمات نگهداری داده' ); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Save data-retention settings.
     */
    public static function handle_save_retention_settings() {
        if ( ! current_user_can( 'manage_psy_privacy' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        check_admin_referer( 'psy_save_retention_settings' );
        $settings = array(
            'audit_days'        => max( 0, min( 3650, absint( $_POST['audit_days'] ?? 730 ) ) ),
            'notification_days' => max( 0, min( 3650, absint( $_POST['notification_days'] ?? 180 ) ) ),
            'incomplete_days'   => max( 0, min( 3650, absint( $_POST['incomplete_days'] ?? 90 ) ) ),
            'invitation_days'   => max( 0, min( 3650, absint( $_POST['invitation_days'] ?? 90 ) ) ),
        );
        update_option( PSY_Retention::OPTION, $settings );
        PSY_Retention::maybe_schedule();
        PSY_Audit_Log::log( 'retention_settings_updated', 'settings', 0, $settings );
        PSY_Flash::add( 'تنظیمات نگهداری داده ذخیره شد.', 'success' );
        wp_safe_redirect( add_query_arg( array( 'page' => 'psy-data-retention' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Audit log viewer.
     */
    public static function render_audit_page() {
        if ( ! current_user_can( 'view_psy_audit_log' ) ) {
            wp_die( 'مشاهده گزارش ممیزی برای نقش شما مجاز نیست.' );
        }
        $paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $limit  = 50;
        $rows   = PSY_Audit_Log::recent( $limit, ( $paged - 1 ) * $limit );
        $total  = PSY_Audit_Log::count();
        $labels = array(
            'assessment_published'        => 'انتشار نسخه آزمون',
            'assessment_unpublished'      => 'خروج آزمون از انتشار',
            'assessment_duplicated'       => 'ساخت رونوشت آزمون',
            'assessment_deleted'          => 'حذف آزمون',
            'assessment_completed'        => 'تکمیل آزمون',
            'consent_granted'             => 'ثبت رضایت',
            'consent_withdrawn'           => 'لغو رضایت',
            'clinical_report_viewed'      => 'مشاهده گزارش توسط نقش مجاز',
            'sensitive_answers_viewed'    => 'مشاهده پاسخ‌های خام',
            'package_viewed'              => 'مشاهده پکیج خریداری‌شده',
            'package_material_viewed'     => 'مشاهده محتوای پکیج',
            'package_access_denied'       => 'تلاش ناموفق برای دسترسی به پکیج',
            'report_settings_updated'     => 'تغییر تنظیمات گزارش',
            'couples_invitation_created'  => 'ساخت دعوت‌نامه همسر',
            'couples_invitation_accepted' => 'پذیرش دعوت‌نامه همسر',
            'couples_invitation_revoked'  => 'لغو دعوت‌نامه همسر',
            'couples_report_generated'    => 'تولید گزارش مشترک زوجین',
            'couples_consent_withdrawn'   => 'لغو اشتراک‌گذاری گزارش مشترک',
            'couples_invitation_expired'  => 'انقضای دعوت‌نامه همسر',
            'couples_report_viewed'       => 'مشاهده گزارش مشترک توسط شرکت‌کننده',
            'clinical_couples_report_viewed' => 'مشاهده گزارش مشترک توسط نقش مجاز',
            'couples_settings_updated'    => 'تغییر تنظیمات دعوت زوجین',
            'assessment_version_duplicated' => 'ساخت پیش‌نویس از نسخه قدیمی آزمون',
            'demo_content_installed'      => 'نصب محتوای نمونه',
            'contact_form_submitted'      => 'ارسال فرم تماس',
            'retention_cleanup'           => 'پاک‌سازی زمان‌بندی‌شده نگهداری داده',
            'retention_settings_updated'  => 'تغییر تنظیمات نگهداری داده',
        );
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>گزارش ممیزی</h1>
            <p class="description">رویدادهای حساس سامانه بدون ثبت پاسخ‌های خام یا متن گزارش‌ها نگهداری می‌شوند. این گزارش برای پاسخ‌گویی و بررسی دسترسی‌های مجاز است.</p>
            <table class="widefat striped psy-admin-table">
                <thead><tr><th>شناسه</th><th>تاریخ</th><th>کاربر اقدام‌کننده</th><th>رویداد</th><th>موضوع</th><th>جزئیات</th></tr></thead>
                <tbody>
                <?php if ( ! $rows ) : ?>
                    <tr><td colspan="6">هنوز رویدادی ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ( $rows as $row ) : ?>
                    <?php
                    $actor = (int) $row->actor_id ? get_userdata( (int) $row->actor_id ) : null;
                    $meta  = json_decode( (string) $row->meta, true );
                    ?>
                    <tr>
                        <td><?php echo esc_html( psy_persian_digits( (int) $row->id ) ); ?></td>
                        <td><?php echo esc_html( psy_jalali_date( $row->created_at, true ) ); ?></td>
                        <td><?php echo esc_html( $actor ? $actor->display_name . ' (#' . $actor->ID . ')' : 'سامانه / ناشناس' ); ?></td>
                        <td>
                            <strong><?php echo esc_html( $labels[ $row->action ] ?? $row->action ); ?></strong>
                            <div class="description"><code><?php echo esc_html( $row->action ); ?></code></div>
                        </td>
                        <td><?php echo esc_html( $row->object_type . ' #' . $row->object_id ); ?></td>
                        <td>
                            <?php if ( is_array( $meta ) && $meta ) : ?>
                                <code class="psy-audit-meta"><?php echo esc_html( wp_json_encode( $meta, JSON_UNESCAPED_UNICODE ) ); ?></code>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            $pages = (int) ceil( $total / $limit );
            if ( $pages > 1 ) {
                echo '<div class="tablenav"><div class="tablenav-pages">';
                echo wp_kses_post( paginate_links( array(
                    'base'      => add_query_arg( array( 'page' => 'psy-audit-log', 'paged' => '%#%' ), admin_url( 'admin.php' ) ),
                    'format'    => '',
                    'prev_text' => 'قبلی',
                    'next_text' => 'بعدی',
                    'total'     => $pages,
                    'current'   => $paged,
                    'type'      => 'plain',
                ) ) );
                echo '</div></div>';
            }
            ?>
        </div>
        <?php
    }
}
