<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config.php';
require_once 'auth_functions.php';

$error = '';
$success = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']) ? $_POST['terms'] : '';

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Пожалуйста, заполните все поля';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } elseif (!$terms) {
        $error = 'Необходимо принять условия использования';
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);

        if ($stmt->rowCount() > 0) {
            $error = 'Пользователь с таким именем или email уже существует';
        } else {
            if (register_user($username, $email, $password)) {
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'Ошибка регистрации. Пожалуйста, попробуйте позже';
            }
        }
    }
}

$page_title = 'Регистрация | CyberOrient';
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
        /* Стили для страницы регистрации */
        .register-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .register-hero {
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
        
        .register-section {
            flex: 1;
            padding: 3rem 0;
            background-color: var(--bg-light);
        }
        
        .register-container {
            max-width: 480px;
            margin: 0 auto;
        }
        
        .register-card {
            background-color: var(--bg-white);
            border-radius: 1rem;
            padding: 2.5rem;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            border-top: 4px solid var(--primary);
            position: relative;
            overflow: hidden;
        }
        
        .register-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary);
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .register-header h2 {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            color: var(--text-muted);
            font-size: 1rem;
        }
        
        .form-group input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 82, 130, 0.1);
        }
        
        .password-hint {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: var(--primary);
        }
        
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background-color: var(--border-light);
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            background-color: var(--primary);
            transition: width 0.3s ease;
            border-radius: 2px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin: 1.5rem 0;
        }
        
        .checkbox-group input[type="checkbox"] {
            margin-top: 0.25rem;
            accent-color: var(--primary);
        }
        
        .checkbox-group label {
            font-size: 0.875rem;
            color: var(--text-muted);
            line-height: 1.4;
        }
        
        .checkbox-group a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .checkbox-group a:hover {
            text-decoration: underline;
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
        }
        
        .auth-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-links a:hover {
            text-decoration: underline;
        }
        
        .benefits-list {
            background-color: rgba(44, 82, 130, 0.03);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 3px solid var(--primary);
        }
        
        .benefits-list h4 {
            color: var(--primary-dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .benefits-list ul {
            list-style: none;
            padding: 0;
        }
        
        .benefits-list li {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .benefits-list li i {
            color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .register-card {
                padding: 2rem 1.5rem;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .hero-image {
                max-width: 300px;
            }
        }
    </style>
</head>
<body class="register-page">
    <?php include 'header.php'; ?>

    <!-- Hero Section with Image -->
    <section class="register-hero">
        <div class="container">
            <div class="hero-image">
                <!-- Изображение будет добавлено позже -->
                <div style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); height: 250px; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="hero-image-caption">
                    Начни свой путь к киберспортивной карьере с CyberOrient
                </div>
            </div>
            
            <div class="hero-content">
                <h1>Присоединяйтесь к сообществу</h1>
                <p>Создайте аккаунт, чтобы получить доступ ко всем возможностям платформы</p>
            </div>
        </div>
    </section>

    <!-- Registration Form Section -->
    <section class="register-section">
        <div class="container register-container">
            <div class="register-card">
                <div class="register-header">
                    <h2>Создание аккаунта</h2>
                    <p>Заполните форму ниже, чтобы зарегистрироваться</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert error" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert success" style="margin-bottom: 1.5rem;">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="register-form">
                    <div class="form-group">
                        <label for="username" style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-user" style="color: var(--primary);"></i>
                            Имя пользователя
                        </label>
                        <input type="text" id="username" name="username" 
                               value="<?= htmlspecialchars($username) ?>" 
                               placeholder="Введите ваше имя пользователя" 
                               required
                               style="padding-left: 2.5rem;">
                        <div class="password-hint">
                            <i class="fas fa-info-circle"></i>
                            От 3 до 20 символов
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email" style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-envelope" style="color: var(--primary);"></i>
                            Email адрес
                        </label>
                        <input type="email" id="email" name="email" 
                               value="<?= htmlspecialchars($email) ?>" 
                               placeholder="Введите ваш email" 
                               required
                               style="padding-left: 2.5rem;">
                    </div>

                    <div class="form-group">
                        <label for="password" style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-lock" style="color: var(--primary);"></i>
                            Пароль
                        </label>
                        <input type="password" id="password" name="password" 
                               placeholder="Введите пароль" 
                               required
                               style="padding-left: 2.5rem;">
                        <div class="password-hint">
                            <i class="fas fa-shield-alt"></i>
                            Минимум 6 символов
                        </div>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="password-strength-bar"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-lock" style="color: var(--primary);"></i>
                            Подтверждение пароля
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="Повторите пароль" 
                               required
                               style="padding-left: 2.5rem;">
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            Я согласен с <a href="terms.php" style="color: var(--primary);">условиями использования</a> 
                            и <a href="privacy.php" style="color: var(--primary);">политикой конфиденциальности</a>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;">
                        <i class="fas fa-user-plus"></i> Зарегистрироваться
                    </button>
                </form>

                <div class="auth-links">
                    <p>Уже есть аккаунт? <a href="login.php">Войдите</a></p>
                </div>
                
                <!-- Benefits section -->
                <div class="benefits-list">
                    <h4><i class="fas fa-star"></i> Преимущества регистрации:</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Полный доступ к 7 профессиональным тестам</li>
                        <li><i class="fas fa-check"></i> Возможность играть в когнитивные мини-игры</li>
                        <li><i class="fas fa-check"></i> Персональные рекомендации по киберспорту</li>
                        <li><i class="fas fa-check"></i> Отслеживание прогресса и статистика</li>
                        <li><i class="fas fa-check"></i> Сохранение всех результатов тестов</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const passwordStrengthBar = document.getElementById('password-strength-bar');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            // Функция проверки сложности пароля
            function checkPasswordStrength(password) {
                let strength = 0;
                
                if (password.length >= 6) strength += 25;
                if (password.length >= 8) strength += 25;
                if (/[A-Z]/.test(password)) strength += 25;
                if (/[0-9]/.test(password)) strength += 25;
                if (/[^A-Za-z0-9]/.test(password)) strength += 25;
                
                return Math.min(strength, 100);
            }
            
            // Обновление индикатора сложности пароля
            passwordInput.addEventListener('input', function() {
                const strength = checkPasswordStrength(this.value);
                passwordStrengthBar.style.width = strength + '%';
                
                // Цвет индикатора в зависимости от силы
                if (strength < 33) {
                    passwordStrengthBar.style.backgroundColor = '#ef4444'; // red
                } else if (strength < 66) {
                    passwordStrengthBar.style.backgroundColor = '#f59e0b'; // orange
                } else {
                    passwordStrengthBar.style.backgroundColor = '#10b981'; // green
                }
            });
            
            // Валидация совпадения паролей
            function validatePasswords() {
                const password = passwordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (confirmPassword && password !== confirmPassword) {
                    confirmPasswordInput.style.borderColor = '#ef4444';
                    confirmPasswordInput.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                } else if (confirmPassword) {
                    confirmPasswordInput.style.borderColor = '#10b981';
                    confirmPasswordInput.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.1)';
                } else {
                    confirmPasswordInput.style.borderColor = '';
                    confirmPasswordInput.style.boxShadow = '';
                }
            }
            
            passwordInput.addEventListener('input', validatePasswords);
            confirmPasswordInput.addEventListener('input', validatePasswords);
            
            // Валидация формы
            const form = document.getElementById('register-form');
            form.addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                const terms = document.getElementById('terms').checked;
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Пароли не совпадают');
                    return;
                }
                
                if (!terms) {
                    e.preventDefault();
                    alert('Необходимо принять условия использования');
                    return;
                }
                
                // Показываем индикатор загрузки
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Регистрация...';
                submitBtn.disabled = true;
            });
            
            // Анимация для полей формы
            const inputs = form.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'translateY(-2px)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>