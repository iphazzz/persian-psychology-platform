<?php
/**
 * Seed deterministic fixture users/data for Playwright E2E tests.
 *
 * Run through WP-CLI:
 *   php wp-cli.phar --path=/tmp/wordpress --allow-root eval-file tests/bin/seed-test-fixtures.php
 *
 * Writes fixture metadata to /tmp/psy-fixtures.json (or PSY_FIXTURES_FILE).
 *
 * @package PsychologyPlatform\Tests
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit( 1 );
}

/**
 * Throw an exception when a fixture precondition fails.
 *
 * @param bool   $condition Condition.
 * @param string $message   Message.
 */
function psy_fx_assert( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( 'Fixture error: ' . $message );
    }
}

/**
 * Create or update a fixture user.
 *
 * @param string $login Login.
 * @param string $email Email.
 * @param string $pass  Password.
 * @param string $name  Display name.
 * @param string $role  Role.
 * @return int User ID.
 */
function psy_fx_user( $login, $email, $pass, $name, $role ) {
    $user = get_user_by( 'login', $login );
    if ( ! $user ) {
        $id = wp_insert_user(
            array(
                'user_login'   => $login,
                'user_pass'    => $pass,
                'user_email'   => $email,
                'display_name' => $name,
                'nickname'     => $name,
                'role'         => $role,
            )
        );
        psy_fx_assert( ! is_wp_error( $id ), 'could not create user ' . $login . ': ' . ( is_wp_error( $id ) ? $id->get_error_message() : '' ) );
    } else {
        $id = (int) $user->ID;
        wp_set_password( $pass, $id );
        $u = new WP_User( $id );
        $u->set_role( $role );
        wp_update_user( array( 'ID' => $id, 'display_name' => $name, 'nickname' => $name ) );
    }
    return (int) $id;
}

/**
 * Find a product/post created by the demo seeder.
 *
 * @param string $post_type Post type.
 * @param string $demo_key  Demo key meta.
 * @return int
 */
function psy_fx_find_demo_post( $post_type, $demo_key ) {
    $ids = get_posts(
        array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'meta_key'       => '_psy_demo_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'meta_value'     => $demo_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
            'fields'         => 'ids',
            'posts_per_page' => 1,
        )
    );
    return $ids ? (int) $ids[0] : 0;
}

/**
 * Complete an assessment for a user with deterministic answers (last option).
 *
 * @param int    $user_id       User ID.
 * @param string $slug          Assessment slug.
 * @param string $context       self|partner.
 * @param int    $couple_id     Couple ID.
 * @return array{result_id:int,session_id:int}
 */
function psy_fx_complete_assessment( $user_id, $slug, $context = 'self', $couple_id = 0 ) {
    $row = PSY_Assessments_Repository::get_by_slug( $slug );
    psy_fx_assert( $row, 'assessment not found: ' . $slug );
    $assessment_id = (int) $row->id;

    if ( $couple_id > 0 ) {
        $definition = PSY_Assessments_Repository::get_published_definition( $assessment_id );
        psy_fx_assert( ! is_wp_error( $definition ), 'definition missing for ' . $slug );
        $session_id = PSY_Session_Service::start_for_definition( $definition, $user_id, $context, $couple_id );
    } else {
        $session_id = PSY_Session_Service::start( $assessment_id, $user_id, $context, 0 );
    }
    psy_fx_assert( ! is_wp_error( $session_id ), 'could not start session: ' . ( is_wp_error( $session_id ) ? $session_id->get_error_message() : '' ) );

    $session = PSY_Sessions_Repository::get( (int) $session_id );
    psy_fx_assert( $session, 'session row missing' );
    $definition = PSY_Session_Service::definition_for_session( $session );
    psy_fx_assert( ! is_wp_error( $definition ), 'session definition missing' );

    $questions = array_values( (array) $definition['questions'] );
    $result_id = 0;
    foreach ( $questions as $index => $question ) {
        $type  = $question['type'] ?? 'likert';
        $input = array( 'option_id' => 0, 'answer_text' => '' );
        if ( in_array( $type, array( 'single_choice', 'likert' ), true ) ) {
            $options = array_values( (array) $question['options'] );
            $option  = end( $options );
            $input['option_id'] = (int) $option->id;
        } else {
            $input['answer_text'] = 'پاسخ آزمایشی برای بررسی ذخیره‌سازی';
        }
        $res = PSY_Session_Service::save_and_move( $session, $definition, (int) $index, $input, 'next' );
        psy_fx_assert( ! is_wp_error( $res ), 'save failed: ' . ( is_wp_error( $res ) ? $res->get_error_message() : '' ) );
        if ( isset( $res['status'] ) && 'completed' === $res['status'] ) {
            $result_id = (int) $res['result_id'];
            break;
        }
    }
    psy_fx_assert( $result_id > 0, 'assessment did not complete: ' . $slug );
    return array( 'result_id' => $result_id, 'session_id' => (int) $session_id );
}

