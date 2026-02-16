<?php

class Echo_Database {
    
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $tables = [];

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_posts (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            content text NOT NULL,
            media_url varchar(500) DEFAULT NULL,
            media_type varchar(20) DEFAULT NULL,
            parent_id bigint(20) UNSIGNED DEFAULT NULL,
            is_repost tinyint(1) DEFAULT 0,
            original_post_id bigint(20) UNSIGNED DEFAULT NULL,
            visibility varchar(20) DEFAULT 'public',
            likes_count int(11) DEFAULT 0,
            comments_count int(11) DEFAULT 0,
            reposts_count int(11) DEFAULT 0,
            views_count int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY parent_id (parent_id),
            KEY original_post_id (original_post_id),
            KEY created_at (created_at),
            KEY deleted_at (deleted_at)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_follows (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            follower_id bigint(20) UNSIGNED NOT NULL,
            following_id bigint(20) UNSIGNED NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_follow (follower_id, following_id),
            KEY follower_id (follower_id),
            KEY following_id (following_id)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_likes (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            post_id bigint(20) UNSIGNED NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_like (user_id, post_id),
            KEY user_id (user_id),
            KEY post_id (post_id)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_notifications (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            actor_id bigint(20) UNSIGNED NOT NULL,
            type varchar(50) NOT NULL,
            post_id bigint(20) UNSIGNED DEFAULT NULL,
            comment_id bigint(20) UNSIGNED DEFAULT NULL,
            is_read tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY actor_id (actor_id),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_messages (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            sender_id bigint(20) UNSIGNED NOT NULL,
            receiver_id bigint(20) UNSIGNED NOT NULL,
            message text NOT NULL,
            media_url varchar(500) DEFAULT NULL,
            is_read tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            deleted_by_sender tinyint(1) DEFAULT 0,
            deleted_by_receiver tinyint(1) DEFAULT 0,
            PRIMARY KEY (id),
            KEY sender_id (sender_id),
            KEY receiver_id (receiver_id),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_hashtags (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            hashtag varchar(100) NOT NULL,
            post_id bigint(20) UNSIGNED NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY hashtag (hashtag),
            KEY post_id (post_id)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_bookmarks (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            post_id bigint(20) UNSIGNED NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_bookmark (user_id, post_id),
            KEY user_id (user_id),
            KEY post_id (post_id)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_user_meta (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            bio text DEFAULT NULL,
            location varchar(100) DEFAULT NULL,
            website varchar(200) DEFAULT NULL,
            avatar_url varchar(500) DEFAULT NULL,
            cover_url varchar(500) DEFAULT NULL,
            followers_count int(11) DEFAULT 0,
            following_count int(11) DEFAULT 0,
            posts_count int(11) DEFAULT 0,
            is_verified tinyint(1) DEFAULT 0,
            is_private tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_reports (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            reporter_id bigint(20) UNSIGNED NOT NULL,
            reported_user_id bigint(20) UNSIGNED DEFAULT NULL,
            post_id bigint(20) UNSIGNED DEFAULT NULL,
            reason varchar(100) NOT NULL,
            description text DEFAULT NULL,
            status varchar(20) DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            resolved_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY reporter_id (reporter_id),
            KEY reported_user_id (reported_user_id),
            KEY post_id (post_id),
            KEY status (status)
        ) $charset_collate;";

        $tables[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}echo_blocks (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            blocker_id bigint(20) UNSIGNED NOT NULL,
            blocked_id bigint(20) UNSIGNED NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_block (blocker_id, blocked_id),
            KEY blocker_id (blocker_id),
            KEY blocked_id (blocked_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        foreach ($tables as $table) {
            dbDelta($table);
        }

        update_option('echo_db_version', '1.0');
    }

    public static function drop_tables() {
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
    }
}
