<?php
// tactical.php - Игра "Тактическое планирование"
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
$page_title = "Тактическое планирование - CyberOrient";

// Подключаем конфигурацию базы данных
require_once '../config.php';

// Получаем статистику пользователя для этой игры
$userStats = [];
try {
    // Проверяем наличие таблицы и столбца game_type
    $checkTable = $pdo->query("SHOW TABLES LIKE 'tactical_results'");
    
    if ($checkTable->rowCount() > 0) {
        // Получаем статистику пользователя для игры "tactical"
        $stmt = $pdo->prepare("
            SELECT 
                MAX(total_score) as high_score,
                AVG(total_score) as avg_score,
                COUNT(*) as total_plays,
                MAX(created_at) as last_play
            FROM tactical_results 
            WHERE user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Игнорируем ошибки при получении статистики
    error_log("Tactical game stats error: " . $e->getMessage());
}

// Если статистики нет, инициализируем пустой массив
if (!$userStats) {
    $userStats = [
        'high_score' => 0,
        'avg_score' => 0,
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
            background: linear-gradient(135deg, var(--bg-light) 0%, #eff6ff 100%);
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
            border-bottom: 2px solid rgba(59, 130, 246, 0.2);
        }
        
        .game-header h1 {
            font-size: 2.5rem;
            color: #1e40af;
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
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(219, 234, 254, 0.3) 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #dbeafe;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1);
        }
        
        .user-stats h3 {
            color: #1e40af;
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
            border: 1px solid #dbeafe;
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
            color: #3b82f6;
        }
        
        /* Стили для игровой области */
        .game-area-wrapper {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            border: 2px solid #dbeafe;
            margin-bottom: 2rem;
        }
        
        .game-stages {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .game-stage {
            display: none;
        }
        
        .game-stage.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        .stage-header {
            margin-bottom: 2rem;
        }
        
        .stage-header h3 {
            color: #1e40af;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .stage-description {
            color: var(--text-muted);
            font-size: 1rem;
            margin-bottom: 1rem;
        }
        
        /* Слайдеры ресурсов */
        .resource-sliders {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .slider-item {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
        }
        
        .slider-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .slider-label span {
            font-weight: 600;
            color: #1e40af;
        }
        
        .slider-value {
            font-weight: 700;
            color: #3b82f6;
            font-size: 1.25rem;
            background: white;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #dbeafe;
            min-width: 3rem;
            text-align: center;
        }
        
        .slider-container {
            position: relative;
        }
        
        .slider-container input[type="range"] {
            width: 100%;
            height: 8px;
            -webkit-appearance: none;
            background: linear-gradient(to right, #3b82f6, #60a5fa);
            border-radius: 4px;
            outline: none;
        }
        
        .slider-container input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: white;
            border: 2px solid #3b82f6;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }
        
        .total-resources {
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            color: white;
            padding: 1rem;
            border-radius: 0.75rem;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 2rem;
        }
        
        /* Стратегии */
        .strategies-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .strategy-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .strategy-card:hover {
            transform: translateY(-4px);
            border-color: #3b82f6;
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.15);
        }
        
        .strategy-card.selected {
            border-color: #3b82f6;
            background: #eff6ff;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.2);
        }
        
        .strategy-card h4 {
            color: #1e40af;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .strategy-card p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-bottom: 0;
        }
        
        /* Тренировки */
        .trainings-container {
            background: #f8fafc;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .training-info {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .training-info p {
            color: #1e40af;
            font-size: 1.125rem;
            font-weight: 600;
        }
        
        .training-items {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .training-item {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .training-icon {
            width: 40px;
            height: 40px;
            background: #eff6ff;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #3b82f6;
            font-size: 1.25rem;
        }
        
        .training-content {
            flex: 1;
        }
        
        .training-content h5 {
            color: #1e40af;
            margin-bottom: 0.25rem;
        }
        
        .training-slots {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
        }
        
        .slot {
            width: 24px;
            height: 24px;
            background: #e2e8f0;
            border-radius: 0.25rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .slot.active {
            background: #3b82f6;
        }
        
        .slot:hover {
            background: #60a5fa;
            transform: scale(1.1);
        }
        
        /* Управление и статистика игры */
        .game-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #eff6ff;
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
            color: #1e40af;
            margin-bottom: 0.25rem;
        }
        
        .game-info-value {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
            color: #3b82f6;
        }
        
        /* Кнопки навигации */
        .navigation-buttons {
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
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            color: white;
        }
        
        .btn-start:hover {
            background: linear-gradient(135deg, #2563eb, #1e3a8a);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
        }
        
        .btn-next {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        
        .btn-next:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: #3b82f6;
            border: 2px solid #3b82f6;
        }
        
        .btn-secondary:hover {
            background: #eff6ff;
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
            border: 3px solid #3b82f6;
            max-width: 500px;
            width: 90%;
        }
        
        .result-message.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        .result-message h3 {
            color: #1e40af;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        
        .score-display {
            font-size: 3rem;
            font-weight: 700;
            color: #3b82f6;
            margin: 1.5rem 0;
        }
        
        .result-details {
            text-align: left;
            background: #f8fafc;
            padding: 1rem;
            border-radius: 0.5rem;
            margin: 1.5rem 0;
        }
        
        .result-details h4 {
            color: #1e40af;
            margin-bottom: 0.75rem;
        }
        
        .result-details ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .result-details li {
            padding: 0.5rem 0;
            color: var(--text-muted);
            border-bottom: 1px solid #e2e8f0;
        }
        
        .result-details li:last-child {
            border-bottom: none;
        }
        
        /* Прогресс бар */
        .progress-container {
            margin: 1.5rem 0;
        }
        
        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #1e40af);
            width: 0%;
            transition: width 0.5s ease;
        }
        
        .progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        /* Инструкции */
        .instructions {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(219, 234, 254, 0.1) 100%);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-top: 2rem;
            border-left: 4px solid #3b82f6;
        }
        
        .instructions h4 {
            color: #1e40af;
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
            color: #3b82f6;
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes scorePulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .game-container {
                padding: 1rem;
            }
            
            .game-header h1 {
                font-size: 2rem;
            }
            
            .strategies-grid {
                grid-template-columns: 1fr;
            }
            
            .training-items {
                grid-template-columns: 1fr;
            }
            
            .game-info {
                flex-direction: column;
                gap: 1rem;
            }
            
            .navigation-buttons {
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
                <i class="fas fa-chess" style="color: #1e40af;"></i>
                Тактическое планирование
            </h1>
            <p>Развивайте стратегическое мышление! Управляйте ресурсами команды и выбирайте оптимальные стратегии.</p>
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
                    <span class="stat-label">Средний балл</span>
                    <span class="stat-value"><?php echo round($userStats['avg_score'], 1); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Всего игр</span>
                    <span class="stat-value"><?php echo $userStats['total_plays']; ?></span>
                </div>
                <?php if ($userStats['last_play']): ?>
                <div class="stat-item">
                    <span class="stat-label">Последняя игра</span>
                    <span class="stat-value" style="font-size: 1rem;">
                        <?php echo date('d.m.Y', strtotime($userStats['last_play'])); ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Игровая область -->
        <div class="game-area-wrapper">
            <!-- Управление и статистика игры -->
            <div class="game-controls">
                <div class="game-info">
                    <div class="game-info-item">
                        <span class="game-info-label">Этап</span>
                        <span class="game-info-value" id="current-stage">1</span>
                    </div>
                    <div class="game-info-item">
                        <span class="game-info-label">Баллы</span>
                        <span class="game-info-value" id="current-score">0</span>
                    </div>
                    <div class="game-info-item">
                        <span class="game-info-label">Время</span>
                        <span class="game-info-value" id="game-time">0:00</span>
                    </div>
                </div>
                
                <button id="startBtn" class="btn-game btn-start">
                    <i class="fas fa-play"></i> Начать игру
                </button>
            </div>
            
            <!-- Игровые этапы -->
            <div class="game-stages">
                <!-- Этап 1: Распределение ресурсов -->
                <div class="game-stage" id="stage1">
                    <div class="stage-header">
                        <h3>Этап 1: Распределение бюджета команды</h3>
                        <p class="stage-description">
                            У вас есть 100 единиц ресурсов. Распределите их между ключевыми направлениями развития команды.
                            Будьте внимательны - оптимальное распределение принесет больше баллов!
                        </p>
                    </div>
                    
                    <div class="resource-sliders">
                        <div class="slider-item">
                            <div class="slider-label">
                                <span>🎮 Оборудование</span>
                                <div class="slider-value" id="equipment-value">20</div>
                            </div>
                            <div class="slider-container">
                                <input type="range" min="0" max="100" value="20" class="resource-slider" data-type="equipment">
                            </div>
                            <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                Компьютеры, периферия, интернет
                            </small>
                        </div>
                        
                        <div class="slider-item">
                            <div class="slider-label">
                                <span>📊 Коучинг и аналитика</span>
                                <div class="slider-value" id="coaching-value">20</div>
                            </div>
                            <div class="slider-container">
                                <input type="range" min="0" max="100" value="20" class="resource-slider" data-type="coaching">
                            </div>
                            <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                Тренеры, аналитики, разборы игр
                            </small>
                        </div>
                        
                        <div class="slider-item">
                            <div class="slider-label">
                                <span>🏕️ Тренировочные сборы</span>
                                <div class="slider-value" id="training-value">20</div>
                            </div>
                            <div class="slider-container">
                                <input type="range" min="0" max="100" value="20" class="resource-slider" data-type="training">
                            </div>
                            <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                Организация сборов, проживание
                            </small>
                        </div>
                        
                        <div class="slider-item">
                            <div class="slider-label">
                                <span>⚕️ Медицинское сопровождение</span>
                                <div class="slider-value" id="medical-value">20</div>
                            </div>
                            <div class="slider-container">
                                <input type="range" min="0" max="100" value="20" class="resource-slider" data-type="medical">
                            </div>
                            <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                Психолог, врач, физиотерапевт
                            </small>
                        </div>
                        
                        <div class="slider-item">
                            <div class="slider-label">
                                <span>📢 Маркетинг и пиар</span>
                                <div class="slider-value" id="marketing-value">20</div>
                            </div>
                            <div class="slider-container">
                                <input type="range" min="0" max="100" value="20" class="resource-slider" data-type="marketing">
                            </div>
                            <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                                Реклама, контент, партнерства
                            </small>
                        </div>
                    </div>
                    
                    <div class="total-resources">
                        Общий бюджет: <span id="total-value">100</span> / 100
                    </div>
                    
                    <div class="navigation-buttons">
                        <button id="nextToStage2" class="btn-game btn-next">
                            <i class="fas fa-arrow-right"></i> Следующий этап
                        </button>
                    </div>
                </div>
                
                <!-- Этап 2: Выбор стратегии -->
                <div class="game-stage" id="stage2">
                    <div class="stage-header">
                        <h3>Этап 2: Выбор стратегии для турнира</h3>
                        <p class="stage-description">
                            Вашей команде предстоит турнир. Перед вами три типа команд-соперников.
                            Выберите оптимальную стратегию для каждого типа.
                        </p>
                    </div>
                    
                    <div class="strategies-grid">
                        <div class="strategy-card" data-opponent="aggressive" data-strategy="">
                            <h4><i class="fas fa-fire"></i> Против агрессивных команд</h4>
                            <p>Соперник играет агрессивно с первых минут, создает давление на всех линиях.</p>
                            <div class="strategy-options" style="margin-top: 1rem;">
                                <select class="strategy-select" data-opponent="aggressive" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid #e2e8f0;">
                                    <option value="">Выберите стратегию</option>
                                    <option value="defensive">Обороняться и играть от защиты</option>
                                    <option value="counter">Контр-агрессия в слабых точках</option>
                                    <option value="scale">Пережить раннюю игру и играть на лейт</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="strategy-card" data-opponent="defensive" data-strategy="">
                            <h4><i class="fas fa-shield-alt"></i> Против защитных команд</h4>
                            <p>Соперник предпочитает защитный стиль, минимальные риски, игра на контроле.</p>
                            <div class="strategy-options" style="margin-top: 1rem;">
                                <select class="strategy-select" data-opponent="defensive" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid #e2e8f0;">
                                    <option value="">Выберите стратегию</option>
                                    <option value="aggressive">Агрессивный прессинг с первых минут</option>
                                    <option value="split">Сплит-пуш и разделение карты</option>
                                    <option value="objective">Фокус на нейтральных целях и объектах</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="strategy-card" data-opponent="innovative" data-strategy="">
                            <h4><i class="fas fa-lightbulb"></i> Против инновационных команд</h4>
                            <p>Соперник использует нестандартные стратегии, пики и тактики.</p>
                            <div class="strategy-options" style="margin-top: 1rem;">
                                <select class="strategy-select" data-opponent="innovative" style="width: 100%; padding: 0.5rem; border-radius: 0.5rem; border: 1px solid #e2e8f0;">
                                    <option value="">Выберите стратегию</option>
                                    <option value="safe">Безопасная стандартная игра</option>
                                    <option value="adapt">Адаптация под соперника в процессе</option>
                                    <option value="innovate">Свои инновации и неожиданные ходы</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="navigation-buttons">
                        <button id="backToStage1" class="btn-game btn-secondary">
                            <i class="fas fa-arrow-left"></i> Назад
                        </button>
                        <button id="nextToStage3" class="btn-game btn-next">
                            <i class="fas fa-arrow-right"></i> Следующий этап
                        </button>
                    </div>
                </div>
                
                <!-- Этап 3: Распределение тренировок -->
                <div class="game-stage" id="stage3">
                    <div class="stage-header">
                        <h3>Этап 3: Приоритизация тренировок</h3>
                        <p class="stage-description">
                            До турнира осталось 2 недели. У вас есть 10 тренировочных сессий.
                            Распределите их между разными направлениями подготовки.
                        </p>
                    </div>
                    
                    <div class="trainings-container">
                        <div class="training-info">
                            <p>Осталось тренировок: <span id="remaining-slots">10</span> / 10</p>
                        </div>
                        
                        <div class="training-items">
                            <div class="training-item" data-type="mechanics">
                                <div class="training-icon">
                                    <i class="fas fa-mouse-pointer"></i>
                                </div>
                                <div class="training-content">
                                    <h5>Механика и индивидуальный скилл</h5>
                                    <div class="training-slots" data-max="4">
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="training-item" data-type="teamwork">
                                <div class="training-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="training-content">
                                    <h5>Командная координация</h5>
                                    <div class="training-slots" data-max="4">
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="training-item" data-type="tactics">
                                <div class="training-icon">
                                    <i class="fas fa-chess-board"></i>
                                </div>
                                <div class="training-content">
                                    <h5>Тактическая подготовка</h5>
                                    <div class="training-slots" data-max="3">
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="training-item" data-type="analysis">
                                <div class="training-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="training-content">
                                    <h5>Анализ соперников</h5>
                                    <div class="training-slots" data-max="2">
                                        <div class="slot"></div>
                                        <div class="slot"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="navigation-buttons">
                        <button id="backToStage2" class="btn-game btn-secondary">
                            <i class="fas fa-arrow-left"></i> Назад
                        </button>
                        <button id="finishGame" class="btn-game btn-start">
                            <i class="fas fa-flag-checkered"></i> Завершить игру
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Кнопки действий -->
        <div class="action-buttons">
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
                <li><i class="fas fa-sliders-h"></i> Этап 1: Распределите 100 единиц ресурсов между 5 направлениями</li>
                <li><i class="fas fa-chess"></i> Этап 2: Выберите оптимальные стратегии против разных типов команд</li>
                <li><i class="fas fa-dumbbell"></i> Этап 3: Распределите 10 тренировочных сессий</li>
                <li><i class="fas fa-trophy"></i> Оптимальные решения приносят больше баллов!</li>
                <li><i class="fas fa-brain"></i> Эта игра развивает стратегическое мышление и планирование</li>
            </ul>
        </div>
    </div>
    
    <!-- Модальное окно с результатами -->
    <div id="resultModal" class="result-message">
        <h3><i class="fas fa-trophy"></i> Игра завершена!</h3>
        <p>Отличная работа! Вот ваши результаты:</p>
        
        <div class="score-display" id="finalScoreDisplay">0</div>
        
        <div class="result-details">
            <h4>Детализация баллов:</h4>
            <ul>
                <li>Распределение ресурсов: <span id="resourceScore">0</span> баллов</li>
                <li>Выбор стратегий: <span id="strategyScore">0</span> баллов</li>
                <li>Приоритизация тренировок: <span id="trainingScore">0</span> баллов</li>
            </ul>
        </div>
        
        <div class="progress-container">
            <div class="progress-bar">
                <div class="progress-fill" id="scoreProgress" style="width: 0%"></div>
            </div>
            <div class="progress-labels">
                <span>0</span>
                <span>50</span>
                <span>100</span>
            </div>
        </div>
        
        <div id="recommendations" style="text-align: left; margin: 1.5rem 0;">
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
        // Класс для управления игрой "Тактическое планирование"
        class TacticalGame {
            constructor() {
                // Элементы DOM
                this.startBtn = document.getElementById('startBtn');
                this.resultModal = document.getElementById('resultModal');
                this.playAgainBtn = document.getElementById('playAgainBtn');
                this.closeResultBtn = document.getElementById('closeResultBtn');
                
                // Элементы статистики
                this.currentStageEl = document.getElementById('current-stage');
                this.currentScoreEl = document.getElementById('current-score');
                this.gameTimeEl = document.getElementById('game-time');
                
                // Элементы этапов
                this.stages = {
                    stage1: document.getElementById('stage1'),
                    stage2: document.getElementById('stage2'),
                    stage3: document.getElementById('stage3')
                };
                
                // Элементы результатов
                this.finalScoreDisplay = document.getElementById('finalScoreDisplay');
                this.resourceScoreEl = document.getElementById('resourceScore');
                this.strategyScoreEl = document.getElementById('strategyScore');
                this.trainingScoreEl = document.getElementById('trainingScore');
                this.scoreProgressEl = document.getElementById('scoreProgress');
                this.recommendationsEl = document.getElementById('recommendations');
                
                // Игровые переменные
                this.currentStage = 1;
                this.totalScore = 0;
                this.startTime = null;
                this.gameActive = false;
                
                // Данные игрока
                this.playerChoices = {
                    resources: {
                        equipment: 20,
                        coaching: 20,
                        training: 20,
                        medical: 20,
                        marketing: 20
                    },
                    strategies: {
                        aggressive: '',
                        defensive: '',
                        innovative: ''
                    },
                    trainings: {
                        mechanics: 0,
                        teamwork: 0,
                        tactics: 0,
                        analysis: 0
                    }
                };
                
                // Оптимальные решения (для оценки)
                this.optimalChoices = {
                    resources: {
                        equipment: 25,
                        coaching: 25,
                        training: 20,
                        medical: 15,
                        marketing: 15
                    },
                    strategies: {
                        aggressive: 'counter',
                        defensive: 'split',
                        innovative: 'adapt'
                    },
                    trainings: {
                        mechanics: 3,
                        teamwork: 3,
                        tactics: 2,
                        analysis: 2
                    }
                };
                
                // Инициализация
                this.init();
            }
            
            init() {
                // Назначаем обработчики событий
                this.startBtn.addEventListener('click', () => this.startGame());
                this.playAgainBtn.addEventListener('click', () => {
                    this.resultModal.classList.remove('active');
                    this.resetGame();
                    setTimeout(() => this.startGame(), 500);
                });
                this.closeResultBtn.addEventListener('click', () => {
                    this.resultModal.classList.remove('active');
                });
                
                // Навигация по этапам
                document.getElementById('nextToStage2').addEventListener('click', () => this.goToStage(2));
                document.getElementById('nextToStage3').addEventListener('click', () => this.goToStage(3));
                document.getElementById('backToStage1').addEventListener('click', () => this.goToStage(1));
                document.getElementById('backToStage2').addEventListener('click', () => this.goToStage(2));
                document.getElementById('finishGame').addEventListener('click', () => this.finishGame());
                
                // Инициализация слайдеров
                this.initSliders();
                
                // Инициализация выбора стратегий
                this.initStrategySelects();
                
                // Инициализация тренировок
                this.initTrainingSlots();
                
                // Обновляем UI
                this.updateUI();
            }
            
            startGame() {
                this.gameActive = true;
                this.startTime = Date.now();
                this.startBtn.disabled = true;
                this.startBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Игра началась';
                
                // Показываем первый этап
                this.goToStage(1);
                
                // Запускаем таймер
                this.updateTimer();
                setInterval(() => this.updateTimer(), 1000);
            }
            
            resetGame() {
                this.currentStage = 1;
                this.totalScore = 0;
                this.startTime = null;
                this.gameActive = false;
                
                // Сброс данных игрока
                this.playerChoices = {
                    resources: {
                        equipment: 20,
                        coaching: 20,
                        training: 20,
                        medical: 20,
                        marketing: 20
                    },
                    strategies: {
                        aggressive: '',
                        defensive: '',
                        innovative: ''
                    },
                    trainings: {
                        mechanics: 0,
                        teamwork: 0,
                        tactics: 0,
                        analysis: 0
                    }
                };
                
                // Сброс UI
                this.startBtn.disabled = false;
                this.startBtn.innerHTML = '<i class="fas fa-play"></i> Начать игру';
                this.updateUI();
                
                // Сброс слайдеров
                this.resetSliders();
                
                // Сброс стратегий
                this.resetStrategies();
                
                // Сброс тренировок
                this.resetTrainings();
            }
            
            goToStage(stage) {
                this.currentStage = stage;
                
                // Скрываем все этапы
                Object.values(this.stages).forEach(stageEl => {
                    stageEl.classList.remove('active');
                });
                
                // Показываем текущий этап
                if (this.stages[`stage${stage}`]) {
                    this.stages[`stage${stage}`].classList.add('active');
                }
                
                // Обновляем UI
                this.updateUI();
                
                // Сохраняем данные текущего этапа
                this.saveCurrentStageData();
            }
            
            saveCurrentStageData() {
                switch(this.currentStage) {
                    case 1:
                        // Данные уже сохраняются при изменении слайдеров
                        break;
                    case 2:
                        // Сохраняем выбранные стратегии
                        const strategySelects = document.querySelectorAll('.strategy-select');
                        strategySelects.forEach(select => {
                            const opponent = select.dataset.opponent;
                            this.playerChoices.strategies[opponent] = select.value;
                        });
                        break;
                    case 3:
                        // Данные тренировок уже сохраняются при клике
                        break;
                }
            }
            
            initSliders() {
                const sliders = document.querySelectorAll('.resource-slider');
                
                sliders.forEach(slider => {
                    const type = slider.dataset.type;
                    const valueEl = document.getElementById(`${type}-value`);
                    
                    // Устанавливаем начальное значение
                    slider.value = this.playerChoices.resources[type];
                    valueEl.textContent = slider.value;
                    
                    // Обработчик изменения
                    slider.addEventListener('input', () => {
                        const newValue = parseInt(slider.value);
                        this.playerChoices.resources[type] = newValue;
                        valueEl.textContent = newValue;
                        
                        // Пересчитываем общую сумму
                        this.calculateTotalResources();
                    });
                });
            }
            
            calculateTotalResources() {
                let total = 0;
                Object.values(this.playerChoices.resources).forEach(value => {
                    total += value;
                });
                
                // Обновляем отображение общей суммы
                const totalEl = document.getElementById('total-value');
                totalEl.textContent = total;
                
                // Подсвечиваем, если сумма не равна 100
                if (total !== 100) {
                    totalEl.style.color = '#ef4444';
                } else {
                    totalEl.style.color = 'white';
                }
            }
            
            initStrategySelects() {
                const selects = document.querySelectorAll('.strategy-select');
                
                selects.forEach(select => {
                    select.addEventListener('change', () => {
                        const opponent = select.dataset.opponent;
                        const value = select.value;
                        
                        // Обновляем данные игрока
                        this.playerChoices.strategies[opponent] = value;
                        
                        // Подсвечиваем карточку
                        const card = select.closest('.strategy-card');
                        card.dataset.strategy = value;
                        
                        if (value) {
                            card.classList.add('selected');
                        } else {
                            card.classList.remove('selected');
                        }
                    });
                });
            }
            
            initTrainingSlots() {
                const slots = document.querySelectorAll('.slot');
                const remainingEl = document.getElementById('remaining-slots');
                
                slots.forEach(slot => {
                    slot.addEventListener('click', () => {
                        if (!this.gameActive) return;
                        
                        const slotsContainer = slot.parentElement;
                        const trainingType = slotsContainer.closest('.training-item').dataset.type;
                        const maxSlots = parseInt(slotsContainer.dataset.max);
                        
                        // Находим индекс кликнутого слота
                        const slotIndex = Array.from(slotsContainer.children).indexOf(slot);
                        
                        // Подсчитываем активные слоты в этой группе
                        const activeSlotsInGroup = Array.from(slotsContainer.children)
                            .filter(s => s.classList.contains('active')).length;
                        
                        // Проверяем можно ли активировать/деактивировать слот
                        if (slot.classList.contains('active')) {
                            // Деактивируем слот и все последующие в этой группе
                            for (let i = slotIndex; i < slotsContainer.children.length; i++) {
                                slotsContainer.children[i].classList.remove('active');
                            }
                        } else {
                            // Активируем все слоты до этого включительно
                            for (let i = 0; i <= slotIndex; i++) {
                                slotsContainer.children[i].classList.add('active');
                            }
                        }
                        
                        // Обновляем количество активных слотов в группе
                        const newActiveCount = Array.from(slotsContainer.children)
                            .filter(s => s.classList.contains('active')).length;
                        
                        // Обновляем данные игрока
                        this.playerChoices.trainings[trainingType] = newActiveCount;
                        
                        // Обновляем оставшиеся слоты
                        this.updateRemainingSlots();
                    });
                });
            }
            
            updateRemainingSlots() {
                const totalUsed = Object.values(this.playerChoices.trainings).reduce((a, b) => a + b, 0);
                const remaining = 10 - totalUsed;
                
                const remainingEl = document.getElementById('remaining-slots');
                remainingEl.textContent = remaining;
                
                // Подсвечиваем, если использовано не все
                if (remaining < 0) {
                    remainingEl.style.color = '#ef4444';
                } else if (remaining > 0) {
                    remainingEl.style.color = '#f59e0b';
                } else {
                    remainingEl.style.color = '#10b981';
                }
            }
            
            resetSliders() {
                const sliders = document.querySelectorAll('.resource-slider');
                sliders.forEach(slider => {
                    const type = slider.dataset.type;
                    const valueEl = document.getElementById(`${type}-value`);
                    
                    slider.value = 20;
                    valueEl.textContent = '20';
                    this.playerChoices.resources[type] = 20;
                });
                
                this.calculateTotalResources();
            }
            
            resetStrategies() {
                const selects = document.querySelectorAll('.strategy-select');
                selects.forEach(select => {
                    select.value = '';
                    this.playerChoices.strategies[select.dataset.opponent] = '';
                    
                    const card = select.closest('.strategy-card');
                    card.classList.remove('selected');
                    card.dataset.strategy = '';
                });
            }
            
            resetTrainings() {
                const slots = document.querySelectorAll('.slot');
                slots.forEach(slot => {
                    slot.classList.remove('active');
                });
                
                Object.keys(this.playerChoices.trainings).forEach(key => {
                    this.playerChoices.trainings[key] = 0;
                });
                
                this.updateRemainingSlots();
            }
            
            finishGame() {
                // Проверяем, что все этапы пройдены
                if (Object.values(this.playerChoices.strategies).some(s => !s)) {
                    alert('Пожалуйста, выберите стратегии для всех типов команд');
                    return;
                }
                
                const totalTrainings = Object.values(this.playerChoices.trainings).reduce((a, b) => a + b, 0);
                if (totalTrainings !== 10) {
                    alert(`Используйте все 10 тренировочных сессий. Использовано: ${totalTrainings}`);
                    return;
                }
                
                // Вычисляем баллы
                const scores = this.calculateScores();
                this.totalScore = scores.total;
                
                // Показываем результаты
                this.showResults(scores);
                
                // Сохраняем результаты
                this.saveResults();
            }
            
            calculateScores() {
                // Баллы за ресурсы (максимум 40)
                let resourceScore = 40;
                Object.keys(this.playerChoices.resources).forEach(key => {
                    const diff = Math.abs(this.playerChoices.resources[key] - this.optimalChoices.resources[key]);
                    resourceScore -= diff * 0.8; // Штраф за отклонение от оптимального
                });
                
                // Проверка общей суммы ресурсов
                const totalResources = Object.values(this.playerChoices.resources).reduce((a, b) => a + b, 0);
                if (totalResources !== 100) {
                    resourceScore -= Math.abs(100 - totalResources) * 2;
                }
                
                resourceScore = Math.max(0, Math.round(resourceScore));
                
                // Баллы за стратегии (максимум 40)
                let strategyScore = 0;
                Object.keys(this.playerChoices.strategies).forEach(key => {
                    if (this.playerChoices.strategies[key] === this.optimalChoices.strategies[key]) {
                        strategyScore += 20; // Полный балл за правильный выбор
                    } else if (this.playerChoices.strategies[key]) {
                        strategyScore += 10; // Половина балла за любой выбор
                    }
                });
                
                // Баллы за тренировки (максимум 20)
                let trainingScore = 20;
                Object.keys(this.playerChoices.trainings).forEach(key => {
                    const diff = Math.abs(this.playerChoices.trainings[key] - this.optimalChoices.trainings[key]);
                    trainingScore -= diff * 2;
                });
                
                trainingScore = Math.max(0, trainingScore);
                
                // Итоговый балл
                const totalScore = resourceScore + strategyScore + trainingScore;
                
                return {
                    resource: resourceScore,
                    strategy: strategyScore,
                    training: trainingScore,
                    total: totalScore
                };
            }
            
            showResults(scores) {
                // Заполняем результаты
                this.finalScoreDisplay.textContent = scores.total;
                this.resourceScoreEl.textContent = scores.resource;
                this.strategyScoreEl.textContent = scores.strategy;
                this.trainingScoreEl.textContent = scores.training;
                
                // Анимация прогресс-бара
                setTimeout(() => {
                    this.scoreProgressEl.style.width = `${scores.total}%`;
                }, 100);
                
                // Генерируем рекомендации
                this.generateRecommendations(scores);
                
                // Показываем модальное окно
                this.resultModal.classList.add('active');
            }
            
            generateRecommendations(scores) {
                let recommendationsHTML = '<h4 style="color: #1e40af; margin-bottom: 0.75rem;">Рекомендации:</h4><ul style="padding-left: 1rem; margin: 0;">';
                
                if (scores.total >= 80) {
                    recommendationsHTML += '<li>Отличное стратегическое мышление! У вас хорошие задатки для роли капитана или драфтера.</li>';
                } else if (scores.total >= 60) {
                    recommendationsHTML += '<li>Хорошие способности к планированию. Рекомендуем изучать профессиональные разборы матчей.</li>';
                } else {
                    recommendationsHTML += '<li>Попробуйте анализировать матчи профессиональных команд и их стратегии.</li>';
                }
                
                if (scores.resource < 30) {
                    recommendationsHTML += '<li>Обратите внимание на распределение ресурсов. В реальных командах обычно больше инвестируют в коучинг и оборудование.</li>';
                }
                
                if (scores.strategy < 30) {
                    recommendationsHTML += '<li>Изучите разные игровые стили команд и эффективные стратегии против них.</li>';
                }
                
                if (scores.training < 15) {
                    recommendationsHTML += '<li>Баланс между индивидуальными и командными тренировками важен для успеха команды.</li>';
                }
                
                recommendationsHTML += '</ul>';
                this.recommendationsEl.innerHTML = recommendationsHTML;
            }
            
async saveResults() {
    try {
        // Отправляем результаты на сервер
        const response = await fetch('../results.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: <?php echo $_SESSION['user_id']; ?>,
                game_type: 'tactical',
                total_score: this.totalScore,
                resource_score: this.playerChoices.resources,
                strategy_score: this.playerChoices.strategies,
                training_score: this.playerChoices.trainings,
                play_time: Math.floor((Date.now() - this.startTime) / 1000),
                score: this.totalScore  // дублируем для game_results
            })
        });
        
        const data = await response.json();
        console.log('Results saved:', data);
        
    } catch (error) {
        console.error('Error saving results:', error);
    }
}
            
            updateTimer() {
                if (!this.startTime) return;
                
                const elapsed = Math.floor((Date.now() - this.startTime) / 1000);
                const minutes = Math.floor(elapsed / 60);
                const seconds = elapsed % 60;
                
                this.gameTimeEl.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            }
            
            updateUI() {
                this.currentStageEl.textContent = this.currentStage;
                this.currentScoreEl.textContent = this.totalScore;
            }
        }
        
        // Инициализация игры при загрузке страницы
        document.addEventListener('DOMContentLoaded', () => {
            const game = new TacticalGame();
            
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