CREATE DATABASE IF NOT EXISTS astronomy_club CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE astronomy_club;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    avatar VARCHAR(50) DEFAULT 'fa-user-astronaut',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO users (name, email, password, role, avatar) VALUES
('Главный Администратор', 'admin@astronomy.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'fa-crown')
ON DUPLICATE KEY UPDATE name = VALUES(name);

CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    event_date DATETIME NOT NULL,
    description TEXT,
    event_type ENUM('Наблюдение', 'Лекция', 'Выезд', 'Мастер-класс') NOT NULL,
    location VARCHAR(200),
    max_participants INT DEFAULT 0,
    image_class VARCHAR(50) DEFAULT 'fa-star',
    status ENUM('planned', 'completed', 'cancelled') DEFAULT 'planned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO events (title, event_date, description, event_type, location, image_class, status) VALUES
('Наблюдение полной Луны', '2026-06-15 21:00:00', 'Приглашаем всех желающих на наблюдение полной Луны в телескопы клуба.', 'Наблюдение', 'Обсерватория клуба, ул. Звездная, 15', 'fa-moon', 'planned'),
('Лекция "Черные дыры: мифы и реальность"', '2026-06-20 18:00:00', 'Научно-популярная лекция о природе черных дыр.', 'Лекция', 'Планетарий, ул. Космическая, 7', 'fa-circle', 'planned'),
('Звездный вечер в горах', '2026-07-05 22:00:00', 'Выездное мероприятие для наблюдения звездного неба.', 'Выезд', 'Горная обсерватория "Пик Звезд"', 'fa-mountain', 'planned'),
('Мастер-класс по астрофотографии', '2026-07-12 19:00:00', 'Практическое занятие по съемке звездного неба.', 'Мастер-класс', 'Учебный класс клуба', 'fa-camera', 'planned'),
('Наблюдение парада планет', '2026-07-28 21:30:00', 'Уникальная возможность увидеть парад планет!', 'Наблюдение', 'Обсерватория клуба, ул. Звездная, 15', 'fa-globe', 'planned');

CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    image_class VARCHAR(50) NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'Общая',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO gallery (title, image_class, description, category) VALUES
('Туманность Ориона', 'fa-galactic-republic', 'Снимок туманности Ориона, сделанный участниками клуба.', 'Туманности'),
('Галактика Андромеды', 'fa-galactic-senate', 'Фотография галактики Андромеды через любительский телескоп.', 'Галактики'),
('Лунное затмение 2025', 'fa-moon', 'Полное лунное затмение, наблюдавшееся членами клуба.', 'Затмения'),
('Млечный Путь', 'fa-star', 'Панорама Млечного Пути.', 'Звезды'),
('Юпитер и спутники', 'fa-jedi', 'Детальный снимок Юпитера.', 'Планеты');

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    user_name VARCHAR(100) NOT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS club_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    info_key VARCHAR(50) UNIQUE NOT NULL,
    info_value TEXT
) ENGINE=InnoDB;

INSERT INTO club_info (info_key, info_value) VALUES
('club_name', 'Сириус'),
('club_description', 'Астрономический клуб «Сириус» объединяет любителей астрономии с 2015 года. Мы проводим регулярные наблюдения, лекции, выезды и мастер-классы.'),
('address', 'г. Москва, ул. Звездная, 15, Обсерватория'),
('phone', '+7 (495) 123-45-67'),
('email', 'sirius@astronomy-club.ru'),
('founding_year', '2015');