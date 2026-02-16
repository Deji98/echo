<?php

class Echo_Message {
    
    public function __construct() {
        add_action('wp_ajax_echo_send_message', [$this, 'send_message']);
        add_action('wp_ajax_echo_get_conversations', [$this, 'get_conversations']);
        add_action('wp_ajax_echo_get_messages', [$this, 'get_messages']);
        add_action('wp_ajax_echo_mark_messages_read', [$this, 'mark_messages_read']);
        add_action('wp_ajax_echo_delete_conversation', [$this, 'delete_conversation']);
        add_action('wp_ajax_echo_get_unread_messages_count', [$this, 'get_unread_count']);
    }

    public function send_message() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $sender_id = get_current_user_id();
        $receiver_id = intval($_POST['receiver_id']);
        $message = wp_strip_all_tags($_POST['message']);

        if (empty($message) && empty($_FILES['media'])) {
            wp_send_json_error(['message' => __('Message cannot be empty.', 'echo')]);
        }

        if ($sender_id === $receiver_id) {
            wp_send_json_error(['message' => __('You cannot message yourself.', 'echo')]);
        }

        global $wpdb;
        $blocks_table = $wpdb->prefix . 'echo_blocks';
        
        $is_blocked = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$blocks_table} 
            WHERE (blocker_id = %d AND blocked_id = %d) OR (blocker_id = %d AND blocked_id = %d)",
            $sender_id, $receiver_id, $receiver_id, $sender_id
        ));

        if ($is_blocked) {
            wp_send_json_error(['message' => __('Cannot send message to this user.', 'echo')]);
        }

        $media_url = null;
        if (!empty($_FILES['media']['name'])) {
            $upload = $this->handle_media_upload($_FILES['media']);
            if (is_wp_error($upload)) {
                wp_send_json_error(['message' => $upload->get_error_message()]);
            }
            $media_url = $upload['url'];
        }

        $messages_table = $wpdb->prefix . 'echo_messages';
        
        $inserted = $wpdb->insert($messages_table, [
            'sender_id' => $sender_id,
            'receiver_id' => $receiver_id,
            'message' => $message,
            'media_url' => $media_url
        ]);

        if ($inserted) {
            $message_data = $this->get_message_data($wpdb->insert_id);
            wp_send_json_success(['message' => $message_data]);
        } else {
            wp_send_json_error(['message' => __('Failed to send message.', 'echo')]);
        }
    }

    public function get_conversations() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_messages';

        $query = $wpdb->prepare(
            "SELECT 
                CASE 
                    WHEN sender_id = %d THEN receiver_id 
                    ELSE sender_id 
                END as other_user_id,
                MAX(created_at) as last_message_time,
                SUM(CASE WHEN receiver_id = %d AND is_read = 0 THEN 1 ELSE 0 END) as unread_count
            FROM {$table}
            WHERE (sender_id = %d OR receiver_id = %d)
                AND (
                    (sender_id = %d AND deleted_by_sender = 0) OR
                    (receiver_id = %d AND deleted_by_receiver = 0)
                )
            GROUP BY other_user_id
            ORDER BY last_message_time DESC",
            $user_id, $user_id, $user_id, $user_id, $user_id, $user_id
        );

        $conversations = $wpdb->get_results($query);

        $formatted = [];
        foreach ($conversations as $conversation) {
            $other_user = get_userdata($conversation->other_user_id);
            if (!$other_user) continue;

            $user_meta = Echo_User::get_user_meta($other_user->ID);

            $last_message = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$table}
                WHERE ((sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d))
                ORDER BY created_at DESC
                LIMIT 1",
                $user_id, $other_user->ID, $other_user->ID, $user_id
            ));

            $formatted[] = [
                'user' => [
                    'id' => $other_user->ID,
                    'username' => $other_user->user_login,
                    'display_name' => $other_user->display_name,
                    'avatar' => $user_meta['avatar_url'] ?: get_avatar_url($other_user->ID),
                    'is_verified' => $user_meta['is_verified']
                ],
                'last_message' => [
                    'text' => $last_message->message,
                    'created_at' => $last_message->created_at,
                    'is_sender' => $last_message->sender_id == $user_id
                ],
                'unread_count' => intval($conversation->unread_count)
            ];
        }

        wp_send_json_success(['conversations' => $formatted]);
    }

    public function get_messages() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $other_user_id = intval($_POST['user_id']);
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 50;
        $offset = ($page - 1) * $per_page;

        global $wpdb;
        $table = $wpdb->prefix . 'echo_messages';

        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table}
            WHERE ((sender_id = %d AND receiver_id = %d AND deleted_by_sender = 0) 
                OR (sender_id = %d AND receiver_id = %d AND deleted_by_receiver = 0))
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            $user_id, $other_user_id, $other_user_id, $user_id, $per_page, $offset
        ));

        $formatted = [];
        foreach (array_reverse($messages) as $message) {
            $formatted[] = $this->get_message_data($message->id);
        }

        wp_send_json_success([
            'messages' => $formatted,
            'has_more' => count($messages) === $per_page
        ]);
    }

    public function mark_messages_read() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $sender_id = intval($_POST['sender_id']);

        global $wpdb;
        $table = $wpdb->prefix . 'echo_messages';

        $wpdb->update(
            $table,
            ['is_read' => 1],
            [
                'sender_id' => $sender_id,
                'receiver_id' => $user_id,
                'is_read' => 0
            ]
        );

        wp_send_json_success(['message' => __('Messages marked as read.', 'echo')]);
    }

    public function delete_conversation() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $other_user_id = intval($_POST['user_id']);

        global $wpdb;
        $table = $wpdb->prefix . 'echo_messages';

        $wpdb->query($wpdb->prepare(
            "UPDATE {$table} 
            SET deleted_by_sender = CASE WHEN sender_id = %d THEN 1 ELSE deleted_by_sender END,
                deleted_by_receiver = CASE WHEN receiver_id = %d THEN 1 ELSE deleted_by_receiver END
            WHERE (sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d)",
            $user_id, $user_id, $user_id, $other_user_id, $other_user_id, $user_id
        ));

        wp_send_json_success(['message' => __('Conversation deleted.', 'echo')]);
    }

    public function get_unread_count() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_messages';

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} 
            WHERE receiver_id = %d AND is_read = 0 AND deleted_by_receiver = 0",
            $user_id
        ));

        wp_send_json_success(['count' => intval($count)]);
    }

    private function get_message_data($message_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'echo_messages';

        $message = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            $message_id
        ));

        if (!$message) return null;

        $sender = get_userdata($message->sender_id);
        $sender_meta = Echo_User::get_user_meta($message->sender_id);

        return [
            'id' => $message->id,
            'message' => $message->message,
            'media_url' => $message->media_url,
            'is_read' => (bool) $message->is_read,
            'created_at' => $message->created_at,
            'sender' => [
                'id' => $sender->ID,
                'username' => $sender->user_login,
                'display_name' => $sender->display_name,
                'avatar' => $sender_meta['avatar_url'] ?: get_avatar_url($sender->ID)
            ]
        ];
    }

    private function handle_media_upload($file) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (!in_array($file['type'], $allowed_types)) {
            return new WP_Error('invalid_type', __('Invalid file type.', 'echo'));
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
}

new Echo_Message();
