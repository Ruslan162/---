<?php
// Подключаем настройки
require_once 'config.php';

// Автоматический вход как админ (без пароля)
if (!isLoggedIn()) {
    $_SESSION['user'] = [
        'id' => 1,
        'name' => 'Администратор',
        'email' => 'admin@astronomy.ru',
        'role' => 'admin',
        'avatar' => 'fa-crown'
    ];
}

// ==================== ОБРАБОТКА ФОРМ ====================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ---- Добавление события ----
    if (isset($_POST['add_event'])) {
        $title = trim($_POST['title']);
        $event_date = $_POST['event_date'];
        $description = trim($_POST['description']);
        $event_type = $_POST['event_type'];
        $location = trim($_POST['location']);
        $image_class = trim($_POST['image_class']) ?: 'fa-star';
        
        $stmt = $pdo->prepare("INSERT INTO events (title, event_date, description, event_type, location, image_class) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $event_date, $description, $event_type, $location, $image_class]);
        
        logAction($pdo, 'Добавление события', "Добавлено: $title");
    }
    
    // ---- Удаление события ----
    if (isset($_POST['delete_event'])) {
        $id = (int)$_POST['event_id'];
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$id]);
        
        logAction($pdo, 'Удаление события', "Удалено событие ID: $id");
    }
    
    // ---- Добавление в галерею ----
    if (isset($_POST['add_gallery'])) {
        $title = trim($_POST['gallery_title']);
        $image_class = trim($_POST['gallery_icon']) ?: 'fa-star';
        $description = trim($_POST['gallery_desc']);
        $category = trim($_POST['gallery_category']) ?: 'Общая';
        
        $stmt = $pdo->prepare("INSERT INTO gallery (title, image_class, description, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $image_class, $description, $category]);
        
        logAction($pdo, 'Добавление в галерею', "Добавлено: $title");
    }
    
    // ---- Удаление из галереи ----
    if (isset($_POST['delete_gallery'])) {
        $id = (int)$_POST['gallery_id'];
        $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
        
        logAction($pdo, 'Удаление из галереи', "Удалён элемент ID: $id");
    }
    
    // ---- Изменение роли пользователя ----
    if (isset($_POST['change_role'])) {
        $userId = (int)$_POST['user_id'];
        $newRole = $_POST['role'];
        
        // Нельзя изменить роль самому себе
        if ($userId != $_SESSION['user']['id']) {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$newRole, $userId]);
            
            logAction($pdo, 'Изменение роли', "Пользователь ID: $userId → $newRole");
        }
    }
    
    // ---- Удаление пользователя ----
    if (isset($_POST['delete_user'])) {
        $userId = (int)$_POST['user_id'];
        
        // Нельзя удалить самого себя
        if ($userId != $_SESSION['user']['id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            logAction($pdo, 'Удаление пользователя', "Удалён пользователь ID: $userId");
        }
    }
    
    // Перенаправляем, чтобы форма не отправилась повторно при обновлении
    header('Location: admin.php');
    exit;
}

// ==================== ПОЛУЧАЕМ ДАННЫЕ ИЗ БД ====================

// Все события (новые сверху)
$events = $pdo->query("SELECT * FROM events ORDER BY event_date DESC")->fetchAll();

// Вся галерея
$gallery = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC")->fetchAll();

// Все пользователи
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Логи (последние 100 записей)
$logs = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 100")->fetchAll();

