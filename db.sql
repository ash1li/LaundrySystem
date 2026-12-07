CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  phone VARCHAR(20),
  password VARCHAR(255) NOT NULL,
  qr_code VARCHAR(100) UNIQUE,
  loyalty_points INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  service_type VARCHAR(100),
  description TEXT,
  status ENUM('pending','washing','drying','folding','ready','delivered') DEFAULT 'pending',
  delivery_type ENUM('pickup','delivery') DEFAULT 'pickup',
  address TEXT,
  points_earned INT DEFAULT 0,
  promo_applied VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE loyalty_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_id INT,
  points_used INT DEFAULT 0,
  points_added INT DEFAULT 0,
  note VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL
);

-- Default admin: admin / admin123
-- Hash generated via: password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO admins (username, password) VALUES ('admin', '$2y$10$TKh8H1.PfRBQDPCH5MTkzeXanCt8tX5SnBnFvzBjbGNBqAFmzFm6e');

-- Sample user for testing (password: test123)
INSERT INTO users (name, email, phone, password, qr_code, loyalty_points)
VALUES ('Juan dela Cruz', 'juan@email.com', '09123456789',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'QR-001-JUAN', 450);

-- ── Chat Messages ──
CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  sender ENUM('admin','customer') NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ── Stamp Card ──
ALTER TABLE users ADD COLUMN IF NOT EXISTS stamp_count INT DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS stamp_redeemed TINYINT(1) DEFAULT 0;
