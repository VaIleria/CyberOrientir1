<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config.php';
require_once 'auth_functions.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        if (login_user($email, $password)) {
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Неверный email или пароль';
        }
    }
}

$page_title = 'Вход | CyberOrient';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Стили для страницы входа */
        .login-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .login-hero {
            background: linear-gradient(135deg, 
                rgba(44, 82, 130, 0.1) 0%, 
                rgba(26, 54, 93, 0.1) 50%, 
                rgba(235, 248, 255, 0.1) 100%);
            padding: 3rem 0;
            text-align: center;
            border-bottom: 2px solid var(--primary-light);
        }
        
        .hero-image {
            max-width: 400px;
            margin: 0 auto 2rem;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 3px solid var(--primary-light);
        }
        
        .hero-image img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .hero-image:hover img {
            transform: scale(1.05);
        }
        
        .hero-image-caption {
            padding: 1rem;
            background-color: rgba(44, 82, 130, 0.05);
            font-size: 0.875rem;
            color: var(--primary-dark);
            font-style: italic;
        }
        
        .hero-content h1 {
            font-size: 2.5rem;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }
        
        .hero-content p {
            font-size: 1.125rem;
            color: var(--text-muted);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .login-section {
            flex: 1;
            padding: 3rem 0;
            background-color: var(--bg-light);
        }
        
        .login-container {
            max-width: 480px;
            margin: 0 auto;
        }
        
        .login-card {
            background-color: var(--bg-white);
            border-radius: 1rem;
            padding: 2.5rem;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            border-top: 4px solid var(--primary);
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header h2 {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            color: var(--text-muted);
            font-size: 1rem;
        }
        
        .form-group input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 82, 130, 0.1);
        }
        
        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .form-group label i {
            color: var(--primary);
            width: 16px;
        }
        
        .form-group input {
            padding-left: 2.5rem;
        }
        
        .remember-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1rem 0 1.5rem;
        }
        
        .remember-checkbox {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .remember-checkbox input[type="checkbox"] {
            accent-color: var(--primary);
        }
        
        .remember-checkbox label {
            font-size: 0.875rem;
            color: var(--text-muted);
            cursor: pointer;
        }
        
        .forgot-password {
            font-size: 0.875rem;
            color: var(--primary);
            text-decoration: none;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        .btn-primary {
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .auth-links {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-light);
        }
        
        .auth-links p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .auth-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-links a:hover {
            text-decoration: underline;
        }
        
        .welcome-back {
            background-color: rgba(44, 82, 130, 0.03);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 3px solid var(--primary);
        }
        
        .welcome-back h4 {
            color: var(--primary-dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .welcome-back ul {
            list-style: none;
            padding: 0;
        }
        
        .welcome-back li {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .welcome-back li i {
            color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .login-card {
                padding: 2rem 1.5rem;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .hero-image {
                max-width: 300px;
            }
            
            .remember-group {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body class="login-page">
    <?php include 'header.php'; ?>

    <!-- Hero Section with Image -->
    <section class="login-hero">
        <div class="container">
            <div class="hero-image">
                <!-- Изображение будет добавлено позже -->
                <div style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); height: 250px; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="hero-image-caption">
                    С возвращением! Продолжи свой путь к киберспортивной карьере
                </div>
            </div>
            
            <div class="hero-content">
                <h1>С возвращением!</h1>
                <p>Войдите в свой аккаунт, чтобы продолжить работу с платформой</p>
            </div>
        </div>
    </section>

    <!-- Login Form Section -->
    <section class="login-section">
        <div class="container login-container">
            <div class="login-card">
                <div class="login-header">
                    <h2>Вход в систему</h2>
                    <p>Введите ваши учетные данные для входа</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert error" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="login-form">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>
                            Email адрес
                        </label>
                        <input type="email" id="email" name="email" 
                               value="<?= htmlspecialchars($email) ?>" 
                               placeholder="Введите ваш email" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            Пароль
                        </label>
                        <input type="password" id="password" name="password" 
                               placeholder="Введите ваш пароль" 
                               required>
                    </div>

                    <div class="remember-group">
                        <div class="remember-checkbox">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Запомнить меня</label>
                        </div>
                        
                        <a href="forgot-password.php" class="forgot-password">
                            <i class="fas fa-question-circle"></i> Забыли пароль?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Войти
                    </button>
                </form>

                <div class="auth-links">
                    <p>Нет аккаунта? <a href="register.php">Зарегистрируйтесь</a></p>
                    <p><a href="index.php"><i class="fas fa-arrow-left"></i> Вернуться на главную</a></p>
                </div>
                
                <!-- Welcome back section -->
                <div class="welcome-back">
                    <h4><i class="fas fa-rocket"></i> После входа вы сможете:</h4>
                    <ul>
                        <li><i class="fas fa-play-circle"></i> Продолжить прохождение тестов</li>
                        <li><i class="fas fa-chart-line"></i> Просмотреть свою статистику</li>
                        <li><i class="fas fa-gamepad"></i> Играть в когнитивные мини-игры</li>
                        <li><i class="fas fa-bullseye"></i> Получить новые рекомендации</li>
                        <li><i class="fas fa-trophy"></i> Отслеживать свой прогресс</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('login-form');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            
            // Проверка сохраненных данных
            if (localStorage.getItem('rememberLogin') === 'true') {
                const savedEmail = localStorage.getItem('loginEmail');
                const savedRemember = localStorage.getItem('rememberLogin');
                
                if (savedEmail) {
                    emailInput.value = savedEmail;
                }
                if (savedRemember === 'true') {
                    document.getElementById('remember').checked = true;
                }
            }
            
            // Валидация формы
            form.addEventListener('submit', function(e) {
                const email = emailInput.value.trim();
                const password = passwordInput.value;
                const remember = document.getElementById('remember').checked;
                
                if (!email || !password) {
                    e.preventDefault();
                    alert('Пожалуйста, заполните все поля');
                    return;
                }
                
                // Сохранение данных если выбрано "Запомнить меня"
                if (remember) {
                    localStorage.setItem('loginEmail', email);
                    localStorage.setItem('rememberLogin', 'true');
                } else {
                    localStorage.removeItem('loginEmail');
                    localStorage.removeItem('rememberLogin');
                }
                
                // Показываем индикатор загрузки
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Вход...';
                submitBtn.disabled = true;
            });
            
            // Анимация для полей формы
            const inputs = form.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 12px rgba(44, 82, 130, 0.1)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '';
                });
            });
            
            // Показать/скрыть пароль (опционально)
            const passwordWrapper = passwordInput.parentElement;
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
            toggleBtn.style.position = 'absolute';
            toggleBtn.style.right = '1rem';
            toggleBtn.style.top = '2.5rem';
            toggleBtn.style.background = 'none';
            toggleBtn.style.border = 'none';
            toggleBtn.style.color = 'var(--text-muted)';
            toggleBtn.style.cursor = 'pointer';
            toggleBtn.style.zIndex = '10';
            
            passwordWrapper.style.position = 'relative';
            passwordWrapper.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        });
    </script>
</body>
</html>