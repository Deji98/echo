<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="echo-landing">
        <!-- Hero Section -->
        <div class="echo-landing-hero">
            <div class="echo-landing-container">
                <div class="echo-landing-content">
                    <div class="echo-landing-text">
                        <div class="echo-brand-large">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 11l18-5v12L3 13v-2z"/>
                                <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                            </svg>
                            <h1>Echo</h1>
                        </div>
                        <h2 class="echo-landing-headline"><?php _e('Connect, Share, and Discover', 'echo'); ?></h2>
                        <p class="echo-landing-subheadline"><?php _e('Join the conversation. Share your thoughts, connect with friends, and discover what\'s happening around the world.', 'echo'); ?></p>
                        
                        <div class="echo-landing-cta">
                            <a href="<?php echo home_url('/register'); ?>" class="echo-btn echo-btn-primary echo-btn-large">
                                <?php _e('Get Started', 'echo'); ?>
                            </a>
                            <a href="<?php echo home_url('/login'); ?>" class="echo-btn echo-btn-secondary echo-btn-large">
                                <?php _e('Sign In', 'echo'); ?>
                            </a>
                        </div>
                    </div>
                    
                    <div class="echo-landing-visual">
                        <div class="echo-landing-mockup">
                            <div class="echo-mockup-post">
                                <div class="echo-mockup-header">
                                    <div class="echo-mockup-avatar"></div>
                                    <div>
                                        <div class="echo-mockup-name"></div>
                                        <div class="echo-mockup-username"></div>
                                    </div>
                                </div>
                                <div class="echo-mockup-content"></div>
                                <div class="echo-mockup-actions">
                                    <div class="echo-mockup-action"></div>
                                    <div class="echo-mockup-action"></div>
                                    <div class="echo-mockup-action"></div>
                                </div>
                            </div>
                            <div class="echo-mockup-post echo-mockup-post-delayed">
                                <div class="echo-mockup-header">
                                    <div class="echo-mockup-avatar"></div>
                                    <div>
                                        <div class="echo-mockup-name"></div>
                                        <div class="echo-mockup-username"></div>
                                    </div>
                                </div>
                                <div class="echo-mockup-content"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="echo-landing-features">
            <div class="echo-landing-container">
                <h3 class="echo-landing-section-title"><?php _e('Why Echo?', 'echo'); ?></h3>
                
                <div class="echo-features-grid">
                    <div class="echo-feature-card">
                        <div class="echo-feature-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <h4><?php _e('Real-time Messaging', 'echo'); ?></h4>
                        <p><?php _e('Connect instantly with friends through private messages and group conversations.', 'echo'); ?></p>
                    </div>

                    <div class="echo-feature-card">
                        <div class="echo-feature-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <h4><?php _e('Build Your Network', 'echo'); ?></h4>
                        <p><?php _e('Follow interesting people, grow your audience, and expand your social circle.', 'echo'); ?></p>
                    </div>

                    <div class="echo-feature-card">
                        <div class="echo-feature-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </div>
                        <h4><?php _e('Share Moments', 'echo'); ?></h4>
                        <p><?php _e('Post photos, videos, and thoughts. Express yourself with rich media content.', 'echo'); ?></p>
                    </div>

                    <div class="echo-feature-card">
                        <div class="echo-feature-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                        </div>
                        <h4><?php _e('Stay Updated', 'echo'); ?></h4>
                        <p><?php _e('Get instant notifications about likes, comments, and mentions. Never miss a beat.', 'echo'); ?></p>
                    </div>

                    <div class="echo-feature-card">
                        <div class="echo-feature-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.35-4.35"></path>
                            </svg>
                        </div>
                        <h4><?php _e('Discover Content', 'echo'); ?></h4>
                        <p><?php _e('Explore trending topics, find new people to follow, and discover amazing content.', 'echo'); ?></p>
                    </div>

                    <div class="echo-feature-card">
                        <div class="echo-feature-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </div>
                        <h4><?php _e('Privacy First', 'echo'); ?></h4>
                        <p><?php _e('Your data is yours. Control who sees your content with powerful privacy settings.', 'echo'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="echo-landing-cta-section">
            <div class="echo-landing-container">
                <h3><?php _e('Ready to join Echo?', 'echo'); ?></h3>
                <p><?php _e('Create your account today and start connecting with people around the world.', 'echo'); ?></p>
                <a href="<?php echo home_url('/register'); ?>" class="echo-btn echo-btn-primary echo-btn-large">
                    <?php _e('Sign Up Now', 'echo'); ?>
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div class="echo-landing-footer">
            <div class="echo-landing-container">
                <div class="echo-landing-footer-content">
                    <div class="echo-brand-small">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 11l18-5v12L3 13v-2z"/>
                            <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                        </svg>
                        <span>Echo</span>
                    </div>
                    <p>&copy; <?php echo date('Y'); ?> Echo. <?php _e('All rights reserved.', 'echo'); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
