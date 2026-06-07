<?php
// team_sync.php - Игра "Командное взаимодействие"
// Проверяем авторизацию пользователя
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Если пользователь не авторизован, перенаправляем на страницу входа
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Устанавливаем заголовок страницы
$page_title = "Командное взаимодействие - CyberOrient";

// Подключаем конфигурацию базы данных
require_once '../config.php';

// Получаем статистику пользователя для этой игры
$userStats = [];
try {
    // Проверяем наличие таблицы и столбца game_type
    $checkTable = $pdo->query("SHOW TABLES LIKE 'team_sync_results'");
    
    if ($checkTable->rowCount() > 0) {
        // Получаем статистику пользователя для игры "team_sync"
        $stmt = $pdo->prepare("
            SELECT 
                MAX(score) as high_score,
                AVG(sync_score) as avg_sync,
                AVG(accuracy) as avg_accuracy,
                COUNT(*) as total_plays,
                MAX(created_at) as last_play
            FROM team_sync_results 
            WHERE user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Игнорируем ошибки при получении статистики
    error_log("Team sync game stats error: " . $e->getMessage());
}

// Если статистики нет, инициализируем пустой массив
if (!$userStats) {
    $userStats = [
        'high_score' => 0,
        'avg_sync' => 0,
        'avg_accuracy' => 0,
        'total_plays' => 0,
        'last_play' => null
    ];
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Основные стили для страницы игры */
        .game-page {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--bg-light) 0%, #f0fdf4 100%);
        }
        
        .game-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .game-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid rgba(34, 197, 94, 0.2);
        }
        
        .game-header h1 {
            font-size: 2.5rem;
            color: #15803d;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }
        
        .game-header p {
            color: var(--text-muted);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Стили для статистики пользователя */
        .user-stats {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(220, 252, 231, 0.3) 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #dcfce7;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.1);
        }
        
        .user-stats h3 {
            color: #15803d;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }
        
        .stat-item {
            background: white;
            padding: 1rem;
            border-radius: 0.75rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border: 1px solid #dcfce7;
        }
        
        .stat-label {
            display: block;
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
            color: #16a34a;
        }
        
        /* Стили для игровой области */
        .game-area-wrapper {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            border: 2px solid #dcfce7;
            margin-bottom: 2rem;
        }
        
        /* Управление и статистика игры */
        .game-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: #dcfce7;
            border-radius: 0.75rem;
        }
        
        .game-info {
            display: flex;
            gap: 2rem;
        }
        
        .game-info-item {
            text-align: center;
        }
        
        .game-info-label {
            display: block;
            font-size: 0.875rem;
            color: #15803d;
            margin-bottom: 0.25rem;
        }
        
        .game-info-value {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
            color: #16a34a;
        }
        
        /* Основная игровая область */
        .game-main-area {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 900px) {
            .game-main-area {
                grid-template-columns: 1fr;
            }
        }
        
        /* Игровое поле */
        .game-field {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            min-height: 500px;
            position: relative;
            overflow: hidden;
            border: 3px solid #16a34a;
        }
        
        /* Панель бота */
        .bot-panel {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            border: 2px solid #cbd5e1;
        }
        
        .bot-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .bot-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        .bot-info h4 {
            color: #15803d;
            margin-bottom: 0.25rem;
        }
        
        .bot-info p {
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        /* Задачи бота */
        .bot-tasks {
            margin-top: 1.5rem;
        }
        
        .bot-tasks h5 {
            color: #15803d;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .task-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .task-item {
            background: white;
            padding: 1rem;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        
        .task-item.active {
            border-color: #16a34a;
            background: #dcfce7;
            animation: pulse 2s infinite;
        }
        
        .task-item.completed {
            border-color: #cbd5e1;
            background: #f8fafc;
            opacity: 0.7;
        }
        
        .task-content {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .task-icon {
            width: 32px;
            height: 32px;
            background: #16a34a;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .task-text {
            flex: 1;
        }
        
        .task-text h6 {
            color: #1e293b;
            margin-bottom: 0.25rem;
            font-size: 0.875rem;
        }
        
        .task-text p {
            color: var(--text-muted);
            font-size: 0.75rem;
            margin: 0;
        }
        
        /* Элементы игрового поля */
        .game-element {
            position: absolute;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        
        .element-icon {
            width: 50px;
            height: 50px;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .element-label {
            background: white;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            color: #1e293b;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        
        /* Таймер синхронизации */
        .sync-timer {
            text-align: center;
            margin: 1rem 0;
            padding: 1rem;
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-radius: 0.75rem;
            border: 2px solid #f59e0b;
        }
        
        .sync-timer h5 {
            color: #d97706;
            margin-bottom: 0.5rem;
        }
        
        .timer-display {
            font-size: 2rem;
            font-weight: 700;
            color: #d97706;
        }
        
        /* Индикатор синхронизации */
        .sync-indicator {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 1rem;
        }
        
        .sync-fill {
            height: 100%;
            background: linear-gradient(90deg, #16a34a, #22c55e);
            width: 0%;
            transition: width 0.5s ease;
        }
        
        /* Кнопки */
        .btn-game {
            padding: 0.75rem 2rem;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-start {
            background: linear-gradient(135deg, #16a34a, #15803d);
            color: white;
        }
        
        .btn-start:hover {
            background: linear-gradient(135deg, #15803d, #166534);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(34, 197, 94, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: #16a34a;
            border: 2px solid #16a34a;
        }
        
        .btn-secondary:hover {
            background: #dcfce7;
            transform: translateY(-2px);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        /* Сообщение о результате */
        .result-message {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
            z-index: 1000;
            display: none;
            border: 3px solid #16a34a;
            max-width: 500px;
            width: 90%;
        }
        
        .result-message.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        .result-message h3 {
            color: #15803d;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        
        .score-display {
            font-size: 3rem;
            font-weight: 700;
            color: #16a34a;
            margin: 1.5rem 0;
        }
        
        .result-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin: 1.5rem 0;
        }
        
        .result-stat {
            padding: 0.75rem;
            background: #dcfce7;
            border-radius: 0.5rem;
        }
        
        .result-stat-label {
            font-size: 0.875rem;
            color: #15803d;
            margin-bottom: 0.25rem;
        }
        
        .result-stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: #16a34a;
        }
        
        /* Протокол взаимодействия */
        .interaction-log {
            margin-top: 1.5rem;
            background: #f8fafc;
            border-radius: 0.75rem;
            padding: 1rem;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .interaction-log h5 {
            color: #15803d;
            margin-bottom: 0.75rem;
        }
        
        .log-items {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .log-item {
            padding: 0.5rem;
            background: white;
            border-radius: 0.5rem;
            border-left: 3px solid #16a34a;
            font-size: 0.875rem;
        }
        
        .log-item.player {
            border-left-color: #3b82f6;
            background: #eff6ff;
        }
        
        .log-item.bot {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translate(-50%, -60%); }
            to { opacity: 1; transform: translate(-50%, -50%); }
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        /* Инструкции */
        .instructions {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.05) 0%, rgba(220, 252, 231, 0.1) 100%);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 4px solid #16a34a;
        }
        
        .instructions h4 {
            color: #15803d;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .instructions ul {
            list-style: none;
            padding: 0;
        }
        
        .instructions li {
            padding: 0.5rem 0;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .instructions li i {
            color: #16a34a;
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .game-container {
                padding: 1rem;
            }
            
            .game-header h1 {
                font-size: 2rem;
            }
            
            .game-info {
                flex-direction: column;
                gap: 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-game {
                width: 100%;
                justify-content: center;
            }
        }
        
        /* Эффекты взаимодействия */
        .connection-line {
            position: absolute;
            background: #16a34a;
            height: 3px;
            border-radius: 1.5px;
            z-index: 1;
            pointer-events: none;
        }
        
        .success-particles {
            position: absolute;
            pointer-events: none;
            z-index: 2;
        }
        
        .particle {
            position: absolute;
            width: 8px;
            height: 8px;
            background: #16a34a;
            border-radius: 50%;
        }
    </style>
</head>
<body class="game-page">

    
    <div class="game-container">
        <!-- Заголовок игры -->
        <div class="game-header">
            <h1>
                <i class="fas fa-users" style="color: #15803d;"></i>
                Командное взаимодействие
            </h1>
            <p>Работайте вместе с ботом-партнером! Синхронизируйте действия для решения командных задач.</p>
        </div>
        
        <!-- Статистика пользователя -->
        <?php if ($userStats['total_plays'] > 0): ?>
        <div class="user-stats">
            <h3><i class="fas fa-chart-line"></i> Ваша статистика</h3>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-label">Рекорд</span>
                    <span class="stat-value"><?php echo $userStats['high_score']; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Синхронизация</span>
                    <span class="stat-value"><?php echo round($userStats['avg_sync'], 1); ?>%</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Точность</span>
                    <span class="stat-value"><?php echo round($userStats['avg_accuracy'], 1); ?>%</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Всего игр</span>
                    <span class="stat-value"><?php echo $userStats['total_plays']; ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Игровая область -->
        <div class="game-area-wrapper">
            <!-- Управление и статистика игры -->
            <div class="game-controls">
                <div class="game-info">
                    <div class="game-info-item">
                        <span class="game-info-label">Время</span>
                        <span class="game-info-value" id="time">90</span>с
                    </div>
                    <div class="game-info-item">
                        <span class="game-info-label">Счет</span>
                        <span class="game-info-value" id="score">0</span>
                    </div>
                    <div class="game-info-item">
                        <span class="game-info-label">Синхронизация</span>
                        <span class="game-info-value" id="sync">100</span>%
                    </div>
                    <div class="game-info-item">
                        <span class="game-info-label">Задачи</span>
                        <span class="game-info-value" id="tasks">0/5</span>
                    </div>
                </div>
                
                <button id="startBtn" class="btn-game btn-start">
                    <i class="fas fa-play"></i> Начать игру
                </button>
            </div>
            
            <!-- Основная игровая область -->
            <div class="game-main-area">
                <!-- Игровое поле -->
                <div class="game-field" id="gameField">
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: var(--text-muted);">
                        <i class="fas fa-handshake" style="font-size: 3rem; margin-bottom: 1rem; color: #16a34a;"></i>
                        <h3>Нажмите "Начать игру" чтобы начать</h3>
                        <p>Взаимодействуйте с ботом-партнером для решения задач!</p>
                    </div>
                </div>
                
                <!-- Панель бота -->
                <div class="bot-panel">
                    <div class="bot-header">
                        <div class="bot-avatar">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="bot-info">
                            <h4>Бот-партнер: AI-47</h4>
                            <p>Уровень синхронизации: <span id="botSyncLevel">Высокий</span></p>
                        </div>
                    </div>
                    
                    <!-- Таймер синхронизации -->
                    <div class="sync-timer" style="display: none;" id="syncTimer">
                        <h5>Синхронизация действий</h5>
                        <div class="timer-display" id="syncTimerDisplay">3.0</div>
                        <p style="font-size: 0.875rem; color: #d97706; margin-top: 0.5rem;">
                            Действуйте одновременно с ботом!
                        </p>
                    </div>
                    
                    <!-- Индикатор синхронизации -->
                    <div class="sync-indicator">
                        <div class="sync-fill" id="syncFill" style="width: 100%"></div>
                    </div>
                    
                    <!-- Задачи бота -->
                    <div class="bot-tasks">
                        <h5><i class="fas fa-tasks"></i> Активные задачи</h5>
                        <div class="task-list" id="taskList">
                            <!-- Задачи будут добавляться через JS -->
                        </div>
                    </div>
                    
                    <!-- Протокол взаимодействия -->
                    <div class="interaction-log">
                        <h5><i class="fas fa-comments"></i> Протокол взаимодействия</h5>
                        <div class="log-items" id="interactionLog">
                            <div class="log-item bot">
                                <strong>AI-47:</strong> Привет! Готов к совместной работе?
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Кнопки действий -->
        <div class="action-buttons">
            <button id="resetBtn" class="btn-game btn-secondary" style="display: none;">
                <i class="fas fa-redo"></i> Заново
            </button>
            <a href="../tests.php" class="btn-game btn-secondary">
                <i class="fas fa-arrow-left"></i> Вернуться к играм
            </a>
            <a href="../dashboard.php" class="btn-game btn-secondary">
                <i class="fas fa-user"></i> В кабинет
            </a>
        </div>
        
        <!-- Инструкции -->
        <div class="instructions">
            <h4><i class="fas fa-info-circle"></i> Как играть:</h4>
            <ul>
                <li><i class="fas fa-hand-point-up"></i> Нажимайте на элементы, которые подсвечиваются одновременно с ботом</li>
                <li><i class="fas fa-bolt"></i> Синхронные действия приносят больше баллов</li>
                <li><i class="fas fa-clock"></i> Игра длится 90 секунд</li>
                <li><i class="fas fa-users"></i> Следите за задачами бота в правой панели</li>
                <li><i class="fas fa-brain"></i> Эта игра развивает командную координацию и синхронизацию</li>
            </ul>
        </div>
    </div>
    
    <!-- Модальное окно с результатами -->
    <div id="resultModal" class="result-message">
        <h3><i class="fas fa-trophy"></i> Игра завершена!</h3>
        <p>Отличная командная работа! Вот ваши результаты:</p>
        
        <div class="score-display" id="finalScore">0</div>
        
        <div class="result-stats">
            <div class="result-stat">
                <span class="result-stat-label">Выполнено задач</span>
                <span class="result-stat-value" id="finalTasks">0/5</span>
            </div>
            <div class="result-stat">
                <span class="result-stat-label">Синхронизация</span>
                <span class="result-stat-value" id="finalSync">100%</span>
            </div>
            <div class="result-stat">
                <span class="result-stat-label">Точность</span>
                <span class="result-stat-value" id="finalAccuracy">100%</span>
            </div>
            <div class="result-stat">
                <span class="result-stat-label">Время</span>
                <span class="result-stat-value" id="finalTime">0:00</span>
            </div>
        </div>
        
        <div id="recommendations" style="text-align: left; margin: 1.5rem 0; padding: 1rem; background: #f0fdf4; border-radius: 0.5rem;">
            <!-- Рекомендации будут добавлены через JS -->
        </div>
        
        <div style="display: flex; gap: 1rem; margin-top: 1.5rem; justify-content: center;">
            <button id="playAgainBtn" class="btn-game btn-start" style="flex: 1;">
                <i class="fas fa-redo"></i> Играть снова
            </button>
            <button id="closeResultBtn" class="btn-game btn-secondary" style="flex: 1;">
                <i class="fas fa-times"></i> Закрыть
            </button>
        </div>
    </div>

    <script>
        // Класс для управления игрой "Командное взаимодействие"
        class TeamSyncGame {
            constructor() {
                // Элементы DOM
                this.gameField = document.getElementById('gameField');
                this.startBtn = document.getElementById('startBtn');
                this.resetBtn = document.getElementById('resetBtn');
                this.resultModal = document.getElementById('resultModal');
                this.playAgainBtn = document.getElementById('playAgainBtn');
                this.closeResultBtn = document.getElementById('closeResultBtn');
                this.syncTimer = document.getElementById('syncTimer');
                this.taskList = document.getElementById('taskList');
                this.interactionLog = document.getElementById('interactionLog');
                
                // Элементы статистики
                this.timeEl = document.getElementById('time');
                this.scoreEl = document.getElementById('score');
                this.syncEl = document.getElementById('sync');
                this.tasksEl = document.getElementById('tasks');
                this.syncFill = document.getElementById('syncFill');
                this.syncTimerDisplay = document.getElementById('syncTimerDisplay');
                
                // Элементы результатов
                this.finalScoreEl = document.getElementById('finalScore');
                this.finalTasksEl = document.getElementById('finalTasks');
                this.finalSyncEl = document.getElementById('finalSync');
                this.finalAccuracyEl = document.getElementById('finalAccuracy');
                this.finalTimeEl = document.getElementById('finalTime');
                this.recommendationsEl = document.getElementById('recommendations');
                
                // Игровые переменные
                this.gameTime = 90;
                this.score = 0;
                this.syncLevel = 100;
                this.tasksCompleted = 0;
                this.totalTasks = 5;
                this.gameActive = false;
                this.gameInterval = null;
                this.timerInterval = null;
                
                // Переменные бота
                this.botActions = [];
                this.currentBotTask = null;
                this.botThinking = false;
                this.syncWindow = 1.0; // Окно синхронизации в секундах
                
                // Статистика
                this.actionsTaken = 0;
                this.syncActions = 0;
                this.accuracy = 100;
                
                // Игровые элементы
                this.gameElements = [];
                this.activeElements = [];
                
                // Инициализация
                this.init();
            }
            
            init() {
                // Назначаем обработчики событий
                this.startBtn.addEventListener('click', () => this.startGame());
                this.resetBtn.addEventListener('click', () => this.resetGame());
                this.playAgainBtn.addEventListener('click', () => {
                    this.resultModal.classList.remove('active');
                    this.resetGame();
                    setTimeout(() => this.startGame(), 500);
                });
                this.closeResultBtn.addEventListener('click', () => {
                    this.resultModal.classList.remove('active');
                });
                
                // Инициализация задач бота
                this.initBotTasks();
                
                // Обновляем UI
                this.updateUI();
            }
            
            startGame() {
                this.gameActive = true;
                this.startTime = Date.now();
                this.startBtn.disabled = true;
                this.startBtn.style.display = 'none';
                this.resetBtn.style.display = 'inline-flex';
                
                // Очищаем игровое поле
                this.gameField.innerHTML = '';
                
                // Сбрасываем переменные
                this.gameTime = 90;
                this.score = 0;
                this.syncLevel = 100;
                this.tasksCompleted = 0;
                this.actionsTaken = 0;
                this.syncActions = 0;
                this.accuracy = 100;
                
                // Обновляем UI
                this.updateUI();
                
                // Запускаем игру
                this.gameInterval = setInterval(() => {
                    this.updateGame();
                    this.spawnElements();
                    this.botAI();
                    
                    if (this.gameTime <= 0) this.endGame();
                    else this.gameTime--;
                    
                    this.updateUI();
                }, 1000);
                
                // Запускаем таймер
                this.timerInterval = setInterval(() => {
                    this.updateTimer();
                }, 100);
                
                // Добавляем сообщение в лог
                this.addLogMessage('bot', 'Начинаем совместную работу! Готов к задачам.', 'info');
                this.addLogMessage('player', 'Готов к совместной работе!', 'success');
                
                // Создаем первую задачу бота
                setTimeout(() => this.createBotTask(), 2000);
            }
            
            resetGame() {
                // Останавливаем игру если она активна
                if (this.gameActive) {
                    this.gameActive = false;
                    clearInterval(this.gameInterval);
                    clearInterval(this.timerInterval);
                }
                
                // Сбрасываем UI
                this.startBtn.disabled = false;
                this.startBtn.style.display = 'inline-flex';
                this.resetBtn.style.display = 'none';
                this.syncTimer.style.display = 'none';
                
                // Очищаем игровое поле
                this.gameField.innerHTML = `
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: var(--text-muted);">
                        <i class="fas fa-handshake" style="font-size: 3rem; margin-bottom: 1rem; color: #16a34a;"></i>
                        <h3>Нажмите "Начать игру" чтобы начать</h3>
                        <p>Взаимодействуйте с ботом-партнером для решения задач!</p>
                    </div>
                `;
                
                // Очищаем задачи
                this.taskList.innerHTML = '';
                
                // Очищаем лог (оставляем первое сообщение)
                this.interactionLog.innerHTML = `
                    <div class="log-item bot">
                        <strong>AI-47:</strong> Привет! Готов к совместной работе?
                    </div>
                `;
                
                // Сбрасываем таймер и счет
                this.timeEl.textContent = '90';
                this.scoreEl.textContent = '0';
                this.syncEl.textContent = '100';
                this.tasksEl.textContent = '0/5';
                this.syncFill.style.width = '100%';
            }
            
            initBotTasks() {
                // Определяем типы задач бота
                this.botTaskTypes = [
                    {
                        id: 'collect',
                        name: 'Собрать ресурсы',
                        icon: 'fas fa-gem',
                        color: '#8b5cf6',
                        description: 'Бот собирает ресурсы в указанной области'
                    },
                    {
                        id: 'defend',
                        name: 'Защитить точку',
                        icon: 'fas fa-shield-alt',
                        color: '#3b82f6',
                        description: 'Бот защищает важную точку на карте'
                    },
                    {
                        id: 'attack',
                        name: 'Атаковать цель',
                        icon: 'fas fa-crosshairs',
                        color: '#ef4444',
                        description: 'Бот атакует вражескую цель'
                    },
                    {
                        id: 'support',
                        name: 'Поддержка союзника',
                        icon: 'fas fa-hands-helping',
                        color: '#10b981',
                        description: 'Бот оказывает поддержку игроку'
                    },
                    {
                        id: 'scout',
                        name: 'Разведка территории',
                        icon: 'fas fa-binoculars',
                        color: '#f59e0b',
                        description: 'Бот исследует неизвестную территорию'
                    }
                ];
            }
            
            createBotTask() {
                if (!this.gameActive || this.botThinking || this.currentBotTask) return;
                
                // Выбираем случайную задачу
                const taskType = this.botTaskTypes[Math.floor(Math.random() * this.botTaskTypes.length)];
                const taskDuration = 10 + Math.floor(Math.random() * 10); // 10-20 секунд
                
                // Создаем задачу
                this.currentBotTask = {
                    type: taskType,
                    duration: taskDuration,
                    timeLeft: taskDuration,
                    elementId: null,
                    syncRequired: Math.random() > 0.3 // 70% задач требуют синхронизации
                };
                
                // Добавляем задачу в список
                this.addTaskToList();
                
                // Сообщаем о задаче
                this.addLogMessage('bot', `Новая задача: ${taskType.name}. ${taskType.description}`, 'task');
                
                // Если требуется синхронизация, создаем элемент для взаимодействия
                if (this.currentBotTask.syncRequired) {
                    setTimeout(() => this.createSyncElement(), 2000);
                }
                
                // Запускаем таймер задачи
                this.botThinking = true;
                setTimeout(() => {
                    this.completeBotTask();
                }, taskDuration * 1000);
            }
            
            addTaskToList() {
                if (!this.currentBotTask) return;
                
                const taskItem = document.createElement('div');
                taskItem.className = 'task-item active';
                taskItem.id = `task-${Date.now()}`;
                taskItem.innerHTML = `
                    <div class="task-content">
                        <div class="task-icon" style="background: ${this.currentBotTask.type.color}">
                            <i class="${this.currentBotTask.type.icon}"></i>
                        </div>
                        <div class="task-text">
                            <h6>${this.currentBotTask.type.name}</h6>
                            <p>${this.currentBotTask.type.description}</p>
                            <p style="font-size: 0.7rem; color: #64748b;">Осталось: <span class="task-time">${this.currentBotTask.timeLeft}</span>с</p>
                        </div>
                    </div>
                `;
                
                this.taskList.appendChild(taskItem);
                
                // Обновляем таймер задачи
                const timeEl = taskItem.querySelector('.task-time');
                const taskInterval = setInterval(() => {
                    if (this.currentBotTask && this.currentBotTask.timeLeft > 0) {
                        this.currentBotTask.timeLeft--;
                        timeEl.textContent = this.currentBotTask.timeLeft;
                    } else {
                        clearInterval(taskInterval);
                    }
                }, 1000);
            }
            
            createSyncElement() {
                if (!this.currentBotTask || !this.currentBotTask.syncRequired) return;
                
                // Создаем элемент для синхронизации
                const elementTypes = [
                    { icon: 'fas fa-bullseye', color: '#ef4444', name: 'Цель' },
                    { icon: 'fas fa-shield-alt', color: '#3b82f6', name: 'Защита' },
                    { icon: 'fas fa-gem', color: '#8b5cf6', name: 'Ресурс' },
                    { icon: 'fas fa-flag', color: '#10b981', name: 'Точка' },
                    { icon: 'fas fa-bolt', color: '#f59e0b', name: 'Энергия' }
                ];
                
                const elementType = elementTypes[Math.floor(Math.random() * elementTypes.length)];
                
                // Случайная позиция на игровом поле
                const x = 50 + Math.random() * (this.gameField.offsetWidth - 200);
                const y = 50 + Math.random() * (this.gameField.offsetHeight - 200);
                
                // Создаем элемент
                const element = document.createElement('div');
                element.className = 'game-element sync-element';
                element.style.left = `${x}px`;
                element.style.top = `${y}px`;
                element.innerHTML = `
                    <div class="element-icon" style="background: ${elementType.color}">
                        <i class="${elementType.icon}"></i>
                    </div>
                    <div class="element-label">${elementType.name}</div>
                `;
                
                // Добавляем обработчик клика
                element.addEventListener('click', () => this.handleSyncClick(element));
                
                this.gameField.appendChild(element);
                this.activeElements.push(element);
                
                // Запоминаем ID элемента в задаче
                this.currentBotTask.elementId = element;
                
                // Показываем таймер синхронизации
                this.showSyncTimer();
                
                // Бот "думает" о действии
                setTimeout(() => {
                    if (this.currentBotTask && this.currentBotTask.elementId === element) {
                        this.addLogMessage('bot', 'Готов к синхронному действию!', 'sync');
                        this.botReadyForSync = true;
                    }
                }, 1000);
            }
            
            showSyncTimer() {
                this.syncTimer.style.display = 'block';
                this.syncTimerDisplay.textContent = this.syncWindow.toFixed(1);
                
                // Анимация таймера
                let timeLeft = this.syncWindow;
                const timerInterval = setInterval(() => {
                    if (!this.gameActive || !this.currentBotTask) {
                        clearInterval(timerInterval);
                        this.syncTimer.style.display = 'none';
                        return;
                    }
                    
                    timeLeft -= 0.1;
                    this.syncTimerDisplay.textContent = timeLeft.toFixed(1);
                    
                    // Меняем цвет при низком времени
                    if (timeLeft < 1.0) {
                        this.syncTimerDisplay.style.color = '#ef4444';
                        this.syncTimer.style.background = 'linear-gradient(135deg, #fef3c7, #fca5a5)';
                        this.syncTimer.style.borderColor = '#ef4444';
                    } else if (timeLeft < 2.0) {
                        this.syncTimerDisplay.style.color = '#f59e0b';
                        this.syncTimer.style.background = 'linear-gradient(135deg, #fef3c7, #fde68a)';
                        this.syncTimer.style.borderColor = '#f59e0b';
                    }
                    
                    if (timeLeft <= 0) {
                        clearInterval(timerInterval);
                        this.syncTimer.style.display = 'none';
                        this.syncTimerDisplay.style.color = '';
                        this.syncTimer.style.background = '';
                        this.syncTimer.style.borderColor = '';
                        
                        // Если синхронизация не произошла
                        if (this.currentBotTask && this.currentBotTask.elementId) {
                            this.addLogMessage('bot', 'Синхронизация не удалась...', 'error');
                            this.removeElement(this.currentBotTask.elementId);
                            this.currentBotTask.syncRequired = false;
                            this.syncLevel = Math.max(50, this.syncLevel - 10);
                            this.updateSyncIndicator();
                        }
                    }
                }, 100);
            }
            
            handleSyncClick(element) {
                if (!this.gameActive || !this.currentBotTask || !this.botReadyForSync) return;
                
                this.actionsTaken++;
                
                // Проверяем синхронизацию
                const syncScore = this.calculateSyncScore();
                const points = syncScore >= 80 ? 50 : syncScore >= 60 ? 30 : 10;
                
                this.score += points;
                this.syncActions++;
                
                // Обновляем синхронизацию
                this.syncLevel = Math.min(100, this.syncLevel + 5);
                this.updateSyncIndicator();
                
                // Визуальные эффекты
                this.createSyncEffect(element);
                this.addLogMessage('player', `Синхронное действие! +${points} баллов`, 'success');
                this.addLogMessage('bot', 'Отличная синхронизация!', 'sync');
                
                // Удаляем элемент
                this.removeElement(element);
                
                // Задача выполнена
                this.currentBotTask.syncRequired = false;
                this.syncTimer.style.display = 'none';
                this.botReadyForSync = false;
            }
            
            calculateSyncScore() {
                // Счет синхронизации зависит от текущего уровня синхронизации и случайности
                const baseScore = this.syncLevel;
                const randomFactor = 20 * (Math.random() - 0.5); // ±10%
                return Math.max(0, Math.min(100, baseScore + randomFactor));
            }
            
            createSyncEffect(element) {
                // Создаем эффект частиц
                const rect = element.getBoundingClientRect();
                const fieldRect = this.gameField.getBoundingClientRect();
                
                const x = rect.left - fieldRect.left + rect.width / 2;
                const y = rect.top - fieldRect.top + rect.height / 2;
                
                const particles = document.createElement('div');
                particles.className = 'success-particles';
                particles.style.left = `${x}px`;
                particles.style.top = `${y}px`;
                
                // Создаем 15 частиц
                for (let i = 0; i < 15; i++) {
                    const particle = document.createElement('div');
                    particle.className = 'particle';
                    particle.style.left = '0px';
                    particle.style.top = '0px';
                    particle.style.background = `hsl(${120 + Math.random() * 60}, 70%, 50%)`;
                    particles.appendChild(particle);
                    
                    // Анимация частиц
                    const angle = Math.random() * Math.PI * 2;
                    const speed = 2 + Math.random() * 3;
                    const size = 4 + Math.random() * 8;
                    
                    particle.style.width = `${size}px`;
                    particle.style.height = `${size}px`;
                    
                    let progress = 0;
                    const animateParticle = () => {
                        progress += 0.02;
                        const distance = 100 * progress;
                        
                        particle.style.transform = `translate(${Math.cos(angle) * distance}px, ${Math.sin(angle) * distance}px)`;
                        particle.style.opacity = 1 - progress;
                        
                        if (progress < 1) {
                            requestAnimationFrame(animateParticle);
                        } else {
                            particle.remove();
                        }
                    };
                    
                    requestAnimationFrame(animateParticle);
                }
                
                this.gameField.appendChild(particles);
                
                // Удаляем частицы через 1 секунду
                setTimeout(() => {
                    particles.remove();
                }, 1000);
            }
            
            completeBotTask() {
                if (!this.currentBotTask) return;
                
                // Добавляем баллы за выполнение задачи
                const taskScore = this.currentBotTask.syncRequired ? 0 : 20;
                this.score += taskScore;
                
                this.tasksCompleted++;
                this.botThinking = false;
                
                // Обновляем задачу в списке
                const taskItems = document.querySelectorAll('.task-item.active');
                if (taskItems.length > 0) {
                    const taskItem = taskItems[taskItems.length - 1];
                    taskItem.classList.remove('active');
                    taskItem.classList.add('completed');
                    
                    // Меняем иконку на выполненную
                    const icon = taskItem.querySelector('.task-icon i');
                    if (icon) {
                        icon.className = 'fas fa-check-circle';
                        taskItem.querySelector('.task-icon').style.background = '#10b981';
                    }
                }
                
                // Сообщаем о завершении
                this.addLogMessage('bot', `Задача "${this.currentBotTask.type.name}" завершена! +${taskScore} баллов`, 'success');
                
                // Если остались активные элементы, удаляем их
                if (this.currentBotTask.elementId) {
                    this.removeElement(this.currentBotTask.elementId);
                }
                
                // Сбрасываем текущую задачу
                this.currentBotTask = null;
                
                // Создаем новую задачу через случайное время
                if (this.tasksCompleted < this.totalTasks) {
                    const delay = 2000 + Math.random() * 3000;
                    setTimeout(() => this.createBotTask(), delay);
                }
            }
            
            spawnElements() {
                if (!this.gameActive || this.activeElements.length >= 6) return;
                
                // Создаем случайные элементы для взаимодействия
                const elementTypes = [
                    { icon: 'fas fa-star', color: '#fbbf24', name: 'Звезда' },
                    { icon: 'fas fa-circle', color: '#60a5fa', name: 'Сфера' },
                    { icon: 'fas fa-square', color: '#34d399', name: 'Квадрат' },
                    { icon: 'fas fa-hexagon', color: '#a78bfa', name: 'Шестиугольник' },
                    { icon: 'fas fa-diamond', color: '#f87171', name: 'Алмаз' }
                ];
                
                const elementType = elementTypes[Math.floor(Math.random() * elementTypes.length)];
                
                // Случайная позиция
                const x = 50 + Math.random() * (this.gameField.offsetWidth - 150);
                const y = 50 + Math.random() * (this.gameField.offsetHeight - 150);
                
                // Создаем элемент
                const element = document.createElement('div');
                element.className = 'game-element';
                element.style.left = `${x}px`;
                element.style.top = `${y}px`;
                element.innerHTML = `
                    <div class="element-icon" style="background: ${elementType.color}">
                        <i class="${elementType.icon}"></i>
                    </div>
                    <div class="element-label">${elementType.name}</div>
                `;
                
                // Добавляем анимацию
                element.style.animation = 'bounce 2s infinite';
                
                // Добавляем обработчик клика
                element.addEventListener('click', () => this.handleElementClick(element));
                
                this.gameField.appendChild(element);
                this.activeElements.push(element);
                this.gameElements.push(element);
                
                // Автоматическое удаление через 8 секунд
                setTimeout(() => {
                    this.removeElement(element);
                }, 8000);
            }
            
            handleElementClick(element) {
                if (!this.gameActive) return;
                
                this.actionsTaken++;
                
                // Простое взаимодействие (без синхронизации с ботом)
                const points = 10;
                this.score += points;
                
                // Визуальные эффекты
                element.style.transform = 'scale(1.2)';
                element.style.opacity = '0.7';
                
                // Добавляем сообщение в лог
                this.addLogMessage('player', `Взаимодействие с элементом +${points}`, 'action');
                
                // Удаляем элемент
                setTimeout(() => {
                    this.removeElement(element);
                }, 300);
            }
            
            removeElement(element) {
                const index = this.activeElements.indexOf(element);
                if (index > -1) {
                    this.activeElements.splice(index, 1);
                }
                
                if (element.parentNode) {
                    element.style.opacity = '0';
                    element.style.transform = 'scale(0.5)';
                    
                    setTimeout(() => {
                        if (element.parentNode) {
                            element.remove();
                        }
                    }, 300);
                }
            }
            
            botAI() {
                if (!this.gameActive || this.botThinking) return;
                
                // Случайные действия бота (не связанные с задачами)
                if (Math.random() < 0.1 && this.activeElements.length > 0) {
                    // Бот взаимодействует с элементом
                    const randomElement = this.activeElements[Math.floor(Math.random() * this.activeElements.length)];
                    if (randomElement && !randomElement.classList.contains('sync-element')) {
                        this.botInteractWithElement(randomElement);
                    }
                }
            }
            
            botInteractWithElement(element) {
                // Визуальная обратная связь
                element.style.boxShadow = '0 0 20px #f59e0b';
                
                // Добавляем сообщение в лог
                this.addLogMessage('bot', 'Взаимодействую с объектом...', 'action');
                
                // Сбрасываем эффект
                setTimeout(() => {
                    if (element.parentNode) {
                        element.style.boxShadow = '';
                    }
                }, 1000);
            }
            
            addLogMessage(sender, message, type = 'info') {
                const logItem = document.createElement('div');
                logItem.className = `log-item ${sender}`;
                
                let icon = 'fa-info-circle';
                if (type === 'success') icon = 'fa-check-circle';
                else if (type === 'error') icon = 'fa-times-circle';
                else if (type === 'sync') icon = 'fa-handshake';
                else if (type === 'task') icon = 'fa-tasks';
                else if (type === 'action') icon = 'fa-bolt';
                
                logItem.innerHTML = `
                    <strong>${sender === 'player' ? 'Вы' : 'AI-47'}:</strong> 
                    <i class="fas ${icon}" style="margin: 0 5px;"></i>
                    ${message}
                `;
                
                this.interactionLog.appendChild(logItem);
                
                // Прокручиваем вниз
                this.interactionLog.scrollTop = this.interactionLog.scrollHeight;
                
                // Ограничиваем количество сообщений
                const maxMessages = 10;
                while (this.interactionLog.children.length > maxMessages) {
                    this.interactionLog.removeChild(this.interactionLog.firstChild);
                }
            }
            
            updateGame() {
                // Обновляем уровень синхронизации (постепенно снижается)
                if (Math.random() < 0.2) {
                    this.syncLevel = Math.max(50, this.syncLevel - 1);
                    this.updateSyncIndicator();
                }
            }
            
            updateSyncIndicator() {
                this.syncEl.textContent = this.syncLevel;
                this.syncFill.style.width = `${this.syncLevel}%`;
                
                // Меняем цвет индикатора
                if (this.syncLevel >= 80) {
                    this.syncFill.style.background = 'linear-gradient(90deg, #16a34a, #22c55e)';
                } else if (this.syncLevel >= 60) {
                    this.syncFill.style.background = 'linear-gradient(90deg, #f59e0b, #fbbf24)';
                } else {
                    this.syncFill.style.background = 'linear-gradient(90deg, #ef4444, #f87171)';
                }
            }
            
            updateUI() {
                this.timeEl.textContent = this.gameTime;
                this.scoreEl.textContent = this.score;
                this.syncEl.textContent = this.syncLevel;
                this.tasksEl.textContent = `${this.tasksCompleted}/${this.totalTasks}`;
                
                // Обновляем точность
                if (this.actionsTaken > 0) {
                    this.accuracy = Math.round((this.syncActions / this.actionsTaken) * 100);
                }
            }
            
            updateTimer() {
                if (!this.startTime) return;
                
                const elapsed = Math.floor((Date.now() - this.startTime) / 1000);
                const remaining = Math.max(0, 90 - elapsed);
                
                this.timeEl.textContent = remaining;
            }
            
            endGame() {
                // Останавливаем игру
                this.gameActive = false;
                clearInterval(this.gameInterval);
                clearInterval(this.timerInterval);
                
                // Удаляем все элементы
                this.activeElements.forEach(element => {
                    if (element.parentNode) {
                        element.remove();
                    }
                });
                this.activeElements = [];
                
                // Скрываем таймер синхронизации
                this.syncTimer.style.display = 'none';
                
                // Вычисляем итоговые результаты
                const finalSync = Math.round(this.syncLevel);
                const finalAccuracy = this.accuracy;
                const finalTime = 90 - this.gameTime;
                
                // Отображаем результаты
                this.showResults(finalSync, finalAccuracy, finalTime);
                
                // Сохраняем результаты
                this.saveResults(finalSync, finalAccuracy, finalTime);
            }
            
            showResults(sync, accuracy, time) {
                // Заполняем результаты
                this.finalScoreEl.textContent = this.score;
                this.finalTasksEl.textContent = `${this.tasksCompleted}/${this.totalTasks}`;
                this.finalSyncEl.textContent = `${sync}%`;
                this.finalAccuracyEl.textContent = `${accuracy}%`;
                this.finalTimeEl.textContent = `${Math.floor(time / 60)}:${(time % 60).toString().padStart(2, '0')}`;
                
                // Генерируем рекомендации
                this.generateRecommendations(sync, accuracy);
                
                // Показываем модальное окно
                this.resultModal.classList.add('active');
            }
            
            generateRecommendations(sync, accuracy) {
                let recommendationsHTML = '<h4 style="color: #15803d; margin-bottom: 0.75rem;">Рекомендации по командной игре:</h4><ul style="padding-left: 1rem; margin: 0;">';
                
                if (sync >= 80 && accuracy >= 80) {
                    recommendationsHTML += '<li>Отличная синхронизация! Вы хорошо чувствуете ритм командной игры.</li>';
                    recommendationsHTML += '<li>Рекомендуем пробовать себя в роли капитана или shot-caller в команде.</li>';
                } else if (sync >= 60) {
                    recommendationsHTML += '<li>Хорошие навыки командной работы. Продолжайте тренировать синхронизацию.</li>';
                    recommendationsHTML += '<li>Попробуйте играть в командные режимы с голосовой связью.</li>';
                } else {
                    recommendationsHTML += '<li>Работайте над синхронизацией действий с партнерами.</li>';
                    recommendationsHTML += '<li>Наблюдайте за профессионалами в командных дисциплинах.</li>';
                }
                
                if (accuracy < 70) {
                    recommendationsHTML += '<li>Старайтесь быть более точным в совместных действиях.</li>';
                }
                
                if (this.tasksCompleted < 3) {
                    recommendationsHTML += '<li>Уделяйте больше внимания задачам партнеров.</li>';
                }
                
                recommendationsHTML += '<li>Рекомендуемые игры для развития: Valorant (тактические shooter), Dota 2 (MOBA), Counter-Strike 2 (командный shooter)</li>';
                recommendationsHTML += '</ul>';
                
                this.recommendationsEl.innerHTML = recommendationsHTML;
            }
            
            async saveResults(sync, accuracy, time) {
    try {
        // Отправляем результаты на сервер
        const response = await fetch('../results.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: <?php echo $_SESSION['user_id']; ?>,
                game_type: 'team_sync',
                score: this.score,
                sync_score: sync,
                accuracy: accuracy,
                tasks_completed: this.tasksCompleted,
                total_tasks: this.totalTasks,
                play_time: time,
                actions_taken: this.actionsTaken,
                sync_actions: this.syncActions
            })
        });
        
        const data = await response.json();
        console.log('Team sync results saved:', data);
        
    } catch (error) {
        console.error('Error saving team sync results:', error);
    }
}
        
        // Инициализация игры при загрузке страницы
        document.addEventListener('DOMContentLoaded', () => {
            const game = new TeamSyncGame();
            
            // Добавляем обработчик для клавиши Escape
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    const resultModal = document.getElementById('resultModal');
                    if (resultModal.classList.contains('active')) {
                        resultModal.classList.remove('active');
                    }
                }
            });
        });
    </script>
</body>
</html>