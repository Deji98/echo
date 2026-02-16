<div id="echo-search" class="echo-container">
    <div class="echo-page-header">
        <button class="echo-back-btn" onclick="history.back()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
        </button>
        <h2 class="echo-page-title"><?php _e('Search', 'echo'); ?></h2>
    </div>
    <div class="echo-search-header">
        <div class="echo-search-input-wrapper">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <input type="text" id="search-input" class="echo-search-input" placeholder="<?php _e('Search Echo...', 'echo'); ?>">
        </div>
    </div>

    <div class="echo-search-tabs">
        <button class="echo-tab active" data-type="all"><?php _e('All', 'echo'); ?></button>
        <button class="echo-tab" data-type="users"><?php _e('Users', 'echo'); ?></button>
        <button class="echo-tab" data-type="posts"><?php _e('Posts', 'echo'); ?></button>
        <button class="echo-tab" data-type="hashtags"><?php _e('Hashtags', 'echo'); ?></button>
    </div>

    <div class="echo-search-results" id="search-results">
        <div class="echo-search-empty">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <h3><?php _e('Search Echo', 'echo'); ?></h3>
            <p><?php _e('Find users, posts, and trending topics', 'echo'); ?></p>
        </div>
    </div>
</div>
