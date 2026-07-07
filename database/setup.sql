-- JC Gas Database Setup Script - Normalized Orders Schema
-- Run this in phpMyAdmin or MySQL CLI to create/recreate the database

DROP DATABASE IF EXISTS jcgasdb;
CREATE DATABASE jcgasdb;
USE jcgasdb;

CREATE TABLE IF NOT EXISTS branches (
    BranchID INT AUTO_INCREMENT PRIMARY KEY,
    BranchName VARCHAR(100) NOT NULL,
    Address VARCHAR(255),
    ContactNumber VARCHAR(20),
    HouseNumber VARCHAR(50) NULL,
    Street VARCHAR(255) NULL,
    Barangay VARCHAR(100) NULL,
    City VARCHAR(100) NULL,
    Province VARCHAR(100) NULL,
    ZipCode VARCHAR(10) NULL,
    Latitude DECIMAL(10, 8) NULL,
    Longitude DECIMAL(11, 8) NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `user` (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(100) NOT NULL,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    Role ENUM('Admin', 'Cashier', 'Customer') DEFAULT 'Customer',
    BranchID INT NULL,
    HouseNumber VARCHAR(50) NULL,
    Street VARCHAR(255) NULL,
    Barangay VARCHAR(100) NULL,
    City VARCHAR(100) NULL,
    Province VARCHAR(100) NULL,
    ZipCode VARCHAR(10) NULL,
    Latitude DECIMAL(10, 8) NULL,
    Longitude DECIMAL(11, 8) NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (BranchID) REFERENCES branches(BranchID) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS products (
    ProductID INT AUTO_INCREMENT PRIMARY KEY,
    ProductName VARCHAR(100) NOT NULL,
    Size VARCHAR(20) NOT NULL,
    Price DECIMAL(10,2) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS branch_inventory (
    BranchID INT NOT NULL,
    ProductID INT NOT NULL,
    Stock INT NOT NULL DEFAULT 0,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (BranchID, ProductID),
    FOREIGN KEY (BranchID) REFERENCES branches(BranchID) ON DELETE CASCADE,
    FOREIGN KEY (ProductID) REFERENCES products(ProductID) ON DELETE CASCADE
);

-- Order Header table (ordergroup header)
CREATE TABLE IF NOT EXISTS `order` (
    OrderGroupID INT AUTO_INCREMENT PRIMARY KEY,
    OrderID VARCHAR(20) NOT NULL UNIQUE COMMENT 'Display ID like ORD001',
    UserID INT NOT NULL,
    BranchID INT NULL,
    OrderType ENUM('Online', 'Walk-in') DEFAULT 'Online',
    Status ENUM('Pending', 'Processing', 'In-Transit', 'Completed', 'Cancelled') DEFAULT 'Pending',
    CancelReason VARCHAR(255) NULL,
    CancelledBy INT NULL,
    CancelDate TIMESTAMP NULL DEFAULT NULL,
    PaymentMethod ENUM('CASH', 'CASH ON DELIVERY', 'GCASH', 'PAYMAYA') NULL DEFAULT NULL,
    CustomerName VARCHAR(100) NULL,
    TotalAmount DECIMAL(10,2) NOT NULL DEFAULT 0,
    OrderDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (Status),
    INDEX idx_user (UserID),
    INDEX idx_cancelledby (CancelledBy),
    INDEX idx_branch (BranchID),
    FOREIGN KEY (UserID) REFERENCES `user`(UserID),
    FOREIGN KEY (BranchID) REFERENCES branches(BranchID) ON DELETE SET NULL,
    FOREIGN KEY (CancelledBy) REFERENCES `user`(UserID) ON DELETE SET NULL
);

-- Order Items table
CREATE TABLE IF NOT EXISTS order_items (
    ItemID INT AUTO_INCREMENT PRIMARY KEY,
    OrderGroupID INT NOT NULL,
    ProductID INT NOT NULL,
    Quantity INT NOT NULL,
    UnitPrice DECIMAL(10,2) NOT NULL,
    Subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (OrderGroupID) REFERENCES `order`(OrderGroupID) ON DELETE CASCADE,
    FOREIGN KEY (ProductID) REFERENCES products(ProductID) ON DELETE RESTRICT,
    INDEX idx_order (OrderGroupID),
    INDEX idx_product (ProductID)
);

INSERT INTO branches (BranchName, Address, ContactNumber, HouseNumber, Street, Barangay, City, Province, ZipCode) VALUES
('JC Gas - Main Branch', '209b Don Geuco St Mt. View, Balibago, Angeles City', '09123456789', '209b', 'Don Gueco Street Mt. View', 'Balibago', 'Angeles City', 'Pampanga', '1100'),
('JC Gas - Porac Branch', '1636 Jesus Street, Pulung Bulo, Angeles City', '09198765432', '1636', 'Jesus Street', 'Pulung Bulu', 'Angeles City', 'Pampanga', '1400');

INSERT INTO `user` (FullName, Username, Password, Role, BranchID) VALUES
('Admin User', 'admin', 'pass', 'Admin', NULL),
('Cashier Main', 'marlon', 'pass', 'Cashier', 1),
('Cashier Porac', 'marlon2', 'pass', 'Cashier', 2),
('Juan Dela Cruz', 'juan123', 'pass', 'Customer', NULL),
('Maria Santos', 'maria123', 'pass', 'Customer', NULL);

INSERT INTO products (ProductName, Size, Price) VALUES
('LPG Tank', 'Sk', 400.00),
('LPG Tank', '5kg', 700.00),
('LPG Tank', '11kg', 1200.00),
('LPG Tank', '22kg', 2700.00),
('LPG Tank', '50kg', 5600.00);

INSERT INTO branch_inventory (BranchID, ProductID, Stock) VALUES
(1, 1, 50), (1, 2, 30), (1, 3, 10),(1, 4, 20),(1, 5, 30),
(2, 1, 40), (2, 2, 25), (2, 3, 8),(2, 4, 20),(2, 5, 30);