$admin_login = getenv( 'WP_ADMIN_USER' ) ?: 'e2eadmin';
$admin_pass  = getenv( 'WP_ADMIN_PASS' ) ?: 'AdminPass!2026';
$admin_email = getenv( 'WP_ADMIN_EMAIL' ) ?: 'admin@example.test';

$admin_user = get_user_by( 'login', $admin_login );
psy_fx_assert( $admin_user, 'WordPress admin account missing (expected ' . $admin_login . ')' );
wp_set_password( $admin_pass, (int) $admin_user->ID );
$admin_role = new WP_User( (int) $admin_user->ID );
$admin_role->set_role( 'administrator' );

$users = array(
    'member'    => array( 'login' => 'member', 'email' => 'member@example.test', 'pass' => 'MemberPass!2026', 'name' => 'مریم عضو', 'role' => 'subscriber' ),
    'resetuser' => array( 'login' => 'resetuser', 'email' => 'resetuser@example.test', 'pass' => 'ResetUserPass!2026', 'name' => 'کاربر بازیابی', 'role' => 'subscriber' ),
    'clinician' => array( 'login' => 'clinician', 'email' => 'clinician@example.test', 'pass' => 'ClinicianPass!2026', 'name' => 'کارشناس محتوا', 'role' => 'psy_clinician' ),
    'privacy'   => array( 'login' => 'privacy', 'email' => 'privacy@example.test', 'pass' => 'PrivacyPass!2026', 'name' => 'مسئول حریم خصوصی', 'role' => 'psy_privacy_officer' ),
);

$user_ids = array();
foreach ( $users as $key => $data ) {
    $user_ids[ $key ] = psy_fx_user( $data['login'], $data['email'], $data['pass'], $data['name'], $data['role'] );
}

// Demo content prerequisites.
$product_self         = psy_fx_find_demo_post( 'product', 'product-self-awareness' );
$product_relationship = psy_fx_find_demo_post( 'product', 'product-relationship' );
$product_couples      = psy_fx_find_demo_post( 'product', 'product-couples' );
psy_fx_assert( $product_self && $product_relationship && $product_couples, 'demo products missing; run the demo seeder first' );

$slug_map = array(
    'self_awareness' => 'self-awareness-stress',
    'relationship'   => 'relationship-patterns',
    'emotional_needs' => 'emotional-needs',
);
$assessments = array();
foreach ( $slug_map as $key => $slug ) {
    $row = PSY_Assessments_Repository::get_by_slug( $slug );
    psy_fx_assert( $row, 'demo assessment missing: ' . $slug );
    $assessments[ $key ] = array(
        'id'    => (int) $row->id,
        'slug'  => $slug,
        'title' => (string) $row->title,
        'url'   => psy_page_url( 'assessments', array( 'psy_assessment' => (int) $row->id ) ),
    );
}

