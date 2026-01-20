CREATE DATABASE IF NOT EXISTS company_training_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE company_training_management;

CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    position VARCHAR(100) DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    max_participants INT DEFAULT 5,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    program_id INT NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('registered', 'completed', 'cancelled') DEFAULT 'registered',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (employee_id, program_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO companies (name, email, phone, address, status) VALUES
('Tata Consultancy Services', 'tcs@gmail.com', '9876543210', '26, Marathe Marg, Fort, Mumbai', 'active'),
('Infosys Limited', 'infosys@gmail.com', '8765432109', 'Electronics City, Bangalore', 'active'),
('Wipro Technologies', 'wipro@gmail.com', '7654321098', 'Adarsh Palm Retreat, Hyderabad', 'active');

INSERT INTO employees (company_id, name, email, phone, position, status) VALUES
(1, 'Rajesh Kumar', 'rajesh@gmail.com', '9123456789', 'Software Developer', 'active'),
(1, 'Priya Singh', 'priya@gmail.com', '9234567890', 'Project Manager', 'active'),
(1, 'Amit Patel', 'amit@gmail.com', '9345678901', 'QA Engineer', 'active'),
(2, 'Neha Sharma', 'neha@gmail.com', '9456789012', 'Business Analyst', 'active'),
(2, 'Vikram Gupta', 'vikram@gmail.com', '9567890123', 'HR Manager', 'active'),
(3, 'Deepak Verma', 'deepak@gmail.com', '9678901234', 'Product Designer', 'active'),
(3, 'Ananya Desai', 'ananya@gmail.com', '9789012345', 'Marketing Lead', 'active');

INSERT INTO programs (name, description, start_date, end_date, max_participants, status) VALUES
('Advanced PHP Development', 'Learn advanced PHP concepts including OOP, design patterns, and best practices.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 5, 'active'),
('jQuery & AJAX Masterclass', 'Master jQuery and AJAX for dynamic web applications.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_ADD(CURDATE(), INTERVAL 21 DAY), 5, 'active'),
('MySQL Database Optimization', 'Learn database optimization techniques and best practices.', DATE_ADD(CURDATE(), INTERVAL 21 DAY), DATE_ADD(CURDATE(), INTERVAL 28 DAY), 5, 'active'),
('Leadership & Management', 'Develop leadership skills for tech team management.', DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 37 DAY), 5, 'active'),
('Past Program (Expired)', 'This is a past program for testing.', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 23 DAY), 5, 'active');

INSERT INTO registrations (employee_id, program_id, status) VALUES
(1, 1, 'registered'),
(2, 1, 'registered'),
(4, 2, 'registered');
