<?php require_once 'config.php'; 

// Получаем ближайшие события
$events = $pdo->query("SELECT * FROM events WHERE status = 'planned' AND event_date >= NOW() ORDER BY event_date ASC LIMIT 6")->fetchAll();

// Получаем галерею
$gallery = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC LIMIT 6")->fetchAll();

// Получаем информацию о клубе
$clubInfo = $pdo->query("SELECT * FROM club_info")->fetchAll();
$clubInfo = array_column($clubInfo, 'info_value', 'info_key');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($clubInfo['club_name']) ?> - Астрономический клуб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Навигация -->
    <nav class="glass-nav">
        <div class="nav-left">
            <div class="logo">
                <i class="fas fa-globe logo-icon"></i>
                <span class="logo-text"><?= htmlspecialchars($clubInfo['club_name']) ?></span>
            </div>
        </div>
        <div class="nav-center">
            <a href="#home" class="nav-link active">Главная</a>
            <a href="#events" class="nav-link">События</a>
            <a href="#gallery" class="nav-link">Галерея</a>
            <a href="#about" class="nav-link">О клубе</a>
        </div>
        <div class="nav-right">
            <?php if (isLoggedIn()): ?>
                <div class="user-menu">
                    <span class="welcome-text">
                        <i class="fas <?= htmlspecialchars($_SESSION['user']['avatar'] ?? 'fa-user') ?>"></i>
                        <?= htmlspecialchars($_SESSION['user']['name']) ?>
                    </span>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="btn-glass btn-admin">
                            <i class="fas fa-crown"></i> Панель
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn-glass btn-logout">Выйти</a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn-glass">Вход</a>
                <a href="register.php" class="btn-glass btn-primary">Регистрация</a>
            <?php endif; ?>
        </div>
        <button class="mobile-menu-btn">
            <i class="fas fa-bars"></i>
        </button>
    </nav>

    <!-- Hero секция -->
    <header id="home" class="hero">
        <div class="stars-background"></div>
        <div class="hero-content glass-card">
            <div class="hero-icon">
                <i class="fas fa-globe fa-spin-pulse"></i>
            </div>
            <h1 class="hero-title">Добро пожаловать в «<?= htmlspecialchars($clubInfo['club_name']) ?>»</h1>
            <p class="hero-subtitle"><?= htmlspecialchars($clubInfo['club_description']) ?></p>
            <div class="hero-buttons">
                <a href="#events" class="btn-glass btn-primary">
                    <i class="fas fa-calendar-alt"></i> Ближайшие события
                </a>
                <a href="#about" class="btn-glass">
                    <i class="fas fa-info-circle"></i> О клубе
                </a>
            </div>
        </div>
        <div class="scroll-indicator">
            <i class="fas fa-chevron-down"></i>
        </div>
    </header>

    <!-- Секция событий -->
    <section id="events" class="section">
        <div class="section-header">
            <h2 class="section-title">Ближайшие события</h2>
            <p class="section-description">Присоединяйтесь к нашим наблюдениям, лекциям и выездам</p>
        </div>
        <div class="cards-grid">
            <?php foreach ($events as $event): ?>
                <div class="glass-card event-card">
                    <div class="card-icon">
                        <i class="fas <?= htmlspecialchars($event['image_class']) ?>"></i>
                    </div>
                    <div class="card-content">
                        <span class="badge badge-<?= $event['event_type'] ?>">
                            <?= htmlspecialchars($event['event_type']) ?>
                        </span>
                        <h3 class="card-title"><?= htmlspecialchars($event['title']) ?></h3>
                        <div class="card-date">
                            <i class="far fa-calendar-alt"></i>
                            <?= date('d.m.Y', strtotime($event['event_date'])) ?>
                        </div>
                        <div class="card-time">
                            <i class="far fa-clock"></i>
                            <?= date('H:i', strtotime($event['event_date'])) ?>
                        </div>
                        <p class="card-description"><?= htmlspecialchars($event['description']) ?></p>
                        <div class="card-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($event['location']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Секция галереи -->
    <section id="gallery" class="section section-dark">
        <div class="section-header">
            <h2 class="section-title">Галерея космоса</h2>
            <p class="section-description">Удивительные снимки, сделанные нашими участниками</p>
        </div>
        <div class="cards-grid">
            <?php foreach ($gallery as $item): ?>
                <div class="glass-card gallery-card">
                    <div class="gallery-icon-wrapper">
                        <i class="fas <?= htmlspecialchars($item['image_class']) ?>"></i>
                    </div>
                    <h3><?= htmlspecialchars($item['title']) ?></h3>
                    <p><?= htmlspecialchars($item['description']) ?></p>
                    <span class="badge"><?= htmlspecialchars($item['category']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Секция "О клубе" -->
    <section id="about" class="section">
        <div class="section-header">
            <h2 class="section-title">О клубе «<?= htmlspecialchars($clubInfo['club_name']) ?>»</h2>
        </div>
        <div class="about-grid">
            <div class="glass-card about-card">
                <i class="fas fa-book-open about-icon"></i>
                <h3>Наша миссия</h3>
                <p><?= htmlspecialchars($clubInfo['club_description']) ?></p>
            </div>
            <div class="glass-card about-card">
                <i class="fas fa-history about-icon"></i>
                <h3>История</h3>
                <p>Клуб основан в <?= htmlspecialchars($clubInfo['founding_year']) ?> году группой энтузиастов-астрономов. За эти годы мы провели сотни наблюдений и воспитали новое поколение любителей космоса.</p>
            </div>
            <div class="glass-card about-card">
                <i class="fas fa-telescope about-icon"></i>
                <h3>Оборудование</h3>
                <p>В нашем распоряжении несколько мощных телескопов, включая 200-мм рефлектор и 100-мм рефрактор, а также фотооборудование для астрофотографии.</p>
            </div>
            <div class="glass-card about-card">
                <i class="fas fa-users about-icon"></i>
                <h3>Сообщество</h3>
                <p>Мы объединяем более 100 активных участников - от новичков до опытных астрономов-любителей.</p>
            </div>
        </div>
    </section>

    <!-- Секция контактов -->
    <section class="section section-dark">
        <div class="section-header">
            <h2 class="section-title">Контакты</h2>
        </div>
        <div class="glass-card contact-card">
            <div class="contact-info">
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <strong>Адрес</strong>
                        <p><?= htmlspecialchars($clubInfo['address']) ?></p>
                    </div>
                </div>
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <div>
                        <strong>Телефон</strong>
                        <p><?= htmlspecialchars($clubInfo['phone']) ?></p>
                    </div>
                </div>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <strong>Email</strong>
                        <p><?= htmlspecialchars($clubInfo['email']) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Футер -->
    <footer class="glass-footer">
        <p>© <?= date('Y') ?> Астрономический клуб «<?= htmlspecialchars($clubInfo['club_name']) ?>». Все права защищены.</p>
        <p>Сделано с <i class="fas fa-heart heart-icon"></i> для любителей космоса</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>