<div id="echo-app" class="echo-container">
    <div class="echo-layout">
        <aside class="echo-sidebar">
            <div class="echo-sidebar-content">
                <div class="echo-brand">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 11l18-5v12L3 13v-2z"/>
                        <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                    </svg>
                    <h1>Echo</h1>
                </div>
                <nav class="echo-nav">
                    <a href="<?php echo home_url('/home'); ?>" class="echo-nav-item active">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span><?php _e('Home', 'echo'); ?></span>
                    </a>
                    <a href="<?php echo home_url('/search'); ?>" class="echo-nav-item">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.35-4.35"></path>
                        </svg>
                        <span><?php _e('Search', 'echo'); ?></span>
                    </a>
                    <a href="<?php echo home_url('/notifications'); ?>" class="echo-nav-item">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span><?php _e('Notifications', 'echo'); ?></span>
                        <span class="echo-badge echo-hidden" id="notif-badge">0</span>
                    </a>
                    <a href="<?php echo home_url('/messages'); ?>" class="echo-nav-item">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <span><?php _e('Messages', 'echo'); ?></span>
                        <span class="echo-badge echo-hidden" id="msg-badge">0</span>
                    </a>
                    <a href="<?php echo add_query_arg('username', wp_get_current_user()->user_login, home_url('/profile')); ?>" class="echo-nav-item">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span><?php _e('Profile', 'echo'); ?></span>
                    </a>
                    <a href="<?php echo wp_logout_url(home_url('/login')); ?>" class="echo-nav-item">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span><?php _e('Logout', 'echo'); ?></span>
                    </a>
                </nav>
                <button class="echo-btn echo-btn-primary echo-btn-compose" id="compose-btn">
                    <?php _e('Compose', 'echo'); ?>
                </button>
            </div>
        </aside>

        <main class="echo-main">
            <div class="echo-feed-header">
                <div class="echo-tabs">
                    <button class="echo-tab active" data-feed="following"><?php _e('Following', 'echo'); ?></button>
                    <button class="echo-tab" data-feed="discover"><?php _e('Discover', 'echo'); ?></button>
                </div>
            </div>

            <div class="echo-composer" id="post-composer">
                <div class="echo-composer-header">
                    <img src="<?php echo get_avatar_url(get_current_user_id()); ?>" alt="Avatar" class="echo-avatar">
                    <textarea id="post-content" placeholder="<?php printf(esc_attr__('What\'s on your mind, %s?', 'echo'), esc_attr(wp_get_current_user()->display_name)); ?>" rows="3"></textarea>
                </div>
                <div class="echo-composer-media echo-hidden" id="media-preview">
                    <img id="media-preview-img" src="" alt="Preview" class="echo-hidden">
                    <button class="echo-remove-media" id="remove-media">×</button>
                </div>
                <div class="echo-composer-footer">
                    <div class="echo-composer-actions">
                        <label for="media-upload" class="echo-icon-btn" title="<?php _e('Add media', 'echo'); ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </label>
                        <input type="file" id="media-upload" accept="image/*,video/*" class="echo-hidden">
                    </div>
                    <button class="echo-btn echo-btn-primary" id="post-btn"><?php _e('Post', 'echo'); ?></button>
                </div>
            </div>

            <div class="echo-feed" id="feed-container">
                <div class="echo-loading"><?php _e('Loading...', 'echo'); ?></div>
            </div>

            <div class="echo-load-more echo-hidden" id="load-more">
                <button class="echo-btn"><?php _e('Load More', 'echo'); ?></button>
            </div>
        </main>

        <aside class="echo-sidebar-right">
            <div class="echo-widget">
                <h3><?php _e('Trending', 'echo'); ?></h3>
                <div id="trending-hashtags">
                    <div class="echo-loading-small"><?php _e('Loading...', 'echo'); ?></div>
                </div>
            </div>
            <div class="echo-widget">
                <h3><?php _e('Suggested Users', 'echo'); ?></h3>
                <div id="suggested-users">
                    <div class="echo-loading-small"><?php _e('Loading...', 'echo'); ?></div>
                </div>
            </div>
        </aside>
    </div>

    <!-- Comment Modal -->
    <div id="comment-modal" class="echo-modal echo-hidden">
        <div class="echo-modal-content">
            <div class="echo-modal-header">
                <h3><?php _e('Add Comment', 'echo'); ?></h3>
                <button class="echo-modal-close" id="close-comment-modal">&times;</button>
            </div>
            <div class="echo-modal-body">
                <textarea id="comment-text" class="echo-textarea" placeholder="<?php _e('Write your comment...', 'echo'); ?>" rows="4"></textarea>
            </div>
            <div class="echo-modal-footer">
                <button class="echo-btn echo-btn-secondary" id="cancel-comment"><?php _e('Cancel', 'echo'); ?></button>
                <button class="echo-btn echo-btn-primary" id="submit-comment-btn"><?php _e('Comment', 'echo'); ?></button>
            </div>
        </div>
    </div>

    <!-- Edit Post Modal -->
    <div id="edit-post-modal" class="echo-modal echo-hidden">
        <div class="echo-modal-content">
            <div class="echo-modal-header">
                <h3><?php _e('Edit Post', 'echo'); ?></h3>
                <button class="echo-modal-close" id="close-edit-post-modal">&times;</button>
            </div>
            <div class="echo-modal-body">
                <textarea id="edit-post-text" class="echo-textarea" placeholder="<?php _e('What\'s on your mind?', 'echo'); ?>" rows="4"></textarea>
            </div>
            <div class="echo-modal-footer">
                <button class="echo-btn echo-btn-secondary" id="cancel-edit-post"><?php _e('Cancel', 'echo'); ?></button>
                <button class="echo-btn echo-btn-primary" id="submit-edit-btn"><?php _e('Save', 'echo'); ?></button>
            </div>
        </div>
    </div>

    <!-- Post Detail Modal -->
    <div id="post-detail-modal" class="echo-modal echo-hidden">
        <div class="echo-modal-content echo-post-detail-modal">
            <div class="echo-modal-header">
                <h3><?php _e('Post', 'echo'); ?></h3>
                <button class="echo-modal-close" id="close-post-detail-modal">&times;</button>
            </div>
            <div id="post-detail-content" class="echo-post-detail-body"></div>
        </div>
    </div>
</div>
