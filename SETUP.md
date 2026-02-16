# Echo Setup Guide

## Quick Start (5 Minutes)

### Step 1: Activate Plugin
1. Go to WordPress Admin → Plugins
2. Find "Echo" and click "Activate"
3. Database tables will be created automatically

### Step 2: Create Required Pages

Go to Pages → Add New and create these pages:

#### 1. Feed Page (Homepage)
- **Title**: Feed
- **Slug**: `feed`
- **Content**: `[echo_feed]`

#### 2. Profile Page
- **Title**: Profile
- **Slug**: `profile`
- **Content**: `[echo_profile]`

#### 3. Messages Page
- **Title**: Messages
- **Slug**: `messages`
- **Content**: `[echo_messages]`

#### 4. Notifications Page
- **Title**: Notifications
- **Slug**: `notifications`
- **Content**: `[echo_notifications]`

#### 5. Search Page
- **Title**: Search
- **Slug**: `search`
- **Content**: `[echo_search]`

#### 6. Register Page
- **Title**: Register
- **Slug**: `register`
- **Content**: `[echo_register_form]`

#### 7. Login Page
- **Title**: Login
- **Slug**: `login`
- **Content**: `[echo_login_form]`

#### 8. Forgot Password Page
- **Title**: Forgot Password
- **Slug**: `forgot-password`
- **Content**: `[echo_forgot_form]`

#### 9. Reset Password Page
- **Title**: Reset Password
- **Slug**: `reset-password`
- **Content**: `[echo_reset_form]`

### Step 3: Set Homepage
1. Go to Settings → Reading
2. Select "A static page"
3. Set "Feed" as your homepage

### Step 4: Configure Permalinks
1. Go to Settings → Permalinks
2. Select "Post name" structure
3. Click "Save Changes"

### Step 5: Test the Platform
1. Visit `/register` to create a test account
2. Log in and start using Echo!

## Navigation Menu (Optional)

Create a menu with these items:
- Home → `/feed`
- Search → `/search`
- Notifications → `/notifications`
- Messages → `/messages`
- Profile → `/profile/[username]`

## File Upload Configuration

Ensure your WordPress installation allows file uploads:

1. Check `php.ini` settings:
   ```ini
   upload_max_filesize = 10M
   post_max_size = 10M
   ```

2. WordPress media settings are at Settings → Media

## Email Configuration

For password reset emails to work, ensure your WordPress site can send emails:

1. Install an SMTP plugin (recommended: WP Mail SMTP)
2. Configure with your email provider
3. Test email functionality

## Security Recommendations

1. **Use HTTPS**: Install an SSL certificate
2. **Strong Passwords**: Enforce strong password policy
3. **Regular Backups**: Backup your database regularly
4. **Update WordPress**: Keep WordPress core updated
5. **Limit Login Attempts**: Install a security plugin

## Performance Optimization

1. **Caching**: Install a caching plugin (WP Super Cache, W3 Total Cache)
2. **Image Optimization**: Use an image optimization plugin
3. **CDN**: Consider using a CDN for media files
4. **Database**: Optimize database tables regularly

## Troubleshooting

### Posts Not Showing
- Check if database tables were created
- Verify user is logged in
- Check browser console for JavaScript errors

### Media Upload Failing
- Check file size limits in php.ini
- Verify uploads directory is writable
- Check file type restrictions

### Styling Issues
- Clear browser cache
- Check if style.css is loading
- Verify no theme conflicts

### AJAX Errors
- Check WordPress AJAX URL is correct
- Verify nonce is being generated
- Check browser console for errors

## Database Tables

After activation, these tables should exist:
```
wp_echo_posts
wp_echo_follows
wp_echo_likes
wp_echo_notifications
wp_echo_messages
wp_echo_hashtags
wp_echo_bookmarks
wp_echo_user_meta
wp_echo_reports
wp_echo_blocks
```

Verify in phpMyAdmin or using a database plugin.

## Development Mode

For development/debugging:

1. Enable WordPress debug mode in `wp-config.php`:
   ```php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);
   define('WP_DEBUG_DISPLAY', false);
   ```

2. Check debug.log in wp-content for errors

## Customization Tips

### Change Primary Color
Edit `assets/css/style.css`:
```css
:root {
    --primary-color: #1da1f2; /* Change this */
}
```

### Modify Feed Algorithm
Edit `includes/class-echo-post.php` → `load_feed()` method

### Add Custom Post Types
Extend `class-echo-post.php` with new methods

### Custom Notifications
Modify `includes/class-echo-notification.php`

## Support Checklist

Before asking for help:
- [ ] Plugin is activated
- [ ] All required pages are created with correct shortcodes
- [ ] Permalinks are set to "Post name"
- [ ] Database tables exist
- [ ] No JavaScript errors in console
- [ ] WordPress and PHP meet minimum requirements
- [ ] File uploads are enabled
- [ ] Email sending works

## Next Steps

1. **Customize Design**: Modify CSS to match your brand
2. **Add Content Policies**: Create terms of service and privacy policy
3. **Moderate Content**: Review reported content regularly
4. **Engage Users**: Create initial content to attract users
5. **Monitor Performance**: Use analytics to track usage
6. **Gather Feedback**: Listen to user suggestions

## Advanced Configuration

### Custom User Roles
Add custom capabilities for moderators:
```php
$role = get_role('editor');
$role->add_cap('moderate_echo_content');
```

### API Integration
AJAX endpoints can be converted to REST API:
```php
add_action('rest_api_init', function() {
    register_rest_route('echo/v1', '/posts', [
        'methods' => 'GET',
        'callback' => 'echo_get_posts_api'
    ]);
});
```

### Webhook Notifications
Add webhooks for external integrations in notification creation.

---

**Need Help?** Contact: Deji Adesina

**Version**: 1.0  
**Last Updated**: 2024
