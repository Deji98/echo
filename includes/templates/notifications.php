<div id="echo-notifications" class="echo-container">
    <div class="echo-page-header">
        <button class="echo-back-btn" onclick="history.back()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
        </button>
        <h2 class="echo-page-title"><?php _e('Notifications', 'echo'); ?></h2>
        <button class="echo-btn echo-btn-sm echo-ml-auto" id="mark-all-read-btn"><?php _e('Mark all as read', 'echo'); ?></button>
    </div>

    <div class="echo-notifications-list" id="notifications-list">
        <div class="echo-loading"><?php _e('Loading...', 'echo'); ?></div>
    </div>

    <div class="echo-load-more echo-hidden" id="notifications-load-more">
        <button class="echo-btn"><?php _e('Load More', 'echo'); ?></button>
    </div>
</div>
