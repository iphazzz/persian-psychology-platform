<?php
/**
 * SEO metadata, Open Graph, structured data and robots directives.
 *
 * @package PsychologyPlatform
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Meta description for the current view.
 *
 * @return string
 */
function psy_meta_description() {
    $desc = '';
    if ( is_front_page() ) {
        $desc = (string) psy_mod( 'hero_text', 'با آزمون‌های ساختارمند، الگوهای فکری، هیجانی و ارتباطی خود را بشناسید.' );
    } elseif ( is_singular() ) {
        $post_id = get_queried_object_id();
        if ( has_excerpt( $post_id ) ) {
            $desc = get_the_excerpt( $post_id );
        } elseif ( function_exists( 'wc_get_product' ) && is_singular( 'product' ) ) {
            $product = wc_get_product( $post_id );
            $desc    = $product ? $product->get_short_description() : '';
        } else {
            $desc = get_post_field( 'post_content', $post_id );
        }
    } elseif ( is_category() || is_tag() || is_tax() ) {
        $desc = term_description();
        if ( ! $desc ) {
            $desc = single_term_title( '', false ) . ' — مقالات و یادداشت‌های آموزشی.';
        }
    } elseif ( is_home() ) {
        $desc = 'مقالات و یادداشت‌های آموزشی درباره خودشناسی، مدیریت هیجان و مهارت‌های ارتباطی.';
    } elseif ( is_archive() ) {
        $desc = get_the_archive_description();
        if ( ! $desc ) {
            $desc = get_the_archive_title();
        }
    } elseif ( is_search() ) {
        $desc = 'نتایج جست‌وجو در سایت.';
    }

    $desc = wp_strip_all_tags( strip_shortcodes( (string) $desc ) );
    $desc = trim( preg_replace( '/\s+/u', ' ', $desc ) );
    return wp_trim_words( $desc, 30, '…' );
}

/**
 * Current canonical-ish URL for social metadata.
 *
 * @return string
 */
function psy_current_url() {
    if ( is_front_page() ) {
        return home_url( '/' );
    }
    if ( is_singular() ) {
        return get_permalink();
    }
    if ( is_home() ) {
        $blog_id = (int) get_option( 'page_for_posts' );
        return $blog_id ? get_permalink( $blog_id ) : home_url( '/' );
    }
    if ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $link = get_term_link( $term );
            if ( ! is_wp_error( $link ) ) {
                return $link;
            }
        }
    }
    global $wp;
    return home_url( user_trailingslashit( (string) $wp->request ) );
}

/**
 * Social share image URL.
 *
 * @return string
 */
function psy_social_image() {
    if ( is_singular() && has_post_thumbnail() ) {
        $url = get_the_post_thumbnail_url( null, 'psy-hero' );
        if ( $url ) {
            return $url;
        }
    }
    if ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( get_the_ID() );
        if ( $product && $product->get_image_id() ) {
            $url = wp_get_attachment_image_url( $product->get_image_id(), 'psy-hero' );
            if ( $url ) {
                return $url;
            }
        }
    }
    $logo_id = (int) get_theme_mod( 'custom_logo' );
    if ( $logo_id ) {
        $url = wp_get_attachment_image_url( $logo_id, 'full' );
        if ( $url ) {
            return $url;
        }
    }
    return '';
}

/**
 * Output meta description, Open Graph and Twitter tags.
 */
function psy_seo_head() {
    if ( is_admin() || is_feed() ) {
        return;
    }
    $title = wp_get_document_title();
    $desc  = psy_meta_description();
    $url   = psy_current_url();
    $image = psy_social_image();
    $type  = is_singular( 'post' ) ? 'article' : ( is_singular( 'product' ) ? 'product' : 'website' );
    $brand = function_exists( 'psy_brand_name' ) ? psy_brand_name() : get_bloginfo( 'name' );

    if ( $desc ) {
        echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
    }
    echo '<meta property="og:locale" content="fa_IR">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr( $brand ) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
    if ( $desc ) {
        echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
    }
    echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
    if ( $image ) {
        echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    } else {
        echo '<meta name="twitter:card" content="summary">' . "\n";
    }
    echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
    if ( $desc ) {
        echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
    }
    if ( $image ) {
        echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
    }
}
add_action( 'wp_head', 'psy_seo_head', 2 );

/**
 * Structured data: WebSite, Organization, Article and Product.
 */
