(function($) {
    'use strict';

    const Echo = {
        currentFeed: 'following',
        currentPage: 1,
        hasMore: true,
        loading: false,
        selectedMedia: null,
        currentConversationUser: null,

        init() {
            this.bindEvents();
            this.loadInitialContent();
            this.startPolling();
        },

        bindEvents() {
            $('#compose-btn').on('click', () => this.toggleComposer());
            $('#post-btn').on('click', () => this.createPost());
            $('#media-upload').on('change', (e) => this.handleMediaSelect(e));
            $('#remove-media').on('click', () => this.removeMedia());
            
            $('.echo-tab[data-feed]').on('click', (e) => this.switchFeed(e));
            $('#load-more').on('click', () => this.loadMorePosts());
            
            $(document).on('click', '.echo-post', (e) => this.openPostDetail(e));
            $(document).on('click', '.echo-post-action[data-action="like"]', (e) => this.toggleLike(e));
            $(document).on('click', '.echo-post-action[data-action="comment"]', (e) => {
                e.stopPropagation();
                const postId = $(e.currentTarget).data('post-id');
                const isInModal = $(e.currentTarget).closest('#post-detail-modal').length > 0;
                
                if (isInModal) {
                    $('#comment-modal').data('post-id', postId).data('parent-id', postId).fadeIn(200);
                } else {
                    this.openCommentModal(e);
                }
                $('#comment-text').focus();
            });
            $(document).on('click', '.echo-post-action[data-action="repost"]', (e) => this.repost(e));
            $(document).on('click', '.echo-post-action[data-action="bookmark"]', (e) => this.toggleBookmark(e));
            
            $('#submit-comment-btn').on('click', () => this.submitComment());
            $('#close-comment-modal, #cancel-comment').on('click', () => this.closeCommentModal());
            
            $(document).on('click', '.echo-post-menu-btn', (e) => this.togglePostMenu(e));
            $(document).on('click', '.echo-post-menu-item[data-action="edit"]', (e) => this.openEditPost(e));
            $(document).on('click', '.echo-post-menu-item[data-action="delete"]', (e) => this.deletePost(e));
            $('#submit-edit-btn').on('click', () => this.submitEditPost());
            $('#close-edit-post-modal, #cancel-edit-post').on('click', () => this.closeEditPost());
            
            $('#close-post-detail-modal').on('click', () => this.closePostDetail());
            $('#submit-reply-btn').on('click', () => this.submitReply());
            
            $('#follow-btn').on('click', () => this.toggleFollow());
            $('#edit-profile-btn').on('click', () => this.openEditProfile());
            $('#save-profile').on('click', () => this.saveProfile());
            $('#close-edit-modal, #cancel-edit').on('click', () => this.closeEditProfile());
            
            $('#edit-avatar-btn').on('click', () => $('#avatar-upload').click());
            $('#avatar-upload').on('change', (e) => this.uploadAvatar(e));
            $('#edit-cover-btn').on('click', () => $('#cover-upload').click());
            $('#cover-upload').on('change', (e) => this.uploadCover(e));
            $('#change-password-btn').on('click', () => this.changePassword());
            
            $('#search-input').on('input', _.debounce(() => this.performSearch(), 500));
            $('.echo-tab[data-type]').on('click', (e) => this.switchSearchType(e));
            
            $(document).on('click', (e) => {
                if (!$(e.target).closest('.echo-post-menu').length) {
                    $('.echo-post-menu-dropdown').hide();
                }
            });
            
            $('#mark-all-read-btn').on('click', () => this.markAllNotificationsRead());
            $(document).on('click', '.echo-notification-item', (e) => this.handleNotificationClick(e));
            
            $(document).on('click', '.echo-conversation-item', (e) => this.openConversation(e));
            $('#send-message-btn').on('click', () => this.sendMessage());
            $('#message-input').on('keypress', (e) => {
                if (e.which === 13 && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            $('#new-message-btn').on('click', () => this.openNewMessageModal());
            $('#message-btn').on('click', () => this.startConversationFromProfile());
            $('#close-new-message-modal').on('click', () => this.closeNewMessageModal());
            $('#new-message-search').on('input', () => this.searchUsersForMessage());
            $(document).on('click', '.echo-user-item', (e) => {
                const userId = $(e.currentTarget).data('user-id');
                const userName = $(e.currentTarget).find('.echo-user-name').text();
                const userUsername = $(e.currentTarget).find('.echo-user-username').text();
                const userAvatar = $(e.currentTarget).find('.echo-avatar').attr('src');
                
                this.selectedNewMessageUser = userId;
                $('#selected-user-avatar').attr('src', userAvatar);
                $('#selected-user-name').text(userName);
                $('#selected-user-username').text(userUsername);
                
                $('#new-message-search-view').hide();
                $('#new-message-compose-view').show();
                $('#back-to-search-btn').show();
                $('#send-new-message-btn').show();
                $('#new-message-text').focus();
            });
            $('#back-to-search-btn').on('click', () => this.backToUserSearch());
            $('#send-new-message-btn').on('click', () => this.sendNewMessage());
        },

        loadInitialContent() {
            const page = window.location.pathname;
            
            if (page.includes('/feed') || $('#echo-app').length) {
                this.loadFeed();
            } else if (page.includes('/profile') || $('#echo-profile').length) {
                this.loadProfile();
            } else if (page.includes('/notifications') || $('#echo-notifications').length) {
                this.loadNotifications();
            } else if (page.includes('/messages') || $('#echo-messages').length) {
                this.loadConversations();
            } else if (page.includes('/search') || $('#echo-search').length) {
                // Search loads on input
            }
        },

        toggleComposer() {
            $('#post-composer').slideToggle(200);
            $('#post-content').focus();
        },

        handleMediaSelect(e) {
            const file = e.target.files[0];
            if (!file) return;

            this.selectedMedia = file;
            const reader = new FileReader();
            
            reader.onload = (event) => {
                $('#media-preview-img').attr('src', event.target.result).show();
                $('#media-preview').show();
            };
            
            reader.readAsDataURL(file);
        },

        removeMedia() {
            this.selectedMedia = null;
            $('#media-upload').val('');
            $('#media-preview').hide();
            $('#media-preview-img').hide();
        },

        createPost() {
            const content = $('#post-content').val().trim();
            
            if (!content && !this.selectedMedia) {
                this.showMessage('Post content cannot be empty', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'echo_create_post');
            formData.append('nonce', echoData.nonce);
            formData.append('content', content);
            
            if (this.selectedMedia) {
                formData.append('media', this.selectedMedia);
            }

            $('#post-btn').prop('disabled', true).text('Posting...');

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    if (response.success) {
                        $('#post-content').val('');
                        this.removeMedia();
                        $('#post-composer').slideUp();
                        this.prependPost(response.data.post);
                        this.showMessage('Post created successfully!', 'success');
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to create post', 'error');
                },
                complete: () => {
                    $('#post-btn').prop('disabled', false).text('Post');
                }
            });
        },

        loadFeed() {
            if (this.loading || !this.hasMore) return;
            
            this.loading = true;
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_load_feed',
                    nonce: echoData.nonce,
                    feed_type: this.currentFeed,
                    page: this.currentPage
                },
                success: (response) => {
                    if (response.success) {
                        if (this.currentPage === 1) {
                            $('#feed-container').empty();
                        }
                        
                        response.data.posts.forEach(post => {
                            this.appendPost(post);
                        });
                        
                        this.hasMore = response.data.has_more;
                        
                        if (this.hasMore) {
                            $('#load-more').show();
                        } else {
                            $('#load-more').hide();
                        }
                    }
                },
                complete: () => {
                    this.loading = false;
                    $('.echo-loading').remove();
                }
            });
        },

        switchFeed(e) {
            const feedType = $(e.target).data('feed');
            
            $('.echo-tab[data-feed]').removeClass('active');
            $(e.target).addClass('active');
            
            this.currentFeed = feedType;
            this.currentPage = 1;
            this.hasMore = true;
            
            $('#feed-container').html('<div class="echo-loading">Loading...</div>');
            this.loadFeed();
        },

        loadMorePosts() {
            this.currentPage++;
            this.loadFeed();
        },

        prependPost(post) {
            const postHtml = this.renderPost(post);
            $('#feed-container').prepend(postHtml);
        },

        appendPost(post) {
            const postHtml = this.renderPost(post);
            $('#feed-container').append(postHtml);
        },

        renderPost(post) {
            const verifiedBadge = post.user.is_verified ? 
                '<svg class="echo-verified-badge" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/></svg>' 
                : '';
            
            const mediaHtml = post.media_url ? 
                `<div class="echo-post-media">
                    ${post.media_type === 'image' ? 
                        `<img src="${post.media_url}" alt="Post media">` : 
                        `<video src="${post.media_url}" controls></video>`
                    }
                </div>` 
                : '';

            const originalPostHtml = post.original_post ? `
                <div class="echo-repost-quote">
                    <div class="echo-repost-header">
                        <img src="${post.original_post.user.avatar}" alt="${post.original_post.user.display_name}" class="echo-avatar-sm">
                        <span class="echo-repost-author">${post.original_post.user.display_name}</span>
                        <span class="echo-repost-username">@${post.original_post.user.username}</span>
                    </div>
                    <div class="echo-repost-content">${this.linkifyContent(post.original_post.content)}</div>
                    ${post.original_post.media_url ? `
                        <div class="echo-repost-media">
                            ${post.original_post.media_type === 'image' ? 
                                `<img src="${post.original_post.media_url}" alt="Media">` : 
                                `<video src="${post.original_post.media_url}" controls></video>`
                            }
                        </div>
                    ` : ''}
                </div>
            ` : '';

            const timeAgo = this.timeAgo(post.created_at);
            
            const isOwnPost = post.user.id == echoData.currentUserId;
            const postMenu = isOwnPost ? `
                <div class="echo-post-menu">
                    <button class="echo-icon-btn echo-post-menu-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="1"></circle>
                            <circle cx="12" cy="5" r="1"></circle>
                            <circle cx="12" cy="19" r="1"></circle>
                        </svg>
                    </button>
                    <div class="echo-post-menu-dropdown">
                        <button class="echo-post-menu-item" data-action="edit" data-post-id="${post.id}" title="Edit post">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                        </button>
                        <button class="echo-post-menu-item echo-danger" data-action="delete" data-post-id="${post.id}" title="Delete post">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            ` : '';
            
            return `
                <div class="echo-post" data-post-id="${post.id}">
                    <div class="echo-post-header">
                        <a href="/profile?username=${post.user.username}" class="echo-avatar-link">
                            <img src="${post.user.avatar}" alt="${post.user.display_name}" class="echo-avatar">
                        </a>
                        <div style="flex: 1;">
                            <div class="echo-post-author">
                                <a href="/profile?username=${post.user.username}" class="echo-post-author-link">
                                    <span class="echo-post-author-name">${post.user.display_name}</span>
                                    ${verifiedBadge}
                                    <span class="echo-post-author-username">@${post.user.username}</span>
                                </a>
                                <span class="echo-post-time">· ${timeAgo}</span>
                            </div>
                        </div>
                        ${postMenu}
                    </div>
                    <div class="echo-post-content">${this.linkifyContent(post.content)}</div>
                    ${mediaHtml}
                    ${originalPostHtml}
                    <div class="echo-post-actions">
                        <button class="echo-post-action" data-action="comment" data-post-id="${post.id}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            <span>${post.comments_count}</span>
                        </button>
                        <button class="echo-post-action" data-action="repost" data-post-id="${post.id}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="17 1 21 5 17 9"></polyline>
                                <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                                <polyline points="7 23 3 19 7 15"></polyline>
                                <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                            </svg>
                            <span>${post.reposts_count}</span>
                        </button>
                        <button class="echo-post-action ${post.liked_by_user ? 'liked' : ''}" data-action="like" data-post-id="${post.id}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="${post.liked_by_user ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                            <span>${post.likes_count}</span>
                        </button>
                        <button class="echo-post-action" data-action="bookmark" data-post-id="${post.id}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="${post.bookmarked_by_user ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                                <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            `;
        },

        toggleLike(e) {
            e.stopPropagation();
            const btn = $(e.currentTarget);
            const postId = btn.data('post-id');
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_like_post',
                    nonce: echoData.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        btn.toggleClass('liked');
                        btn.find('span').text(response.data.likes_count);
                        
                        const svg = btn.find('svg');
                        if (response.data.liked) {
                            svg.attr('fill', 'currentColor');
                        } else {
                            svg.attr('fill', 'none');
                        }
                    }
                }
            });
        },

        toggleBookmark(e) {
            e.stopPropagation();
            const btn = $(e.currentTarget);
            const postId = btn.data('post-id');
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_bookmark_post',
                    nonce: echoData.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        const svg = btn.find('svg');
                        if (response.data.bookmarked) {
                            svg.attr('fill', 'currentColor');
                        } else {
                            svg.attr('fill', 'none');
                        }
                    }
                }
            });
        },

        repost(e) {
            e.stopPropagation();
            const btn = $(e.currentTarget);
            const postId = btn.data('post-id');
            
            if (!confirm('Repost this to your followers?')) {
                return;
            }
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_repost',
                    nonce: echoData.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        btn.find('span').text(response.data.reposts_count);
                        this.showMessage('Reposted successfully!', 'success');
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to repost', 'error');
                }
            });
        },

        openCommentModal(e) {
            e.stopPropagation();
            const postId = $(e.currentTarget).data('post-id');
            $('#comment-modal').data('post-id', postId).data('parent-id', null).fadeIn(200);
            $('#comment-text').focus();
        },

        closeCommentModal() {
            $('#comment-modal').fadeOut(200);
            $('#comment-text').val('');
        },

        submitComment() {
            const postId = $('#comment-modal').data('post-id');
            const parentId = $('#comment-modal').data('parent-id');
            const content = $('#comment-text').val().trim();
            
            if (!content) {
                this.showMessage('Comment cannot be empty', 'error');
                return;
            }

            $('#submit-comment-btn').prop('disabled', true).text('Posting...');

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_create_post',
                    nonce: echoData.nonce,
                    content: content,
                    parent_id: parentId || postId
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage('Comment posted!', 'success');
                        this.closeCommentModal();
                        
                        const targetId = parentId || postId;
                        const btn = $(`.echo-post-action[data-action="comment"][data-post-id="${targetId}"]`);
                        const currentCount = parseInt(btn.find('span').text());
                        btn.find('span').text(currentCount + 1);
                        
                        if ($('#post-detail-modal').is(':visible')) {
                            const mainPostId = $('#post-detail-modal').data('post-id');
                            this.loadPostDetail(mainPostId);
                        }
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to post comment', 'error');
                },
                complete: () => {
                    $('#submit-comment-btn').prop('disabled', false).text('Comment');
                }
            });
        },

        togglePostMenu(e) {
            e.stopPropagation();
            const dropdown = $(e.currentTarget).siblings('.echo-post-menu-dropdown');
            $('.echo-post-menu-dropdown').not(dropdown).hide();
            dropdown.toggle();
        },

        openEditPost(e) {
            e.stopPropagation();
            const postId = $(e.currentTarget).data('post-id');
            const post = $(`.echo-post[data-post-id="${postId}"]`);
            const content = post.find('.echo-post-content').text();
            
            $('#edit-post-modal').data('post-id', postId).fadeIn(200);
            $('#edit-post-text').val(content).focus();
            $('.echo-post-menu-dropdown').hide();
        },

        closeEditPost() {
            $('#edit-post-modal').fadeOut(200);
            $('#edit-post-text').val('');
        },

        submitEditPost() {
            const postId = $('#edit-post-modal').data('post-id');
            const content = $('#edit-post-text').val().trim();
            
            if (!content) {
                this.showMessage('Post content cannot be empty', 'error');
                return;
            }

            $('#submit-edit-btn').prop('disabled', true).text('Saving...');

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_update_post',
                    nonce: echoData.nonce,
                    post_id: postId,
                    content: content
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage('Post updated!', 'success');
                        this.closeEditPost();
                        
                        const post = $(`.echo-post[data-post-id="${postId}"]`);
                        post.find('.echo-post-content').html(this.linkifyContent(content));
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to update post', 'error');
                },
                complete: () => {
                    $('#submit-edit-btn').prop('disabled', false).text('Save');
                }
            });
        },

        deletePost(e) {
            e.stopPropagation();
            const postId = $(e.currentTarget).data('post-id');
            
            if (!confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
                return;
            }

            $('.echo-post-menu-dropdown').hide();

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_delete_post',
                    nonce: echoData.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage('Post deleted', 'success');
                        $(`.echo-post[data-post-id="${postId}"]`).fadeOut(300, function() {
                            $(this).remove();
                        });
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to delete post', 'error');
                }
            });
        },

        openPostDetail(e) {
            if ($(e.target).closest('.echo-post-action, .echo-post-menu, a, .echo-avatar, .echo-post-author').length) {
                return;
            }
            
            const postId = $(e.currentTarget).data('post-id');
            $('#post-detail-modal').data('post-id', postId).fadeIn(200);
            this.loadPostDetail(postId);
        },

        closePostDetail() {
            $('#post-detail-modal').fadeOut(200);
            $('#post-detail-content').empty();
        },

        loadPostDetail(postId) {
            $('#post-detail-content').html('<div class="echo-loading">Loading...</div>');
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_load_post',
                    nonce: echoData.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        const post = response.data.post;
                        const comments = response.data.comments || [];
                        
                        let html = this.renderPost(post);
                        html += '<div class="echo-post-detail-divider"></div>';
                        html += '<div class="echo-post-detail-reply"><textarea id="reply-text" class="echo-textarea" placeholder="Post your reply..." rows="3"></textarea><button class="echo-btn echo-btn-primary" id="submit-reply-btn">Reply</button></div>';
                        html += '<div class="echo-post-comments">';
                        
                        if (comments.length > 0) {
                            comments.forEach(comment => {
                                html += this.renderPost(comment);
                            });
                        } else {
                            html += '<div class="echo-empty-state"><p>No comments yet. Be the first to reply!</p></div>';
                        }
                        
                        html += '</div>';
                        $('#post-detail-content').html(html);
                    }
                }
            });
        },

        submitReply() {
            const postId = $('#post-detail-modal').data('post-id');
            const content = $('#reply-text').val().trim();
            
            if (!content) {
                this.showMessage('Reply cannot be empty', 'error');
                return;
            }

            $('#submit-reply-btn').prop('disabled', true).text('Posting...');

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_create_post',
                    nonce: echoData.nonce,
                    content: content,
                    parent_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage('Reply posted!', 'success');
                        $('#reply-text').val('');
                        this.loadPostDetail(postId);
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to post reply', 'error');
                },
                complete: () => {
                    $('#submit-reply-btn').prop('disabled', false).text('Reply');
                }
            });
        },

        loadProfile() {
            const userId = $('#echo-profile').data('user-id');
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_get_profile',
                    nonce: echoData.nonce,
                    user_id: userId
                },
                success: (response) => {
                    if (response.success) {
                        this.renderProfile(response.data.profile);
                        this.loadUserPosts(userId);
                    }
                }
            });
        },

        renderProfile(profile) {
            $('#profile-name').text(profile.display_name);
            $('#profile-avatar').attr('src', profile.avatar_url);
            
            if (profile.cover_url) {
                $('#cover-img').attr('src', profile.cover_url).show();
            }
            
            if (profile.bio) {
                $('#profile-bio').text(profile.bio);
            }
            
            if (profile.location) {
                $('#location-text').text(profile.location);
                $('#profile-location').show();
            }
            
            if (profile.website) {
                $('#website-link').attr('href', profile.website).text(profile.website);
                $('#profile-website').show();
            }
            
            $('#posts-count').text(profile.posts_count);
            $('#followers-count').text(profile.followers_count);
            $('#following-count').text(profile.following_count);
            
            if (!profile.is_current_user) {
                $('#follow-btn').text(profile.is_following ? 'Following' : 'Follow');
            }
        },

        loadUserPosts(userId) {
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_get_user_posts',
                    nonce: echoData.nonce,
                    user_id: userId,
                    page: 1
                },
                success: (response) => {
                    if (response.success) {
                        $('#profile-posts').empty();
                        response.data.posts.forEach(post => {
                            $('#profile-posts').append(this.renderPost(post));
                        });
                    }
                }
            });
        },

        toggleFollow() {
            const userId = $('#echo-profile').data('user-id');
            const btn = $('#follow-btn');
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_follow_user',
                    nonce: echoData.nonce,
                    user_id: userId
                },
                success: (response) => {
                    if (response.success) {
                        btn.text(response.data.following ? 'Following' : 'Follow');
                        
                        const count = parseInt($('#followers-count').text());
                        $('#followers-count').text(response.data.following ? count + 1 : count - 1);
                    }
                }
            });
        },

        openEditProfile() {
            const profile = {
                display_name: $('#profile-name').text(),
                bio: $('#profile-bio').text(),
                location: $('#location-text').text(),
                website: $('#website-link').attr('href')
            };
            
            $('#edit-display-name').val(profile.display_name);
            $('#edit-bio').val(profile.bio);
            $('#edit-location').val(profile.location);
            $('#edit-website').val(profile.website);
            
            $('#edit-profile-modal').fadeIn(200);
        },

        closeEditProfile() {
            $('#edit-profile-modal').fadeOut(200);
        },

        saveProfile() {
            const data = {
                action: 'echo_update_profile',
                nonce: echoData.nonce,
                display_name: $('#edit-display-name').val(),
                bio: $('#edit-bio').val(),
                location: $('#edit-location').val(),
                website: $('#edit-website').val()
            };
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: data,
                success: (response) => {
                    if (response.success) {
                        this.showMessage('Profile updated successfully!', 'success');
                        this.closeEditProfile();
                        this.loadProfile();
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                }
            });
        },

        uploadAvatar(e) {
            const file = e.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('action', 'echo_upload_avatar');
            formData.append('nonce', echoData.nonce);
            formData.append('avatar', file);

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    if (response.success) {
                        $('#profile-avatar').attr('src', response.data.avatar_url);
                        this.showMessage('Avatar updated!', 'success');
                    }
                }
            });
        },

        uploadCover(e) {
            const file = e.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('action', 'echo_upload_cover');
            formData.append('nonce', echoData.nonce);
            formData.append('cover', file);

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    if (response.success) {
                        $('#cover-img').attr('src', response.data.cover_url).show();
                        this.showMessage('Cover photo updated!', 'success');
                    }
                }
            });
        },

        loadNotifications() {
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_get_notifications',
                    nonce: echoData.nonce,
                    page: 1
                },
                success: (response) => {
                    if (response.success) {
                        $('#notifications-list').empty();
                        response.data.notifications.forEach(notif => {
                            $('#notifications-list').append(this.renderNotification(notif));
                        });
                    }
                }
            });
        },

        renderNotification(notif) {
            const typeText = {
                'like': 'liked your post',
                'comment': 'commented on your post',
                'follow': 'started following you',
                'repost': 'reposted your post'
            };
            
            return `
                <div class="echo-notification-item ${notif.is_read ? '' : 'unread'}" data-id="${notif.id}">
                    <img src="${notif.actor.avatar}" alt="${notif.actor.display_name}" class="echo-avatar">
                    <div>
                        <p><strong>${notif.actor.display_name}</strong> ${typeText[notif.type]}</p>
                        <span class="echo-post-time">${this.timeAgo(notif.created_at)}</span>
                    </div>
                </div>
            `;
        },

        markAllNotificationsRead() {
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_mark_all_read',
                    nonce: echoData.nonce
                },
                success: (response) => {
                    if (response.success) {
                        $('.echo-notification-item').removeClass('unread');
                        $('#notif-badge').hide();
                    }
                }
            });
        },

        loadConversations() {
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_get_conversations',
                    nonce: echoData.nonce
                },
                success: (response) => {
                    if (response.success) {
                        $('#conversations-list').empty();
                        response.data.conversations.forEach(conv => {
                            $('#conversations-list').append(this.renderConversation(conv));
                        });
                        
                        const urlParams = new URLSearchParams(window.location.search);
                        const userId = urlParams.get('user');
                        if (userId) {
                            this.openConversationById(parseInt(userId));
                        }
                    }
                }
            });
        },

        openConversationById(userId) {
            this.currentConversationUser = userId;
            
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_get_profile',
                    nonce: echoData.nonce,
                    user_id: userId
                },
                success: (response) => {
                    if (response.success) {
                        const user = response.data.user;
                        $('#conversation-avatar').attr('src', user.avatar);
                        $('#conversation-name').text(user.display_name);
                        $('#conversation-username').text('@' + user.username);
                        
                        $('#messages-empty').hide();
                        $('#messages-conversation').show();
                        
                        this.loadMessages(userId);
                    }
                }
            });
        },

        renderConversation(conv) {
            return `
                <div class="echo-conversation-item" data-user-id="${conv.user.id}" data-username="${conv.user.username}">
                    <img src="${conv.user.avatar}" alt="${conv.user.display_name}" class="echo-avatar">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between;">
                            <strong>${conv.user.display_name}</strong>
                            <span class="echo-post-time">${this.timeAgo(conv.last_message.created_at)}</span>
                        </div>
                        <p style="color: var(--text-secondary); font-size: 14px;">${conv.last_message.text}</p>
                    </div>
                    ${conv.unread_count > 0 ? `<span class="echo-badge">${conv.unread_count}</span>` : ''}
                </div>
            `;
        },

        openConversation(e) {
            const userId = $(e.currentTarget).data('user-id');
            this.currentConversationUser = userId;
            
            $('.echo-conversation-item').removeClass('active');
            $(e.currentTarget).addClass('active');
            
            const avatar = $(e.currentTarget).find('.echo-avatar').attr('src');
            const name = $(e.currentTarget).find('strong').text();
            const username = $(e.currentTarget).data('username') || '';
            
            $('#conversation-avatar').attr('src', avatar);
            $('#conversation-name').text(name);
            $('#conversation-username').text(username ? '@' + username : '');
            
            $('#messages-empty').hide();
            $('#messages-conversation').show();
            
            this.loadMessages(userId);
        },

        loadMessages(userId) {
            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_get_messages',
                    nonce: echoData.nonce,
                    user_id: userId,
                    page: 1
                },
                success: (response) => {
                    if (response.success) {
                        $('#messages-list').empty();
                        response.data.messages.forEach(msg => {
                            $('#messages-list').append(this.renderMessage(msg));
                        });
                        
                        $('#messages-list').scrollTop($('#messages-list')[0].scrollHeight);
                    }
                }
            });
        },

        renderMessage(msg) {
            const isSent = msg.sender.id == echoData.currentUserId;
            return `
                <div class="echo-message ${isSent ? 'sent' : ''}">
                    <img src="${msg.sender.avatar}" alt="${msg.sender.display_name}" class="echo-avatar">
                    <div class="echo-message-bubble">
                        <p>${msg.message}</p>
                    </div>
                </div>
            `;
        },

        sendMessage() {
            const message = $('#message-input').val().trim();
            if (!message || !this.currentConversationUser) return;

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_send_message',
                    nonce: echoData.nonce,
                    receiver_id: this.currentConversationUser,
                    message: message
                },
                success: (response) => {
                    if (response.success) {
                        $('#message-input').val('');
                        $('#messages-list').append(this.renderMessage(response.data.message));
                        $('#messages-list').scrollTop($('#messages-list')[0].scrollHeight);
                    }
                }
            });
        },

        openNewMessageModal() {
            $('#new-message-modal').fadeIn(200);
            $('#new-message-search').focus();
        },

        closeNewMessageModal() {
            $('#new-message-modal').fadeOut(200);
            $('#new-message-search').val('');
            $('#new-message-results').empty();
            $('#new-message-search-view').show();
            $('#new-message-compose-view').hide();
            $('#back-to-search-btn').hide();
            $('#send-new-message-btn').hide();
            $('#new-message-text').val('');
            this.selectedNewMessageUser = null;
        },

        backToUserSearch() {
            $('#new-message-compose-view').hide();
            $('#new-message-search-view').show();
            $('#back-to-search-btn').hide();
            $('#send-new-message-btn').hide();
            $('#new-message-text').val('');
        },

        sendNewMessage() {
            const message = $('#new-message-text').val().trim();
            if (!message || !this.selectedNewMessageUser) return;

            $('#send-new-message-btn').prop('disabled', true).text('Sending...');

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_send_message',
                    nonce: echoData.nonce,
                    receiver_id: this.selectedNewMessageUser,
                    message: message
                },
                success: (response) => {
                    if (response.success) {
                        this.closeNewMessageModal();
                        this.currentConversationUser = this.selectedNewMessageUser;
                        this.openConversationById(this.selectedNewMessageUser);
                        this.showMessage('Message sent!', 'success');
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to send message', 'error');
                },
                complete: () => {
                    $('#send-new-message-btn').prop('disabled', false).text('Send');
                }
            });
        },

        searchUsersForMessage() {
            const query = $('#new-message-search').val().trim();
            if (!query) {
                $('#new-message-results').empty();
                return;
            }

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_search',
                    nonce: echoData.nonce,
                    query: query,
                    type: 'users'
                },
                success: (response) => {
                    if (response.success) {
                        $('#new-message-results').empty();
                        response.data.users.forEach(user => {
                            $('#new-message-results').append(`
                                <div class="echo-user-item" data-user-id="${user.id}">
                                    <img src="${user.avatar}" alt="${user.display_name}" class="echo-avatar">
                                    <div>
                                        <div class="echo-user-name">${user.display_name}</div>
                                        <div class="echo-user-username">@${user.username}</div>
                                    </div>
                                </div>
                            `);
                        });
                    }
                }
            });
        },

        startConversationFromProfile() {
            const userId = $('#echo-profile').data('user-id');
            window.location.href = '/messages?user=' + userId;
        },

        performSearch() {
            const query = $('#search-input').val().trim();
            if (!query) {
                $('#search-results').html('<div class="echo-search-empty"><h3>Search Echo</h3></div>');
                return;
            }

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_search',
                    nonce: echoData.nonce,
                    query: query,
                    type: 'all'
                },
                success: (response) => {
                    if (response.success) {
                        this.renderSearchResults(response.data);
                    }
                }
            });
        },

        renderSearchResults(results) {
            let html = '';
            
            if (results.users.length > 0) {
                html += '<h3 style="padding: 16px;">Users</h3>';
                results.users.forEach(user => {
                    html += `
                        <div class="echo-post" style="cursor: pointer;" onclick="location.href='/profile?username=${user.username}'">
                            <img src="${user.avatar}" alt="${user.display_name}" class="echo-avatar">
                            <div>
                                <strong>${user.display_name}</strong>
                                <p style="color: var(--text-secondary);">@${user.username}</p>
                            </div>
                        </div>
                    `;
                });
            }
            
            if (results.posts.length > 0) {
                html += '<h3 style="padding: 16px;">Posts</h3>';
                results.posts.forEach(post => {
                    html += this.renderPost(post);
                });
            }
            
            $('#search-results').html(html || '<div class="echo-search-empty"><h3>No results found</h3></div>');
        },

        startPolling() {
            if (!echoData.isLoggedIn) return;
            
            setInterval(() => {
                $.ajax({
                    url: echoData.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'echo_get_unread_count',
                        nonce: echoData.nonce
                    },
                    success: (response) => {
                        if (response.success && response.data.count > 0) {
                            $('#notif-badge').text(response.data.count).show();
                        } else {
                            $('#notif-badge').hide();
                        }
                    }
                });
            }, 30000);
        },

        linkifyContent(text) {
            text = text.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');
            text = text.replace(/#(\w+)/g, '<a href="/search?q=%23$1">#$1</a>');
            text = text.replace(/@(\w+)/g, '<a href="/profile?username=$1">@$1</a>');
            return text;
        },

        timeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return 'Just now';
            if (seconds < 3600) return Math.floor(seconds / 60) + 'm';
            if (seconds < 86400) return Math.floor(seconds / 3600) + 'h';
            if (seconds < 604800) return Math.floor(seconds / 86400) + 'd';
            return date.toLocaleDateString();
        },

        changePassword() {
            const currentPassword = $('#current-password').val();
            const newPassword = $('#new-password').val();
            const confirmPassword = $('#confirm-password').val();

            if (!currentPassword || !newPassword || !confirmPassword) {
                this.showMessage('All password fields are required', 'error');
                return;
            }

            if (newPassword !== confirmPassword) {
                this.showMessage('New passwords do not match', 'error');
                return;
            }

            $.ajax({
                url: echoData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'echo_change_password',
                    nonce: echoData.nonce,
                    current_password: currentPassword,
                    new_password: newPassword,
                    confirm_password: confirmPassword
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage(response.data.message, 'success');
                        $('#current-password, #new-password, #confirm-password').val('');
                    } else {
                        this.showMessage(response.data.message, 'error');
                    }
                },
                error: () => {
                    this.showMessage('Failed to update password', 'error');
                }
            });
        },

        showMessage(message, type) {
            const className = type === 'error' ? 'echo-error' : 'echo-success';
            const $msg = $(`<div class="${className}">${message}</div>`);
            
            $('body').prepend($msg);
            
            setTimeout(() => {
                $msg.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }
    };

    $(document).ready(() => {
        Echo.init();
    });

    window._ = {
        debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    };

})(jQuery);
