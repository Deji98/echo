<?php

class Echo_Post {
    
    public function __construct() {
        add_action('wp_ajax_echo_create_post', [$this, 'create_post']);
        add_action('wp_ajax_echo_update_post', [$this, 'update_post']);
        add_action('wp_ajax_echo_delete_post', [$this, 'delete_post']);
        add_action('wp_ajax_echo_like_post', [$this, 'toggle_like']);
        add_action('wp_ajax_echo_repost', [$this, 'repost']);
        add_action('wp_ajax_echo_bookmark_post', [$this, 'toggle_bookmark']);
        add_action('wp_ajax_echo_load_feed', [$this, 'load_feed']);
        add_action('wp_ajax_echo_load_post', [$this, 'load_single_post']);
    }

    public function create_post() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            error_log('Echo: User not logged in');
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $content = wp_strip_all_tags($_POST['content']);
        $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

        error_log('Echo: Creating post - User: ' . $user_id . ', Content length: ' . strlen($content));

        if (empty($content) && empty($_FILES['media'])) {
            error_log('Echo: Post content empty and no media');
            wp_send_json_error(['message' => __('Post content cannot be empty.', 'echo')]);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'echo_posts';
        
        error_log('Echo: Table name: ' . $table);

        $media_url = null;
        $media_type = null;

        if (!empty($_FILES['media']['name'])) {
            $upload = $this->handle_media_upload($_FILES['media']);
            if (is_wp_error($upload)) {
                wp_send_json_error(['message' => $upload->get_error_message()]);
            }
            $media_url = $upload['url'];
            $media_type = $upload['type'];
        }

        $data = [
            'user_id' => $user_id,
            'content' => $content,
            'media_url' => $media_url,
            'media_type' => $media_type,
            'parent_id' => $parent_id,
            'visibility' => 'public'
        ];

        $inserted = $wpdb->insert($table, $data);
        
        if ($wpdb->last_error) {
            error_log('Echo: DB Error: ' . $wpdb->last_error);
            wp_send_json_error(['message' => __('Database error: ', 'echo') . $wpdb->last_error]);
        }

        if ($inserted) {
            $post_id = $wpdb->insert_id;
            error_log('Echo: Post created successfully with ID: ' . $post_id);
            
            if ($parent_id) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$table} SET comments_count = comments_count + 1 WHERE id = %d",
                    $parent_id
                ));
                
                $parent_post = $wpdb->get_row($wpdb->prepare(
                    "SELECT user_id FROM {$table} WHERE id = %d",
                    $parent_id
                ));
                
                if ($parent_post && $parent_post->user_id != $user_id) {
                    do_action('echo_new_comment', $parent_post->user_id, $user_id, $post_id, $parent_id);
                }
            } else {
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->prefix}echo_user_meta SET posts_count = posts_count + 1 WHERE user_id = %d",
                    $user_id
                ));
            }

            $this->extract_hashtags($content, $post_id);

            $post = $this->get_post_data($post_id);
            wp_send_json_success(['post' => $post, 'message' => __('Post created successfully!', 'echo')]);
        } else {
            error_log('Echo: Failed to insert post. Last query: ' . $wpdb->last_query);
            error_log('Echo: Insert result: ' . var_export($inserted, true));
            wp_send_json_error(['message' => __('Failed to create post.', 'echo')]);
        }
    }

    public function update_post() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $post_id = intval($_POST['post_id']);
        $user_id = get_current_user_id();
        $content = wp_strip_all_tags($_POST['content']);

        if (empty($content)) {
            wp_send_json_error(['message' => __('Post content cannot be empty.', 'echo')]);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'echo_posts';

        $post = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND deleted_at IS NULL",
            $post_id
        ));

        if (!$post) {
            wp_send_json_error(['message' => __('Post not found.', 'echo')]);
        }

        if ($post->user_id != $user_id) {
            wp_send_json_error(['message' => __('You do not have permission to edit this post.', 'echo')]);
        }

        $updated = $wpdb->update(
            $table,
            ['content' => $content],
            ['id' => $post_id]
        );

        if ($updated !== false) {
            $this->extract_hashtags($content, $post_id);
            wp_send_json_success(['message' => __('Post updated successfully.', 'echo')]);
        } else {
            wp_send_json_error(['message' => __('Failed to update post.', 'echo')]);
        }
    }

    public function delete_post() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $post_id = intval($_POST['post_id']);
        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_posts';

        $post = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND deleted_at IS NULL",
            $post_id
        ));

        if (!$post) {
            wp_send_json_error(['message' => __('Post not found.', 'echo')]);
        }

        if ($post->user_id != $user_id && !current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You do not have permission to delete this post.', 'echo')]);
        }

        $deleted = $wpdb->update(
            $table,
            ['deleted_at' => current_time('mysql')],
            ['id' => $post_id]
        );

        if ($deleted) {
            if (!$post->parent_id) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->prefix}echo_user_meta SET posts_count = posts_count - 1 WHERE user_id = %d AND posts_count > 0",
                    $post->user_id
                ));
            }
            wp_send_json_success(['message' => __('Post deleted successfully.', 'echo')]);
        } else {
            wp_send_json_error(['message' => __('Failed to delete post.', 'echo')]);
        }
    }

    public function toggle_like() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $post_id = intval($_POST['post_id']);
        $user_id = get_current_user_id();

        global $wpdb;
        $likes_table = $wpdb->prefix . 'echo_likes';
        $posts_table = $wpdb->prefix . 'echo_posts';

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$likes_table} WHERE user_id = %d AND post_id = %d",
            $user_id, $post_id
        ));

        if ($existing) {
            $wpdb->delete($likes_table, ['id' => $existing]);
            $wpdb->query($wpdb->prepare(
                "UPDATE {$posts_table} SET likes_count = likes_count - 1 WHERE id = %d AND likes_count > 0",
                $post_id
            ));
            $liked = false;
        } else {
            $wpdb->insert($likes_table, [
                'user_id' => $user_id,
                'post_id' => $post_id
            ]);
            $wpdb->query($wpdb->prepare(
                "UPDATE {$posts_table} SET likes_count = likes_count + 1 WHERE id = %d",
                $post_id
            ));
            
            $post = $wpdb->get_row($wpdb->prepare(
                "SELECT user_id FROM {$posts_table} WHERE id = %d",
                $post_id
            ));
            
            if ($post && $post->user_id != $user_id) {
                $this->create_notification($post->user_id, $user_id, 'like', $post_id);
            }
            
            $liked = true;
        }

        $likes_count = $wpdb->get_var($wpdb->prepare(
            "SELECT likes_count FROM {$posts_table} WHERE id = %d",
            $post_id
        ));

        wp_send_json_success([
            'liked' => $liked,
            'likes_count' => intval($likes_count)
        ]);
    }

    public function repost() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $original_post_id = intval($_POST['post_id']);
        $user_id = get_current_user_id();
        $comment = isset($_POST['comment']) ? wp_strip_all_tags($_POST['comment']) : '';

        global $wpdb;
        $table = $wpdb->prefix . 'echo_posts';

        $original = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND deleted_at IS NULL",
            $original_post_id
        ));

        if (!$original) {
            wp_send_json_error(['message' => __('Original post not found.', 'echo')]);
        }

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d AND original_post_id = %d AND is_repost = 1 AND deleted_at IS NULL",
            $user_id, $original_post_id
        ));

        if ($existing) {
            wp_send_json_error(['message' => __('You have already reposted this.', 'echo')]);
        }

        $data = [
            'user_id' => $user_id,
            'content' => $comment,
            'is_repost' => 1,
            'original_post_id' => $original_post_id,
            'visibility' => 'public'
        ];

        $inserted = $wpdb->insert($table, $data);

        if ($inserted) {
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table} SET reposts_count = reposts_count + 1 WHERE id = %d",
                $original_post_id
            ));

            if ($original->user_id != $user_id) {
                $this->create_notification($original->user_id, $user_id, 'repost', $wpdb->insert_id, $original_post_id);
            }

            wp_send_json_success(['message' => __('Reposted successfully!', 'echo')]);
        } else {
            wp_send_json_error(['message' => __('Failed to repost.', 'echo')]);
        }
    }

    public function toggle_bookmark() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $post_id = intval($_POST['post_id']);
        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'echo_bookmarks';

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d AND post_id = %d",
            $user_id, $post_id
        ));

        if ($existing) {
            $wpdb->delete($table, ['id' => $existing]);
            $bookmarked = false;
        } else {
            $wpdb->insert($table, [
                'user_id' => $user_id,
                'post_id' => $post_id
            ]);
            $bookmarked = true;
        }

        wp_send_json_success(['bookmarked' => $bookmarked]);
    }

    public function load_feed() {
        check_ajax_referer('echo_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('You must be logged in.', 'echo')]);
        }

        $user_id = get_current_user_id();
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 20;
        $offset = ($page - 1) * $per_page;
        $feed_type = isset($_POST['feed_type']) ? sanitize_text_field($_POST['feed_type']) : 'following';

        global $wpdb;
        $posts_table = $wpdb->prefix . 'echo_posts';
        $follows_table = $wpdb->prefix . 'echo_follows';

        if ($feed_type === 'following') {
            $query = $wpdb->prepare(
                "SELECT p.* FROM {$posts_table} p
                INNER JOIN {$follows_table} f ON p.user_id = f.following_id
                WHERE f.follower_id = %d AND p.deleted_at IS NULL AND p.parent_id IS NULL
                ORDER BY p.created_at DESC
                LIMIT %d OFFSET %d",
                $user_id, $per_page, $offset
            );
        } else {
            $query = $wpdb->prepare(
                "SELECT * FROM {$posts_table}
                WHERE deleted_at IS NULL AND parent_id IS NULL
                ORDER BY created_at DESC
                LIMIT %d OFFSET %d",
                $per_page, $offset
            );
        }

        $posts = $wpdb->get_results($query);
        $formatted_posts = [];

        foreach ($posts as $post) {
            $formatted_posts[] = $this->get_post_data($post->id);
        }

        wp_send_json_success(['posts' => $formatted_posts, 'has_more' => count($posts) === $per_page]);
    }

    public function load_single_post() {
        check_ajax_referer('echo_nonce', 'nonce');

        $post_id = intval($_POST['post_id']);
        $post = $this->get_post_data($post_id);

        if ($post) {
            global $wpdb;
            $posts_table = $wpdb->prefix . 'echo_posts';
            
            $comments_query = $wpdb->prepare(
                "SELECT * FROM {$posts_table} WHERE parent_id = %d AND deleted_at IS NULL ORDER BY created_at ASC",
                $post_id
            );
            
            $comments = $wpdb->get_results($comments_query);
            $formatted_comments = [];
            
            foreach ($comments as $comment) {
                $formatted_comments[] = $this->get_post_data($comment->id);
            }
            
            wp_send_json_success(['post' => $post, 'comments' => $formatted_comments]);
        } else {
            wp_send_json_error(['message' => __('Post not found.', 'echo')]);
        }
    }

    public function get_post_data($post_id, $include_comments = false) {
        global $wpdb;
        $posts_table = $wpdb->prefix . 'echo_posts';
        $likes_table = $wpdb->prefix . 'echo_likes';

        $post = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$posts_table} WHERE id = %d AND deleted_at IS NULL",
            $post_id
        ));

        if (!$post) {
            return null;
        }

        $user = get_userdata($post->user_id);
        $user_meta = Echo_User::get_user_meta($post->user_id);

        $current_user_id = get_current_user_id();
        $liked_by_user = false;
        $bookmarked_by_user = false;

        if ($current_user_id) {
            $liked_by_user = (bool) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$likes_table} WHERE user_id = %d AND post_id = %d",
                $current_user_id, $post_id
            ));

            $bookmarked_by_user = (bool) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}echo_bookmarks WHERE user_id = %d AND post_id = %d",
                $current_user_id, $post_id
            ));
        }

        $data = [
            'id' => $post->id,
            'content' => $post->content,
            'media_url' => $post->media_url,
            'media_type' => $post->media_type,
            'likes_count' => $post->likes_count,
            'comments_count' => $post->comments_count,
            'reposts_count' => $post->reposts_count,
            'views_count' => $post->views_count,
            'created_at' => $post->created_at,
            'liked_by_user' => $liked_by_user,
            'bookmarked_by_user' => $bookmarked_by_user,
            'user' => [
                'id' => $user->ID,
                'username' => $user->user_login,
                'display_name' => $user->display_name,
                'avatar' => $user_meta['avatar_url'] ?: get_avatar_url($user->ID),
                'is_verified' => $user_meta['is_verified']
            ]
        ];

        if ($post->is_repost && $post->original_post_id) {
            $data['original_post'] = $this->get_post_data($post->original_post_id);
        }

        if ($include_comments) {
            $comments = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$posts_table} WHERE parent_id = %d AND deleted_at IS NULL ORDER BY created_at DESC",
                $post_id
            ));

            $data['comments'] = [];
            foreach ($comments as $comment) {
                $data['comments'][] = $this->get_post_data($comment->id);
            }
        }

        return $data;
    }

    private function handle_media_upload($file) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm'];
        
        if (!in_array($file['type'], $allowed_types)) {
            return new WP_Error('invalid_type', __('Invalid file type.', 'echo'));
        }

        $max_size = 10 * 1024 * 1024;
        if ($file['size'] > $max_size) {
            return new WP_Error('file_too_large', __('File size exceeds 10MB limit.', 'echo'));
        }

        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error'])) {
            return new WP_Error('upload_error', $upload['error']);
        }

        $type = strpos($file['type'], 'image') !== false ? 'image' : 'video';

        return [
            'url' => $upload['url'],
            'type' => $type
        ];
    }

    private function extract_hashtags($content, $post_id) {
        preg_match_all('/#(\w+)/', $content, $matches);
        
        if (!empty($matches[1])) {
            global $wpdb;
            $table = $wpdb->prefix . 'echo_hashtags';
            
            foreach ($matches[1] as $hashtag) {
                $wpdb->insert($table, [
                    'hashtag' => strtolower($hashtag),
                    'post_id' => $post_id
                ]);
            }
        }
    }

    private function create_notification($user_id, $actor_id, $type, $post_id = null, $comment_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'echo_notifications';
        
        $wpdb->insert($table, [
            'user_id' => $user_id,
            'actor_id' => $actor_id,
            'type' => $type,
            'post_id' => $post_id,
            'comment_id' => $comment_id
        ]);
    }
}

new Echo_Post();
