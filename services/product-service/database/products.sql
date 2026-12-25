-- Bảng danh mục. Chạy php artisan migrate để tạo bảng phân bổ kho stock_allocations.
-- Nếu dùng Docker Compose, các migration tự khởi tạo cả hai bảng.
CREATE DATABASE IF NOT EXISTS product_service_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE product_service_db;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10, 2) NOT NULL,
    cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
