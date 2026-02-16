<?php

class Echo_Search {
    
    public function __construct() {
        add_action('wp_ajax_echo_search', [$this, 'search']);
        add_action('wp_ajax_echo_search_users', [$this, 'search_users']);
        add_action('wp_ajax_echo_search_hashtags', [$this, 'search_hashtags']);
        add_action('wp_ajax_nopriv_echo_search', [$this, 'search']);
        add_action('wp_ajax_nopriv_echo_search_users', [$this, 'search_users']);
    }

    public function search() {
        check_ajax_referer('echo_nonce', 'nonce');

        $query = sanitize_text_field($_POST['query']);
        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'all';

        if (empty($query)) {
            wp_send_json_error(['message' => __('Search query cannot be empty.', 'echo')]);
        }

        $results = [
            'users' => [],
            'posts' => [],
            'hashtags' => []
        ];

        if ($type === 'all' || $type === 'users') {
            $results['users'] = $this->search_users_internal($query);
        }

        if ($type === 'all' || $type === 'posts') {
            $results['posts'] = $this->search_posts_internal($query);
        }

        if ($type === 'all' || $type === 'hashtags') {
            $results['hashtags'] = $this->search_hashtags_internal($query);
        }

        wp_send_json_success($results);
    }

    public function search_users() {
        check_ajax_referer('echo_nonce', 'nonce');

        $query = sanitize_text_field($_POST['query']);
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 20;

        if (empty($query)) {
            wp_send_json_error(['message' => __('Search query cannot be empty.', 'echo')]);
        }

        $users = $this->search_users_internal($query, $page, $per_page);

        wp_send_json_success([
            'users' => $users,
            'has_more' => count($users) === $per_page
        ]);
    }

    public function search_hashtags() {
        check_ajax_referer('echo_nonce', 'nonce');

        $hashtag = sanitize_text_field($_POST['hashtag']);
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 20;
        $offset = ($page - 1) * $per_page;

        if (empty($hashtag)) {
            wp_send_json_error(['message' => __('Hashtag cannot be empty.', 'echo')]);
        }

        $hashtag = ltrim($hashtag, '#');

        global $wpdb;
        $hashtags_table = $wpdb->prefix . 'echo_hashtags';
        $posts_table = $wpdb->prefix . 'echo_posts';

        $post_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT post_id FROM {$hashtags_table} 
            WHERE hashtag = %s
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            strtolower($hashtag), $per_page, $offset
        ));

        $posts = [];
        $echo_post = new Echo_Post();
        
        foreach ($post_ids as $post_id) {
            $post = $echo_post->get_post_data($post_id);
            if ($post) {
                $posts[] = $post;
            }
        }

        wp_send_json_success([
            'posts' => $posts,
            'has_more' => count($post_ids) === $per_page
        ]);
    }

    private function search_users_internal($query, $page = 1, $per_page = 10) {
        $offset = ($page - 1) * $per_page;

        $user_query = new WP_User_Query([
            'search' => '*' . esc_attr($query) . '*',
            'search_columns' => ['user_login', 'user_nicename', 'display_name'],
            'number' => $per_page,
            'offset' => $offset
        ]);

        $users = [];
        foreach ($user_query->get_results() as $user) {
            $user_meta = Echo_User::get_user_meta($user->ID);
            $users[] = [
                'id' => $user->ID,
                'username' => $user->user_login,
                'display_name' => $user->display_name,
                'bio' => $user_meta['bio'],
                'avatar' => $user_meta['avatar_url'] ?: get_avatar_url($user->ID),
                'is_verified' => $user_meta['is_verified'],
                'followers_count' => $user_meta['followers_count']
            ];
        }

        return $users;
    }

    private function search_posts_internal($query, $page = 1, $per_page = 10) {
        $offset = ($page - 1) * $per_page;

        global $wpdb;
        $posts_table = $wpdb->prefix . 'echo_posts';

        $post_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT id FROM {$posts_table} 
            WHERE content LIKE %s AND deleted_at IS NULL AND parent_id IS NULL
            ORDER BY created_at DESC
            LIMIT %d OFFSET %d",
            '%' . $wpdb->esc_like($query) . '%', $per_page, $offset
        ));

        $posts = [];
        $echo_post = new Echo_Post();
        
        foreach ($post_ids as $post_id) {
            $post = $echo_post->get_post_data($post_id);
            if ($post) {
                $posts[] = $post;
            }
        }

        return $posts;
    }

    private function search_hashtags_internal($query, $limit = 10) {
        global $wpdb;
        $hashtags_table = $wpdb->prefix . 'echo_hashtags';

        $hashtags = $wpdb->get_results($wpdb->prepare(
            "SELECT hashtag, COUNT(*) as count 
            FROM {$hashtags_table} 
            WHERE hashtag LIKE %s
            GROUP BY hashtag
            ORDER BY count DESC
            LIMIT %d",
            '%' . $wpdb->esc_like(ltrim($query, '#')) . '%', $limit
        ));

        $formatted = [];
        foreach ($hashtags as $hashtag) {
            $formatted[] = [
                'hashtag' => '#' . $hashtag->hashtag,
                'count' => intval($hashtag->count)
            ];
        }

        return $formatted;
    }
}

new Echo_Search();
