<?php
/**
 * Site header.
 *
 * @package PsychologyPlatform
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8f5ed">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary">پرش به محتوای اصلی</a>

<header class="site-header" id="site-header">
    <div class="psy-container psy-header__inner">
        <div class="site-brand">
            <?php psy_render_brand( 'header' ); ?>
        </div>

        <nav class="primary-nav" id="primary-nav" aria-label="منوی اصلی">
            <div class="primary-nav__head">
                <span class="primary-nav__title">منوی سایت</span>
                <button type="button" class="nav-close" data-psy-nav-close aria-label="بستن منو">
                    <?php echo psy_icon( 'close', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </button>
            </div>
            <?php
            wp_nav_menu( array(
                'theme_location' => 'primary',
                'container'      => false,
                'menu_class'     => 'primary-menu',
                'fallback_cb'    => 'psy_primary_menu_fallback',
                'depth'          => 1,
            ) );
            ?>
            <div class="primary-nav__mobile-actions">
                <?php if ( is_user_logged_in() ) : ?>
                    <a class="psy-btn psy-btn--primary psy-btn--block" href="<?php echo esc_url( psy_theme_url( 'dashboard' ) ); ?>">داشبورد کاربری</a>
                <?php else : ?>
                    <a class="psy-btn psy-btn--primary psy-btn--block" href="<?php echo esc_url( psy_theme_url( 'login' ) ); ?>">ورود به حساب</a>
                    <a class="psy-btn psy-btn--ghost psy-btn--block" href="<?php echo esc_url( psy_theme_url( 'register' ) ); ?>">ثبت‌نام</a>
                <?php endif; ?>
            </div>
        </nav>
        <button type="button" class="nav-backdrop" data-psy-nav-close tabindex="-1" aria-hidden="true"></button>

        <div class="header-actions">
            <?php if ( function_exists( 'psy_header_cart_link' ) ) : ?>
                <?php psy_header_cart_link(); ?>
            <?php endif; ?>

            <?php if ( is_user_logged_in() ) : ?>
                <?php $current_user = wp_get_current_user(); ?>
                <a class="header-account" href="<?php echo esc_url( psy_theme_url( 'dashboard' ) ); ?>" aria-label="داشبورد کاربری <?php echo esc_attr( $current_user->display_name ); ?>">
                    <span class="header-account__avatar" aria-hidden="true"><?php echo esc_html( $current_user->display_name ? mb_substr( $current_user->display_name, 0, 1 ) : 'ک' ); ?></span>
                    <span class="header-account__label">داشبورد</span>
                </a>
            <?php else : ?>
                <a class="header-account" href="<?php echo esc_url( psy_theme_url( 'login' ) ); ?>">
                    <span class="header-account__avatar header-account__avatar--ghost" aria-hidden="true"><?php echo psy_icon( 'user', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <span class="header-account__label">ورود / ثبت‌نام</span>
                </a>
            <?php endif; ?>

            <button type="button" class="nav-toggle" aria-controls="primary-nav" aria-expanded="false">
                <span class="nav-toggle__icon nav-toggle__icon--open" aria-hidden="true"><?php echo psy_icon( 'menu', 23 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span class="nav-toggle__icon nav-toggle__icon--close" aria-hidden="true"><?php echo psy_icon( 'close', 23 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span class="screen-reader-text">منوی سایت</span>
            </button>
        </div>
    </div>
</header>

<main id="primary" class="site-main">
