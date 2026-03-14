-- ============================================================
-- Business Listing & Rating System - Database Setup
-- ============================================================

CREATE DATABASE IF NOT EXISTS `business_listing`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `business_listing`;

-- ------------------------------------------------------------
-- Table: businesses
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `businesses` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `address`    VARCHAR(255) NOT NULL,
  `phone`      VARCHAR(20)  NOT NULL,
  `email`      VARCHAR(100) NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: ratings
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ratings` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `business_id` INT(11)      NOT NULL,
  `name`        VARCHAR(100) NOT NULL,
  `email`       VARCHAR(100) NOT NULL,
  `phone`       VARCHAR(20)  NOT NULL,
  `rating`      DECIMAL(3,1) NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_ratings_business` (`business_id`),
  CONSTRAINT `fk_ratings_business`
    FOREIGN KEY (`business_id`)
    REFERENCES `businesses` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Sample Data
-- ------------------------------------------------------------
INSERT INTO `businesses` (`name`, `address`, `phone`, `email`, `created_at`) VALUES
('The Tech Hub',       '12 MG Road, Pune, MH 411001',         '9876543210', 'info@techhub.com',     NOW()),
('Green Leaf Cafe',    '45 FC Road, Shivajinagar, Pune 411004','9823456789', 'hello@greenleaf.com',  NOW()),
('Horizon Real Estate','78 Baner Road, Baner, Pune 411045',    '9900112233', 'contact@horizonre.com',NOW());

INSERT INTO `ratings` (`business_id`, `name`, `email`, `phone`, `rating`, `created_at`) VALUES
(1, 'Aarav Shah',   'aarav@example.com',  '9811223344', 4.5, NOW()),
(1, 'Priya Mehta',  'priya@example.com',  '9822334455', 3.5, NOW()),
(2, 'Rohan Desai',  'rohan@example.com',  '9833445566', 5.0, NOW()),
(3, 'Sneha Patil',  'sneha@example.com',  '9844556677', 4.0, NOW());