// Add a real (minimal) PDF to the private directory and expose it as a package material.
PSY_Secure_Files::prepare_directory();
$private_dir  = PSY_Secure_Files::private_dir();
$private_file = $private_dir . '/e2e-sample.pdf';
$pdf_bytes    = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Size 4/Root 1 0 R>>\n%%EOF\n";
file_put_contents( $private_file, $pdf_bytes );

$materials = get_post_meta( $product_self, '_psy_materials', true );
$materials = is_array( $materials ) ? array_values( $materials ) : array();
$has_pdf   = false;
foreach ( $materials as $material ) {
    if ( ( $material['file'] ?? '' ) === 'e2e-sample.pdf' ) {
        $has_pdf = true;
        break;
    }
}
if ( ! $has_pdf ) {
    $materials[] = array(
        'title'   => 'جزوه نمونه PDF',
        'type'    => 'pdf',
        'content' => '',
        'file'    => 'e2e-sample.pdf',
    );
    update_post_meta( $product_self, '_psy_materials', $materials );
}

// Ensure a completed result (and stored report) exists for the fixture member.
$state = get_option( 'psy_e2e_fixture_state', array() );
$state = is_array( $state ) ? $state : array();

$member_result_id = isset( $state['member_result_id'] ) ? (int) $state['member_result_id'] : 0;
if ( ! $member_result_id || ! PSY_Sessions_Repository::get_result( $member_result_id ) ) {
    $done = psy_fx_complete_assessment( $user_ids['member'], 'self-awareness-stress', 'self', 0 );
    $member_result_id = (int) $done['result_id'];
    $state['member_result_id'] = $member_result_id;
    $state['member_session_id'] = (int) $done['session_id'];
    update_option( 'psy_e2e_fixture_state', $state, false );
}
$member_result = PSY_Sessions_Repository::get_result( $member_result_id );
psy_fx_assert( $member_result, 'member fixture result missing' );
$member_session_id = (int) $member_result->session_id;

// Ensure no half-finished session blocks the fixture member assessment flow.
$wpdb = $GLOBALS['wpdb'];
$wpdb->query(
    $wpdb->prepare(
        'UPDATE ' . psy_table( 'sessions' ) . " SET status = 'abandoned' WHERE user_id = %d AND assessment_id = %d AND status = 'in_progress' AND id <> %d",
        $user_ids['member'],
        $assessments['relationship']['id'],
        0
    )
);

// A processing order for resetuser (used for cross-account order access and non-owner download checks).
$reset_order_id = isset( $state['reset_order_id'] ) ? (int) $state['reset_order_id'] : 0;
if ( ! $reset_order_id || ! function_exists( 'wc_get_order' ) || ! wc_get_order( $reset_order_id ) ) {
    psy_fx_assert( function_exists( 'wc_create_order' ), 'WooCommerce is not active' );
    $order = wc_create_order( array( 'customer_id' => $user_ids['resetuser'] ) );
    psy_fx_assert( ! is_wp_error( $order ), 'could not create fixture order' );
    $order->set_billing_first_name( 'کاربر' );
    $order->set_billing_last_name( 'بازیابی' );
    $order->set_billing_email( 'resetuser@example.test' );
    $order->set_billing_country( 'IR' );
    $order->set_billing_state( 'THR' );
    $order->set_billing_city( 'تهران' );
    $order->set_billing_address_1( 'خیابان نمونه، پلاک ۱' );
    $order->set_billing_postcode( '1234567890' );
    $order->set_billing_phone( '09120000000' );
    $order->add_product( wc_get_product( $product_relationship ), 1 );
    $order->calculate_totals();
    $order->update_status( 'processing' );
    $reset_order_id = (int) $order->save();
    $state['reset_order_id'] = $reset_order_id;
    update_option( 'psy_e2e_fixture_state', $state, false );
}

$uploads = wp_upload_dir();
psy_fx_assert( empty( $uploads['error'] ), 'uploads directory unavailable: ' . ( $uploads['error'] ?? '' ) );

