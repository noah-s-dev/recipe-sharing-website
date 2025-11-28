<?php
/**
 * Security Utilities
 * 
 * This file contains additional security functions and measures
 * to protect the application from common vulnerabilities.
 */

/**
 * Rate limiting for login attempts
 */
class RateLimiter {
    private static $attempts = [];
    private static $max_attempts = 5;
    private static $lockout_time = 900; // 15 minutes
    
    public static function checkLoginAttempts($identifier) {
        $key = 'login_' . md5($identifier);
        $now = time();
        
        // Clean old attempts
        if (isset(self::$attempts[$key])) {
            self::$attempts[$key] = array_filter(self::$attempts[$key], function($timestamp) use ($now) {
                return ($now - $timestamp) < self::$lockout_time;
            });
        }
        
        // Check if locked out
        if (isset(self::$attempts[$key]) && count(self::$attempts[$key]) >= self::$max_attempts) {
            return false;
        }
        
        return true;
    }
    
    public static function recordFailedAttempt($identifier) {
        $key = 'login_' . md5($identifier);
        if (!isset(self::$attempts[$key])) {
            self::$attempts[$key] = [];
        }
        self::$attempts[$key][] = time();
    }
    
    public static function clearAttempts($identifier) {
        $key = 'login_' . md5($identifier);
        unset(self::$attempts[$key]);
    }
}

/**
 * Input validation and sanitization
 */
class InputValidator {
    
    /**
     * Validate and sanitize recipe data
     */
    public static function validateRecipeData($data) {
        $errors = [];
        $clean_data = [];
        
        // Title validation
        if (empty($data['title'])) {
            $errors[] = "Recipe title is required.";
        } else {
            $clean_data['title'] = self::sanitizeText($data['title'], 200);
            if (strlen($clean_data['title']) < 3) {
                $errors[] = "Recipe title must be at least 3 characters long.";
            }
        }
        
        // Description validation
        $clean_data['description'] = self::sanitizeText($data['description'] ?? '', 1000);
        
        // Ingredients validation
        if (empty($data['ingredients'])) {
            $errors[] = "Ingredients list is required.";
        } else {
            $clean_data['ingredients'] = self::sanitizeText($data['ingredients'], 5000);
        }
        
        // Instructions validation
        if (empty($data['instructions'])) {
            $errors[] = "Cooking instructions are required.";
        } else {
            $clean_data['instructions'] = self::sanitizeText($data['instructions'], 10000);
        }
        
        // Numeric field validation
        $clean_data['prep_time'] = self::validateInteger($data['prep_time'] ?? 0, 0, 1440); // Max 24 hours
        $clean_data['cook_time'] = self::validateInteger($data['cook_time'] ?? 0, 0, 1440);
        $clean_data['servings'] = self::validateInteger($data['servings'] ?? 0, 0, 100);
        
        // Difficulty validation
        $allowed_difficulties = ['Easy', 'Medium', 'Hard'];
        $clean_data['difficulty'] = in_array($data['difficulty'] ?? '', $allowed_difficulties) 
            ? $data['difficulty'] : 'Easy';
        
        return ['errors' => $errors, 'data' => $clean_data];
    }
    
    /**
     * Validate user registration data
     */
    public static function validateUserData($data) {
        $errors = [];
        $clean_data = [];
        
        // Username validation
        if (empty($data['username'])) {
            $errors[] = "Username is required.";
        } else {
            $username = trim($data['username']);
            if (strlen($username) < 3 || strlen($username) > 50) {
                $errors[] = "Username must be between 3 and 50 characters.";
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                $errors[] = "Username can only contain letters, numbers, and underscores.";
            } else {
                $clean_data['username'] = $username;
            }
        }
        
        // Email validation
        if (empty($data['email'])) {
            $errors[] = "Email is required.";
        } else {
            $email = filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL);
            if (!$email) {
                $errors[] = "Please enter a valid email address.";
            } elseif (strlen($email) > 100) {
                $errors[] = "Email address is too long.";
            } else {
                $clean_data['email'] = $email;
            }
        }
        
        // Name validation
        $clean_data['first_name'] = self::sanitizeText($data['first_name'] ?? '', 50);
        $clean_data['last_name'] = self::sanitizeText($data['last_name'] ?? '', 50);
        
        if (empty($clean_data['first_name'])) {
            $errors[] = "First name is required.";
        }
        if (empty($clean_data['last_name'])) {
            $errors[] = "Last name is required.";
        }
        
        // Password validation
        if (empty($data['password'])) {
            $errors[] = "Password is required.";
        } else {
            $password = $data['password'];
            if (strlen($password) < 6) {
                $errors[] = "Password must be at least 6 characters long.";
            } elseif (strlen($password) > 255) {
                $errors[] = "Password is too long.";
            } else {
                // Check password strength
                $strength_errors = self::validatePasswordStrength($password);
                $errors = array_merge($errors, $strength_errors);
                $clean_data['password'] = $password;
            }
        }
        