function psy_structured_data() {
    if ( is_admin() || is_feed() ) {
        return;
    }
    $home  = home_url( '/' );
    $brand = function_exists( 'psy_brand_name' ) ? psy_brand_name() : get_bloginfo( 'name' );
    $graph = array();

    $graph[] = array(
        '@type'           => 'WebSite',
        '@id'             => $home . '#website',
        'url'             => $home,
        'name'            => $brand,
        'description'     => (string) psy_mod( 'brand_tagline', 'روان‌شناسی برای زندگی روزمره' ),
        'inLanguage'      => 'fa-IR',
        'potentialAction' => array(
            '@type'       => 'SearchAction',
            'target'      => array(
                '@type'       => 'EntryPoint',
                'urlTemplate' => $home . '?s={search_term_string}',
            ),
            'query-input' => 'required name=search_term_string',
        ),
    );

    $org = array(
        '@type' => 'Organization',
        '@id'   => $home . '#organization',
        'name'  => $brand,
        'url'   => $home,
    );
    $legal_name = trim( (string) psy_mod( 'legal_business_name', '' ) );
    if ( $legal_name ) {
        $org['legalName'] = $legal_name;
    }
    $logo_id = (int) get_theme_mod( 'custom_logo' );
    if ( $logo_id ) {
        $logo = wp_get_attachment_image_url( $logo_id, 'full' );
        if ( $logo ) {
            $org['logo'] = $logo;
        }
    }
    $email = sanitize_email( (string) psy_mod( 'contact_email', '' ) );
    if ( $email ) {
        $org['email'] = $email;
    }
    $phone = trim( (string) psy_mod( 'contact_phone', '' ) );
    if ( $phone ) {
        $org['telephone'] = $phone;
    }
    $social = array_filter( array(
        (string) psy_mod( 'social_instagram', '' ),
        (string) psy_mod( 'social_telegram', '' ),
    ) );
    if ( $social ) {
        $org['sameAs'] = array_values( array_map( 'esc_url_raw', $social ) );
    }
    $address = trim( (string) psy_mod( 'legal_address', '' ) );
    if ( ! $address ) {
        $address = trim( (string) psy_mod( 'contact_address', '' ) );
    }
    if ( $address ) {
        $org['address'] = array(
            '@type'         => 'PostalAddress',
            'streetAddress' => $address,
            'addressCountry' => 'IR',
        );
    }
    $graph[] = $org;

    if ( is_singular( 'post' ) ) {
        $post_id = get_queried_object_id();
        $article = array(
            '@type'            => 'Article',
            '@id'              => get_permalink( $post_id ) . '#article',
            'headline'         => get_the_title( $post_id ),
            'description'      => psy_meta_description(),
            'datePublished'    => get_the_date( 'c', $post_id ),
            'dateModified'     => get_the_modified_date( 'c', $post_id ),
            'inLanguage'       => 'fa-IR',
            'mainEntityOfPage' => get_permalink( $post_id ),
            'author'           => array(
                '@type' => 'Person',
                'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ),
            ),
            'publisher'        => array( '@id' => $home . '#organization' ),
        );
        $image = get_the_post_thumbnail_url( $post_id, 'psy-hero' );
        if ( $image ) {
            $article['image'] = $image;
        }
        $graph[] = $article;
    }

    if ( is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
        $product = wc_get_product( get_queried_object_id() );
        if ( $product ) {
            $product_schema = array(
                '@type'       => 'Product',
                '@id'         => get_permalink( $product->get_id() ) . '#product',
                'name'        => $product->get_name(),
                'description' => wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ),
                'url'         => get_permalink( $product->get_id() ),
                'offers'      => array(
                    '@type'         => 'Offer',
                    'url'           => get_permalink( $product->get_id() ),
                    'price'         => $product->get_price(),
                    'priceCurrency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'IRR',
                    'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                ),
            );
            $image_id = $product->get_image_id();
            if ( $image_id ) {
                $image = wp_get_attachment_image_url( $image_id, 'psy-hero' );
                if ( $image ) {
                    $product_schema['image'] = $image;
                }
            }
            if ( $product->get_sku() ) {
                $product_schema['sku'] = $product->get_sku();
            }
            $graph[] = $product_schema;
        }
    }

    $schema = array( '@context' => 'https://schema.org', '@graph' => $graph );
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
}
add_action( 'wp_head', 'psy_structured_data', 5 );

/**
 * Noindex private account, report and invitation screens.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function psy_robots( $robots ) {
    $private = false;
    $map     = (array) get_option( 'psy_core_pages', array() );

    if ( is_page_template( 'page-templates/template-auth.php' ) ) {
        $private = true;
    }
    if ( is_search() ) {
        $private = true;
    }
    if ( ! empty( $map['dashboard'] ) && is_page( (int) $map['dashboard'] ) ) {
        $private = true;
    }
    if ( ! empty( $map['couples'] ) && is_page( (int) $map['couples'] ) ) {
        $private = true;
    }
    foreach ( array( 'psy_result', 'psy_session', 'psy_couple', 'psy_invite' ) as $key ) {
        if ( isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $private = true;
            break;
        }
    }
    if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
        $private = true;
    }

    if ( $private ) {
        $robots['noindex']  = true;
        $robots['nofollow'] = true;
        $robots['noarchive'] = true;
        unset( $robots['max-image-preview'] );
    }
    return $robots;
}
add_filter( 'wp_robots', 'psy_robots' );

/**
 * Advertise the core XML sitemap in robots.txt.
 *
 * @param string $output Robots.txt content.
 * @param bool   $public Whether the site is public.
 * @return string
 */
function psy_robots_txt( $output, $public ) {
    if ( $public ) {
        $sitemap = home_url( '/wp-sitemap.xml' );
        if ( false === strpos( $output, 'Sitemap:' ) ) {
            $output .= "\nSitemap: " . esc_url_raw( $sitemap ) . "\n";
        }
    }
    return $output;
}
add_filter( 'robots_txt', 'psy_robots_txt', 10, 2 );

/**
 * Keep the blog archive title descriptive in Persian.
 *
 * @param array $parts Title parts.
 * @return array
 */
function psy_document_title_parts( $parts ) {
    if ( is_home() && empty( $parts['title'] ) ) {
        $parts['title'] = 'مقالات';
    }
    return $parts;
}
add_filter( 'document_title_parts', 'psy_document_title_parts' );
