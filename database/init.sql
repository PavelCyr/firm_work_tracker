Create database 001_workTracker;
Use 001_workTracker;

Create table user (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

Create table user_setting (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    has_ico BOOLEAN DEFAULT FALSE,
    has_dic BOOLEAN DEFAULT FALSE,
    ico VARCHAR(20) DEFAULT '12345678',
    dic VARCHAR(20) DEFAULT 'CZ 1234567890',
    has_fixed_payment BOOLEAN DEFAULT FALSE,
    fixed_payment INT DEFAULT 50000,
    has_hourly_payment BOOLEAN DEFAULT TRUE,
    hourly_rate DECIMAL(10,2) DEFAULT 0.00,
    auto_emergency BOOLEAN DEFAULT FALSE,
    auto_emergency_threshold INT DEFAULT 30.00,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);

Create table client (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    contact_email VARCHAR(100),
    phone_number VARCHAR(15),
    address TEXT,
    ico VARCHAR(20),
    dic VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE TABLE client_setting (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    has_ico BOOLEAN DEFAULT FALSE,
    has_dic BOOLEAN DEFAULT FALSE,
    ico VARCHAR(20) DEFAULT NULL,
    dic VARCHAR(20) DEFAULT NULL,
    include_in_emergencies BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE CASCADE
);

CREATE TABLE work_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    client_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id),
    FOREIGN KEY (client_id) REFERENCES client(id)
);

CREATE TABLE invoice (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    client_id INT NOT NULL,
    invoice_number VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_hours DECIMAL(10,2) NOT NULL,
    hourly_rate DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    is_fixed_payment BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE CASCADE
);

CREATE TABLE ticket (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title ENUM('Login Issue', 'Bug Report', 'Feature Request', 'Other') NOT NULL,
    description TEXT,
    status ENUM('open', 'closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE USER '<db_user>'@'localhost' IDENTIFIED BY '<db_pass>';
GRANT ALL PRIVILEGES ON <db_name>.* TO '<db_user>'@'localhost';
FLUSH PRIVILEGES;