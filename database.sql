-- TherapyConnect Database Schema
-- Complete database structure for online therapy platform

-- Drop existing tables if they exist
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS therapists;
DROP TABLE IF EXISTS users;

-- Users table (stores all user types: patients, therapists, admins)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('patient', 'therapist', 'admin') DEFAULT 'patient',
    status ENUM('active', 'pending', 'suspended') DEFAULT 'active',
    phone VARCHAR(20),
    profile_image VARCHAR(255) DEFAULT 'default.jpg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Therapists table (extended info for therapist users)
CREATE TABLE therapists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    specialization VARCHAR(200) NOT NULL,
    license_number VARCHAR(50) UNIQUE NOT NULL,
    bio TEXT,
    experience INT DEFAULT 0,
    education VARCHAR(255),
    hourly_rate DECIMAL(10,2) DEFAULT 0.00,
    availability JSON,
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_sessions INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_specialization (specialization),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Appointments table (therapy sessions)
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    therapist_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration INT DEFAULT 60,
    status ENUM('scheduled', 'completed', 'cancelled', 'no-show') DEFAULT 'scheduled',
    type ENUM('video', 'audio', 'chat') DEFAULT 'video',
    notes TEXT,
    session_link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (therapist_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_patient (patient_id),
    INDEX idx_therapist (therapist_id),
    INDEX idx_date (appointment_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Messages table (chat system)
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message LONGTEXT NOT NULL,
    is_voice TINYINT(1) DEFAULT 0,
    read_status TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_conversation (sender_id, receiver_id),
    INDEX idx_read_status (read_status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user
-- Password: admin123 (hashed with PASSWORD_DEFAULT)
INSERT INTO users (name, email, password, role, status) VALUES
('Admin User', 'admin@therapyconnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

-- Insert sample therapists for testing
INSERT INTO users (name, email, password, role, status) VALUES
('Dr. Sarah Johnson', 'sarah.johnson@therapy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'therapist', 'active'),
('Dr. Michael Chen', 'michael.chen@therapy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'therapist', 'active'),
('Dr. Emily Rodriguez', 'emily.rodriguez@therapy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'therapist', 'active');

-- Insert sample patients for testing
INSERT INTO users (name, email, password, role, status) VALUES
('John Doe', 'john.doe@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'active'),
('Jane Smith', 'jane.smith@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 'active');

-- Insert therapist details
INSERT INTO therapists (user_id, specialization, license_number, bio, experience, education, hourly_rate, rating) VALUES
(2, 'Anxiety & Depression', 'LIC-2024-001', 'Specialized in cognitive behavioral therapy with over 10 years of experience helping patients overcome anxiety and depression.', 10, 'PhD in Clinical Psychology, Harvard University', 120.00, 4.8),
(3, 'Relationship Counseling', 'LIC-2024-002', 'Expert in couples therapy and family counseling. Helping relationships thrive for 8 years.', 8, 'Masters in Marriage & Family Therapy, Stanford', 100.00, 4.9),
(4, 'Trauma & PTSD', 'LIC-2024-003', 'Specialized in trauma-focused therapy and EMDR. Passionate about helping trauma survivors heal.', 12, 'PhD in Clinical Psychology, Yale University', 150.00, 4.7);

-- Insert sample appointments
INSERT INTO appointments (patient_id, therapist_id, appointment_date, appointment_time, status, type) VALUES
(5, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 'scheduled', 'video'),
(6, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00', 'scheduled', 'video'),
(5, 4, DATE_ADD(CURDATE(), INTERVAL -1 DAY), '15:00:00', 'completed', 'video');

-- Insert sample messages
INSERT INTO messages (sender_id, receiver_id, message, read_status) VALUES
(5, 2, 'Hi Dr. Johnson, looking forward to our session tomorrow!', 1),
(2, 5, 'Hello John! Yes, I\'m looking forward to it as well. See you at 10 AM.', 1),
(6, 3, 'Thank you for the last session, it was very helpful.', 0);