<?php
// auth_functions.php

function register_user($username, $email, $password) {
    global $pdo;
    
    try {
        // Хешируем пароль
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Подготавливаем запрос
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
        
        // Выполняем запрос
        $result = $stmt->execute([$username, $email, $password_hash]);
        
        if ($result) {
            // Автоматически логиним пользователя
            $user_id = $pdo->lastInsertId();
            
            // Начинаем сессию если она не начата
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            
            return true;
        }
        
        return false;
        
    } catch (PDOException $e) {
        // Логируем ошибку для отладки
        error_log("Ошибка регистрации: " . $e->getMessage());
        return false;
    }
}

// Добавляем недостающую функцию для входа
function login_user($email, $password) {
    global $pdo;
    
    try {
        // Находим пользователя по email
        $stmt = $pdo->prepare("SELECT user_id, username, email, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            error_log("Пользователь с email $email не найден");
            return false;
        }
        
        // Проверяем пароль
        if (password_verify($password, $user['password_hash'])) {
            // Начинаем сессию если она не начата
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Устанавливаем данные сессии
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            
            error_log("Успешный вход для пользователя ID: " . $user['user_id']);
            return true;
        } else {
            error_log("Неверный пароль для пользователя: $email");
            return false;
        }
        
    } catch (PDOException $e) {
        error_log("Ошибка при входе: " . $e->getMessage());
        return false;
    }
}

// Функция для выхода
function logout_user() {
    // Очищаем данные сессии
    $_SESSION = array();
    
    // Удаляем куки сессии
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Уничтожаем сессию
    session_destroy();
    
    return true;
}

// Функция проверки авторизации
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Функция получения ID текущего пользователя
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}
?>