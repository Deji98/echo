<div id="echo-messages" class="echo-container">
    <div class="echo-page-header">
        <button class="echo-back-btn" onclick="history.back()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
        </button>
        <h2 class="echo-page-title"><?php _e('Messages', 'echo'); ?></h2>
    </div>
    <div class="echo-messages-layout">
        <aside class="echo-conversations-sidebar">
            <div class="echo-messages-header">
                <button class="echo-icon-btn" id="new-message-btn" title="<?php _e('New Message', 'echo'); ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 5v14M5 12h14"></path>
                    </svg>
                </button>
            </div>
            <div class="echo-conversations-list" id="conversations-list">
                <div class="echo-loading"><?php _e('Loading...', 'echo'); ?></div>
            </div>
        </aside>

        <main class="echo-messages-main">
            <div class="echo-messages-empty" id="messages-empty">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <h3><?php _e('Select a conversation', 'echo'); ?></h3>
                <p><?php _e('Choose from your existing conversations or start a new one', 'echo'); ?></p>
            </div>

            <div class="echo-messages-conversation echo-hidden" id="messages-conversation">
                <div class="echo-messages-conversation-header">
                    <div class="echo-conversation-user-info">
                        <img src="" alt="Avatar" class="echo-avatar" id="conversation-avatar">
                        <div>
                            <h3 id="conversation-name"></h3>
                            <p id="conversation-username"></p>
                        </div>
                    </div>
                    <button class="echo-icon-btn" id="delete-conversation-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </button>
                </div>

                <div class="echo-messages-list" id="messages-list">
                    <div class="echo-loading"><?php _e('Loading...', 'echo'); ?></div>
                </div>

                <div class="echo-messages-composer">
                    <textarea id="message-input" placeholder="<?php _e('Type a message...', 'echo'); ?>" rows="1"></textarea>
                    <button class="echo-btn echo-btn-primary" id="send-message-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </main>
    </div>

    <!-- New Message Modal -->
    <div id="new-message-modal" class="echo-modal echo-hidden">
        <div class="echo-modal-content">
            <div class="echo-modal-header">
                <h3><?php _e('New Message', 'echo'); ?></h3>
                <button class="echo-modal-close" id="close-new-message-modal">&times;</button>
            </div>
            <div class="echo-modal-body">
                <div id="new-message-search-view">
                    <input type="text" id="new-message-search" class="echo-input" placeholder="<?php _e('Search users...', 'echo'); ?>" autocomplete="off">
                    <div id="new-message-results" class="echo-mt-16"></div>
                </div>
                <div id="new-message-compose-view" class="echo-hidden">
                    <div class="echo-new-message-recipient">
                        <strong><?php _e('To:', 'echo'); ?></strong>
                        <div id="selected-user-info" class="echo-user-info-inline">
                            <img src="" alt="" class="echo-avatar" id="selected-user-avatar">
                            <div>
                                <div id="selected-user-name" class="echo-user-info-name"></div>
                                <div id="selected-user-username" class="echo-user-info-username"></div>
                            </div>
                        </div>
                    </div>
                    <textarea id="new-message-text" class="echo-textarea" placeholder="<?php _e('Type your message...', 'echo'); ?>" rows="4" class="echo-mt-16"></textarea>
                </div>
            </div>
            <div class="echo-modal-footer">
                <button class="echo-btn echo-btn-secondary echo-hidden" id="back-to-search-btn"><?php _e('Back', 'echo'); ?></button>
                <button class="echo-btn echo-btn-primary echo-hidden" id="send-new-message-btn"><?php _e('Send', 'echo'); ?></button>
            </div>
        </div>
    </div>
</div>