        return ['errors' => $errors, 'data' => $clean_data];
    }
    
    /**
     * Sanitize text input
     */
    private static function sanitizeText($text, $max_length = null) {
        $text = trim($text);
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        
        if ($max_length && strlen($text) > $max_length) {
            $text = substr($text, 0, $max_length);
        }
        
        return $text;
    }
    
    /**
     * Validate integer input
     */
    private static function validateInteger($value, $min = null, $max = null) {
        $int_value = (int)$value;
        
        if ($min !== null && $int_value < $min) {
            $int_value = $min;
        }
        
        if ($max !== null && $int_value > $max) {
            $int_value = $max;
        }
        
        return $int_value;
    }
    
    /**
     * Validate password strength
     */
    private static function validatePasswordStrength($password) {
        $errors = [];
        
        // Check for at least one number
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password should contain at least one number.";
        }
        
        // Check for at least one letter
        if (!preg_match('/[a-zA-Z]/', $password)) {
            $errors[] = "Password should contain at least one letter.";
        }
        
        // Check for common weak passwords
        $weak_passwords = ['123456', 'password', 'admin123', 'qwerty', '123456789'];
        if (in_array(strtolower($password), $weak_passwords)) {
            $errors[] = "Please choose a stronger password.";
        }
        
        return $errors;
    }
}

/**
 * File upload security
 */
class FileUploadSecurity {
    
    private static $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif'
    ];
    
    private static $max_file_size = 5242880; // 5MB
    
    /**
     * Validate uploaded file
     */
    public static function validateUpload($file) {
        $errors = [];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errors[] = "File is too large.";
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $errors[] = "File upload was interrupted.";
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $errors[] = "No file was uploaded.";
                    break;
                default:
                    $errors[] = "File upload failed.";
            }
            return ['errors' => $errors, 'safe' => false];
        }
        
        // Check file size
        if ($file['size'] > self::$max_file_size) {
            $errors[] = "File is too large. Maximum size is " . (self::$max_file_size / 1024 / 1024) . "MB.";
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!array_key_exists($mime_type, self::$allowed_types)) {
            $errors[] = "Invalid file type. Only JPEG, PNG, and GIF images are allowed.";
        }
        
        // Check file content (basic image validation)
        $image_info = getimagesize($file['tmp_name']);
        if (!$image_info) {
            $errors[] = "Invalid image file.";
        }
        
        // Check for embedded PHP code (basic check)
        $file_content = file_get_contents($file['tmp_name']);
        if (strpos($file_content, '<?php') !== false || strpos($file_content, '<?=') !== false) {
            $errors[] = "Invalid file content detected.";
        }
        
        return [
            'errors' => $errors,
            'safe' => empty($errors),
            'mime_type' => $mime_type,
            'extension' => self::$allowed_types[$mime_type] ?? 'unknown'
        ];
    }
    
    /**
     * Generate safe filename
     */
    public static function generateSafeFilename($original_name, $extension) {
        $base_name = pathinfo($original_name, PATHINFO_FILENAME);
        $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $base_name);
        $safe_name = substr($safe_name, 0, 50); // Limit length
        
        if (empty($safe_name)) {
            $safe_name = 'upload';
        }
        
        return uniqid($safe_name . '_') . '.' . $extension;
    }
}

/**
 * SQL Injection Prevention (additional layer)
 */
class SQLSecurity {
    
    /**
     * Additional SQL injection check
     */
    public static function checkForSQLInjection($input) {
        $dangerous_patterns = [
            '/(\s|^)(union|select|insert|update|delete|drop|create|alter|exec|execute)\s/i',
            '/(\s|^)(or|and)\s+\d+\s*=\s*\d+/i',
            '/(\s|^)(or|and)\s+[\'"].*[\'"](\s*=\s*[\'"].*[\'"])?/i',
            '/(\s|^)(or|and)\s+\w+\s*=\s*\w+/i',
            '/[\'"];?\s*(or|and|union|select|insert|update|delete)/i',
            '/\/\*.*\*\//i', // SQL comments
            '/--.*$/m', // SQL line comments
        ];
        
        foreach ($dangerous_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
}

/**
 * XSS Prevention (additional layer)
 */
class XSSSecurity {
    
    /**
     * Enhanced XSS filtering
     */
    public static function filterXSS($input) {
        // Remove null bytes
        $input = str_replace(chr(0), '', $input);
        
        // Remove dangerous HTML tags
        $dangerous_tags = [
            'script', 'iframe', 'object', 'embed', 'form', 'input', 
            'button', 'select', 'textarea', 'link', 'meta', 'style'
        ];
        
        foreach ($dangerous_tags as $tag) {
            $input = preg_replace('/<' . $tag . '[^>]*>.*?<\/' . $tag . '>/is', '', $input);
            $input = preg_replace('/<' . $tag . '[^>]*\/?>/is', '', $input);
        }
        
        // Remove javascript: and data: URLs
        $input = preg_replace('/javascript:/i', '', $input);
        $input = preg_replace('/data:/i', '', $input);
        
        // Remove event handlers
        $input = preg_replace('/on\w+\s*=/i', '', $input);
        
        return $input;
    }
}

/**
 * Session Security
 */
class SessionSecurity {
    
    /**
     * Regenerate session ID for security
     */
    public static function regenerateSession() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
    
    /**
     * Check session timeout
     */
    public static function checkSessionTimeout() {
        if (isset($_SESSION['login_time'])) {
            $session_lifetime = 3600; // 1 hour
            if (time() - $_SESSION['login_time'] > $session_lifetime) {
                session_destroy();
                return false;
            }
            
            // Update last activity time
            $_SESSION['last_activity'] = time();
        }
        
        return true;
    }
    
    /**
     * Secure session configuration
     */
    public static function configureSession() {
        // Set secure session parameters
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.cookie_samesite', 'Strict');
        
        // Set session name
        session_name('RECIPE_SESSION');
    }
}

// Initialize session security
SessionSecurity::configureSession();
?>

