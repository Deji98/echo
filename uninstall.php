<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$tables = [
    "{$wpdb->prefix}echo_posts",
    "{$wpdb->prefix}echo_follows",
    "{$wpdb->prefix}echo_likes",
    "{$wpdb->prefix}echo_notifications",
    "{$wpdb->prefix}echo_messages",
    "{$wpdb->prefix}echo_hashtags",
    "{$wpdb->prefix}echo_bookmarks",
    "{$wpdb->prefix}echo_user_meta",
    "{$wpdb->prefix}echo_reports",
    "{$wpdb->prefix}echo_blocks"
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS $table");
}

delete_option('echo_db_version');

$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'echo_%'");
