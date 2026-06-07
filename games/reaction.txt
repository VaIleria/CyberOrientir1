<?php
// reaction.php - Игра "Скорость реакции"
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
$page_title = "Скорость реакции - CyberOrient";

// Подключаем конфигурацию базы данных
require_once '../config.php';

// Получаем статистику пользователя для этой игры
$userStats = [];
try {
    // Проверяем наличие таблицы и столбца game_type
    $checkTable = $pdo->query("SHOW TABLES LIKE 'multitask_results'");
    
    if ($checkTable->rowCount() > 0) {
        // Проверяем наличие столбца game_type
        $checkColumn = $pdo->query("SHOW COLUMNS FROM multitask_results LIKE 'game_type'");
        
        if ($checkColumn->rowCount() > 0) {
            // Получаем статистику пользователя для игры "reaction"
            $stmt = $pdo->prepare("
                SELECT 
                    MAX(score) as high_score, 
                    AVG(accuracy) as avg_accuracy,
                    MAX(accuracy) as best_accuracy,
                    COUNT(*) as total_plays,
                    MAX(score) as best_score,
                    MIN(play_time) as best_time
                FROM multitask_results 
                WHERE user_id = ? AND game_type = 'reaction'
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            // Если столбца game_type нет, получаем общую статистику
            $stmt = $pdo->prepare("
                SELECT 
                    MAX(score) as high_score, 
                    AVG(accuracy) as avg_accuracy,
                    COUNT(*) as total_plays
                FROM multitask_results 
                WHERE user_id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    // Игнорируем ошибки при получении статистики
    error_log("Game stats error: " . $e->getMessage());
}

// Если статистики нет, инициализируем пустой массив
if (!$userStats) {
    $userStats = [
        'high_score' => 0,
        'avg_accuracy' => 0,
        'best_accuracy' => 0,
        'total_plays' => 0,
        'best_score' => 0,
        'best_time' => 0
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
            background: linear-gradient(135deg, var(--bg-light) 0%, #fff5f5 100%);
        }
        
        .game-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .game-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid rgba(249, 115, 22, 0.2);
        }
        
        .game-header h1 {
            font-size: 2.5rem;
            color: var(--accent);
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
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.1) 0%, rgba(255, 237, 213, 0.3) 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid var(--accent-light);
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.1);
        }
        
        .user-stats h3 {
            color: var(--accent-dark);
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
            border: 1px solid var(--accent-light);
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
            color: var(--accent);
        }
        
        /* Стили для игровой области */
        .game-area-wrapper {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            border: 2px solid var(--accent-light);
            margin-bottom: 2rem;
        }
        
        .game-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--accent-light);
            border-radius: 0.75rem;
        }
        
        .game-stats {
            display: flex;
            gap: 2rem;
        }
        
        .game-stat {
            text-align: center;
        }
        
        .game-stat-label {
            display: block;
            font-size: 0.875rem;
            color: var(--accent-dark);
            margin-bottom: 0.25rem;
        }
        
        .game-stat-value {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent);
        }
        
        /* Игровое поле */
        #gameArea {
            width: 100%;
            height: 500px;
            background: linear-gradient(135deg, #fef3c7 0%, #ffedd5 100%);
            border-radius: 0.75rem;
            border: 3px solid var(--accent);
            position: relative;
            overflow: hidden;
            cursor: crosshair;
        }
        
        /* Цели (targets) */
        .target {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #ef4444, #dc2626);
            cursor: pointer;
            transition: transform 0.2s, opacity 0.3s;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
            border: 2px solid white;
        }
        
        .target:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }
        
        .target.hit {
            background: radial-gradient(circle at 30% 30%, #10b981, #059669);
            animation: hitAnimation 0.5s ease-out;
        }
        
        .target.missed {
            background: radial-gradient(circle at 30% 30%, #6b7280, #4b5563);
            animation: fadeOut 0.5s ease-out;
        }
        
        @keyframes hitAnimation {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.7; }
            100% { transform: scale(0); opacity: 0; }
        }
        
        @keyframes fadeOut {
            0% { opacity: 1; }
            100% { opacity: 0; }
        }
        
        /* Кнопки управления */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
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
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: white;
        }
        
        .btn-start:hover {
            background: linear-gradient(135deg, var(--accent-dark), #c2410c);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(249, 115, 22, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: var(--accent);
            border: 2px solid var(--accent);
        }
        
        .btn-secondary:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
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
            border: 3px solid var(--accent);
            max-width: 400px;
            width: 90%;
        }
        
        .result-message.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        .result-message h3 {
            color: var(--accent);
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        
        .result-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin: 1.5rem 0;
        }
        
        .result-stat {
            padding: 0.75rem;
            background: var(--accent-light);
            border-radius: 0.5rem;
        }
        
        .result-stat-label {
            font-size: 0.875rem;
            color: var(--accent-dark);
            margin-bottom: 0.25rem;
        }
        
        .result-stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--accent);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translate(-50%, -60%); }
            to { opacity: 1; transform: translate(-50%, -50%); }
        }
        
        /* Инструкции */
        .instructions {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.05) 0%, rgba(255, 237, 213, 0.1) 100%);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 4px solid var(--accent);
        }
        
        .instructions h4 {
            color: var(--accent-dark);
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
            color: var(--accent);
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .game-container {
                padding: 1rem;
            }
            
            .game-header h1 {
                font-size: 2rem;
            }
            
            #gameArea {
                height: 400px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .game-stats {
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
    </style>
</head>
<body class="game-page">
    
    <div class="game-container">
        <!-- Заголовок игры -->
        <div class="game-header">
            <h1>
                <i class="fas fa-bolt" style="color: var(--accent);"></i>
                Скорость реакции
            </h1>
            <p>Проверьте свою скорость реакции! Кликайте на красные цели как можно быстрее.</p>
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
                    <span class="stat-label">Средняя точность</span>
                    <span class="stat-value"><?php echo round($userStats['avg_accuracy'], 1); ?>%</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Лучшая точность</span>
                    <span class="stat-value"><?php echo round($userStats['best_accuracy'], 1); ?>%</span>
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
                <div class="game-stats">
                    <div class="game-stat">
                        <span class="game-stat-label">Время</span>
                        <span class="game-stat-value" id="time">30</span>
                    </div>
                    <div class="game-stat">
                        <span class="game-stat-label">Счет</span>
                        <span class="game-stat-value" id="score">0</span>
                    </div>
                    <div class="game-stat">
                        <span class="game-stat-label">Цели</span>
                        <span class="game-stat-value" id="targetsHit">0</span>
                    </div>
                    <div class="game-stat">
                        <span class="game-stat-label">Ср. время</span>
                        <span class="game-stat-value" id="avgTime">0.0</span>
                    </div>
                </div>
                
                <button id="startBtn" class="btn-game btn-start">
                    <i class="fas fa-play"></i> Начать игру
                </button>
            </div>
            
            <!-- Игровое поле -->
            <div id="gameArea">
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: var(--text-muted);">
                    <i class="fas fa-mouse-pointer" style="font-size: 3rem; margin-bottom: 1rem; color: var(--accent);"></i>
                    <h3>Нажмите "Начать игру" чтобы начать</h3>
                    <p>Кликайте на красные цели как можно быстрее!</p>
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
                <li><i class="fas fa-mouse-pointer"></i> Кликайте на красные цели как можно быстрее</li>
                <li><i class="fas fa-bolt"></i> За каждую цель вы получаете 10 очков</li>
                <li><i class="fas fa-clock"></i> Игра длится 30 секунд</li>
                <li><i class="fas fa-trophy"></i> Старайтесь улучшить свой рекорд!</li>
                <li><i class="fas fa-brain"></i> Эта игра развивает скорость реакции и внимание</li>
            </ul>
        </div>
    </div>
    
    <!-- Модальное окно с результатами -->
    <div id="resultModal" class="result-message">
        <h3><i class="fas fa-trophy"></i> Игра окончена!</h3>
        <p>Отличная работа! Вот ваши результаты:</p>
        
        <div class="result-stats">
            <div class="result-stat">
                <span class="result-stat-label">Итоговый счет</span>
                <span class="result-stat-value" id="finalScore">0</span>
            </div>
            <div class="result-stat">
                <span class="result-stat-label">Поражено целей</span>
                <span class="result-stat-value" id="finalTargets">0</span>
            </div>
            <div class="result-stat">
                <span class="result-stat-label">Среднее время</span>
                <span class="result-stat-value" id="finalAvgTime">0.0</span>
            </div>
            <div class="result-stat">
                <span class="result-stat-label">Точность</span>
                <span class="result-stat-value" id="finalAccuracy">100%</span>
            </div>
        </div>
        
        <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
            <button id="playAgainBtn" class="btn-game btn-start">
                <i class="fas fa-redo"></i> Играть снова
            </button>
            <button id="closeResultBtn" class="btn-game btn-secondary">
                <i class="fas fa-times"></i> Закрыть
            </button>
        </div>
    </div>

    <script>
        // Класс для управления игрой
        class ReactionGame {
            constructor() {
                // Элементы DOM
                this.gameArea = document.getElementById('gameArea');
                this.startBtn = document.getElementById('startBtn');
                this.resetBtn = document.getElementById('resetBtn');
                this.resultModal = document.getElementById('resultModal');
                this.playAgainBtn = document.getElementById('playAgainBtn');
                this.closeResultBtn = document.getElementById('closeResultBtn');
                
                // Элементы статистики
                this.timeEl = document.getElementById('time');
                this.scoreEl = document.getElementById('score');
                this.targetsHitEl = document.getElementById('targetsHit');
                this.avgTimeEl = document.getElementById('avgTime');
                
                // Элементы результатов
                this.finalScoreEl = document.getElementById('finalScore');
                this.finalTargetsEl = document.getElementById('finalTargets');
                this.finalAvgTimeEl = document.getElementById('finalAvgTime');
                this.finalAccuracyEl = document.getElementById('finalAccuracy');
                
                // Игровые переменные
                this.gameTime = 30; // Длительность игры в секундах
                this.score = 0;
                this.targetsHit = 0;
                this.targetsSpawned = 0;
                this.reactionTimes = []; // Время реакции для каждого клика
                this.gameActive = false;
                this.gameInterval = null;
                this.timerInterval = null;
                this.targets = []; // Массив активных целей
                
                // Инициализация игры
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
                
                // Обработка кликов по игровому полю
                this.gameArea.addEventListener('click', (e) => {
                    if (!this.gameActive) return;
                    
                    // Проверяем, кликнули ли по цели
                    let targetClicked = false;
                    
                    this.targets.forEach((target, index) => {
                        const rect = target.element.getBoundingClientRect();
                        const gameAreaRect = this.gameArea.getBoundingClientRect();
                        
                        // Вычисляем координаты относительно игрового поля
                        const targetX = rect.left - gameAreaRect.left;
                        const targetY = rect.top - gameAreaRect.top;
                        const targetSize = target.size;
                        
                        // Проверяем попадание
                        if (
                            e.clientX >= rect.left && 
                            e.clientX <= rect.right &&
                            e.clientY >= rect.top && 
                            e.clientY <= rect.bottom
                        ) {
                            targetClicked = true;
                            
                            // Засекаем время реакции
                            const reactionTime = Date.now() - target.spawnTime;
                            this.reactionTimes.push(reactionTime);
                            
                            // Увеличиваем счет
                            this.score += 10;
                            this.targetsHit++;
                            
                            // Помечаем цель как пораженную
                            target.element.classList.add('hit');
                            
                            // Удаляем цель через 300 мс
                            setTimeout(() => {
                                if (target.element.parentNode) {
                                    target.element.remove();
                                }
                                this.targets.splice(index, 1);
                            }, 300);
                            
                            // Обновляем UI
                            this.updateUI();
                        }
                    });
                    
                    // Если кликнули мимо цели
                    if (!targetClicked && this.gameActive) {
                        // Можно добавить штраф или звук ошибки
                        console.log('Промах!');
                    }
                });
                
                // Обновляем UI
                this.updateUI();
            }
            
            startGame() {
                // Сбрасываем переменные
                this.gameActive = true;
                this.score = 0;
                this.targetsHit = 0;
                this.targetsSpawned = 0;
                this.reactionTimes = [];
                this.targets = [];
                this.gameTime = 30;
                
                // Обновляем UI
                this.updateUI();
                
                // Меняем кнопки
                this.startBtn.style.display = 'none';
                this.resetBtn.style.display = 'inline-flex';
                
                // Очищаем игровое поле
                this.gameArea.innerHTML = '';
                this.gameArea.style.cursor = 'crosshair';
                
                // Запускаем таймер
                this.timerInterval = setInterval(() => {
                    this.gameTime--;
                    this.timeEl.textContent = this.gameTime;
                    
                    if (this.gameTime <= 0) {
                        this.endGame();
                    }
                }, 1000);
                
                // Запускаем спавн целей
                this.gameInterval = setInterval(() => {
                    if (this.gameActive && this.targets.length < 8) { // Максимум 8 целей одновременно
                        this.spawnTarget();
                    }
                }, 800); // Новая цель каждые 0.8 секунд
                
                // Первая цель через 1 секунду
                setTimeout(() => this.spawnTarget(), 1000);
            }
            
            spawnTarget() {
                // Размер цели (от 40 до 70 пикселей)
                const size = 40 + Math.random() * 30;
                
                // Позиция цели (с отступами от краев)
                const margin = size;
                const x = margin + Math.random() * (this.gameArea.offsetWidth - 2 * margin);
                const y = margin + Math.random() * (this.gameArea.offsetHeight - 2 * margin);
                
                // Создаем элемент цели
                const target = document.createElement('div');
                target.className = 'target';
                target.style.width = `${size}px`;
                target.style.height = `${size}px`;
                target.style.left = `${x}px`;
                target.style.top = `${y}px`;
                
                // Добавляем цель на поле
                this.gameArea.appendChild(target);
                
                // Запоминаем время появления цели
                const spawnTime = Date.now();
                
                // Сохраняем информацию о цели
                this.targets.push({
                    element: target,
                    size: size,
                    spawnTime: spawnTime
                });
                
                this.targetsSpawned++;
                
                // Автоматическое исчезновение цели через 2 секунды
                setTimeout(() => {
                    if (target.parentNode && !target.classList.contains('hit')) {
                        target.classList.add('missed');
                        setTimeout(() => {
                            if (target.parentNode) {
                                target.remove();
                            }
                            // Удаляем цель из массива
                            const index = this.targets.findIndex(t => t.element === target);
                            if (index !== -1) {
                                this.targets.splice(index, 1);
                            }
                        }, 500);
                    }
                }, 2000);
            }
            
            updateUI() {
                // Обновляем статистику
                this.scoreEl.textContent = this.score;
                this.targetsHitEl.textContent = this.targetsHit;
                
                // Вычисляем среднее время реакции
                if (this.reactionTimes.length > 0) {
                    const avg = this.reactionTimes.reduce((a, b) => a + b) / this.reactionTimes.length;
                    this.avgTimeEl.textContent = (avg / 1000).toFixed(2);
                } else {
                    this.avgTimeEl.textContent = '0.0';
                }
            }
            
            endGame() {
                // Останавливаем игру
                this.gameActive = false;
                clearInterval(this.timerInterval);
                clearInterval(this.gameInterval);
                
                // Удаляем все цели
                this.targets.forEach(target => {
                    if (target.element.parentNode) {
                        target.element.remove();
                    }
                });
                this.targets = [];
                
                // Вычисляем точность
                const accuracy = this.targetsSpawned > 0 ? 
                    Math.round((this.targetsHit / this.targetsSpawned) * 100) : 100;
                
                // Вычисляем среднее время реакции
                const avgReactionTime = this.reactionTimes.length > 0 ? 
                    (this.reactionTimes.reduce((a, b) => a + b) / this.reactionTimes.length / 1000).toFixed(3) : '0';
                
                // Сохраняем результаты
                this.saveResults(this.score, accuracy, avgReactionTime);
                
                // Показываем результаты
                this.showResults(this.score, this.targetsHit, avgReactionTime, accuracy);
            }
            
            showResults(score, targetsHit, avgTime, accuracy) {
                // Заполняем модальное окно результатами
                this.finalScoreEl.textContent = score;
                this.finalTargetsEl.textContent = targetsHit;
                this.finalAvgTimeEl.textContent = avgTime;
                this.finalAccuracyEl.textContent = accuracy + '%';
                
                // Показываем модальное окно
                this.resultModal.classList.add('active');
            }
            
async saveResults(score, accuracy, avgReactionTime) {
    try {
        // Отправляем результаты на сервер
        const response = await fetch('../results.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: <?php echo $_SESSION['user_id']; ?>,
                game_type: 'reaction',
                score: score,
                accuracy: accuracy,
                reaction_time: parseFloat(avgReactionTime),
                targets_hit: this.targetsHit,
                targets_spawned: this.targetsSpawned,
                play_time: 30 - this.gameTime
            })
        });
        
        const data = await response.json();
        console.log('Results saved:', data);
        
    } catch (error) {
        console.error('Error saving results:', error);
    }
}
            
            resetGame() {
                // Останавливаем игру если она активна
                if (this.gameActive) {
                    this.gameActive = false;
                    clearInterval(this.timerInterval);
                    clearInterval(this.gameInterval);
                }
                
                // Сбрасываем UI
                this.startBtn.style.display = 'inline-flex';
                this.resetBtn.style.display = 'none';
                
                // Очищаем игровое поле
                this.gameArea.innerHTML = `
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: var(--text-muted);">
                        <i class="fas fa-mouse-pointer" style="font-size: 3rem; margin-bottom: 1rem; color: var(--accent);"></i>
                        <h3>Нажмите "Начать игру" чтобы начать</h3>
                        <p>Кликайте на красные цели как можно быстрее!</p>
                    </div>
                `;
                this.gameArea.style.cursor = 'default';
                
                // Сбрасываем таймер и счет
                this.timeEl.textContent = '30';
                this.scoreEl.textContent = '0';
                this.targetsHitEl.textContent = '0';
                this.avgTimeEl.textContent = '0.0';
            }
        }
        
        // Инициализация игры при загрузке страницы
        document.addEventListener('DOMContentLoaded', () => {
            const game = new ReactionGame();
            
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