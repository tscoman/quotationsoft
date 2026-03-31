<?php
// db_init.php
$host = 'localhost';
$dbUser = 'tscogroup_quotations';
$dbPass = 'Quotations@2025'; // fill your password later
$dbName = 'tscogroup_quotations';

// Connect to MySQL server
$conn = new mysqli($host, $dbUser, $dbPass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

// Select the database
$conn->select_db($dbName);

// Create users table
$conn->query("
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100),
  `contact` VARCHAR(50),
  `email` VARCHAR(100),
  `role` ENUM('admin','user') DEFAULT 'user',
  `sales_engineer` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
");

// Insert default admin if not exists
$adminCheck = $conn->query("SELECT * FROM users WHERE username='admin'");
if($adminCheck->num_rows == 0){
    $hashedPass = password_hash('admin', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (username, password, role) VALUES ('admin', '$hashedPass', 'admin')");
}

// Create products table
$conn->query("
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sku` VARCHAR(50) UNIQUE,
  `description` TEXT,
  `manufacturer` VARCHAR(100),
  `serial_number` VARCHAR(100),
  `warranty` VARCHAR(100),
  `supplier_price` DECIMAL(10,2),
  `contact_name` VARCHAR(100),
  `image` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
");

// Create customers table
$conn->query("
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100),
  `contact` VARCHAR(50),
  `email` VARCHAR(100),
  `address` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
");

// Create quotations table
$conn->query("
CREATE TABLE IF NOT EXISTS `quotations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quotation_number` VARCHAR(50) UNIQUE,
  `customer_id` INT,
  `user_id` INT,
  `date_created` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `validity` VARCHAR(20),
  `payment_terms` VARCHAR(100),
  `terms_of_service` TEXT,
  `total_amount` DECIMAL(15,2),
  `vat_amount` DECIMAL(15,2),
  `grand_total` DECIMAL(15,2),
  `status` ENUM('draft','sent') DEFAULT 'draft',
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
");

// Create quotation_versions table
$conn->query("
CREATE TABLE IF NOT EXISTS `quotation_versions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quotation_id` INT,
  `version_number` VARCHAR(20),
  `data` LONGTEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (quotation_id) REFERENCES quotations(id)
) ENGINE=InnoDB;
");

echo "Database and tables created successfully, default admin user added.\n";
?>
