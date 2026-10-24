CREATE DATABASE IF NOT EXISTS supportcare_db;
USE supportcare_db;

-- Table for Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for Tickets
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('Low', 'Medium', 'High', 'Urgent') DEFAULT 'Medium',
    status ENUM('Open', 'In Progress', 'Resolved', 'Closed') DEFAULT 'Open',
    screenshot_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert Default Demo Admin and User accounts
-- Default Password for both: Password123!
INSERT INTO users (full_name, email, password, role, is_active) VALUES 
('System Admin', 'admin@supportcare.com', '$2y$10$wE9sR8v4N8/fKx2O1sXJp.S/YF2z/3B9p7J5v6x7Q8Y9Z0a1b2c3d', 'admin', 1),
('Salena Calbert', 'salena@supportcare.com', '$2y$10$wE9sR8v4N8/fKx2O1sXJp.S/YF2z/3B9p7J5v6x7Q8Y9Z0a1b2c3d', 'user', 1)
ON DUPLICATE KEY UPDATE id=id;