<?php
$username = isset($atts['username']) ? $atts['username'] : '';
if (empty($username) && isset($_GET['username'])) {
    $username = sanitize_user($_GET['username']);
}
if (empty($username)) {
    $username = wp_get_current_user()->user_login;
}
$user = get_user_by('login', $username);
if (!$user) {
    echo '<p>' . __('User not found.', 'echo') . '</p>';
    return;
}
?>

<div id="echo-profile" class="echo-container" data-user-id="<?php echo $user->ID; ?>">
    <div class="echo-page-header">
        <button class="echo-back-btn" onclick="history.back()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
        </button>
        <h2 class="echo-page-title"><?php _e('Profile', 'echo'); ?></h2>
    </div>
    <div class="echo-profile-header">
        <div class="echo-profile-cover" id="profile-cover">
            <img src="" alt="Cover" id="cover-img" class="echo-hidden">
            <?php if (get_current_user_id() === $user->ID): ?>
            <button class="echo-btn echo-btn-sm echo-edit-cover" id="edit-cover-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
            </button>
            <input type="file" id="cover-upload" accept="image/*" class="echo-hidden">
            <?php endif; ?>
        </div>
        <div class="echo-profile-info">
            <div class="echo-profile-avatar-wrapper">
                <img src="<?php echo get_avatar_url($user->ID); ?>" alt="Avatar" class="echo-profile-avatar" id="profile-avatar">
                <?php if (get_current_user_id() === $user->ID): ?>
                <button class="echo-btn echo-btn-sm echo-edit-avatar" id="edit-avatar-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </button>
                <input type="file" id="avatar-upload" accept="image/*" class="echo-hidden">
                <?php endif; ?>
            </div>
            <div class="echo-profile-details">
                <div class="echo-profile-name-row">
                    <div>
                        <h1 class="echo-profile-name" id="profile-name"><?php echo esc_html($user->display_name); ?></h1>
                        <p class="echo-profile-username">@<?php echo esc_html($user->user_login); ?></p>
                    </div>
                    <div class="echo-profile-actions">
                        <?php if (is_user_logged_in() && get_current_user_id() !== $user->ID): ?>
                        <button class="echo-btn echo-btn-primary" id="follow-btn"><?php _e('Follow', 'echo'); ?></button>
                        <button class="echo-btn echo-btn-secondary" id="message-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </button>
                        <?php elseif (get_current_user_id() === $user->ID): ?>
                        <button class="echo-btn echo-btn-secondary" id="edit-profile-btn"><?php _e('Edit Profile', 'echo'); ?></button>
                        <?php endif; ?>
                    </div>
                </div>
                <p class="echo-profile-bio" id="profile-bio"></p>
                <div class="echo-profile-meta">
                    <span id="profile-location" class="echo-hidden">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span id="location-text"></span>
                    </span>
                    <span id="profile-website" class="echo-hidden">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                        </svg>
                        <a href="" target="_blank" id="website-link"></a>
                    </span>
                </div>
                <div class="echo-profile-stats">
                    <a href="#" class="echo-stat">
                        <strong id="posts-count">0</strong>
                        <span><?php _e('Posts', 'echo'); ?></span>
                    </a>
                    <a href="#" class="echo-stat" id="followers-link">
                        <strong id="followers-count">0</strong>
                        <span><?php _e('Followers', 'echo'); ?></span>
                    </a>
                    <a href="#" class="echo-stat" id="following-link">
                        <strong id="following-count">0</strong>
                        <span><?php _e('Following', 'echo'); ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="echo-profile-tabs">
        <button class="echo-tab active" data-tab="posts"><?php _e('Posts', 'echo'); ?></button>
        <button class="echo-tab" data-tab="replies"><?php _e('Replies', 'echo'); ?></button>
        <button class="echo-tab" data-tab="media"><?php _e('Media', 'echo'); ?></button>
        <?php if (get_current_user_id() === $user->ID): ?>
        <button class="echo-tab" data-tab="bookmarks"><?php _e('Bookmarks', 'echo'); ?></button>
        <?php endif; ?>
    </div>

    <div class="echo-profile-content">
        <div id="profile-posts" class="echo-feed">
            <div class="echo-loading"><?php _e('Loading...', 'echo'); ?></div>
        </div>
    </div>
</div>

<div id="edit-profile-modal" class="echo-modal echo-hidden">
    <div class="echo-modal-content">
        <div class="echo-modal-header">
            <h2><?php _e('Edit Profile', 'echo'); ?></h2>
            <button class="echo-modal-close" id="close-edit-modal">×</button>
        </div>
        <div class="echo-modal-body">
            <div class="echo-form-group">
                <label><?php _e('Display Name', 'echo'); ?></label>
                <input type="text" id="edit-display-name" class="echo-input">
            </div>
            <div class="echo-form-group">
                <label><?php _e('Bio', 'echo'); ?></label>
                <textarea id="edit-bio" class="echo-input" rows="4"></textarea>
            </div>
            <div class="echo-form-group">
                <label><?php _e('Location', 'echo'); ?></label>
                <input type="text" id="edit-location" class="echo-input">
            </div>
            <div class="echo-form-group">
                <label><?php _e('Website', 'echo'); ?></label>
                <input type="url" id="edit-website" class="echo-input">
            </div>
            
            <hr class="echo-divider">
            
            <h3 class="echo-section-title-sm"><?php _e('Change Password', 'echo'); ?></h3>
            <div class="echo-form-group">
                <label><?php _e('Current Password', 'echo'); ?></label>
                <div class="echo-relative">
                    <input type="password" id="current-password" class="echo-input" placeholder="<?php _e('Enter current password', 'echo'); ?>">
                    <button type="button" class="echo-password-toggle" onclick="togglePasswordField('current-password')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="echo-form-group">
                <label><?php _e('New Password', 'echo'); ?></label>
                <div class="echo-relative">
                    <input type="password" id="new-password" class="echo-input" placeholder="<?php _e('Enter new password', 'echo'); ?>">
                    <button type="button" class="echo-password-toggle" onclick="togglePasswordField('new-password')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="echo-form-group">
                <label><?php _e('Confirm New Password', 'echo'); ?></label>
                <div class="echo-relative">
                    <input type="password" id="confirm-password" class="echo-input" placeholder="<?php _e('Confirm new password', 'echo'); ?>">
                    <button type="button" class="echo-password-toggle" onclick="togglePasswordField('confirm-password')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>
            <button type="button" class="echo-btn echo-btn-secondary echo-width-full" id="change-password-btn">
                <?php _e('Update Password', 'echo'); ?>
            </button>
        </div>
        <div class="echo-modal-footer">
            <button class="echo-btn echo-btn-secondary" id="cancel-edit"><?php _e('Cancel', 'echo'); ?></button>
            <button class="echo-btn echo-btn-primary" id="save-profile"><?php _e('Save', 'echo'); ?></button>
        </div>
    </div>
</div>
