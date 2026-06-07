<?php
$pageTitle = "Тесты и мини-игры - CyberOrient";
include 'header.php';
include 'config.php';

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Функция для получения пути к изображению теста
function getTestImage($testId) {
    $imagePaths = [
        1 => "images/test-1.jpg",
        2 => "images/test-2.jpg", 
        3 => "images/test-3.jpg",
        4 => "images/test-4.jpg",
        5 => "images/test-5.jpg",
        6 => "images/test-6.jpg",
        7 => "images/test-7.jpg"
    ];
    
    // Проверяем существование файла
    $path = isset($imagePaths[$testId]) ? $imagePaths[$testId] : "images/test-default.jpg";
    if (!file_exists($path)) {
        $path = "images/test-default.jpg";
    }
    return $path;
}

// Функция для получения пути к изображению игры
function getGameImage($gameId, $gameName) {
    // Маппинг названий игр на изображения
    $gameImages = [
        'Скорость реакции' => 'images/reaction.jpg',
        'Тактическое планирование' => 'images/tactical.jpg',
        'Командное взаимодействие' => 'images/team-sync.jpg'
    ];
    
    $path = isset($gameImages[$gameName]) ? $gameImages[$gameName] : "images/game-default.jpg";
    
    // Проверяем существование файла
    if (file_exists($path)) {
        return $path;
    }
    
    // Если файл не существует, создаем SVG
    // Определяем цвет на основе названия игры
    $color = '#3b82f6'; // значение по умолчанию
    
    if (strpos($gameName, 'Скорость') !== false) {
        $color = '#ef4444'; // красный
    } elseif (strpos($gameName, 'Тактическое') !== false) {
        $color = '#3b82f6'; // синий
    } elseif (strpos($gameName, 'Командное') !== false) {
        $color = '#10b981'; // зеленый
    }
    
    // Возвращаем SVG с цветным фоном
    return 'data:image/svg+xml;base64,' . base64_encode('
        <svg xmlns="http://www.w3.org/2000/svg" width="400" height="200" viewBox="0 0 400 200">
            <rect width="400" height="200" fill="' . $color . '"/>
            <text x="200" y="100" font-family="Arial, sans-serif" font-size="24" fill="white" 
                  text-anchor="middle" dominant-baseline="middle" font-weight="bold">' . htmlspecialchars($gameName) . '</text>
        </svg>
    ');
}

// Функция для получения URL игры
function getGameUrl($gameName) {
    switch($gameName) {
        case 'Скорость реакции':
            return 'games/reaction.php';
        case 'Тактическое планирование':
            return 'games/tactical.php';
        case 'Командное взаимодействие':
            return 'games/team_sync.php';
        default:
            return '#';
    }
}

// Функция для получения категории игры
function getGameCategory($gameName) {
    if (strpos($gameName, 'Скорость') !== false) {
        return 'Реакция';
    } elseif (strpos($gameName, 'Тактическое') !== false) {
        return 'Стратегия';
    } elseif (strpos($gameName, 'Командное') !== false) {
        return 'Команда';
    }
    return 'Игра';
}

// Функция для получения цвета игры
function getGameColor($gameName) {
    if (strpos($gameName, 'Скорость') !== false) {
        return '#ef4444'; // красный
    } elseif (strpos($gameName, 'Тактическое') !== false) {
        return '#3b82f6'; // синий
    } elseif (strpos($gameName, 'Командное') !== false) {
        return '#10b981'; // зеленый
    }
    return '#f59e0b'; // оранжевый по умолчанию
}

// Функция для получения иконки игры
function getGameIcon($gameName) {
    if (strpos($gameName, 'Скорость') !== false) {
        return 'fas fa-bolt';
    } elseif (strpos($gameName, 'Тактическое') !== false) {
        return 'fas fa-chess';
    } elseif (strpos($gameName, 'Командное') !== false) {
        return 'fas fa-users';
    }
    return 'fas fa-gamepad';
}

// Функция для получения уровня игры (по аналогии с тестами)
function getGameLevel($gameName) {
    if (strpos($gameName, 'Скорость') !== false) {
        return 'Легкая';
    } elseif (strpos($gameName, 'Тактическое') !== false) {
        return 'Средняя';
    } elseif (strpos($gameName, 'Командное') !== false) {
        return 'Средняя';
    }
    return 'Легкая';
}

try {
    // Массив с играми (вместо БД для простоты)
    $games = [
        [
            'id' => 1,
            'name' => 'Скорость реакции',
            'description' => 'Проверьте время реакции на визуальные стимулы. Нажмите на появляющиеся цели как можно быстрее!',
            'duration' => '1 мин'
        ],
        [
            'id' => 2,
            'name' => 'Тактическое планирование',
            'description' => 'Оцените способность к стратегическому мышлению. Расставьте башни для защиты от врагов.',
            'duration' => '3 мин'
        ],
        [
            'id' => 3,
            'name' => 'Командное взаимодействие',
            'description' => 'Проверьте синхронизацию с партнером. Работайте вместе с ботом для решения задач.',
            'duration' => '2 мин'
        ]
    ];

    // Добавляем дополнительные поля к играм (по аналогии с тестами)
    foreach ($games as &$game) {
        $game['category'] = getGameCategory($game['name']);
        $game['color'] = getGameColor($game['name']);
        $game['icon'] = getGameIcon($game['name']);
        $game['url'] = getGameUrl($game['name']);
        $game['image'] = getGameImage($game['id'], $game['name']);
        $game['level'] = getGameLevel($game['name']);
        $game['difficulty'] = $game['level']; // для единообразия
        
        // Получаем статистику для авторизованных пользователей
        if (isset($_SESSION['user_id'])) {
            try {
                $scoreQuery = $pdo->prepare("
                    SELECT MAX(score) as high_score, 
                           AVG(accuracy) as avg_accuracy,
                           COUNT(*) as plays
                    FROM multitask_results 
                    WHERE user_id = ? AND game_type = ?
                ");
                
                // Определяем тип игры для поиска в БД
                $gameType = '';
                if ($game['name'] == 'Скорость реакции') {
                    $gameType = 'reaction';
                } elseif ($game['name'] == 'Тактическое планирование') {
                    $gameType = 'tactical';
                } elseif ($game['name'] == 'Командное взаимодействие') {
                    $gameType = 'team_sync';
                }
                
                $scoreQuery->execute([$_SESSION['user_id'], $gameType]);
                $scoreRow = $scoreQuery->fetch(PDO::FETCH_ASSOC);
                
                if ($scoreRow && $scoreRow['high_score'] !== null) {
                    $game['high_score'] = $scoreRow['high_score'];
                    $game['accuracy'] = round($scoreRow['avg_accuracy'], 1) . '%';
                    $game['plays'] = $scoreRow['plays'];
                }
            } catch (Exception $e) {
                // Игнорируем ошибки при получении статистики
                error_log("Game stats error: " . $e->getMessage());
            }
        }
    }
    unset($game); // разрываем ссылку

    // Получаем все тесты из базы данных
    $testsQuery = "SELECT * FROM tests ORDER BY test_id";
    $stmt = $pdo->query($testsQuery);
    $tests = [];
    
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $test = $row;
        
        // Получаем количество вопросов для теста
        $questionCountQuery = "SELECT COUNT(*) as count FROM questions WHERE test_id = ?";
        $stmt2 = $pdo->prepare($questionCountQuery);
        $stmt2->execute([$row['test_id']]);
        $questionCount = $stmt2->fetch(PDO::FETCH_ASSOC)['count'];
        
        $test['question_count'] = $questionCount;
        $test['duration'] = ceil($questionCount * 0.7) . ' мин';
        
        // Устанавливаем уровень сложности и цвет
        switch($row['test_id']) {
            case 1: 
                $test['level'] = 'Начинающий';
                $test['color'] = 'var(--primary)';
                $test['bg_color'] = 'var(--primary-light)';
                $test['icon'] = 'fas fa-gamepad';
                break;
            case 2: 
                $test['level'] = 'Средний';
                $test['color'] = 'var(--accent)';
                $test['bg_color'] = 'var(--accent-light)';
                $test['icon'] = 'fas fa-user';
                break;
            case 3: 
                $test['level'] = 'Продвинутый';
                $test['color'] = '#10b981';
                $test['bg_color'] = 'rgba(16, 185, 129, 0.1)';
                $test['icon'] = 'fas fa-bolt';
                break;
            case 4: 
                $test['level'] = 'Средний';
                $test['color'] = '#8b5cf6';
                $test['bg_color'] = 'rgba(139, 92, 246, 0.1)';
                $test['icon'] = 'fas fa-brain';
                break;
            case 5: 
                $test['level'] = 'Начинающий';
                $test['color'] = '#0ea5e9';
                $test['bg_color'] = 'rgba(14, 165, 233, 0.1)';
                $test['icon'] = 'fas fa-comments';
                break;
            case 6: 
                $test['level'] = 'Продвинутый';
                $test['color'] = '#ef4444';
                $test['bg_color'] = 'rgba(239, 68, 68, 0.1)';
                $test['icon'] = 'fas fa-heart';
                break;
            case 7: 
                $test['level'] = 'Средний';
                $test['color'] = '#f59e0b';
                $test['bg_color'] = 'rgba(245, 158, 11, 0.1)';
                $test['icon'] = 'fas fa-briefcase';
                break;
            default: 
                $test['level'] = 'Начинающий';
                $test['color'] = 'var(--primary)';
                $test['bg_color'] = 'var(--primary-light)';
                $test['icon'] = 'fas fa-brain';
        }
        
        // Проверяем, прошел ли пользователь тест
        $test['completed'] = false;
        if (isset($_SESSION['user_id'])) {
            $completedQuery = "SELECT * FROM test_results WHERE user_id = ? AND test_id = ?";
            $stmt3 = $pdo->prepare($completedQuery);
            $stmt3->execute([$_SESSION['user_id'], $row['test_id']]);
            if ($stmt3->rowCount() > 0) {
                $test['completed'] = true;
            }
        }
        
        $test['image'] = getTestImage($test['test_id']);
        $tests[] = $test;
    }

    // Обработка поиска
    $searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

    // Фильтрация тестов
    $filteredTests = array_filter($tests, function($test) use ($searchQuery) {
        return empty($searchQuery) || 
            stripos($test['test_name'], $searchQuery) !== false || 
            stripos($test['description'], $searchQuery) !== false;
    });

    // Фильтрация игр
    $filteredGames = array_filter($games, function($game) use ($searchQuery) {
        return empty($searchQuery) || 
            stripos($game['name'], $searchQuery) !== false || 
            stripos($game['description'], $searchQuery) !== false;
    });

} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Специфические стили для страницы тестов */
        .tests-page {
            min-height: 100vh;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--bg-light) 100%);
            padding: 4rem 0;
            text-align: center;
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .page-title {
            font-size: 2.5rem;
            color: var(--text-dark);
            margin-bottom: 1rem;
            font-weight: 700;
        }
        
        .page-desc {
            font-size: 1.125rem;
            color: var(--text-muted);
            margin-bottom: 2rem;
        }
        
        .search-form {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .search-wrapper {
            position: relative;
        }
        
        .search-wrapper input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 1px solid var(--border-light);
            border-radius: 0.5rem;
            font-size: 1rem;
            background-color: var(--bg-white);
            color: var(--text-dark);
        }
        
        .search-btn {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
        }
        
        /* Стили для секций */
        .content-section {
            padding: 3rem 0;
        }
        
        .content-section:nth-child(even) {
            background-color: var(--bg-light);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 1.875rem;
            color: var(--text-dark);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .section-title i {
            color: var(--primary);
        }
        
        .section-count {
            font-size: 1rem;
            color: var(--text-muted);
            background: var(--bg-white);
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            border: 1px solid var(--border-light);
        }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .card {
            background-color: var(--bg-white);
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.12);
        }
        
        .card-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background-color: #f1f5f9;
        }
        
        .card-content {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .level-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .beginner { background-color: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .intermediate { background-color: rgba(245, 158, 11, 0.1); color: #d97706; }
        .advanced { background-color: rgba(239, 68, 68, 0.1); color: #dc2626; }
        
        .difficulty-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .duration {
            color: var(--text-muted);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .plays {
            color: var(--text-muted);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
        }
        
        .card-desc {
            color: var(--text-muted);
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1.5rem;
            flex: 1;
        }
        
        .completed-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background-color: #10b981;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            z-index: 2;
        }
        
        .category-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            z-index: 2;
        }
        
        .score-badge {
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            background-color: rgba(255, 255, 255, 0.9);
            color: var(--text-dark);
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            z-index: 2;
        }
        
        .card-image-wrapper {
            position: relative;
            height: 200px;
            overflow: hidden;
        }
        
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 50%, rgba(0,0,0,0.3));
        }
        
        .image-overlay.dark {
            background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.5));
        }
        
        .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            background-color: var(--bg-white);
            border-radius: 0.75rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            width: 100%;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-game {
            background-color: var(--accent);
            color: white;
        }
        
        .btn-game:hover {
            background-color: var(--accent-dark);
        }
        
        /* Стили для статистики игры */
        .game-stats {
            display: flex;
            gap: 1rem;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid var(--border-light);
        }
        
        .stat-item {
            flex: 1;
            text-align: center;
        }
        
        .stat-label {
            display: block;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 0.25rem;
        }
        
        .stat-value {
            display: block;
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        @media (max-width: 768px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .section-count {
                align-self: flex-start;
            }
            
            .game-stats {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body class="tests-page">
    <!-- Header уже включен через header.php -->
    
    <main>
        <!-- Hero Section -->
        <section class="hero-section">
            <div class="container">
                <div class="hero-content">
                    <h1 class="page-title">Откройте свой потенциал в киберспорте</h1>
                    <p class="page-desc">Пройдите наши специализированные тесты и поиграйте в мини-игры</p>
                    
                    <!-- Search Form -->
                    <form class="search-form" method="GET" action="">
                        <div class="search-wrapper">
                            <input type="text" name="search" placeholder="Поиск тестов и игр..." 
                                   value="<?php echo htmlspecialchars($searchQuery); ?>">
                            <button type="submit" class="search-btn">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
        
        <!-- Секция тестов -->
        <section class="content-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-clipboard-check"></i>
                        Психологические тесты
                    </h2>
                    <div class="section-count">
                        <?php echo count($filteredTests); ?> тестов
                    </div>
                </div>
                
                <div class="cards-grid">
                    <?php if (empty($filteredTests)): ?>
                        <div class="no-results">
                            <h3>Тесты не найдены</h3>
                            <p>Попробуйте изменить параметры поиска</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($filteredTests as $test): ?>
                            <div class="card">
                                <div class="card-image-wrapper">
                                    <img src="<?php echo htmlspecialchars($test['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($test['test_name']); ?>"
                                         class="card-image">
                                    <div class="image-overlay"></div>
                                    
                                    <?php if ($test['completed']): ?>
                                        <span class="completed-badge">
                                            <i class="fas fa-check-circle"></i> Пройден
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-content">
                                    <div class="card-meta">
                                        <span class="level-badge <?php echo strtolower($test['level']); ?>">
                                            <?php echo $test['level']; ?>
                                        </span>
                                        <span class="duration">
                                            <i class="far fa-clock"></i> <?php echo $test['duration']; ?>
                                        </span>
                                    </div>
                                    
                                    <h3 class="card-title"><?php echo htmlspecialchars($test['test_name']); ?></h3>
                                    <p class="card-desc"><?php echo htmlspecialchars($test['description']); ?></p>
                                    
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="test.php?id=<?php echo $test['test_id']; ?>" class="btn btn-primary">
                                            <?php echo $test['completed'] ? '<i class="fas fa-redo"></i> Пройти снова' : '<i class="fas fa-play"></i> Начать тест'; ?>
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-primary">
                                            <i class="fas fa-sign-in-alt"></i> Войти для теста
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        
        <!-- Секция игр -->
        <section class="content-section" style="background-color: var(--bg-light);">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-gamepad"></i>
                        Мини-игры
                    </h2>
                    <div class="section-count">
                        <?php echo count($filteredGames); ?> игр
                    </div>
                </div>
                
                <div class="cards-grid">
                    <?php if (empty($filteredGames)): ?>
                        <div class="no-results">
                            <h3>Игры не найдены</h3>
                            <p>Попробуйте изменить параметры поиска</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($filteredGames as $game): ?>
                            <div class="card">
                                <div class="card-image-wrapper">
                                    <img src="<?php echo htmlspecialchars($game['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($game['name']); ?>"
                                         class="card-image">
                                    <div class="image-overlay dark"></div>
                                    
                                    <!-- Категория игры -->
                                    <span class="category-badge" style="background-color: <?php echo $game['color']; ?>">
                                        <i class="<?php echo $game['icon']; ?>"></i> 
                                        <?php echo $game['category']; ?>
                                    </span>
                                    
                                    <!-- Рекорд -->
                                    <?php if (isset($game['high_score'])): ?>
                                        <span class="score-badge">
                                            <i class="fas fa-trophy"></i> <?php echo $game['high_score']; ?> очков
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-content">
                                    <div class="card-meta">
                                        <span class="difficulty-badge" style="background-color: rgba(<?php echo hexdec(substr($game['color'], 1, 2)) ?>, <?php echo hexdec(substr($game['color'], 3, 2)) ?>, <?php echo hexdec(substr($game['color'], 5, 2)) ?>, 0.1); color: <?php echo $game['color']; ?>;">
                                            <?php echo $game['difficulty']; ?>
                                        </span>
                                        <span class="duration">
                                            <i class="far fa-clock"></i> 
                                            <?php echo $game['duration']; ?>
                                        </span>
                                        <?php if (isset($game['plays'])): ?>
                                            <span class="plays">
                                                <i class="fas fa-play-circle"></i> 
                                                <?php echo $game['plays']; ?> попыток
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <h3 class="card-title"><?php echo htmlspecialchars($game['name']); ?></h3>
                                    <p class="card-desc"><?php echo htmlspecialchars($game['description']); ?></p>
                                    
                                    <!-- Статистика -->
                                    <?php if (isset($game['high_score']) || isset($game['accuracy'])): ?>
                                        <div class="game-stats">
                                            <?php if (isset($game['high_score'])): ?>
                                                <div class="stat-item">
                                                    <span class="stat-label">Рекорд</span>
                                                    <span class="stat-value"><?php echo $game['high_score']; ?></span>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if (isset($game['accuracy'])): ?>
                                                <div class="stat-item">
                                                    <span class="stat-label">Точность</span>
                                                    <span class="stat-value"><?php echo $game['accuracy']; ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Кнопка игры -->
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="<?php echo $game['url']; ?>" class="btn" 
                                           style="background-color: <?php echo $game['color']; ?>; color: white;">
                                            <i class="fas fa-play-circle"></i> 
                                            <?php echo isset($game['plays']) ? 'Играть снова' : 'Играть'; ?>
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn" 
                                           style="background-color: <?php echo $game['color']; ?>; color: white;">
                                            <i class="fas fa-sign-in-alt"></i> Войти для игры
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Поиск с debounce
            const searchInput = document.querySelector('input[name="search"]');
            let searchTimeout;
            
            searchInput?.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.form.submit();
                }, 500);
            });
            
            // Простая анимация карточек без IntersectionObserver
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            });
        });
    </script>

</body>
</html>