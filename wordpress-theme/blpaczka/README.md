# BLPaczka WordPress Theme

A professional, responsive WordPress theme designed for courier and logistics companies, built with modern web standards and integrated with MCP (Model Context Protocol) server capabilities.

## 🚀 Features

### Design & User Experience
- **Professional Brand System**: Based on Base brandbook guidelines with consistent color palette, typography, and visual elements
- **Fully Responsive**: Optimized for all devices from mobile to desktop
- **Accessibility First**: WCAG 2.1 AA compliant with proper ARIA labels and keyboard navigation
- **Modern CSS**: CSS Grid, Flexbox, and custom properties (CSS variables) for maintainable styling
- **Performance Optimized**: Lazy loading, optimized images, and minimal JavaScript footprint

### Core Functionality
- **Front Page Template**: Hero section, services showcase, cost calculator, package tracking, and contact form
- **Dynamic Content**: Custom post types for services and testimonials
- **Contact Forms**: Built-in AJAX-powered contact and quote request forms
- **Package Tracking**: Real-time shipment tracking integration
- **Cost Calculator**: Instant shipping cost estimates
- **Quote System**: Comprehensive quote request management

### Technical Features
- **MCP Integration**: Advanced server integration for real-time data processing
- **Custom Post Types**: Services, testimonials, shipments, and quote requests
- **Ajax-Powered**: Seamless user interactions without page reloads
- **SEO Optimized**: Clean markup, schema.org structured data, and optimized loading
- **Translation Ready**: Full i18n support with Polish and English translations
- **Theme Customizer**: Easy brand customization through WordPress admin

## 📁 File Structure

```
blpaczka/
├── style.css                          # Main stylesheet with complete design system
├── index.php                          # Main template file
├── front-page.php                     # Custom front page template
├── header.php                         # Site header with navigation
├── footer.php                         # Site footer with contact info
├── functions.php                      # Theme functionality and setup
├──
├── inc/
│   ├── template-tags.php              # Custom template functions
│   └── customizer.php                 # Theme customizer settings
├──
├── assets/
│   └── js/
│       └── main.js                    # Main JavaScript functionality
├──
├── plugins/
│   └── blpaczka-mcp-integration/
│       ├── blpaczka-mcp-integration.php    # Main plugin file
│       └── assets/
│           └── mcp-integration.js          # MCP integration JavaScript
└──
└── README.md                          # This file
```

## 🎨 Brand System

### Color Palette
- **Primary**: #0066CC (Professional Blue)
- **Secondary**: #00A651 (Success Green)
- **Accent**: #FF6B35 (Energy Orange)
- **Neutral**: #2C3E50 (Deep Navy)

### Typography
- **Headings**: Poppins (Google Fonts)
- **Body Text**: Inter (Google Fonts)
- **Font Scale**: 12px - 48px with consistent line heights

### Component System
- **Buttons**: Primary, secondary, outline variants with hover effects
- **Cards**: Consistent shadows and border radius
- **Forms**: Accessible inputs with validation styling
- **Grid System**: CSS Grid with responsive breakpoints

## 🛠 Installation

### Prerequisites
- WordPress 5.0 or higher
- PHP 7.4 or higher
- Modern web browser support

### Theme Installation
1. Download or clone the theme files to your WordPress themes directory:
   ```bash
   /wp-content/themes/blpaczka/
   ```

2. Activate the theme through WordPress admin:
   - Go to Appearance > Themes
   - Find "BLPaczka" and click "Activate"

3. Install the MCP Integration plugin:
   - Copy the plugin folder to `/wp-content/plugins/`
   - Activate through Plugins > Installed Plugins

### Required Plugins
The theme works best with these recommended plugins:
- **BLPaczka MCP Integration** (included)
- **Contact Form 7** (optional, for additional forms)
- **Yoast SEO** (recommended for SEO optimization)

## ⚙️ Configuration

### Theme Customizer
Access theme settings through **Appearance > Customize**:

#### Brand Colors
- Primary Brand Color
- Secondary Brand Color
- Accent Color

#### Typography
- Heading Font Family
- Body Font Family

#### Hero Section
- Hero Title
- Hero Subtitle

#### Contact Information
- Phone Number
- Email Address
- Physical Address

#### Layout Options
- Container Width
- Sidebar Layout
- Footer Widget Areas

### MCP Integration Setup
1. Go to **BLPaczka MCP > Settings** in WordPress admin
2. Configure MCP server settings:
   - **MCP Server URL**: URL of your MCP server (e.g., `http://localhost:3000`)
   - **API Key**: Authentication key for MCP server communication

