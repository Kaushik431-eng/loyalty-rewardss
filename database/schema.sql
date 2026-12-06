CREATE DATABASE IF NOT EXISTS loyalty_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loyalty_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(10) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    status ENUM('active','blocked') NOT NULL DEFAULT 'active',
    lock_version INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    points INT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    batch_no VARCHAR(50) NOT NULL UNIQUE,
    status ENUM('inactive','active','blocked') NOT NULL DEFAULT 'inactive',
    created_at DATETIME NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id INT NOT NULL,
    code_hash CHAR(64) NOT NULL UNIQUE,
    status ENUM('unused','redeemed') NOT NULL DEFAULT 'unused',
    redeemed_by INT NULL,
    redeemed_at DATETIME NULL,
    FOREIGN KEY (batch_id) REFERENCES batches(id),
    FOREIGN KEY (redeemed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    points_required INT NOT NULL,
    stock INT NOT NULL,
    active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reward_id INT NOT NULL,
    points_spent INT NOT NULL,
    status ENUM('pending','approved','delivered','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB;

CREATE TABLE points_ledger (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code_id INT NULL UNIQUE,
    claim_id INT NULL,
    points INT NOT NULL,
    type ENUM('earn','spend','refund') NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (code_id) REFERENCES codes(id),
    FOREIGN KEY (claim_id) REFERENCES claims(id)
) ENGINE=InnoDB;

CREATE TABLE attempt_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    ip VARCHAR(45) NOT NULL,
    action ENUM('login','redeem') NOT NULL,
    result ENUM('success','fail','blocked') NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX (user_id, action, created_at),
    INDEX (ip, action, created_at)
) ENGINE=InnoDB;
