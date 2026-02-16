<?php

class Echo_Notification {
    
    public function __construct() {
        add_action('wp_ajax_echo_get_notifications', [$this, 'get_notifications']);
        add_action('wp_ajax_echo_mark_notification_read', [$this, 'mark_as_read']);
        add_action('wp_ajax_echo_mark_all_read', [$this, 'mark_all_as_read']);
        add_action('wp_ajax_echo_delete_notification', [$this, 'delete_notification']);
        add_action('wp_ajax_echo_get_unread_count', [$this, 'get_unread_count']);
    }

    public function get_notifications() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 30;
        $offset = ($page - 1) * $per_page;

        global $wpdb;
        $table = $wpdb->prefix . 'echo_notifications';

        $notifications = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} 
            WHERE user_id = %d 
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            $user_id, $per_page, $offset
        ));

        $formatted = [];
        foreach ($notifications as $notification) {
            $actor = get_userdata($notification->actor_id);
            if (!$actor) continue;

            $actor_meta = Echo_User::get_user_meta($notification->actor_id);

            $data = [
                'id' => $notification->id,
                'type' => $notification->type,
                'is_read' => (bool) $notification->is_read,
                'created_at' => $notification->created_at,
                'actor' => [
                    'id' => $actor->ID,
                    'username' => $actor->user_login,
                    'display_name' => $actor->display_name,
                    'avatar' => $actor_meta['avatar_url'] ?: get_avatar_url($actor->ID),
                    'is_verified' => $actor_meta['is_verified']
                ]
            ];

            if ($notification->post_id) {
                $echo_post = new Echo_Post();
                $post = $echo_post->get_post_data($notification->post_id);
                if ($post) {
                    $data['post'] = $post;
                }
            }

            $formatted[] = $data;
        }

        wp_send_json_success([
            'notifications' => $formatted,
            'has_more' => count($notifications) === $per_page
        ]);
    }

    public function mark_as_read() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $notification_id = intval($_POST['notification_id']);
        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_notifications';

        $updated = $wpdb->update(
            $table,
            ['is_read' => 1],
            [
                'id' => $notification_id,
                'user_id' => $user_id
            ]
        );

        if ($updated !== false) {
            wp_send_json_success(['message' => __('Notification marked as read.', 'echo')]);
        } else {
            wp_send_json_error(['message' => __('Failed to update notification.', 'echo')]);
        }
    }

    public function mark_all_as_read() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_notifications';

        $wpdb->update(
            $table,
            ['is_read' => 1],
            ['user_id' => $user_id, 'is_read' => 0]
        );

        wp_send_json_success(['message' => __('All notifications marked as read.', 'echo')]);
    }

    public function delete_notification() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $notification_id = intval($_POST['notification_id']);
        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_notifications';

        $deleted = $wpdb->delete($table, [
            'id' => $notification_id,
            'user_id' => $user_id
        ]);

        if ($deleted) {
            wp_send_json_success(['message' => __('Notification deleted.', 'echo')]);
        } else {
            wp_send_json_error(['message' => __('Failed to delete notification.', 'echo')]);
        }
    }

    public function get_unread_count() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_notifications';

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND is_read = 0",
            $user_id
        ));

        wp_send_json_success(['count' => intval($count)]);
    }
}

new Echo_Notification();
