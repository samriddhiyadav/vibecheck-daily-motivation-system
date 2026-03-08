CREATE DATABASE vibecheck;
USE vibecheck;
-- Users table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    ip_hash VARCHAR(64) NOT NULL UNIQUE,  -- Hashed IP for basic tracking
    first_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_seen DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    mood_preference VARCHAR(20),
    favorite_category_id INT,
    streak_count INT DEFAULT 0,
    last_vibe_date DATE
);

-- Content Categories
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    color_code VARCHAR(7)
);

-- Motivational Content
CREATE TABLE content (
    content_id INT AUTO_INCREMENT PRIMARY KEY,
    text TEXT NOT NULL,
    author VARCHAR(100),
    category_id INT,
    content_type ENUM('quote', 'challenge', 'tip') NOT NULL,
    mood_match VARCHAR(20),
    popularity_score INT DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

-- User Interaction Logs
CREATE TABLE user_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    content_id INT,
    view_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    reaction ENUM('like', 'dislike', 'neutral'),
    mood_input VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (content_id) REFERENCES content(content_id)
);

-- Sample data for categories
INSERT INTO categories (name, description, color_code) VALUES
('Productivity', 'Tips and quotes to boost your efficiency', '#4CAF50'),
('Mindfulness', 'Content focused on mental wellbeing', '#2196F3'),
('Fitness', 'Motivation for physical health', '#FF5722'),
('Success', 'Quotes from successful individuals', '#FFC107'),
('Random', 'Unexpected motivation', '#9C27B0');
