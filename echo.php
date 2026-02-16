<?php
/**
 * Plugin Name: Echo
 * Description: A space for people to echo their inner thoughts. Handles registration, login, and social functionality.
 * Version: 1.0
 * Author: Deji Adesina
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ECHO_VERSION', '1.0');
define('ECHO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ECHO_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once ECHO_PLUGIN_DIR . 'includes/auth.php';
require_once ECHO_PLUGIN_DIR . 'includes/class-echo-database.php';
require_once ECHO_PLUGIN_DIR . 'includes/class-echo-post.php';
require_once ECHO_PLUGIN_DIR . 'includes/class-echo-user.php';
require_once ECHO_PLUGIN_DIR . 'includes/class-echo-notification.php';
require_once ECHO_PLUGIN_DIR . 'includes/class-echo-message.php';
require_once ECHO_PLUGIN_DIR . 'includes/class-echo-search.php';

global $echo_auth;
$echo_auth = new Echo_Auth();

register_activation_hook(__FILE__, 'echo_activate');
register_deactivation_hook(__FILE__, 'echo_deactivate');

function echo_activate() {
    Echo_Database::create_tables();
    flush_rewrite_rules();
}

function echo_deactivate() {
    flush_rewrite_rules();
}

function echo_register_form_shortcode() {
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/form-register.php';
    return ob_get_clean();
}
add_shortcode('echo_register_form', 'echo_register_form_shortcode');

function echo_login_form_shortcode() {
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/form-login.php';
    return ob_get_clean();
}
add_shortcode('echo_login_form', 'echo_login_form_shortcode');

function echo_forgot_password_shortcode() {
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/form-forgot.php';
    return ob_get_clean();
}
add_shortcode('echo_forgot_form', 'echo_forgot_password_shortcode');

function echo_reset_password_shortcode() {
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/form-reset.php';
    return ob_get_clean();
}
add_shortcode('echo_reset_form', 'echo_reset_password_shortcode');

function echo_feed_shortcode() {
    if (!is_user_logged_in()) {
        ob_start();
        include ECHO_PLUGIN_DIR . 'includes/templates/landing.php';
        return ob_get_clean();
    }
    
    $template = ECHO_PLUGIN_DIR . 'includes/templates/feed.php';
    
    if (!file_exists($template)) {
        error_log('Echo: Template not found at ' . $template);
        return '<p>Template error. Please contact administrator.</p>';
    }
    
    ob_start();
    include $template;
    $content = ob_get_clean();
    
    if (empty($content)) {
        error_log('Echo: Template rendered but returned empty content');
    }
    
    return $content;
}
add_shortcode('echo_feed', 'echo_feed_shortcode');
add_shortcode('echo_home', 'echo_feed_shortcode');

function echo_profile_shortcode($atts) {
    $atts = shortcode_atts(['username' => ''], $atts);
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/profile.php';
    return ob_get_clean();
}
add_shortcode('echo_profile', 'echo_profile_shortcode');

function echo_messages_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>' . __('Please log in to view messages.', 'echo') . '</p>';
    }
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/messages.php';
    return ob_get_clean();
}
add_shortcode('echo_messages', 'echo_messages_shortcode');

function echo_notifications_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>' . __('Please log in to view notifications.', 'echo') . '</p>';
    }
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/notifications.php';
    return ob_get_clean();
}
add_shortcode('echo_notifications', 'echo_notifications_shortcode');

function echo_search_shortcode() {
    ob_start();
    include ECHO_PLUGIN_DIR . 'includes/templates/search.php';
    return ob_get_clean();
}
add_shortcode('echo_search', 'echo_search_shortcode');

add_action('wp_enqueue_scripts', 'echo_enqueue_assets');
function echo_enqueue_assets() {
    wp_enqueue_style('echo-style', ECHO_PLUGIN_URL . 'assets/css/style.css', [], ECHO_VERSION);
    wp_enqueue_script('echo-script', ECHO_PLUGIN_URL . 'assets/js/echo.js', ['jquery'], ECHO_VERSION, true);
    
    wp_localize_script('echo-script', 'echoData', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('echo_nonce'),
        'currentUserId' => get_current_user_id(),
        'isLoggedIn' => is_user_logged_in()
    ]);
}

add_action('init', 'echo_create_user_meta_on_register');
function echo_create_user_meta_on_register() {
    add_action('user_register', function($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'echo_user_meta';
        
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d",
            $user_id
        ));
        
        if (!$exists) {
            $wpdb->insert($table, ['user_id' => $user_id]);
        }
    });
}

add_filter('wp_get_nav_menu_items', 'echo_hide_auth_pages_from_menu', 10, 3);
function echo_hide_auth_pages_from_menu($items, $menu, $args) {
    if (!is_user_logged_in()) {
        return $items;
    }
    
    $auth_pages = ['login', 'register', 'forgot-password', 'reset-password'];
    
    foreach ($items as $key => $item) {
        if ($item->object === 'page') {
            $page = get_post($item->object_id);
            if ($page && in_array($page->post_name, $auth_pages)) {
                unset($items[$key]);
            }
        }
    }
    
    return $items;
}

add_filter('wp_page_menu_args', 'echo_exclude_auth_pages');
add_filter('wp_list_pages', 'echo_exclude_auth_pages_from_list');

function echo_exclude_auth_pages($args) {
    if (!is_user_logged_in()) {
        return $args;
    }
    
    global $wpdb;
    $auth_slugs = ['login', 'register', 'forgot-password', 'reset-password'];
    $placeholders = implode(',', array_fill(0, count($auth_slugs), '%s'));
    
    $exclude_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_name IN ($placeholders) AND post_type = 'page'",
        ...$auth_slugs
    ));
    
    if (!empty($exclude_ids)) {
        $current_exclude = isset($args['exclude']) ? $args['exclude'] : '';
        $args['exclude'] = $current_exclude ? $current_exclude . ',' . implode(',', $exclude_ids) : implode(',', $exclude_ids);
    }
    
    return $args;
}

add_action('wp_enqueue_scripts', 'echo_enqueue_hide_menu_css');
function echo_enqueue_hide_menu_css() {
    if (is_user_logged_in()) {
        global $wpdb;
        $auth_slugs = ['login', 'register', 'forgot-password', 'reset-password'];
        $placeholders = implode(',', array_fill(0, count($auth_slugs), '%s'));
        
        $page_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_name IN ($placeholders) AND post_type = 'page'",
            ...$auth_slugs
        ));
        
        if (!empty($page_ids)) {
            $css = '@media (max-width: 768px) {';
            foreach ($page_ids as $id) {
                $css .= ".page-item-{$id} { display: none !important; }";
            }
            $css .= '}';
            
            wp_add_inline_style('echo-style', $css);
        }
    }
}

function echo_exclude_auth_pages_from_list($output) {
    if (!is_user_logged_in()) {
        return $output;
    }
    
    return $output;
}

add_action('after_setup_theme', 'echo_hide_admin_bar_for_non_admins');
function echo_hide_admin_bar_for_non_admins() {
    if (!current_user_can('administrator')) {
        show_admin_bar(false);
    }
}

