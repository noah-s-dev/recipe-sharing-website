-- Recipe Sharing Website Database Setup
-- Run this script to create the database and tables

CREATE DATABASE IF NOT EXISTS recipe_sharing;
USE recipe_sharing;

-- Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Recipes table
CREATE TABLE IF NOT EXISTS recipes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    ingredients TEXT NOT NULL,
    instructions TEXT NOT NULL,
    prep_time INT, -- in minutes
    cook_time INT, -- in minutes
    servings INT,
    difficulty ENUM('Easy', 'Medium', 'Hard') DEFAULT 'Easy',
    image_filename VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_title (title),
    FULLTEXT idx_search (title, ingredients, description)
);

-- Recipe categories table (optional for future expansion)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT
);

-- Recipe-category junction table (many-to-many relationship)
CREATE TABLE IF NOT EXISTS recipe_categories (
    recipe_id INT,
    category_id INT,
    PRIMARY KEY (recipe_id, category_id),
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Insert some default categories
INSERT INTO categories (name, description) VALUES
('Breakfast', 'Morning meals and breakfast dishes'),
('Lunch', 'Midday meals and light dishes'),
('Dinner', 'Evening meals and main courses'),
('Dessert', 'Sweet treats and desserts'),
('Appetizer', 'Starters and small plates'),
('Vegetarian', 'Meat-free recipes'),
('Vegan', 'Plant-based recipes'),
('Gluten-Free', 'Recipes without gluten'),
('Quick & Easy', 'Recipes that take 30 minutes or less'),
('Healthy', 'Nutritious and health-conscious recipes');

-- Create a sample admin user (password: admin123)
-- Password hash for 'admin123' using PHP password_hash()
INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES
('admin', 'admin@recipesite.com', '$2y$10$uMts.Wmumgxxu8LgGHmhqugkjwATWXmm/9xm/MJAKUGsz./qg8iSG', 'Admin', 'User');

-- Create indexes for better performance
CREATE INDEX idx_recipes_created_at ON recipes(created_at DESC);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);

