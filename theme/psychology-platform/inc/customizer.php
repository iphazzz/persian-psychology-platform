<?php
/**
 * Customizer: branding, colors, contact details and homepage copy.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register theme settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function psy_customize_register( $wp_customize ) {
    $wp_customize->add_panel( 'psy_theme_panel', array(
        'title'       => 'تنظیمات قالب آرام‌نگار',
        'description' => 'برند، رنگ‌ها، اطلاعات تماس و متن‌های صفحه اصلی را اینجا تنظیم کنید. برای فروشگاه، واحد پول را در تنظیمات ووکامرس انتخاب کنید (ریال یا تومان).',
        'priority'    => 20,
    ) );

    // Branding.
    $wp_customize->add_section( 'psy_branding', array( 'title' => 'برند و هویت', 'panel' => 'psy_theme_panel' ) );
    $brand_fields = array(
        'brand_name'    => array( 'label' => 'نام برند', 'default' => 'آرام‌نگار', 'type' => 'text' ),
        'brand_tagline' => array( 'label' => 'شعار برند', 'default' => 'روان‌شناسی برای زندگی روزمره', 'type' => 'text' ),
        'footer_about'  => array( 'label' => 'معرفی کوتاه در پانویس', 'default' => 'فضایی آرام برای خودشناسی، یادگیری مهارت‌های ارتباطی و ساختن گام‌های کوچک اما واقعی در زندگی روزمره.', 'type' => 'textarea' ),
    );
    foreach ( $brand_fields as $key => $field ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $field['default'],
            'sanitize_callback' => 'textarea' === $field['type'] ? 'sanitize_textarea_field' : 'sanitize_text_field',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( $key, array(
            'label'   => $field['label'],
            'section' => 'psy_branding',
            'type'    => $field['type'],
        ) );
    }
    // The logo itself is managed by WordPress core under Site Identity (custom_logo).

    // Colors.
    $wp_customize->add_section( 'psy_colors', array(
        'title'       => 'رنگ‌های برند',
        'description' => 'رنگ‌های پیش‌فرض با کنتراست دسترس‌پذیر انتخاب شده‌اند. در صورت تغییر، کنتراست متن و پس‌زمینه را بررسی کنید.',
        'panel'       => 'psy_theme_panel',
    ) );
    $colors = array(
        'color_ink'       => array( 'رنگ متن اصلی', '#24332b' ),
        'color_sage_deep' => array( 'سبز مریم‌گلی تیره (دکمه‌ها)', '#3f5d4d' ),
        'color_sage'      => array( 'سبز مریم‌گلی', '#6f8b7b' ),
        'color_clay'      => array( 'رنگ خاکی گرم (تأکید)', '#b8735a' ),
        'color_gold'      => array( 'طلایی آرام', '#b28c4d' ),
        'color_paper'     => array( 'پس‌زمینه کرم', '#f8f5ed' ),
        'color_surface'   => array( 'سطح کارت‌ها', '#fffdf7' ),
    );
    foreach ( $colors as $key => $data ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $data[1],
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'refresh',
        ) );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $key, array(
            'label'   => $data[0],
            'section' => 'psy_colors',
        ) ) );
    }

    // Contact.
    $wp_customize->add_section( 'psy_contact', array(
        'title'       => 'اطلاعات تماس',
        'description' => 'فقط فیلدهایی که پر شوند در سایت نمایش داده می‌شوند. نشانی ایمیل پیش‌فرض، ایمیل مدیر وردپرس است.',
        'panel'       => 'psy_theme_panel',
    ) );
    $contact_fields = array(
        'contact_email'   => array( 'label' => 'ایمیل تماس', 'default' => get_option( 'admin_email' ), 'sanitize' => 'sanitize_email', 'type' => 'email' ),
        'contact_phone'   => array( 'label' => 'تلفن تماس', 'default' => '', 'sanitize' => 'sanitize_text_field', 'type' => 'text' ),
        'contact_address' => array( 'label' => 'نشانی', 'default' => '', 'sanitize' => 'sanitize_textarea_field', 'type' => 'textarea' ),
        'contact_hours'   => array( 'label' => 'ساعات پاسخ‌گویی', 'default' => '', 'sanitize' => 'sanitize_text_field', 'type' => 'text' ),
        'social_instagram'=> array( 'label' => 'نشانی اینستاگرام', 'default' => '', 'sanitize' => 'esc_url_raw', 'type' => 'url' ),
        'social_telegram' => array( 'label' => 'نشانی تلگرام', 'default' => '', 'sanitize' => 'esc_url_raw', 'type' => 'url' ),
    );
    foreach ( $contact_fields as $key => $field ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $field['default'],
            'sanitize_callback' => $field['sanitize'],
        ) );
        $wp_customize->add_control( $key, array(
            'label'   => $field['label'],
            'section' => 'psy_contact',
            'type'    => $field['type'],
        ) );
    }

    // Homepage.
    $wp_customize->add_section( 'psy_home', array(
        'title'       => 'متن‌های صفحه اصلی',
        'description' => 'اگر نشانی دکمه‌ها خالی باشد، به صفحه آزمون‌ها یا فروشگاه لینک می‌شوند.',
        'panel'       => 'psy_theme_panel',
    ) );
    $home_fields = array(
        'hero_kicker'          => array( 'label' => 'برچسب بالای عنوان', 'default' => 'روان‌شناسی برای زندگی روزمره', 'type' => 'text' ),
        'hero_title'           => array( 'label' => 'عنوان اصلی', 'default' => 'خودت را بهتر بشناس؛ رابطه‌ات را عمیق‌تر کن.', 'type' => 'textarea' ),
        'hero_text'            => array( 'label' => 'متن معرفی', 'default' => 'با آزمون‌های ساختارمند، الگوهای فکری، هیجانی و ارتباطی خود را بشناسید. گزارش‌های گام‌به‌گام به شما کمک می‌کنند نقطه شروع بعدی را روشن ببینید.', 'type' => 'textarea' ),
        'hero_primary_label'   => array( 'label' => 'دکمه اصلی — متن', 'default' => 'شروع آزمون روانشناسی', 'type' => 'text' ),
        'hero_primary_url'     => array( 'label' => 'دکمه اصلی — نشانی (اختیاری)', 'default' => '', 'type' => 'url', 'sanitize' => 'esc_url_raw' ),
        'hero_secondary_label' => array( 'label' => 'دکمه دوم — متن', 'default' => 'مشاهده پکیج‌های آموزشی', 'type' => 'text' ),
        'hero_secondary_url'   => array( 'label' => 'دکمه دوم — نشانی (اختیاری)', 'default' => '', 'type' => 'url', 'sanitize' => 'esc_url_raw' ),
        'hero_quote'           => array( 'label' => 'جمله کوتاه در تصویر صفحه اصلی', 'default' => 'پرسش‌های درست، شروعِ شناخت‌اند.', 'type' => 'text' ),
        'cta_title'            => array( 'label' => 'عنوان بخش پایانی', 'default' => 'آماده‌اید از یک قدم کوچک شروع کنید؟', 'type' => 'text' ),
        'cta_text'             => array( 'label' => 'متن بخش پایانی', 'default' => 'یک آزمون کوتاه می‌تواند آغاز گفت‌وگویی تازه با خودتان باشد. امروز اولین قدم را بردارید.', 'type' => 'textarea' ),
        'cta_label'            => array( 'label' => 'دکمه بخش پایانی — متن', 'default' => 'شروع آزمون روانشناسی', 'type' => 'text' ),
        'cta_url'              => array( 'label' => 'دکمه بخش پایانی — نشانی (اختیاری)', 'default' => '', 'type' => 'url', 'sanitize' => 'esc_url_raw' ),
    );
    foreach ( $home_fields as $key => $field ) {
        $sanitize = $field['sanitize'] ?? ( 'textarea' === $field['type'] ? 'sanitize_textarea_field' : 'sanitize_text_field' );
        $wp_customize->add_setting( $key, array(
            'default'           => $field['default'],
            'sanitize_callback' => $sanitize,
        ) );
        $wp_customize->add_control( $key, array(
            'label'   => $field['label'],
            'section' => 'psy_home',
            'type'    => $field['type'],
        ) );
    }

    // Footer/legal.
    $wp_customize->add_section( 'psy_footer_legal', array( 'title' => 'اطلاعات حقوقی و پانویس', 'panel' => 'psy_theme_panel' ) );
    $legal_fields = array(
        'legal_business_name'   => array( 'label' => 'نام حقوقی مرکز (اختیاری)', 'default' => '' ),
        'legal_registration_no' => array( 'label' => 'شماره ثبت یا مجوز (اختیاری)', 'default' => '' ),
        'legal_address'         => array( 'label' => 'نشانی حقوقی (اختیاری)', 'default' => '', 'type' => 'textarea' ),
        'footer_note'           => array( 'label' => 'یادداشت کوتاه پایین پانویس', 'default' => '' ),
    );
    foreach ( $legal_fields as $key => $field ) {
        $wp_customize->add_setting( $key, array(
            'default'           => $field['default'],
            'sanitize_callback' => isset( $field['type'] ) && 'textarea' === $field['type'] ? 'sanitize_textarea_field' : 'sanitize_text_field',
        ) );
        $wp_customize->add_control( $key, array(
            'label'   => $field['label'],
            'section' => 'psy_footer_legal',
            'type'    => $field['type'] ?? 'text',
        ) );
    }
}
add_action( 'customize_register', 'psy_customize_register' );
