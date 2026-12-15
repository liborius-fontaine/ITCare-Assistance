-- La base est créée et sélectionnée par install.php selon config/database.local.php.

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'technician', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    type VARCHAR(80) NOT NULL,
    brand VARCHAR(100) DEFAULT NULL,
    model VARCHAR(100) DEFAULT NULL,
    serial_number VARCHAR(150) UNIQUE DEFAULT NULL,
    purchase_date DATE DEFAULT NULL,
    status ENUM('fonctionnel', 'en_maintenance', 'hors_service') NOT NULL DEFAULT 'fonctionnel',
    user_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_assets_user (user_id),
    CONSTRAINT fk_assets_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('basse','normale','haute','critique') NOT NULL DEFAULT 'normale',
    status ENUM('nouveau','en_attente','en_cours','resolu','ferme') NOT NULL DEFAULT 'nouveau',
    user_id INT DEFAULT NULL,
    asset_id INT DEFAULT NULL,
    technician_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ticket_status (status),
    INDEX idx_ticket_priority (priority),
    INDEX idx_ticket_user (user_id),
    INDEX idx_ticket_technician (technician_id),
    CONSTRAINT fk_tickets_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_asset FOREIGN KEY (asset_id)
      REFERENCES assets(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_technician FOREIGN KEY (technician_id)
      REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_categories (
    ticket_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (ticket_id, category_id),
    CONSTRAINT fk_tc_ticket FOREIGN KEY (ticket_id)
      REFERENCES tickets(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tc_category FOREIGN KEY (category_id)
      REFERENCES categories(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interventions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    technician_id INT DEFAULT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_intervention_ticket (ticket_id),
    CONSTRAINT fk_intervention_ticket FOREIGN KEY (ticket_id)
      REFERENCES tickets(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_intervention_technician FOREIGN KEY (technician_id)
      REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name, description) VALUES
('Matériel informatique', 'Pannes et problèmes matériels'),
('Réseau et Internet', 'Problèmes de connexion et de réseau'),
('Logiciels', 'Problèmes liés aux applications'),
('Système d’exploitation', 'Problèmes Windows, Linux ou autres'),
('Périphériques', 'Problèmes d’imprimantes et accessoires'),
('Sécurité informatique', 'Incidents liés à la sécurité informatique');