// Статистика
$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'events' => $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn(),
    'gallery' => $pdo->query("SELECT COUNT(*) FROM gallery")->fetchColumn(),
    'planned' => $pdo->query("SELECT COUNT(*) FROM events WHERE status='planned' AND event_date >= NOW()")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Астрономический клуб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Обёртка */
        .admin-wrapper {
            min-height: 100vh;
            padding: 20px;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Заголовок */
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .admin-title {
            font-size: 28px;
            font-weight: 700;
        }
        
        .admin-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        /* Статистика */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            text-align: center;
            padding: 25px;
        }
        
        .stat-icon {
            font-size: 30px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
        }
        
        .stat-label {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
        }
        
        /* Вкладки */
        .tab-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .tab-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: transparent;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Таблицы */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .admin-table th {
            background: rgba(255, 255, 255, 0.05);
            font-weight: 600;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        
        .admin-table tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        
        /* Формы */
        .admin-form {
            display: grid;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .admin-form input,
        .admin-form select,
        .admin-form textarea {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 12px 16px;
            color: #fff;
            font-size: 14px;
            width: 100%;
            outline: none;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .admin-form input:focus,
        .admin-form select:focus,
        .admin-form textarea:focus {
            border-color: rgba(99, 102, 241, 0.6);
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.15);
        }
        
        .admin-form textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .admin-form select option {
            background: #1a1a3e;
            color: #fff;
        }
        
        /* Кнопки действий */
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 8px;
        }
        
        .btn-danger {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }
        
        .btn-danger:hover {
            background: rgba(239, 68, 68, 0.4);
        }
        
        .actions {
            display: flex;
            gap: 5px;
        }
        
        .section-card {
            margin-bottom: 30px;
        }
        
        .section-card h3 {
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        /* Адаптация для телефонов */
        @media (max-width: 768px) {
            .admin-table {
                font-size: 12px;
            }
            .admin-table th,
            .admin-table td {
                padding: 8px 10px;
            }
            .admin-form {
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="admin-container">
            
            <!-- Заголовок -->
            <div class="admin-header">
                <div>
                    <h1 class="admin-title">
                        <i class="fas fa-crown" style="color: #f59e0b;"></i> Админ-панель
                    </h1>
                    <p style="color: rgba(255, 255, 255, 0.6);">
                        Управление астрономическим клубом «Сириус»
                    </p>
                </div>
                <div class="admin-nav">
                    <a href="index.php" class="btn-glass">
                        <i class="fas fa-home"></i> На сайт
                    </a>
                    <a href="logout.php" class="btn-glass btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Выйти
                    </a>
                </div>
            </div>
            
            <!-- Статистика -->
            <div class="stats-grid">
                <div class="glass-card stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?= $stats['users'] ?></div>
                    <div class="stat-label">Пользователей</div>
                </div>
                <div class="glass-card stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-value"><?= $stats['events'] ?></div>
                    <div class="stat-label">Событий всего</div>
                </div>
                <div class="glass-card stat-card">
                    <div class="stat-icon">🖼️</div>
                    <div class="stat-value"><?= $stats['gallery'] ?></div>
                    <div class="stat-label">В галерее</div>
                </div>
                <div class="glass-card stat-card">
                    <div class="stat-icon">🔭</div>
                    <div class="stat-value"><?= $stats['planned'] ?></div>
                    <div class="stat-label">Предстоящих</div>
                </div>
            </div>
            
            <!-- Кнопки вкладок -->
            <div class="tab-buttons">
                <button class="btn-glass tab-btn active" onclick="showTab('events-tab')">
                    <i class="fas fa-calendar-alt"></i> События
                </button>
                <button class="btn-glass tab-btn" onclick="showTab('gallery-tab')">
                    <i class="fas fa-images"></i> Галерея
                </button>
                <button class="btn-glass tab-btn" onclick="showTab('users-tab')">
                    <i class="fas fa-users"></i> Пользователи
                </button>
                <button class="btn-glass tab-btn" onclick="showTab('logs-tab')">
                    <i class="fas fa-history"></i> Логи
                </button>
            </div>
            
            <!-- ========== ВКЛАДКА: СОБЫТИЯ ========== -->
            <div id="events-tab" class="tab-content active">
                
                <!-- Форма добавления события -->
                <div class="glass-card section-card">
                    <h3><i class="fas fa-plus-circle"></i> Добавить событие</h3>
                    <form method="POST" class="admin-form" style="grid-template-columns: 1fr 1fr;">
                        <input type="text" name="title" placeholder="Название события" required>
                        <input type="datetime-local" name="event_date" required>
                        
                        <select name="event_type" required>
                            <option value="">Тип события</option>
                            <option value="Наблюдение">🔭 Наблюдение</option>
                            <option value="Лекция">📚 Лекция</option>
                            <option value="Выезд">🚗 Выезд</option>
                            <option value="Мастер-класс">🎓 Мастер-класс</option>
                        </select>
                        
                        <input type="text" name="image_class" placeholder="Иконка (fa-star, fa-moon...)" value="fa-star">
                        <input type="text" name="location" placeholder="Место проведения" style="grid-column: 1 / -1;">
                        <textarea name="description" placeholder="Описание события" style="grid-column: 1 / -1;"></textarea>
                        
                        <button type="submit" name="add_event" class="btn-glass btn-primary" style="grid-column: 1 / -1;">
                            <i class="fas fa-plus"></i> Добавить событие
                        </button>
                    </form>
                </div>
                
                <!-- Таблица событий -->
                <div class="glass-card section-card">
                    <h3>Все события</h3>
                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>Дата</th>
                                    <th>Тип</th>
                                    <th>Статус</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td><?= $event['id'] ?></td>
                                        <td><?= htmlspecialchars($event['title']) ?></td>
                                        <td><?= date('d.m.Y H:i', strtotime($event['event_date'])) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $event['event_type'] ?>">
                                                <?= $event['event_type'] ?>
                                            </span>
                                        </td>
                                        <td><?= $event['status'] ?></td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                                <button type="submit" name="delete_event" 
                                                    class="btn-glass btn-sm btn-danger"
                                                    onclick="return confirm('Удалить событие?')">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- ========== ВКЛАДКА: ГАЛЕРЕЯ ========== -->
            <div id="gallery-tab" class="tab-content">
                
                <!-- Форма добавления -->
                <div class="glass-card section-card">
                    <h3><i class="fas fa-plus-circle"></i> Добавить в галерею</h3>
                    <form method="POST" class="admin-form" style="grid-template-columns: 1fr 1fr;">
                        <input type="text" name="gallery_title" placeholder="Название" required>
                        <input type="text" name="gallery_icon" placeholder="Иконка (fa-star, fa-moon...)" value="fa-star">
                        <input type="text" name="gallery_category" placeholder="Категория" style="grid-column: 1 / -1;">
                        <textarea name="gallery_desc" placeholder="Описание" style="grid-column: 1 / -1;"></textarea>
                        
                        <button type="submit" name="add_gallery" class="btn-glass btn-primary" style="grid-column: 1 / -1;">
                            <i class="fas fa-plus"></i> Добавить
                        </button>
                    </form>
                </div>
                
                <!-- Таблица галереи -->
                <div class="glass-card section-card">
                    <h3>Вся галерея</h3>
                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>Категория</th>
                                    <th>Дата</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($gallery as $item): ?>
                                    <tr>
                                        <td><?= $item['id'] ?></td>
                                        <td><?= htmlspecialchars($item['title']) ?></td>
                                        <td><?= htmlspecialchars($item['category']) ?></td>
                                        <td><?= date('d.m.Y', strtotime($item['created_at'])) ?></td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="gallery_id" value="<?= $item['id'] ?>">
                                                <button type="submit" name="delete_gallery" 
                                                    class="btn-glass btn-sm btn-danger"
                                                    onclick="return confirm('Удалить?')">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- ========== ВКЛАДКА: ПОЛЬЗОВАТЕЛИ ========== -->
            <div id="users-tab" class="tab-content">
                <div class="glass-card section-card">
                    <h3>Все пользователи</h3>
                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Имя</th>
                                    <th>Email</th>
                                    <th>Роль</th>
                                    <th>Регистрация</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= $user['id'] ?></td>
                                        <td><?= htmlspecialchars($user['name']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <input type="hidden" name="change_role" value="1">
                                                <select name="role" onchange="this.form.submit()" 
                                                    <?= $user['id'] == $_SESSION['user']['id'] ? 'disabled' : '' ?>
                                                    style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.2); border-radius: 8px; padding: 6px 10px; color: #fff; cursor: pointer;">
                                                    <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>Пользователь</option>
                                                    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Администратор</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td><?= date('d.m.Y', strtotime($user['created_at'])) ?></td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <button type="submit" name="delete_user" 
                                                    class="btn-glass btn-sm btn-danger"
                                                    <?= $user['id'] == $_SESSION['user']['id'] ? 'disabled' : '' ?>
                                                    onclick="return confirm('Удалить пользователя?')">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- ========== ВКЛАДКА: ЛОГИ ========== -->
            <div id="logs-tab" class="tab-content">
                <div class="glass-card section-card">
                    <h3>История действий администраторов</h3>
                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Дата и время</th>
                                    <th>Пользователь</th>
                                    <th>Действие</th>
                                    <th>Детали</th>
                                    <th>IP-адрес</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?= date('d.m.Y H:i:s', strtotime($log['created_at'])) ?></td>
                                        <td><?= htmlspecialchars($log['user_name']) ?></td>
                                        <td><?= htmlspecialchars($log['action']) ?></td>
                                        <td><?= htmlspecialchars($log['details'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Скрипт для переключения вкладок -->
    <script>
        function showTab(tabId) {
            // Скрываем все вкладки
            document.querySelectorAll('.tab-content').forEach(function(tab) {
                tab.classList.remove('active');
            });
            
            // Убираем активный класс у всех кнопок
            document.querySelectorAll('.tab-btn').forEach(function(btn) {
                btn.classList.remove('active');
            });
            
            // Показываем нужную вкладку
            document.getElementById(tabId).classList.add('active');
            
            // Делаем кнопку активной
            event.target.closest('.tab-btn').classList.add('active');
        }
    </script>
</body>
</html>