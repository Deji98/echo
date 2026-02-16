<?php
global $echo_auth;
$message = $echo_auth->echo_handle_registration();

if (!empty($message)) {
    echo '<div class="echo-error">' . esc_html($message) . '</div>';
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
            <h1><?php echo esc_html__('Join Echo', 'echo'); ?></h1>
            <p><?php echo esc_html__('Create your account to get started', 'echo'); ?></p>
        </div>

        <form method="post" class="echo-auth-form">
            <?php wp_nonce_field('echo_register_action', 'echo_register_nonce'); ?>
            
            <div class="echo-form-group">
                <label for="username"><?php echo esc_html__('Username', 'echo'); ?></label>
                <input type="text" name="username" id="username" class="echo-input" placeholder="<?php echo esc_attr__('Choose a username', 'echo'); ?>" required>
            </div>

            <div class="echo-form-group">
                <label for="email"><?php echo esc_html__('Email', 'echo'); ?></label>
                <input type="email" name="email" id="email" class="echo-input" placeholder="<?php echo esc_attr__('Enter your email address', 'echo'); ?>" required>
            </div>

            <div class="echo-form-group">
                <label for="password"><?php echo esc_html__('Password', 'echo'); ?></label>
                <input type="password" name="password" id="password" class="echo-input" placeholder="<?php echo esc_attr__('Create a strong password', 'echo'); ?>" required>
                <small class="echo-form-helper">
                    <?php echo esc_html__('Use at least 8 characters with letters and numbers', 'echo'); ?>
                </small>
            </div>

            <button type="submit" class="echo-btn echo-btn-primary echo-width-full">
                <?php echo esc_html__('Create Account', 'echo'); ?>
            </button>

            <div class="echo-auth-links">
                <span><?php echo esc_html__('Already have an account?', 'echo'); ?></span>
                <a href="<?php echo esc_url(home_url('/login')); ?>">
                    <?php echo esc_html__('Sign in', 'echo'); ?>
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

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const button = field.nextElementSibling;
    
    if (field.type === 'password') {
        field.type = 'text';
        button.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
    } else {
        field.type = 'password';
        button.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    }
}
</script>
