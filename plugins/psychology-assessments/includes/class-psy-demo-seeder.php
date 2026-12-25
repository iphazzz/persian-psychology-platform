<?php
/**
 * One-click demo content installer.
 *
 * Creates the complete set of public pages, menus, sample articles, FAQs,
 * sample educational packages and clearly-labelled sample assessments.
 * Existing content is never overwritten when it can be matched by demo key.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Demo_Seeder {

    const PAGE = 'psy-demo-content';

    /**
     * Register hooks.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
        add_action( 'admin_post_psy_install_demo', array( __CLASS__, 'handle_install' ) );
    }

    /**
     * Add submenu.
     */
    public static function menu() {
        add_submenu_page(
            'psy-assessments',
            'نصب محتوای نمونه',
            'نصب محتوای نمونه',
            'manage_options',
            self::PAGE,
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Render installer page.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی به این بخش مجاز نیست.' );
        }
        $last    = get_option( 'psy_demo_seeded_at' );
        $summary = get_transient( 'psy_demo_result_' . get_current_user_id() );
        if ( $summary ) {
            delete_transient( 'psy_demo_result_' . get_current_user_id() );
        }
        ?>
        <div class="wrap psy-admin-wrap">
            <h1>نصب محتوای نمونه</h1>
            <p class="description">این ابزار ساختار کامل اولیه را می‌سازد تا بتوانید تمام صفحه‌ها، آزمون‌ها، فروشگاه و مسیر زوجین را همان ابتدا امتحان کنید. محتوای ساخته‌شده قابل ویرایش است و نصب دوباره، صفحه‌ها و آزمون‌های موجود را بازنویسی نمی‌کند.</p>

            <?php if ( $summary ) : ?>
                <div class="notice notice-success"><p>
                    <?php
                    echo esc_html( 'نصب محتوا انجام شد. صفحه‌های ساخته‌شده: ' . (int) ( $summary['pages'] ?? 0 )
                        . ' | نوشته‌ها: ' . (int) ( $summary['posts'] ?? 0 )
                        . ' | سوالات متداول: ' . (int) ( $summary['faqs'] ?? 0 )
                        . ' | محصولات نمونه: ' . (int) ( $summary['products'] ?? 0 )
                        . ' | آزمون‌های نمونه: ' . (int) ( $summary['assessments'] ?? 0 ) );
                    ?>
                </p></div>
            <?php endif; ?>
            <?php if ( $last ) : ?>
                <p>آخرین نصب: <strong><?php echo esc_html( psy_jalali_date( $last, true ) ); ?></strong></p>
            <?php endif; ?>

            <div class="notice notice-warning inline">
                <p><strong>پیش از نصب بررسی کنید:</strong></p>
                <ul>
                    <li>ووکامرس فعال باشد و واحد پول فروشگاه روی «ریال ایران (IRR)» یا «تومان ایران (IRT)» تنظیم شده باشد. قیمت‌های نمونه بر همین اساس انتخاب می‌شوند.</li>
                    <li>آزمون‌های نمونه با برچسب «نمونه آموزشی — غیربالینی» منتشر می‌شوند. پیش از استفاده واقعی، سؤالات، امتیازدهی و تفسیرها باید توسط کارشناس واجد صلاحیت روان‌شناسی بازبینی و از بخش ویرایش آزمون تأیید شوند.</li>
                    <li>متن صفحات حقوقی و حریم خصوصی «نمونه» است و باید با خدمات واقعی شما تطبیق داده شود.</li>
                    <li>برای کارکرد ثبت‌نام و بازیابی رمز عبور، ارسال ایمیل از هاست (SMTP معتبر) لازم است.</li>
                </ul>
            </div>

            <p>این نصب‌کننده صفحه‌های اصلی، وبلاگ، تماس، سؤالات متداول، خدمات، قوانین، حریم خصوصی، آزمون‌ها، داشبورد، ورود، ثبت‌نام، بازیابی رمز، دعوت از همسر، سبد خرید، تسویه حساب و حساب کاربری ووکامرس را می‌سازد. همچنین منوهای اصلی و پانویس را تنظیم می‌کند و ثبت‌نام کاربران را فعال می‌کند.</p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="psy_install_demo">
                <?php wp_nonce_field( 'psy_install_demo' ); ?>
                <button type="submit" class="button button-primary button-hero">نصب / تکمیل محتوای نمونه</button>
            </form>
        </div>
        <?php
    }

    /**
     * Handle installer request.
     */
    public static function handle_install() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        check_admin_referer( 'psy_install_demo' );

        $summary = self::run();
        set_transient( 'psy_demo_result_' . get_current_user_id(), $summary, 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Run demo installation.
     *
     * @return array Summary counts.
     */
    public static function run() {
        require_once PSY_ASSESSMENTS_DIR . 'includes/class-psy-demo-data.php';

        $summary = array(
            'pages'       => 0,
            'posts'       => 0,
            'faqs'        => 0,
            'products'    => 0,
            'assessments' => 0,
        );

        $map = (array) get_option( 'psy_core_pages', array() );

        // 1. Pages.
        foreach ( PSY_Demo_Data::pages() as $key => $page ) {
            $id = self::create_page( $page );
            if ( $id ) {
                $map[ $key ] = $id;
                $summary['pages']++;
            }
            if ( 'blog' === $key && $id ) {
                update_option( 'page_for_posts', $id );
            }
        }

        // WooCommerce pages.
        if ( class_exists( 'WooCommerce' ) ) {
            $woo_pages = array(
                'store'     => array( 'option' => 'woocommerce_shop_page_id', 'slug' => 'store', 'title' => 'فروشگاه پکیج‌ها', 'content' => '' ),
                'cart'      => array( 'option' => 'woocommerce_cart_page_id', 'slug' => 'cart', 'title' => 'سبد خرید', 'content' => '[woocommerce_cart]' ),
                'checkout'  => array( 'option' => 'woocommerce_checkout_page_id', 'slug' => 'checkout', 'title' => 'تسویه حساب', 'content' => '[woocommerce_checkout]' ),
                'account'   => array( 'option' => 'woocommerce_myaccount_page_id', 'slug' => 'account', 'title' => 'حساب کاربری', 'content' => '[woocommerce_my_account]' ),
            );
            foreach ( $woo_pages as $key => $config ) {
                $id = self::ensure_woo_page( $config['option'], $config['slug'], $config['title'], $config['content'], $key );
                if ( $id ) {
                    $map[ $key ] = $id;
                }
            }
        }

        update_option( 'psy_core_pages', $map );

        if ( ! empty( $map['home'] ) ) {
            update_option( 'show_on_front', 'page' );
            update_option( 'page_on_front', (int) $map['home'] );
        }
        if ( ! empty( $map['blog'] ) ) {
            update_option( 'page_for_posts', (int) $map['blog'] );
        }
        update_option( 'users_can_register', 1 );
        update_option( 'default_role', 'subscriber' );

        // Set neutral Persian site identity only when WordPress still has its stock English defaults.
        $current_name = (string) get_option( 'blogname' );
        if ( '' === trim( $current_name ) || in_array( $current_name, array( 'My WordPress', 'WordPress', 'My Blog', 'Just another WordPress site' ), true ) ) {
            update_option( 'blogname', 'آرام‌نگار' );
        }
        $current_desc = (string) get_option( 'blogdescription' );
        if ( '' === trim( $current_desc ) || in_array( $current_desc, array( 'Just another WordPress site', 'Another WordPress site' ), true ) ) {
            update_option( 'blogdescription', 'روان‌شناسی برای زندگی روزمره' );
        }

        // 2. FAQs.
        foreach ( PSY_Demo_Data::faqs() as $index => $faq ) {
            $key = 'faq-' . ( $index + 1 );
            if ( self::find_by_demo_key( 'psy_faq', $key ) ) {
                continue;
            }
            $post_id = wp_insert_post( array(
                'post_type'    => 'psy_faq',
                'post_status'  => 'publish',
                'post_title'   => $faq['question'],
                'post_content' => wp_kses_post( wpautop( $faq['answer'] ) ),
                'meta_input'   => array( '_psy_demo_key' => $key ),
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
            if ( $post_id && ! is_wp_error( $post_id ) ) {
                $summary['faqs']++;
            }
        }

        // 3. Blog category and posts.
        $cat_id = self::ensure_term( 'مقالات روان‌شناسی', 'psychology-articles', 'category' );
        foreach ( PSY_Demo_Data::posts() as $post ) {
            if ( self::find_by_demo_key( 'post', $post['key'] ) ) {
                continue;
            }
            $post_id = wp_insert_post( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'post_title'     => $post['title'],
                'post_name'      => $post['slug'],
                'post_excerpt'   => $post['excerpt'],
                'post_content'   => $post['content'],
                'post_category'  => $cat_id ? array( (int) $cat_id ) : array(),
                'meta_input'     => array( '_psy_demo_key' => $post['key'] ),
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
            if ( $post_id && ! is_wp_error( $post_id ) ) {
                $summary['posts']++;
            }
        }

        // 4. WooCommerce demo products.
        $product_ids = array();
        if ( class_exists( 'WC_Product_Simple' ) ) {
            $product_cats = array(
                'self-awareness' => array( 'پکیج‌های خودشناسی', 'self-awareness-packages' ),
                'relationships'  => array( 'پکیج‌های رابطه', 'relationship-packages' ),
            );
            $cat_map = array();
            foreach ( $product_cats as $slug => $info ) {
                $cat_map[ $slug ] = self::ensure_term( $info[0], $info[1], 'product_cat' );
            }
            $currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'IRT';
            foreach ( PSY_Demo_Data::products() as $product_data ) {
                $existing_id = self::find_by_demo_key( 'product', $product_data['key'] );
                if ( $existing_id ) {
                    $product_ids[ $product_data['key'] ] = (int) $existing_id;
                    continue;
                }
                $product = new WC_Product_Simple();
                $product->set_name( $product_data['name'] );
                $product->set_slug( $product_data['slug'] );
                $product->set_status( 'publish' );
                $product->set_catalog_visibility( 'visible' );
                $product->set_description( $product_data['description'] );
                $product->set_short_description( $product_data['short'] );
                $product->set_virtual( true );
                $price = $product_data['prices'][ $currency ] ?? $product_data['prices']['default'];
                $product->set_regular_price( $price );
                $product->set_price( $price );
                if ( ! empty( $cat_map[ $product_data['category'] ] ) ) {
                    $product->set_category_ids( array( (int) $cat_map[ $product_data['category'] ] ) );
                }
                $id = $product->save();
                if ( $id ) {
                    update_post_meta( $id, '_psy_demo_key', $product_data['key'] );
                    update_post_meta( $id, '_psy_materials', $product_data['materials'] );
                    $product_ids[ $product_data['key'] ] = (int) $id;
                    $summary['products']++;
                }
            }
        }

        // 5. Sample assessments.
        $assessment_cats = array(
            'self-awareness' => array( 'خودشناسی و مدیریت استرس', 'self-awareness-and-stress' ),
            'relationships'  => array( 'روابط و زوجین', 'relationships-and-couples' ),
        );
        $assessment_cat_map = array();
        foreach ( $assessment_cats as $slug => $info ) {
            $term = term_exists( $slug, PSY_Assessments_Repository::CATEGORY_TAXONOMY );
            if ( $term ) {
                $assessment_cat_map[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
            } else {
                $created = wp_insert_term( $info[0], PSY_Assessments_Repository::CATEGORY_TAXONOMY, array( 'slug' => $slug, 'description' => $info[0] ) );
                $assessment_cat_map[ $slug ] = is_wp_error( $created ) ? 0 : (int) $created['term_id'];
            }
        }

        foreach ( PSY_Demo_Data::assessments( $product_ids ) as $definition ) {
            $slug = $definition['assessment']['slug'];
            if ( PSY_Assessments_Repository::get_by_slug( $slug ) ) {
                continue;
            }
            $assessment = $definition['assessment'];
            $is_relationship = ( false !== strpos( $slug, 'relationship' ) || false !== strpos( $slug, 'emotional' ) );
            $assessment['category_id'] = $is_relationship
                ? (int) ( $assessment_cat_map['relationships'] ?? 0 )
                : (int) ( $assessment_cat_map['self-awareness'] ?? 0 );
            $assessment['status']      = 'published';
            $assessment['is_demo']     = 1;

            $settings = $definition['settings'];
            $settings['approval_status']  = 'unapproved';
            $settings['approved_by_name'] = '';
            $settings['approved_at']      = '';

            $result = PSY_Assessments_Repository::import_definition( $assessment, $definition['questions'], $settings, true );
            if ( ! is_wp_error( $result ) ) {
                $summary['assessments']++;
            }
        }

        // 6. Classic menus.
        $primary_id = self::ensure_menu( 'منوی اصلی آرام‌نگار', array( 'home', 'assessments', 'store', 'couples', 'blog', 'about', 'contact' ), $map );
        $footer_id  = self::ensure_menu( 'منوی پانویس آرام‌نگار', array( 'about', 'services', 'faq', 'contact', 'terms', 'privacy' ), $map );
        if ( $primary_id || $footer_id ) {
            $locations = get_theme_mod( 'nav_menu_locations', array() );
            $locations = is_array( $locations ) ? $locations : array();
            if ( $primary_id ) {
                $locations['primary'] = (int) $primary_id;
            }
            if ( $footer_id ) {
                $locations['footer'] = (int) $footer_id;
            }
            set_theme_mod( 'nav_menu_locations', $locations );
        }

        update_option( 'psy_demo_seeded_at', psy_now_mysql() );
        PSY_Audit_Log::log( 'demo_content_installed', 'platform', 0, array(
            'pages'       => $summary['pages'],
            'posts'       => $summary['posts'],
            'faqs'        => $summary['faqs'],
            'products'    => $summary['products'],
            'assessments' => $summary['assessments'],
        ) );

        return $summary;
    }

    /**
     * Create or reuse a core page.
     *
     * @param array $page Page data.
     * @return int Page ID or 0.
     */
    private static function create_page( $page ) {
        $existing = get_page_by_path( $page['slug'], OBJECT, 'page' );
        if ( ! $existing ) {
            $found = get_posts( array(
                'post_type'      => 'page',
                'post_status'    => 'any',
                'meta_key'       => '_psy_demo_key',
                'meta_value'     => $page['slug'],
                'fields'         => 'ids',
                'posts_per_page' => 1,
            ) );
            if ( $found ) {
                $existing = get_post( (int) $found[0] );
            }
        }

        if ( $existing ) {
            $id = (int) $existing->ID;
            update_post_meta( $id, '_psy_demo_key', $page['slug'] );
            $current_template = get_post_meta( $id, '_wp_page_template', true );
            if ( $page['template'] && ( empty( $current_template ) || 'default' === $current_template ) ) {
                update_post_meta( $id, '_wp_page_template', $page['template'] );
            }
            if ( ! empty( $page['meta'] ) && is_array( $page['meta'] ) ) {
                foreach ( $page['meta'] as $meta_key => $meta_value ) {
                    update_post_meta( $id, $meta_key, $meta_value );
                }
            }
            return $id;
        }

        $postarr = array(
            'post_type'      => 'page',
            'post_status'    => 'publish',
            'post_title'     => $page['title'],
            'post_name'      => $page['slug'],
            'post_content'   => $page['content'],
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
            'meta_input'     => array_merge(
                array( '_psy_demo_key' => $page['slug'] ),
                ! empty( $page['meta'] ) && is_array( $page['meta'] ) ? $page['meta'] : array()
            ),
        );
        $id = wp_insert_post( $postarr );
        if ( ! $id || is_wp_error( $id ) ) {
            return 0;
        }
        if ( $page['template'] ) {
            update_post_meta( (int) $id, '_wp_page_template', $page['template'] );
        }
        return (int) $id;
    }

    /**
     * Ensure a WooCommerce page exists and is assigned to its option.
     *
     * @param string $option_name Option key.
     * @param string $slug        Slug.
     * @param string $title       Title.
     * @param string $content     Content.
     * @param string $map_key     Core page key.
     * @return int Page ID or 0.
     */
    private static function ensure_woo_page( $option_name, $slug, $title, $content, $map_key ) {
        $id = (int) get_option( $option_name, 0 );
        $post = $id ? get_post( $id ) : null;
        if ( ! $post || 'page' !== $post->post_type ) {
            $existing = get_page_by_path( $slug, OBJECT, 'page' );
            $post     = $existing ?: null;
        }
        if ( ! $post ) {
            $id = wp_insert_post( array(
                'post_type'      => 'page',
                'post_status'    => 'publish',
                'post_title'     => $title,
                'post_name'      => $slug,
                'post_content'   => $content,
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
                'meta_input'     => array( '_psy_demo_key' => $map_key ),
            ) );
            if ( ! $id || is_wp_error( $id ) ) {
                return 0;
            }
            $id = (int) $id;
        } else {
            $id       = (int) $post->ID;
            $defaults = array( 'Shop', 'Cart', 'Checkout', 'My account', 'فروشگاه', 'سبد خرید', 'تسویه حساب', 'حساب کاربری' );
            $update   = array();
            if ( in_array( $post->post_title, $defaults, true ) || '' === trim( $post->post_title ) ) {
                $update['post_title'] = $title;
            }
            if ( in_array( $post->post_name, array( 'shop', 'cart', 'checkout', 'my-account' ), true ) ) {
                $update['post_name'] = $slug;
            }
            // Replace stock WooCommerce block/shortcode page bodies with the classic
            // shortcodes the theme is styled for, while preserving custom content.
            if ( $content ) {
                $current = (string) $post->post_content;
                $stock   = '' === trim( $current );
                $markers = array( 'woocommerce/cart', 'woocommerce/checkout', 'woocommerce/my-account', 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account' );
                foreach ( $markers as $marker ) {
                    if ( false !== strpos( $current, $marker ) ) {
                        $stock = true;
                        break;
                    }
                }
                if ( $stock && $current !== $content ) {
                    $update['post_content'] = $content;
                }
            }
            if ( $update ) {
                $update['ID'] = $id;
                wp_update_post( $update );
            }
            update_post_meta( $id, '_psy_demo_key', $map_key );
        }
        update_option( $option_name, $id );
        return $id;
    }

    /**
     * Get or create a term and return its ID.
     *
     * @param string $name     Term name.
     * @param string $slug     Slug.
     * @param string $taxonomy Taxonomy.
     * @return int
     */
    private static function ensure_term( $name, $slug, $taxonomy ) {
        $existing = term_exists( $slug, $taxonomy );
        if ( $existing ) {
            return (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
        }
        $created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
        return is_wp_error( $created ) ? 0 : (int) $created['term_id'];
    }

    /**
     * Find a seeded post by demo key.
     *
     * @param string $post_type Post type.
     * @param string $key       Demo key.
     * @return int
     */
    private static function find_by_demo_key( $post_type, $key ) {
        $posts = get_posts( array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'meta_key'       => '_psy_demo_key',
            'meta_value'     => $key,
            'fields'         => 'ids',
            'posts_per_page' => 1,
        ) );
        return $posts ? (int) $posts[0] : 0;
    }

    /**
     * Create a classic menu when it does not exist, and populate it once.
     *
     * @param string $name  Menu name.
     * @param array  $keys  Core page keys.
     * @param array  $map   Core page map.
     * @return int Menu term ID.
     */
    private static function ensure_menu( $name, $keys, $map ) {
        $menu = wp_get_nav_menu_object( $name );
        $menu_id = $menu ? (int) $menu->term_id : 0;
        if ( ! $menu_id ) {
            $menu_id = wp_create_nav_menu( $name );
            if ( is_wp_error( $menu_id ) ) {
                return 0;
            }
            $menu_id = (int) $menu_id;
        }
        $existing_items = wp_get_nav_menu_items( $menu_id );
        if ( $existing_items ) {
            return $menu_id;
        }
        $position = 1;
        foreach ( $keys as $key ) {
            if ( empty( $map[ $key ] ) || ! get_post( (int) $map[ $key ] ) ) {
                continue;
            }
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => get_the_title( (int) $map[ $key ] ),
                'menu-item-object'    => 'page',
                'menu-item-object-id' => (int) $map[ $key ],
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
                'menu-item-position'  => $position,
            ) );
            $position++;
        }
        return $menu_id;
    }
}
