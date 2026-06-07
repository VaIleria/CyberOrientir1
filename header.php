<?php
// Начать сессию, если она еще не начата
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Установить тему по умолчанию, если она не установлена
if (!isset($_COOKIE['theme'])) {
    setcookie('theme', 'light', time() + (86400 * 30), "/"); // 30 дней
}

// Получить текущую тему
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';

// Установить заголовок страницы по умолчанию
if (!isset($pageTitle)) {
    $pageTitle = 'CyberOrientir';
}
?>
<!DOCTYPE html>
<html lang="ru" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Найди своё призвание в киберспорте с CyberOrientir">

    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Favicon -->
    <link rel="icon" href="assets/images/favicon.ico">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="logo">
                <a href="index.php">
                    <span class="logo-glow"></span>
                    <span class="logo-text">CyberOrientir</span>
                </a>
            </div>

            <nav class="main-nav">
                <ul>
                    <li><a href="index.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">Главная</a></li>
                    <li><a href="tests.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'tests.php') ? 'active' : ''; ?>">Тесты и мини-игры</a></li>
                    <li><a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">Панель управления</a></li>
                </ul>
            </nav>

            <div class="header-actions">
                <!-- Кнопка переключения темы -->
                <button id="theme-toggle" class="theme-toggle" aria-label="Переключить тему">
                    <i class="fas <?php echo ($theme === 'dark') ? 'fa-sun' : 'fa-moon'; ?>"></i>
                </button>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <!-- Пользователь вошел в систему -->
                    <a href="dashboard.php" class="btn btn-ghost">Мой аккаунт</a>
                    <a href="logout.php?action=logout" class="btn btn-primary">Выйти</a>
                <?php else: ?>
                    <!-- Пользователь не вошел в систему -->
                    <a href="login.php?action=login" class="btn btn-ghost">Войти</a>
                    <a href="register.php?action=register" class="btn btn-primary">Зарегистрироваться</a>
                <?php endif; ?>

                <!-- Кнопка переключения мобильного меню -->
                <button id="mobile-menu-toggle" class="mobile-menu-toggle" aria-label="Переключить мобильное меню">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Мобильное меню (скрыто по умолчанию) -->
        <div id="mobile-menu" class="mobile-menu">
            <div class="container">
                <nav>
                    <ul>
                        <li><a href="index.php">Главная</a></li>
                        <li><a href="tests.php">Тесты</a></li>
                        <li><a href="dashboard.php">Панель управления</a></li>
                    </ul>
                </nav>
                <div class="mobile-actions">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="dashboard.php" class="btn btn-ghost btn-block">Мой аккаунт</a>
                        <a href="logout.php?action=logout" class="btn btn-primary btn-block">Выйти</a>
                    <?php else: ?>
                        <a href="login.php?action=login" class="btn btn-ghost btn-block">Войти</a>
                        <a href="register.php?action=register" class="btn btn-primary btn-block">Зарегистрироваться</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main>