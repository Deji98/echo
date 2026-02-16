# Echo - Social Media Platform

A complete, modern social media platform built as a WordPress plugin. Echo provides a full-featured social networking experience with posts, follows, likes, comments, direct messaging, notifications, and more.

## Features

### Core Functionality
- **User Authentication**: Complete registration, login, password reset system
- **Posts & Content**: Create, edit, delete posts with text and media (images/videos)
- **Social Interactions**: Like, comment, repost, bookmark posts
- **User Profiles**: Customizable profiles with avatar, cover photo, bio, location, website
- **Follow System**: Follow/unfollow users, view followers and following lists
- **News Feed**: Personalized feed showing posts from followed users + discover feed
- **Direct Messaging**: Private messaging system between users
- **Real-time Notifications**: Get notified about likes, comments, follows, reposts
- **Search**: Search for users, posts, and hashtags
- **Hashtags**: Automatic hashtag detection and trending topics
- **Media Support**: Upload and display images and videos
- **Bookmarks**: Save posts for later viewing
- **User Blocking**: Block unwanted users
- **Content Moderation**: Report system for inappropriate content

### Technical Features
- **AJAX-powered**: Smooth, single-page application experience
- **Responsive Design**: Mobile-first design that works on all devices
- **Security**: CSRF protection, nonce verification, SQL injection prevention
- **Performance**: Optimized database queries with proper indexing
- **Scalable Architecture**: Clean, modular code structure
- **REST-ready**: AJAX endpoints can be easily converted to REST API

## Installation

1. Upload the `Echo` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. The database tables will be created automatically upon activation

## Usage

### Creating Pages

Create WordPress pages with the following shortcodes:

#### Home/Feed Page
```
[echo_feed]
```

#### User Profile Page
```
[echo_profile username=""]
```

#### Messages Page
```
[echo_messages]
```

#### Notifications Page
```
[echo_notifications]
```

#### Search Page
```
[echo_search]
```

#### Authentication Pages
```
[echo_register_form]
[echo_login_form]
[echo_forgot_form]
[echo_reset_form]
```

### Recommended Page Structure

1. **Home** (`/feed`) - `[echo_feed]`
2. **Profile** (`/profile`) - `[echo_profile]`
3. **Messages** (`/messages`) - `[echo_messages]`
4. **Notifications** (`/notifications`) - `[echo_notifications]`
5. **Search** (`/search`) - `[echo_search]`
6. **Register** (`/register`) - `[echo_register_form]`
7. **Login** (`/login`) - `[echo_login_form]`
8. **Forgot Password** (`/forgot-password`) - `[echo_forgot_form]`
9. **Reset Password** (`/reset-password`) - `[echo_reset_form]`

## Database Schema

The plugin creates the following tables:

- `wp_echo_posts` - Stores all posts and comments
- `wp_echo_follows` - User follow relationships
- `wp_echo_likes` - Post likes
- `wp_echo_notifications` - User notifications
- `wp_echo_messages` - Direct messages
- `wp_echo_hashtags` - Hashtag index
- `wp_echo_bookmarks` - Saved posts
- `wp_echo_user_meta` - Extended user profile data
- `wp_echo_reports` - Content reports
- `wp_echo_blocks` - Blocked users

## File Structure

```
Echo/
├── assets/
│   ├── css/
│   │   └── style.css          # Complete styling
│   └── js/
│       └── echo.js            # Frontend JavaScript
├── includes/
│   ├── auth.php               # Authentication handlers
│   ├── class-echo-database.php    # Database schema
│   ├── class-echo-post.php        # Post management
│   ├── class-echo-user.php        # User management
│   ├── class-echo-notification.php # Notifications
│   ├── class-echo-message.php     # Messaging system
│   ├── class-echo-search.php      # Search functionality
│   └── templates/
│       ├── feed.php           # Feed template
│       ├── profile.php        # Profile template
│       ├── messages.php       # Messages template
│       ├── notifications.php  # Notifications template
│       ├── search.php         # Search template
│       ├── form-login.php     # Login form
│       ├── form-register.php  # Registration form
│       ├── form-forgot.php    # Forgot password form
│       └── form-reset.php     # Reset password form
├── echo.php                   # Main plugin file
├── uninstall.php             # Cleanup on uninstall
└── README.md                 # This file
```

## Customization

### Styling

All styles are in `assets/css/style.css`. The design uses CSS custom properties (variables) for easy theming:

```css
:root {
    --primary-color: #1da1f2;
    --primary-hover: #1a8cd8;
    --danger-color: #e0245e;
    --success-color: #17bf63;
    --text-primary: #0f1419;
    --text-secondary: #536471;
    --border-color: #eff3f4;
    --hover-bg: #f7f9f9;
    --bg-primary: #ffffff;
    --bg-secondary: #f7f9f9;
}
```

### JavaScript

Frontend functionality is in `assets/js/echo.js`. The code is modular and well-commented for easy modification.

## Security Features

- CSRF protection via WordPress nonces
- SQL injection prevention using prepared statements
- XSS protection through proper escaping
- File upload validation (type and size)
- User permission checks
- Rate limiting ready (can be implemented)

## Performance Considerations

- Database indexes on frequently queried columns
- Pagination for large datasets
- Lazy loading of images
- AJAX for smooth interactions without page reloads
- Efficient SQL queries with proper JOINs

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- jQuery (included with WordPress)

## Future Enhancements

Potential features for future versions:

- Stories/ephemeral content
- Live streaming
- Polls and surveys
- Advanced analytics dashboard
- Email notifications
- Push notifications
- Two-factor authentication
- OAuth social login
- Content scheduling
- Advanced moderation tools
- Monetization features
- API for mobile apps
- Multi-language support

## Support

For issues, questions, or contributions, please contact the plugin author.

## License

This plugin is licensed under the GPL v2 or later.

## Credits

**Author**: Deji Adesina  
**Version**: 1.0  
**Description**: A space for people to echo their inner thoughts

---

Built with ❤️ for the WordPress community
