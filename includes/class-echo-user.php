<?php

class Echo_User {
    
    public function __construct() {
        add_action('wp_ajax_echo_follow_user', [$this, 'toggle_follow']);
        add_action('wp_ajax_echo_block_user', [$this, 'toggle_block']);
        add_action('wp_ajax_echo_update_profile', [$this, 'update_profile']);
        add_action('wp_ajax_echo_upload_avatar', [$this, 'upload_avatar']);
        add_action('wp_ajax_echo_upload_cover', [$this, 'upload_cover']);
        add_action('wp_ajax_echo_get_profile', [$this, 'get_profile']);
        add_action('wp_ajax_echo_get_user_posts', [$this, 'get_user_posts']);
        add_action('wp_ajax_echo_get_followers', [$this, 'get_followers']);
        add_action('wp_ajax_echo_get_following', [$this, 'get_following']);
        add_action('wp_ajax_echo_change_password', [$this, 'change_password']);
        add_action('wp_ajax_nopriv_echo_get_profile', [$this, 'get_profile']);
        add_action('wp_ajax_nopriv_echo_get_user_posts', [$this, 'get_user_posts']);
    }

    public function toggle_follow() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $follower_id = get_current_user_id();
        $following_id = intval($_POST['user_id']);

        if ($follower_id === $following_id) {
            wp_send_json_error(['message' => __('You cannot follow yourself.', 'echo')]);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'echo_follows';
        $meta_table = $wpdb->prefix . 'echo_user_meta';

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE follower_id = %d AND following_id = %d",
            $follower_id, $following_id
        ));

        if ($existing) {
            $wpdb->delete($table, ['id' => $existing]);
            
            $wpdb->query($wpdb->prepare(
                "UPDATE {$meta_table} SET followers_count = followers_count - 1 WHERE user_id = %d AND followers_count > 0",
                $following_id
            ));
            $wpdb->query($wpdb->prepare(
                "UPDATE {$meta_table} SET following_count = following_count - 1 WHERE user_id = %d AND following_count > 0",
                $follower_id
            ));
            
            $following = false;
        } else {
            $wpdb->insert($table, [
                'follower_id' => $follower_id,
                'following_id' => $following_id
            ]);
            
            $wpdb->query($wpdb->prepare(
                "UPDATE {$meta_table} SET followers_count = followers_count + 1 WHERE user_id = %d",
                $following_id
            ));
            $wpdb->query($wpdb->prepare(
                "UPDATE {$meta_table} SET following_count = following_count + 1 WHERE user_id = %d",
                $follower_id
            ));

            $notifications_table = $wpdb->prefix . 'echo_notifications';
            $wpdb->insert($notifications_table, [
                'user_id' => $following_id,
                'actor_id' => $follower_id,
                'type' => 'follow'
            ]);
            
            $following = true;
        }

        wp_send_json_success(['following' => $following]);
    }

    public function toggle_block() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $blocker_id = get_current_user_id();
        $blocked_id = intval($_POST['user_id']);

        if ($blocker_id === $blocked_id) {
            wp_send_json_error(['message' => __('You cannot block yourself.', 'echo')]);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'echo_blocks';

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE blocker_id = %d AND blocked_id = %d",
            $blocker_id, $blocked_id
        ));

        if ($existing) {
            $wpdb->delete($table, ['id' => $existing]);
            $blocked = false;
        } else {
            $wpdb->insert($table, [
                'blocker_id' => $blocker_id,
                'blocked_id' => $blocked_id
            ]);

            $follows_table = $wpdb->prefix . 'echo_follows';
            $wpdb->delete($follows_table, [
                'follower_id' => $blocker_id,
                'following_id' => $blocked_id
            ]);
            $wpdb->delete($follows_table, [
                'follower_id' => $blocked_id,
                'following_id' => $blocker_id
            ]);
            
            $blocked = true;
        }

        wp_send_json_success(['blocked' => $blocked]);
    }

    public function update_profile() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $bio = wp_strip_all_tags($_POST['bio']);
        $location = sanitize_text_field($_POST['location']);
        $website = esc_url_raw($_POST['website']);
        $display_name = sanitize_text_field($_POST['display_name']);

        wp_update_user([
            'ID' => $user_id,
            'display_name' => $display_name
        ]);

        global $wpdb;
        $table = $wpdb->prefix . 'echo_user_meta';

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d",
            $user_id
        ));

        if ($exists) {
            $wpdb->update(
                $table,
                [
                    'bio' => $bio,
                    'location' => $location,
                    'website' => $website
                ],
                ['user_id' => $user_id]
            );
        } else {
            $wpdb->insert($table, [
                'user_id' => $user_id,
                'bio' => $bio,
                'location' => $location,
                'website' => $website
            ]);
        }

        wp_send_json_success(['message' => __('Profile updated successfully!', 'echo')]);
    }

    public function upload_avatar() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        if (empty($_FILES['avatar'])) {
            wp_send_json_error(['message' => __('No file uploaded.', 'echo')]);
        }

        $upload = $this->handle_image_upload($_FILES['avatar']);
        
        if (is_wp_error($upload)) {
            wp_send_json_error(['message' => $upload->get_error_message()]);
        }

        $user_id = get_current_user_id();
        global $wpdb;
        $table = $wpdb->prefix . 'echo_user_meta';

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d",
            $user_id
        ));

        if ($exists) {
            $wpdb->update($table, ['avatar_url' => $upload['url']], ['user_id' => $user_id]);
        } else {
            $wpdb->insert($table, ['user_id' => $user_id, 'avatar_url' => $upload['url']]);
        }

        wp_send_json_success(['avatar_url' => $upload['url']]);
    }

    public function upload_cover() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        if (empty($_FILES['cover'])) {
            wp_send_json_error(['message' => __('No file uploaded.', 'echo')]);
        }

        $upload = $this->handle_image_upload($_FILES['cover']);
        
        if (is_wp_error($upload)) {
            wp_send_json_error(['message' => $upload->get_error_message()]);
        }

        $user_id = get_current_user_id();
        global $wpdb;
        $table = $wpdb->prefix . 'echo_user_meta';

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d",
            $user_id
        ));

        if ($exists) {
            $wpdb->update($table, ['cover_url' => $upload['url']], ['user_id' => $user_id]);
        } else {
            $wpdb->insert($table, ['user_id' => $user_id, 'cover_url' => $upload['url']]);
        }

        wp_send_json_success(['cover_url' => $upload['url']]);
    }

    public function get_profile() {
        check_ajax_referer('echo_nonce', 'nonce');

        $user_id = intval($_POST['user_id']);
        $user = get_userdata($user_id);

        if (!$user) {
            wp_send_json_error(['message' => __('User not found.', 'echo')]);
        }

        $user_meta = self::get_user_meta($user_id);
        $current_user_id = get_current_user_id();

        $is_following = false;
        $is_blocked = false;

        if ($current_user_id && $current_user_id !== $user_id) {
            global $wpdb;
            
            $is_following = (bool) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}echo_follows WHERE follower_id = %d AND following_id = %d",
                $current_user_id, $user_id
            ));

            $is_blocked = (bool) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}echo_blocks WHERE blocker_id = %d AND blocked_id = %d",
                $current_user_id, $user_id
            ));
        }

        $profile = [
            'id' => $user->ID,
            'username' => $user->user_login,
            'display_name' => $user->display_name,
            'email' => $user->user_email,
            'bio' => $user_meta['bio'],
            'location' => $user_meta['location'],
            'website' => $user_meta['website'],
            'avatar_url' => $user_meta['avatar_url'] ?: get_avatar_url($user->ID),
            'cover_url' => $user_meta['cover_url'],
            'followers_count' => $user_meta['followers_count'],
            'following_count' => $user_meta['following_count'],
            'posts_count' => $user_meta['posts_count'],
            'is_verified' => $user_meta['is_verified'],
            'is_private' => $user_meta['is_private'],
            'is_following' => $is_following,
            'is_blocked' => $is_blocked,
            'is_current_user' => $current_user_id === $user_id
        ];

        wp_send_json_success(['profile' => $profile]);
    }

    public function get_user_posts() {
        check_ajax_referer('echo_nonce', 'nonce');

        $user_id = intval($_POST['user_id']);
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 20;
        $offset = ($page - 1) * $per_page;

        global $wpdb;
        $posts_table = $wpdb->prefix . 'echo_posts';

        $posts = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$posts_table} 
            WHERE user_id = %d AND deleted_at IS NULL AND parent_id IS NULL
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            $user_id, $per_page, $offset
        ));

        $formatted_posts = [];
        foreach ($posts as $post) {
            $echo_post = new Echo_Post();
            $formatted_posts[] = $echo_post->get_post_data($post->id);
        }

        wp_send_json_success(['posts' => $formatted_posts, 'has_more' => count($posts) === $per_page]);
    }

    public function get_followers() {
        check_ajax_referer('echo_nonce', 'nonce');

        $user_id = intval($_POST['user_id']);
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 50;
        $offset = ($page - 1) * $per_page;

        global $wpdb;
        $follows_table = $wpdb->prefix . 'echo_follows';

        $followers = $wpdb->get_results($wpdb->prepare(
            "SELECT follower_id FROM {$follows_table} 
            WHERE following_id = %d
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            $user_id, $per_page, $offset
        ));

        $users = [];
        foreach ($followers as $follower) {
            $user = get_userdata($follower->follower_id);
            if ($user) {
                $user_meta = self::get_user_meta($user->ID);
                $users[] = [
                    'id' => $user->ID,
                    'username' => $user->user_login,
                    'display_name' => $user->display_name,
                    'avatar_url' => $user_meta['avatar_url'] ?: get_avatar_url($user->ID),
                    'is_verified' => $user_meta['is_verified']
                ];
            }
        }

        wp_send_json_success(['users' => $users, 'has_more' => count($followers) === $per_page]);
    }

    public function get_following() {
        check_ajax_referer('echo_nonce', 'nonce');

        $user_id = intval($_POST['user_id']);
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 50;
        $offset = ($page - 1) * $per_page;

        global $wpdb;
        $follows_table = $wpdb->prefix . 'echo_follows';

        $following = $wpdb->get_results($wpdb->prepare(
            "SELECT following_id FROM {$follows_table} 
            WHERE follower_id = %d
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            $user_id, $per_page, $offset
        ));

        $users = [];
        foreach ($following as $follow) {
            $user = get_userdata($follow->following_id);
            if ($user) {
                $user_meta = self::get_user_meta($user->ID);
                $users[] = [
                    'id' => $user->ID,
                    'username' => $user->user_login,
                    'display_name' => $user->display_name,
                    'avatar_url' => $user_meta['avatar_url'] ?: get_avatar_url($user->ID),
                    'is_verified' => $user_meta['is_verified']
                ];
            }
        }

        wp_send_json_success(['users' => $users, 'has_more' => count($following) === $per_page]);
    }

    public static function get_user_meta($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'echo_user_meta';

        $meta = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d",
            $user_id
        ), ARRAY_A);

        if (!$meta) {
            return [
                'bio' => '',
                'location' => '',
                'website' => '',
                'avatar_url' => '',
                'cover_url' => '',
                'followers_count' => 0,
                'following_count' => 0,
                'posts_count' => 0,
                'is_verified' => false,
                'is_private' => false
            ];
        }

        return $meta;
    }

    private function handle_image_upload($file) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (!in_array($file['type'], $allowed_types)) {
            return new WP_Error('invalid_type', __('Invalid file type. Only images allowed.', 'echo'));
        }

        $max_size = 5 * 1024 * 1024;
        if ($file['size'] > $max_size) {
            return new WP_Error('file_too_large', __('File size exceeds 5MB limit.', 'echo'));
        }

        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error'])) {
            return new WP_Error('upload_error', $upload['error']);
        }

        return ['url' => $upload['url']];
    }

    public function change_password() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $current_password = sanitize_text_field($_POST['current_password']);
        $new_password = sanitize_text_field($_POST['new_password']);
        $confirm_password = sanitize_text_field($_POST['confirm_password']);

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            wp_send_json_error(['message' => __('All password fields are required.', 'echo')]);
        }

        if ($new_password !== $confirm_password) {
            wp_send_json_error(['message' => __('New passwords do not match.', 'echo')]);
        }

        if (strlen($new_password) < 8) {
            wp_send_json_error(['message' => __('Password must be at least 8 characters long.', 'echo')]);
        }

        $user = get_userdata($user_id);
        if (!wp_check_password($current_password, $user->user_pass, $user_id)) {
            wp_send_json_error(['message' => __('Current password is incorrect.', 'echo')]);
        }

        wp_set_password($new_password, $user_id);

        wp_send_json_success(['message' => __('Password updated successfully.', 'echo')]);
    }
}

new Echo_User();
