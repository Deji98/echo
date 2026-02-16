<?php

class Echo_Auth {
    public function __construct() {
        add_action('init', [$this, 'echo_handle_registration']);
        add_action('init', [$this, 'echo_handle_login']);
        add_action('init', [$this, 'echo_handle_forgot_password']);
        add_action('init', [$this, 'echo_handle_password_reset']);
    }

    // Handle user registration
    public function echo_handle_registration() {
        $error = '';
        if (isset($_POST['echo_register_nonce']) && wp_verify_nonce($_POST['echo_register_nonce'], 'echo_register_action')) {
            $username = sanitize_user($_POST['username']);
            $email = sanitize_email($_POST['email']);
            $password = $_POST['password'];

            $errors = [];

            if (username_exists($username) || email_exists($email)) {
                $errors[] = __('Username or email already exists.', 'echo');
            }

            if (empty($errors)) {
                $user_id = wp_create_user($username, $password, $email);
                if (!is_wp_error($user_id)) {
                    wp_redirect(home_url('/login')); // Redirect after successful registration
                    exit;
                } else {
                    $errors[] = $user_id->get_error_message();
                }
            }

            if (!empty($errors)) {
                $error = implode('<br>', array_map('esc_html', $errors));
            }
        }

        return $error;
    }

    // Handle user login
    public function echo_handle_login() {
        $error = '';
        if (isset($_POST['echo_login_nonce']) && wp_verify_nonce($_POST['echo_login_nonce'], 'echo_login_action')) {
            $creds = array(
                'user_login'    => sanitize_user($_POST['username']),
                'user_password' => $_POST['password'],
                'remember'      => isset($_POST['remember']),
            );

            $user = wp_signon($creds, false);

            if (is_wp_error($user)) {
                $msg = strip_tags($user->get_error_message());
                $msg = preg_replace('/^Error:\s*/i', '', $msg);
                $error = esc_html($msg);
            } else {
                wp_redirect(home_url('/')); // Redirect after login
                exit;
            }
        }
        return $error;
    }

    // Handle password reset request
    public function echo_handle_forgot_password() {
        $message = '';
        if (isset($_POST['echo_forgot_nonce']) && wp_verify_nonce($_POST['echo_forgot_nonce'], 'echo_forgot_action')) {
            $user_login = sanitize_text_field($_POST['user_login']);
            $user = get_user_by('login', $user_login);

            if (!$user && is_email($user_login)) {
                $user = get_user_by('email', $user_login);
            }

            if (!$user) {
                $message = __('No user found with that username or email.', 'echo');
            } else {
                $reset_key = get_password_reset_key($user);

                if (is_wp_error($reset_key)) {
                    $message = __('Could not generate reset key.', 'echo');
                } else {
                    $reset_url = add_query_arg([
                        'echo_reset' => 1,
                        'key' => $reset_key,
                        'login' => rawurlencode($user->user_login)
                    ], home_url('/reset-password'));

                    $subject = __('Password Reset Request', 'echo');
                    $body  = sprintf(__('Hi %s, click the link below to reset your password:', 'echo'), $user->user_login);
                    $body .= "\n\n" . esc_url($reset_url);

                    wp_mail($user->user_email, $subject, $body);

                    $message = __('Check your email for a password reset link.', 'echo');
                }
            }
        }

        return $message;
    }

    public function echo_handle_password_reset() {
        $message = '';
        if (isset($_POST['echo_reset_nonce']) && wp_verify_nonce($_POST['echo_reset_nonce'], 'echo_reset_action')) {
            $login = sanitize_user($_POST['login']);
            $key = sanitize_text_field($_POST['key']);
            $new_pass = $_POST['new_pass'];
            $confirm_pass = $_POST['confirm_pass'];

            if ($new_pass !== $confirm_pass) {
                $message = __('Passwords do not match.', 'echo');
            } else {
                $user = check_password_reset_key($key, $login);

                if (is_wp_error($user)) {
                    $error_code = $user->get_error_code();

                    if ($error_code === 'expired_key') {
                        $message = __('Your reset link has expired. Please request a new one.', 'echo');
                    } elseif ($error_code === 'invalid_key') {
                        $message = __('Invalid reset key. Try again or request a new link.', 'echo');
                    } else {
                        $message = __('Something went wrong. Please try again.', 'echo');
                    }
                } else {
                    reset_password($user, $new_pass);
                    $message = __('Your password has been reset. You can now log in.', 'echo');
                }
            }
        }

        return $message;
    }

}
new Echo_Auth();
