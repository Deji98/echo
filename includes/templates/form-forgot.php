<?php
global $echo_auth;
$message = $echo_auth->echo_handle_forgot_password();

if (!empty($message)) {
    echo '<div class="echo-success">' . esc_html($message) . '</div>';
}
?>

<div class="echo-auth-container">
    <div class="echo-auth-card">
        <div class="echo-auth-header">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="echo-text-link">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="echo-text-link-primary">
                    <path d="M3 11l18-5v12L3 13v-2z"/>
                    <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                </svg>
            </a>
            <h1><?php echo esc_html__('Forgot Password?', 'echo'); ?></h1>
            <p><?php echo esc_html__('Enter your email and we\'ll send you a reset link', 'echo'); ?></p>
        </div>

        <form method="post" class="echo-auth-form">
            <?php wp_nonce_field('echo_forgot_action', 'echo_forgot_nonce'); ?>

            <div class="echo-form-group">
                <label for="user_login"><?php echo esc_html__('Username or Email', 'echo'); ?></label>
                <input type="text" name="user_login" id="user_login" class="echo-input" placeholder="<?php echo esc_attr__('Enter your username or email', 'echo'); ?>" required>
            </div>

            <button type="submit" class="echo-btn echo-btn-primary echo-width-full">
                <?php echo esc_html__('Send Reset Link', 'echo'); ?>
            </button>

            <div class="echo-auth-links">
                <a href="<?php echo esc_url(home_url('/login')); ?>">
                    <?php echo esc_html__('Back to login', 'echo'); ?>
                </a>
            </div>
            
            <div class="echo-auth-links echo-auth-back-link">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="echo-back-home-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    <?php echo esc_html__('Back to home', 'echo'); ?>
                </a>
            </div>
        </form>
    </div>
</div>