### Menu Setup
1. Go to **Appearance > Menus**
2. Create a new menu for "Primary Menu"
3. Add pages/links for:
   - Home
   - Services
   - About
   - Contact
   - Track Package

## 🔧 MCP Server Integration

### Overview
The theme integrates with an MCP (Model Context Protocol) server for advanced functionality:

- **Real-time Tracking**: Live package tracking updates
- **Cost Calculation**: Dynamic shipping cost estimates
- **Quote Management**: Automated quote processing
- **Data Synchronization**: Seamless data flow between WordPress and external systems

### API Endpoints
The plugin creates several AJAX endpoints:

- `wp-ajax-blpaczka_mcp_request` - Main MCP communication endpoint
- `/mcp-api/tracking` - Direct tracking API
- `/mcp-api/calculator` - Cost calculation API
- `/mcp-api/quotes` - Quote management API

### Data Storage
- **Shipments**: Stored as custom post type `bl_shipment`
- **Quotes**: Stored as custom post type `bl_quote`
- **Tracking Data**: Cached in WordPress meta fields
- **Settings**: WordPress options table

## 🎯 Usage

### Front Page Sections

#### Hero Section
- Customizable title and subtitle
- Call-to-action buttons
- Background gradient using brand colors

#### Services Section
- Three main service offerings:
  - Express Delivery
  - Standard Shipping
  - International Shipping
- Feature lists with checkmarks
- Hover effects and animations

#### Cost Calculator
- Origin and destination fields
- Weight and service type selection
- Real-time cost calculation via AJAX
- Results display with estimated delivery time

#### Package Tracking
- Tracking number input
- Real-time status updates
- Event timeline display
- Location information

#### About Section
- Company statistics and achievements
- Feature highlights
- Trust-building elements

#### Contact Section
- Contact form with validation
- Business information display
- Quote request functionality

### Shortcodes
Use these shortcodes to add functionality anywhere:

```php
[blpaczka_tracking]           // Package tracking widget
[blpaczka_calculator]         // Shipping calculator
[blpaczka_quote_form]         // Quote request form
```

### Custom Functions
Available PHP functions for developers:

```php
// Display breadcrumb navigation
blpaczka_breadcrumbs();

// Custom comment form
blpaczka_comment_form();

// Post thumbnail with responsive classes
blpaczka_post_thumbnail();
```

## 🎨 Customization

### CSS Variables
Customize the theme by modifying CSS custom properties:

```css
:root {
  --brand-primary: #0066CC;
  --brand-secondary: #00A651;
  --brand-accent: #FF6B35;
  --font-family-heading: 'Poppins', sans-serif;
  --font-family-primary: 'Inter', sans-serif;
}
```

### JavaScript Hooks
Extend functionality using JavaScript:

```javascript
// Access MCP functions globally
window.BLPaczkaMCP.trackShipment('TRACK123');
window.BLPaczkaMCP.calculateShipping(data);

// Theme utilities
window.blpaczkaTheme.openModal(modalElement);
window.blpaczkaTheme.validateField(inputElement);
```

### PHP Hooks
WordPress developers can use theme hooks:

```php
// Modify hero content
add_filter('blpaczka_hero_title', function($title) {
    return 'Custom Hero Title';
});

// Add custom service types
add_filter('blpaczka_service_types', function($types) {
    $types['overnight'] = 'Overnight Delivery';
    return $types;
});
```

## 📱 Responsive Breakpoints

The theme uses these responsive breakpoints:

- **Mobile**: 0 - 767px
- **Tablet**: 768px - 1023px
- **Desktop**: 1024px+
- **Large Desktop**: 1200px+

All components are optimized for these screen sizes with appropriate typography scaling, spacing adjustments, and layout changes.

## 🔒 Security Features

### Input Validation
- All form inputs are sanitized and validated
- CSRF protection using WordPress nonces
- XSS prevention through proper escaping

### API Security
- Authentication required for MCP server communication
- Rate limiting on AJAX endpoints
- Capability checks for admin functions

### Performance Security
- Optimized queries to prevent database overload
- Proper caching implementation
- Asset optimization and minification

## 🌐 Internationalization

### Supported Languages
- **Polish** (pl_PL) - Primary language
- **English** (en_US) - Secondary language

### Translation Files
- `/languages/blpaczka.pot` - Translation template
- `/languages/pl_PL.po` - Polish translations
- `/languages/en_US.po` - English translations

