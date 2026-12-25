<?php
/**
 * WooCommerce integration: currency, package materials, ownership checks and
 * authenticated material delivery.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_WooCommerce {

    const META_MATERIALS = '_psy_materials';

    /**
     * Register hooks.
     */
    public static function init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        add_filter( 'woocommerce_currencies', array( __CLASS__, 'register_currencies' ) );
        add_filter( 'woocommerce_currency_symbol', array( __CLASS__, 'currency_symbol' ), 10, 2 );
        add_filter( 'woocommerce_price_num_decimals', array( __CLASS__, 'price_decimals' ) );
        add_filter( 'formatted_woocommerce_price', array( __CLASS__, 'persian_price_digits' ), 10, 1 );

        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
        add_action( 'save_post_product', array( __CLASS__, 'save_materials' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );

        add_action( 'admin_post_psy_material', array( __CLASS__, 'handle_material_request' ) );
        add_action( 'admin_post_nopriv_psy_material', array( __CLASS__, 'handle_material_request' ) );

        // Run before WooCommerce's own template_redirect (priority 10) so an
        // empty cart on the checkout page does not redirect guests to /cart/
        // before the login gate can redirect them to the platform login page.
        add_action( 'template_redirect', array( __CLASS__, 'account_and_checkout_redirects' ), 5 );
    }

    /**
     * Register Iranian Toman as a WooCommerce currency.
     *
     * @param array $currencies Currencies.
     * @return array
     */
    public static function register_currencies( $currencies ) {
        $currencies['IRT'] = 'تومان ایران';
        if ( empty( $currencies['IRR'] ) ) {
            $currencies['IRR'] = 'ریال ایران';
        }
        return $currencies;
    }

    /**
     * Set localized symbols for Toman and Rial.
     *
     * @param string $symbol   Existing symbol.
     * @param string $currency Currency code.
     * @return string
     */
    public static function currency_symbol( $symbol, $currency ) {
        if ( 'IRT' === $currency ) {
            return 'تومان';
        }
        if ( 'IRR' === $currency ) {
            return 'ریال';
        }
        return $symbol;
    }

    /**
     * Iranian currencies are displayed without decimals.
     *
     * @param int $decimals Existing decimals.
     * @return int
     */
    public static function price_decimals( $decimals ) {
        $currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
        if ( in_array( $currency, array( 'IRT', 'IRR' ), true ) ) {
            return 0;
        }
        return $decimals;
    }

    /**
     * Convert Latin digits in WooCommerce price markup to Persian digits.
     *
     * @param string $formatted Formatted price.
     * @return string
     */
    public static function persian_price_digits( $formatted ) {
        return str_replace( array( ',', '.' ), array( '٬', '٫' ), psy_persian_digits( $formatted ) );
    }

    /**
     * Add the package materials meta box.
     */
    public static function add_meta_box() {
        add_meta_box(
            'psy-package-materials',
            'محتوای پکیج آموزشی',
            array( __CLASS__, 'render_meta_box' ),
            'product',
            'normal',
            'high'
        );
    }

    /**
     * Enqueue the shared admin repeater assets on product edit screens.
     *
     * @param string $hook_suffix Admin hook.
     */
    public static function admin_assets( $hook_suffix ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && 'product' === $screen->post_type && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
            wp_enqueue_style( 'psy-admin', PSY_ASSESSMENTS_URL . 'assets/admin/admin.css', array(), PSY_ASSESSMENTS_VERSION );
            wp_enqueue_script( 'psy-admin', PSY_ASSESSMENTS_URL . 'assets/admin/admin.js', array(), PSY_ASSESSMENTS_VERSION, true );
        }
    }

    /**
     * Render materials repeater in the product edit screen.
     *
     * @param WP_Post $post Product post.
     */
    public static function render_meta_box( $post ) {
        $materials = get_post_meta( (int) $post->ID, self::META_MATERIALS, true );
        $materials = is_array( $materials ) ? array_values( $materials ) : array();
        wp_nonce_field( 'psy_save_product_materials', 'psy_product_materials_nonce' );
        ?>
        <div class="psy-admin-repeater" data-psy-repeater="materials" data-placeholder="__MIDX__" data-min="0" data-next-index="<?php echo esc_attr( (string) count( $materials ) ); ?>">
            <p class="description">
                برای ساخت پکیج دیجیتال، محتوای متنی یا فایل‌های خصوصی را اضافه کنید. فایل‌های صوتی، تصویری و PDF باید در پوشه
                <code><?php echo esc_html( 'wp-content/uploads/psy-private/' ); ?></code>
                قرار گیرند و نام مسیر نسبی آن‌ها (برای نمونه <code>session-1.mp4</code>) وارد شود. این پوشه با قواعد وب‌سرور از دسترسی مستقیم مسدود می‌شود و فایل‌ها فقط پس از بررسی خرید از طریق سامانه ارائه می‌شوند.
            </p>
            <p class="description">پسوندهای مجاز فایل: pdf، mp4، m4v، webm، ogv، mp3، m4a، wav، ogg. با ذخیره محتوای دیجیتال، محصول به‌صورت مجازی علامت‌گذاری می‌شود.</p>

            <div class="psy-repeater__rows" data-psy-rows>
                <?php foreach ( $materials as $index => $material ) : ?>
                    <?php self::render_material_row( (int) $index, $material ); ?>
                <?php endforeach; ?>
            </div>

            <template data-psy-template="material-row">
                <?php self::render_material_row( '__MIDX__', array() ); ?>
            </template>

            <p><button type="button" class="button button-secondary" data-psy-add-row="materials">افزودن محتوا</button></p>
        </div>
        <?php
    }

    /**
     * Render one material repeater row.
     *
     * @param int|string $index    Row index.
     * @param array      $material Material values.
     */
    private static function render_material_row( $index, $material ) {
        $types = array(
            'text'  => 'متن آموزشی',
            'video' => 'ویدیو',
            'audio' => 'صوت',
            'pdf'   => 'فایل PDF',
        );
        $type = isset( $material['type'] ) && isset( $types[ $material['type'] ] ) ? $material['type'] : 'text';
        ?>
        <div class="psy-repeater__row">
            <div class="psy-repeater__row-head">
                <strong>بخش محتوا</strong>
                <button type="button" class="button-link-delete psy-remove-row" aria-label="حذف این بخش">حذف</button>
            </div>
            <div class="psy-admin-grid psy-admin-grid--3">
                <label>
                    <span>عنوان بخش</span>
                    <input type="text" name="psy_materials[<?php echo esc_attr( (string) $index ); ?>][title]" value="<?php echo esc_attr( $material['title'] ?? '' ); ?>" class="widefat" placeholder="مثلاً: تمرین تنفس آگاهانه">
                </label>
                <label>
                    <span>نوع محتوا</span>
                    <select name="psy_materials[<?php echo esc_attr( (string) $index ); ?>][type]" class="widefat">
                        <?php foreach ( $types as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>نام فایل خصوصی (برای ویدیو، صوت یا PDF)</span>
                    <input type="text" name="psy_materials[<?php echo esc_attr( (string) $index ); ?>][file]" value="<?php echo esc_attr( $material['file'] ?? '' ); ?>" class="widefat" placeholder="مثلاً: breathing.mp4">
                </label>
            </div>
            <label class="psy-admin-field-full">
                <span>متن آموزشی (برای نوع «متن آموزشی»)</span>
                <textarea name="psy_materials[<?php echo esc_attr( (string) $index ); ?>][content]" rows="4" class="large-text" placeholder="متن این بخش را وارد کنید. تگ‌های ساده مانند پاراگراف و فهرست پشتیبانی می‌شوند."><?php echo esc_textarea( $material['content'] ?? '' ); ?></textarea>
            </label>
        </div>
        <?php
    }

    /**
     * Save product materials.
     *
     * @param int     $post_id Product post ID.
     * @param WP_Post $post    Product post.
     */
    public static function save_materials( $post_id, $post ) {
        if ( ! isset( $_POST['psy_product_materials_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['psy_product_materials_nonce'] ) ), 'psy_save_product_materials' ) ) {
            return;
        }
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_product', $post_id ) ) {
            return;
        }

        $raw       = isset( $_POST['psy_materials'] ) && is_array( $_POST['psy_materials'] ) ? wp_unslash( $_POST['psy_materials'] ) : array();
        $materials = array();
        $types     = array( 'text', 'video', 'audio', 'pdf' );

        foreach ( array_values( $raw ) as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $title   = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
            $type    = sanitize_key( (string) ( $row['type'] ?? 'text' ) );
            $type    = in_array( $type, $types, true ) ? $type : 'text';
            $content = wp_kses_post( (string) ( $row['content'] ?? '' ) );
            $file    = PSY_Secure_Files::sanitize_relative_path( (string) ( $row['file'] ?? '' ) );

            if ( '' === $title && '' === $content && '' === $file ) {
                continue;
            }
            if ( '' === $title ) {
                $title = 'بخش ' . ( count( $materials ) + 1 );
            }
            if ( 'text' === $type ) {
                $file = '';
            } else {
                $content = '';
                if ( '' !== $file ) {
                    $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
                    if ( ! in_array( $ext, PSY_Secure_Files::allowed_extensions(), true ) ) {
                        $file = '';
                    }
                }
            }

            $materials[] = array(
                'title'   => $title,
                'type'    => $type,
                'content' => $content,
                'file'    => $file,
            );
        }

        if ( $materials ) {
            update_post_meta( $post_id, self::META_MATERIALS, $materials );
            update_post_meta( $post_id, '_virtual', 'yes' );
        } else {
            delete_post_meta( $post_id, self::META_MATERIALS );
        }
    }

    /**
     * Paid product IDs owned by a user.
     *
     * @param int $user_id User ID.
     * @return int[]
     */
    public static function get_purchased_product_ids( $user_id ) {
        static $cache = array();
        $user_id = absint( $user_id );
        if ( isset( $cache[ $user_id ] ) ) {
            return $cache[ $user_id ];
        }
        $ids = array();
        if ( ! $user_id || ! function_exists( 'wc_get_orders' ) ) {
            $cache[ $user_id ] = $ids;
            return $ids;
        }

        $orders = wc_get_orders( array(
            'customer_id' => $user_id,
            'status'      => array( 'processing', 'completed' ),
            'limit'       => -1,
        ) );
        foreach ( (array) $orders as $order ) {
            if ( ! $order ) {
                continue;
            }
            foreach ( $order->get_items() as $item ) {
                $product_id = (int) $item->get_product_id();
                $variation  = (int) $item->get_variation_id();
                if ( $product_id ) {
                    $ids[] = $product_id;
                }
                if ( $variation ) {
                    $ids[] = $variation;
                }
            }
        }
        $cache[ $user_id ] = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
        return $cache[ $user_id ];
    }

    /**
     * Whether a user owns a package through a paid order.
     *
     * @param int $user_id    User ID.
     * @param int $product_id Product ID.
     * @return bool
     */
    public static function user_owns_product( $user_id, $product_id ) {
        $owned = self::get_purchased_product_ids( $user_id );
        return in_array( absint( $product_id ), $owned, true );
    }

    /**
     * Redirect Woo account/checkout screens into the platform's Persian flows.
     */
    public static function account_and_checkout_redirects() {
        if ( is_admin() || wp_doing_ajax() || ! function_exists( 'is_checkout' ) ) {
            return;
        }
        $dashboard = psy_page_url( 'dashboard' );
        $login     = psy_page_url( 'login' );

        if ( function_exists( 'is_account_page' ) && is_account_page() ) {
            if ( is_user_logged_in() ) {
                wp_safe_redirect( $dashboard );
                exit;
            }
            wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $dashboard ), $login ) );
            exit;
        }

        if ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_user_logged_in() ) {
            $checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' );
            wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $checkout_url ), $login ) );
            exit;
        }
    }

    /**
     * Render purchased package viewer (called from dashboard).
     *
     * @param int $product_id Product ID.
     */
    public static function render_package_viewer( $product_id ) {
        $product_id = absint( $product_id );
        $user_id    = get_current_user_id();

        if ( ! $user_id ) {
            echo '<div class="psy-notice psy-notice--info">برای مشاهده پکیج وارد حساب کاربری شوید.</div>';
            return;
        }
        if ( ! function_exists( 'wc_get_product' ) ) {
            echo '<div class="psy-notice psy-notice--error">فروشگاه ووکامرس در دسترس نیست.</div>';
            return;
        }
        if ( ! self::user_owns_product( $user_id, $product_id ) ) {
            PSY_Audit_Log::log( 'package_access_denied', 'product', $product_id, array( 'user_id' => $user_id ) );
            echo '<div class="psy-notice psy-notice--error" role="alert">این پکیج در سفارش‌های تکمیل‌شده شما پیدا نشد.</div>';
            return;
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            echo '<div class="psy-notice psy-notice--error">پکیج پیدا نشد.</div>';
            return;
        }

        $materials = get_post_meta( $product_id, self::META_MATERIALS, true );
        $materials = is_array( $materials ) ? array_values( $materials ) : array();

        PSY_Audit_Log::log( 'package_viewed', 'product', $product_id, array( 'user_id' => $user_id ) );
        ?>
        <div class="psy-package-viewer">
            <div class="psy-package-viewer__head">
                <div>
                    <p class="psy-eyebrow">پکیج خریداری‌شده</p>
                    <h1><?php echo esc_html( $product->get_name() ); ?></h1>
                </div>
                <a class="psy-btn psy-btn--ghost psy-btn--sm" href="<?php echo esc_url( psy_page_url( 'dashboard', array( 'psy_tab' => 'packages' ) ) ); ?>">بازگشت به پکیج‌های من</a>
            </div>

            <?php if ( ! $materials ) : ?>
                <div class="psy-empty psy-empty--compact"><p>محتوای این پکیج هنوز در سامانه بارگذاری نشده است.</p></div>
            <?php else : ?>
                <div class="psy-material-list">
                    <?php foreach ( $materials as $index => $material ) : ?>
                        <?php
                        $type  = $material['type'] ?? 'text';
                        $title = $material['title'] ?? 'بخش آموزشی';
                        $file  = $material['file'] ?? '';
                        ?>
                        <article class="psy-material">
                            <h2>
                                <span aria-hidden="true"><?php echo psy_inline_icon( 'text' === $type ? 'book' : ( 'audio' === $type ? 'headphones' : ( 'video' === $type ? 'play' : 'file' ) ), 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <?php echo esc_html( $title ); ?>
                            </h2>
                            <?php if ( 'text' === $type ) : ?>
                                <div class="psy-prose"><?php echo wp_kses_post( wpautop( (string) ( $material['content'] ?? '' ) ) ); ?></div>
                            <?php else : ?>
                                <?php
                                $resolved = '' !== $file ? PSY_Secure_Files::resolve( $file ) : new WP_Error( 'psy_file_missing', 'no file' );
                                if ( is_wp_error( $resolved ) ) :
                                    ?>
                                    <p class="psy-material__pending">این محتوا در حال آماده‌سازی است.</p>
                                <?php else : ?>
                                    <?php
                                    $nonce = wp_create_nonce( 'psy_material_' . $product_id . '_' . (int) $index );
                                    $url   = add_query_arg( array(
                                        'action'   => 'psy_material',
                                        'product'  => $product_id,
                                        'index'    => (int) $index,
                                        '_wpnonce' => $nonce,
                                    ), admin_url( 'admin-post.php' ) );
                                    ?>
                                    <?php if ( 'video' === $type ) : ?>
                                        <video class="psy-material__video" controls preload="metadata" controlsList="nodownload" src="<?php echo esc_url( $url ); ?>">
                                            مرورگر شما امکان پخش ویدیو را ندارد.
                                        </video>
                                    <?php elseif ( 'audio' === $type ) : ?>
                                        <audio class="psy-material__audio" controls preload="metadata" controlsList="nodownload" src="<?php echo esc_url( $url ); ?>">
                                            مرورگر شما امکان پخش صوت را ندارد.
                                        </audio>
                                    <?php else : ?>
                                        <p>فایل PDF این بخش به‌صورت امن و فقط برای خریداران نمایش داده می‌شود.</p>
                                        <a class="psy-btn psy-btn--secondary psy-btn--sm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
                                            <?php echo psy_inline_icon( 'file', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            مشاهده فایل PDF
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Handle authenticated private material requests.
     */
    public static function handle_material_request() {
        $product_id = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
        $index      = isset( $_GET['index'] ) ? absint( $_GET['index'] ) : 0;
        $nonce      = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

        if ( ! is_user_logged_in() ) {
            wp_die( 'برای دریافت این محتوا باید وارد حساب کاربری شوید.', 'دسترسی محدود', array( 'response' => 401 ) );
        }
        if ( ! wp_verify_nonce( $nonce, 'psy_material_' . $product_id . '_' . $index ) ) {
            wp_die( 'پیوند دریافت محتوا معتبر نیست یا منقضی شده است.', 'دسترسی محدود', array( 'response' => 403 ) );
        }

        $user_id = get_current_user_id();
        if ( ! PSY_Rate_Limiter::allow( 'material_download', 180, 10 * MINUTE_IN_SECONDS, (string) $user_id ) ) {
            wp_die( 'تعداد درخواست‌های شما زیاد است. کمی بعد دوباره تلاش کنید.', 'محدودیت موقت', array( 'response' => 429 ) );
        }
        if ( ! self::user_owns_product( $user_id, $product_id ) ) {
            PSY_Audit_Log::log( 'package_access_denied', 'product', $product_id, array( 'user_id' => $user_id, 'stage' => 'stream' ) );
            wp_die( 'شما مالک این پکیج نیستید.', 'دسترسی محدود', array( 'response' => 403 ) );
        }

        $materials = get_post_meta( $product_id, self::META_MATERIALS, true );
        if ( ! is_array( $materials ) || ! isset( $materials[ $index ] ) ) {
            wp_die( 'این بخش از پکیج پیدا نشد.', 'خطای محتوا', array( 'response' => 404 ) );
        }
        $material = $materials[ $index ];
        $type     = $material['type'] ?? '';
        if ( ! in_array( $type, array( 'video', 'audio', 'pdf' ), true ) ) {
            wp_die( 'این نوع محتوا قابل دریافت نیست.', 'خطای محتوا', array( 'response' => 404 ) );
        }

        $path = PSY_Secure_Files::resolve( (string) ( $material['file'] ?? '' ) );
        if ( is_wp_error( $path ) ) {
            wp_die( 'فایل این محتوا پیدا نشد.', 'خطای فایل', array( 'response' => 404 ) );
        }
        $extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
        if ( ! in_array( $extension, PSY_Secure_Files::allowed_extensions(), true ) ) {
            wp_die( 'نوع فایل مجاز نیست.', 'خطای فایل', array( 'response' => 403 ) );
        }

        PSY_Audit_Log::log( 'package_material_viewed', 'product', $product_id, array( 'user_id' => $user_id, 'material_index' => $index ) );
        PSY_Secure_Files::stream( $path, (string) ( $material['title'] ?? '' ) );
    }
}
