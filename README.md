# Recipe Sharing Hub

A modern, responsive recipe sharing website built with PHP and MySQL. This platform allows users to discover, share, and manage their favorite recipes in a clean, user-friendly interface.

## 🛠️ Technologies Used

### Backend
- **PHP 8.2+** - Server-side scripting language
- **MySQL 5.7+** - Relational database management system
- **Apache 2.4+** - Web server with mod_rewrite

### Frontend
- **HTML5** - Semantic markup
- **CSS3** - Styling and responsive design
- **JavaScript (ES6+)** - Client-side interactivity
- **Bootstrap 5.3** - CSS framework for responsive design
- **Bootstrap Icons** - Icon library

### Security & Performance
- **PDO** - Database abstraction layer with prepared statements
- **PHP Sessions** - User authentication and state management
- **CSRF Protection** - Cross-site request forgery prevention
- **Password Hashing** - Secure password storage using bcrypt
- **Input Sanitization** - XSS protection and data validation

## 📋 Project Overview

Recipe Sharing Hub is a comprehensive web application that enables users to create, share, and discover culinary recipes. The platform features a modern, responsive design that works seamlessly across desktop, tablet, and mobile devices. Users can upload recipe images, categorize their recipes, and interact with a community of food enthusiasts.

The application follows modern web development best practices with a focus on security, performance, and user experience. It includes robust error handling, comprehensive input validation, and a clean, intuitive interface.

## ✨ Key Features

### 🔐 User Authentication
- Secure user registration and login system
- Password hashing with bcrypt algorithm
- Session management with timeout protection
- CSRF token protection on all forms
- User profile management

### 📝 Recipe Management
- Create, edit, and delete recipes
- Rich text descriptions and detailed instructions
- Ingredient lists with measurements
- Cooking time and difficulty levels
- Recipe categorization system
- Image upload with validation

### 🔍 Search & Discovery
- Full-text search across recipe titles and ingredients
- Browse recipes by category
- Pagination for large recipe collections
- Sort recipes by creation date, difficulty, or cooking time
- Filter recipes by dietary preferences

### 📱 User Experience
- Responsive design for all devices
- Modern, clean interface with Bootstrap 5
- Real-time form validation
- Image preview for uploads
- Auto-hiding notifications and alerts
- Loading states and smooth animations

### 🛡️ Security Features
- SQL injection prevention with PDO prepared statements
- XSS protection through input sanitization
- Secure file upload validation
- Rate limiting for login attempts
- Session security with regeneration
- Comprehensive error handling

## 👥 User Roles

### Guest Users
- Browse public recipes
- Search and filter recipes
- View recipe details and images
- Register for an account

### Registered Users
- All guest user capabilities
- Create and manage personal recipes
- Upload recipe images
- Edit and delete own recipes
- View personal recipe collection
- Update profile information

### Admin Users
- All registered user capabilities
- Manage all recipes in the system
- Access to administrative functions
- System monitoring and maintenance

## 📁 Project Structure

```
recipe-sharing-website/
├── index.php                 # Main homepage
├── .htaccess                 # Apache configuration
├── README.md                 # Project documentation
├── includes/                 # Shared components
│   ├── header.php           # Site header and navigation
│   ├── footer.php           # Site footer
│   └── security.php         # Security functions
├── pages/                   # Application pages
│   ├── login.php            # User authentication
│   ├── register.php         # User registration
│   ├── browse.php           # Recipe browsing
│   ├── add_recipe.php       # Create new recipes
│   ├── edit_recipe.php      # Edit existing recipes
│   ├── recipe_detail.php    # View recipe details
│   ├── my_recipes.php       # User's recipe collection
│   ├── profile.php          # User profile management
│   ├── logout.php           # User logout
│   └── delete_recipe.php    # Recipe deletion
├── config/                  # Configuration files
│   ├── config.php           # Application settings
│   └── database.php         # Database configuration
├── assets/                  # Static assets
│   ├── css/
│   │   └── style.css        # Custom stylesheets
│   ├── js/
│   │   └── script.js        # JavaScript functionality
│   ├── images/              # Static images
│   └── uploads/             # User uploaded images
└── sql/                     # Database schema
    └── setup.sql            # Database creation script
```

## 🚀 Setup Instructions

### Prerequisites
- PHP 8.2 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Apache web server with mod_rewrite enabled
- Composer (optional, for dependency management)

### Installation Steps

#### Database Setup
```bash
# Access MySQL command line
mysql -u root -p

# Create database
CREATE DATABASE recipe_sharing;
USE recipe_sharing;

# Import schema (if using command line)
SOURCE sql/setup.sql;
```
#### Configuration
Edit `config/database.php` with your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'recipe_sharing');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```
#### File Permissions
```bash
# Set upload directory permissions
chmod 755 assets/uploads/
chown www-data:www-data assets/uploads/

# Set general file permissions
chmod -R 644 *
chmod -R 755 */
```

#### Web Server Configuration
Ensure your web server is configured to serve the project from the correct directory and that mod_rewrite is enabled for Apache.

####  Test Installation
Visit your website URL to verify the installation. The default admin credentials are:
- Username: `admin`
- Password: `admin123`

## 📖 Usage

### For End Users

#### Getting Started
1. **Register an Account**: Visit the registration page to create your account
2. **Browse Recipes**: Explore existing recipes in the community
3. **Create Your First Recipe**: Use the "Add Recipe" feature to share your culinary creations
4. **Manage Your Recipes**: Edit, update, or delete your recipes as needed

#### Recipe Creation
1. Click "Add Recipe" from the navigation menu
2. Fill in recipe details including title, description, and ingredients
3. Add cooking instructions and timing information
4. Upload a recipe image (optional)
5. Select difficulty level and serving size
6. Save your recipe

#### Recipe Discovery
1. Use the search bar to find specific recipes
2. Browse recipes by category
3. Filter by cooking time or difficulty
4. View detailed recipe pages with full instructions

### For Administrators

#### User Management
- Monitor user registrations and activity
- Manage recipe content and categories
- Handle user support requests

#### Content Moderation
- Review and approve new recipes
- Remove inappropriate content
- Manage recipe categories and tags

#### System Maintenance
- Monitor database performance
- Review error logs
- Update system configurations

## 🎯 Intended Use

### Personal Use
- Share family recipes with friends and family
- Create a personal recipe collection
- Discover new recipes from the community
- Learn cooking techniques and tips

### Educational Use
- Cooking classes and culinary education
- Recipe development and testing
- Food blogging and content creation
- Culinary research and documentation

### Community Building
- Connect with fellow food enthusiasts
- Share cultural and traditional recipes
- Build a community around cooking and food
- Collaborate on recipe development

### Small Business Use
- Restaurant recipe management
- Catering service recipe organization
- Food service training and documentation
- Menu planning and development

## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a Pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---

**© 2025 RiverTheme. All rights reserved.**