### Adding Translations
1. Use WordPress i18n functions in PHP: `__()`, `_e()`, `_n()`
2. Generate POT file: `wp i18n make-pot . languages/blpaczka.pot`
3. Create language-specific PO files
4. Compile to MO files for production

## 🚀 Performance Optimization

### Frontend Optimization
- **Lazy Loading**: Images load when entering viewport
- **Critical CSS**: Above-the-fold styles inlined
- **Font Display**: `font-display: swap` for better loading
- **Asset Minification**: Compressed CSS and JavaScript

### Backend Optimization
- **Query Optimization**: Efficient database queries
- **Caching**: Built-in WordPress object caching
- **Image Optimization**: Responsive images with srcset
- **CDN Ready**: Assets can be served from CDN

### Core Web Vitals
The theme is optimized for Google's Core Web Vitals:
- **LCP** (Largest Contentful Paint): < 2.5s
- **FID** (First Input Delay): < 100ms
- **CLS** (Cumulative Layout Shift): < 0.1

## 🧪 Testing

### Browser Support
- **Chrome**: 90+
- **Firefox**: 85+
- **Safari**: 14+
- **Edge**: 90+

### Mobile Testing
- iOS Safari 14+
- Chrome Mobile 90+
- Samsung Internet 13+

### Accessibility Testing
- Screen reader compatibility (NVDA, JAWS, VoiceOver)
- Keyboard navigation testing
- Color contrast validation
- Focus management verification

## 📈 SEO Features

### Technical SEO
- **Semantic HTML5**: Proper heading hierarchy and landmark roles
- **Schema.org Markup**: Organization and LocalBusiness structured data
- **Open Graph**: Social media sharing optimization
- **XML Sitemap**: Compatible with WordPress SEO plugins

### Content SEO
- **Meta Descriptions**: Customizable through WordPress SEO plugins
- **Title Tags**: Optimized title structure
- **Image Alt Text**: Required for all images
- **Internal Linking**: Related content suggestions

## 🛡️ Maintenance

### Regular Updates
- Monitor WordPress core updates
- Check plugin compatibility
- Update Google Fonts references
- Review security patches

### Backup Strategy
- **Files**: Theme files and customizations
- **Database**: WordPress database including custom post types
- **Uploads**: Media files and user-generated content
- **Configuration**: Theme settings and customizer options

### Monitoring
- **Uptime**: Server and MCP integration availability
- **Performance**: Page load times and Core Web Vitals
- **Security**: Failed login attempts and suspicious activity
- **Forms**: Quote requests and contact form submissions

## 🔧 Troubleshooting

### Common Issues

#### MCP Server Connection Failed
- Verify MCP server URL in plugin settings
- Check server availability and API key
- Review server logs for authentication errors

#### Styling Issues
- Clear browser cache and WordPress cache
- Check for plugin conflicts
- Verify CSS custom properties support

#### Form Submission Problems
- Confirm AJAX nonce validation
- Check PHP error logs
- Verify email configuration for notifications

#### Performance Issues
- Enable WordPress caching plugin
- Optimize images and reduce file sizes
- Review database queries for optimization

### Debug Mode
Enable WordPress debugging in `wp-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

## 📞 Support

### Documentation
- Theme documentation: Available in `/docs` folder
- WordPress Codex: https://codex.wordpress.org/
- MCP Protocol: https://spec.modelcontextprotocol.io/

### Community
- WordPress Forums: https://wordpress.org/support/
- Theme Support: GitHub Issues or support email
- Developer Resources: WordPress Developer Documentation

### Professional Support
For custom development, integration, or advanced customization:
- Email: support@skybroker.com
- Priority support available for active installations
- Custom development quotes available

## 📄 License

This theme is licensed under the GPL v2 or later.

```
BLPaczka WordPress Theme
Copyright (C) 2024 SkyBroker System

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## 🙏 Credits

### Fonts
- **Poppins**: Google Fonts
- **Inter**: Google Fonts

### Icons
- **Heroicons**: MIT License
- **Feather Icons**: MIT License

### Libraries
- **WordPress**: GPL v2+
- **jQuery**: MIT License

### Inspiration
- **Base Brandbook**: Design system foundation
- **Material Design**: Component patterns
- **WordPress Twenty Twenty-Four**: Code structure reference

---

**Version**: 1.0.0
**Last Updated**: December 2024
**Author**: SkyBroker System
**WordPress Compatibility**: 5.0+
**PHP Compatibility**: 7.4+