$sample_post_id  = psy_fx_find_demo_post( 'post', 'post-listen-feelings' );
$post_cat        = get_category_by_slug( 'psychology-articles' );
$product_cat     = get_term_by( 'slug', 'self-awareness-packages', 'product_cat' );
$product_cat_url = ( $product_cat && ! is_wp_error( $product_cat ) ) ? get_term_link( $product_cat ) : '';
$post_cat_url    = $post_cat ? get_category_link( (int) $post_cat->term_id ) : '';

$fixtures = array(
    'baseUrl'            => untrailingslashit( home_url() ),
    'admin'              => array(
        'login' => $admin_login,
        'pass'  => $admin_pass,
        'email' => $admin_email,
        'id'    => (int) $admin_user->ID,
    ),
    'users'              => array(),
    'urls'               => array(
        'home'           => home_url( '/' ),
        'about'          => psy_page_url( 'about' ),
        'contact'        => psy_page_url( 'contact' ),
        'faq'            => psy_page_url( 'faq' ),
        'services'       => psy_page_url( 'services' ),
        'assessments'    => psy_page_url( 'assessments' ),
        'history'        => psy_page_url( 'history' ),
        'couples'        => psy_page_url( 'couples' ),
        'dashboard'      => psy_page_url( 'dashboard' ),
        'login'          => psy_page_url( 'login' ),
        'register'       => psy_page_url( 'register' ),
        'lost_password'  => psy_page_url( 'lost_password' ),
        'reset_password' => psy_page_url( 'reset_password' ),
        'blog'           => get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' ),
        'terms'          => psy_page_url( 'terms' ),
        'privacy'        => psy_page_url( 'privacy' ),
        'store'          => psy_page_url( 'store' ),
        'cart'           => psy_page_url( 'cart' ),
        'checkout'       => psy_page_url( 'checkout' ),
        'account'        => psy_page_url( 'account' ),
        'privacy_policy' => get_privacy_policy_url(),
        'post'           => $sample_post_id ? get_permalink( $sample_post_id ) : '',
        'post_category'  => is_string( $post_cat_url ) ? $post_cat_url : '',
        'product_category' => is_string( $product_cat_url ) ? $product_cat_url : '',
    ),
    'assessments'        => $assessments,
    'products'           => array(
        'self_awareness' => array(
            'id'   => $product_self,
            'name' => get_the_title( $product_self ),
            'url'  => get_permalink( $product_self ),
        ),
        'relationship'   => array(
            'id'   => $product_relationship,
            'name' => get_the_title( $product_relationship ),
            'url'  => get_permalink( $product_relationship ),
        ),
        'couples'        => array(
            'id'   => $product_couples,
            'name' => get_the_title( $product_couples ),
            'url'  => get_permalink( $product_couples ),
        ),
    ),
    'member_result_id'   => $member_result_id,
    'member_result_url'  => psy_page_url( 'assessments', array( 'psy_result' => $member_result_id ) ),
    'member_session_id'  => $member_session_id,
    'reset_order_id'     => $reset_order_id,
    'private_file_url'   => $uploads['baseurl'] . '/psy-private/e2e-sample.pdf',
    'private_file_name'  => 'e2e-sample.pdf',
    'mail_log'           => getenv( 'PSY_MAIL_LOG' ) ?: '/tmp/psy-mails.log',
);

foreach ( $users as $key => $data ) {
    $fixtures['users'][ $key ] = array(
        'id'    => $user_ids[ $key ],
        'login' => $data['login'],
        'pass'  => $data['pass'],
        'email' => $data['email'],
        'name'  => $data['name'],
        'role'  => $data['role'],
    );
}

$fixtures_file = getenv( 'PSY_FIXTURES_FILE' ) ?: '/tmp/psy-fixtures.json';
$written       = file_put_contents( $fixtures_file, wp_json_encode( $fixtures, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
psy_fx_assert( false !== $written, 'could not write fixtures file ' . $fixtures_file );

echo 'Fixtures written to ' . $fixtures_file . PHP_EOL;
echo 'Member result: #' . $member_result_id . ' | Reset order: #' . $reset_order_id . PHP_EOL;
