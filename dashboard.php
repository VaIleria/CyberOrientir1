<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

$page_title = "Личный кабинет - CyberOrient";

try {
    // Получаем данные пользователя
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    // Получаем статистику тестов
    $tests_completed = $pdo->prepare("SELECT COUNT(*) FROM test_results WHERE user_id = ?");
    $tests_completed->execute([$_SESSION['user_id']]);
    $tests_completed = $tests_completed->fetchColumn();
    
    // Получаем статистику игр из game_results
    $games_stats = $pdo->prepare("SELECT COUNT(*) as count, MAX(score) as high_score FROM game_results WHERE user_id = ?");
    $games_stats->execute([$_SESSION['user_id']]);
    $games_stats = $games_stats->fetch();
    $games_played = $games_stats['count'] ?? 0;
    $highest_score = $games_stats['high_score'] ?? 0;
    
    // Получаем статистику из специфических таблиц игр
    $games_data = [];
    
    // Скорость реакции
    $reaction_stats = $pdo->prepare("SELECT COUNT(*) as count, MAX(score) as high_score FROM reaction_results WHERE user_id = ?");
    $reaction_stats->execute([$_SESSION['user_id']]);
    $reaction_stats = $reaction_stats->fetch();
    if ($reaction_stats['count'] > 0) {
        $games_played += $reaction_stats['count'];
        $highest_score = max($highest_score, $reaction_stats['high_score'] ?? 0);
        $games_data['reaction'] = $reaction_stats;
    }
    
    // Тактическое планирование
    $tactical_stats = $pdo->prepare("SELECT COUNT(*) as count, MAX(total_score) as high_score FROM tactical_results WHERE user_id = ?");
    $tactical_stats->execute([$_SESSION['user_id']]);
    $tactical_stats = $tactical_stats->fetch();
    if ($tactical_stats['count'] > 0) {
        $games_played += $tactical_stats['count'];
        $highest_score = max($highest_score, $tactical_stats['high_score'] ?? 0);
        $games_data['tactical'] = $tactical_stats;
    }
    
    // Командное взаимодействие
    $team_sync_stats = $pdo->prepare("SELECT COUNT(*) as count, MAX(score) as high_score FROM team_sync_results WHERE user_id = ?");
    $team_sync_stats->execute([$_SESSION['user_id']]);
    $team_sync_stats = $team_sync_stats->fetch();
    if ($team_sync_stats['count'] > 0) {
        $games_played += $team_sync_stats['count'];
        $highest_score = max($highest_score, $team_sync_stats['high_score'] ?? 0);
        $games_data['team_sync'] = $team_sync_stats;
    }
    
    // Рассчитываем общий прогресс
    $total_tests = $pdo->query("SELECT COUNT(*) FROM tests")->fetchColumn();
    $total_games = $pdo->query("SELECT COUNT(*) FROM mini_games")->fetchColumn();
    
    $test_progress = $total_tests > 0 ? round(($tests_completed / $total_tests) * 100) : 0;
    $game_progress = $total_games > 0 ? round(($games_played / $total_games) * 100) : 0;
    $overall_progress = round(($test_progress + $game_progress) / 2);
    
    // Получаем рекомендации версии 2
    $recommendations = $pdo->prepare("SELECT * FROM recommendations WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
    $recommendations->execute([$_SESSION['user_id']]);
    $recommendations = $recommendations->fetchAll();
    
    // Получаем последние пройденные тесты с деталями
    $completed_tests = $pdo->prepare("SELECT t.test_id, t.test_name, t.description, tr.total_score, tr.completed_at,
                                     CASE 
                                        WHEN tr.total_score >= 60 THEN 'H'
                                        WHEN tr.total_score >= 40 THEN 'M'
                                        ELSE 'L'
                                     END as level
                                     FROM tests t 
                                     JOIN test_results tr ON t.test_id = tr.test_id 
                                     WHERE tr.user_id = ? 
                                     ORDER BY tr.completed_at DESC 
                                     LIMIT 5");
    $completed_tests->execute([$_SESSION['user_id']]);
    $completed_tests = $completed_tests->fetchAll();
    
    // Получаем последние результаты игр из всех таблиц
    $played_games = [];
    
    // Из game_results (если используется)
    $general_games = $pdo->prepare("SELECT g.game_id, g.game_name, gr.score, gr.completed_at, 'general' as type
                                    FROM game_results gr 
                                    JOIN mini_games g ON gr.game_id = g.game_id 
                                    WHERE gr.user_id = ?
                                    ORDER BY gr.completed_at DESC 
                                    LIMIT 5");
    $general_games->execute([$_SESSION['user_id']]);
    $played_games = array_merge($played_games, $general_games->fetchAll());
    
    // Из reaction_results
    $reaction_games = $pdo->prepare("SELECT 'reaction' as type, 'Скорость реакции' as name, score, accuracy, completed_at
                                    FROM reaction_results 
                                    WHERE user_id = ?
                                    ORDER BY completed_at DESC 
                                    LIMIT 3");
    $reaction_games->execute([$_SESSION['user_id']]);
    $played_games = array_merge($played_games, $reaction_games->fetchAll());
    
    // Из tactical_results
    $tactical_games = $pdo->prepare("SELECT 'tactical' as type, 'Тактическое планирование' as name, total_score as score, NULL as accuracy, completed_at
                                    FROM tactical_results 
                                    WHERE user_id = ?
                                    ORDER BY completed_at DESC 
                                    LIMIT 3");
    $tactical_games->execute([$_SESSION['user_id']]);
    $played_games = array_merge($played_games, $tactical_games->fetchAll());
    
    // Из team_sync_results
    $team_sync_games = $pdo->prepare("SELECT 'team_sync' as type, 'Командное взаимодействие' as name, score, accuracy, completed_at
                                    FROM team_sync_results 
                                    WHERE user_id = ?
                                    ORDER BY completed_at DESC 
                                    LIMIT 3");
    $team_sync_games->execute([$_SESSION['user_id']]);
    $played_games = array_merge($played_games, $team_sync_games->fetchAll());
    
    // Сортируем по дате и берем 5 последних
    usort($played_games, function($a, $b) {
        return strtotime($b['completed_at']) - strtotime($a['completed_at']);
    });
    $played_games = array_slice($played_games, 0, 5);
    
    // Получаем достижения пользователя
    $achievements = [
        'first_test' => $tests_completed > 0,
        'five_tests' => $tests_completed >= 5,
        'first_game' => $games_played > 0,
        'high_scorer' => $highest_score >= 80,
        'perfect_accuracy' => false
    ];
    
    // Проверяем точность в играх
    $perfect_accuracy_reaction = $pdo->prepare("SELECT COUNT(*) FROM reaction_results WHERE user_id = ? AND accuracy >= 95");
    $perfect_accuracy_reaction->execute([$_SESSION['user_id']]);
    $reaction_accuracy = $perfect_accuracy_reaction->fetchColumn() > 0;
    
    $perfect_accuracy_team = $pdo->prepare("SELECT COUNT(*) FROM team_sync_results WHERE user_id = ? AND accuracy >= 95");
    $perfect_accuracy_team->execute([$_SESSION['user_id']]);
    $team_accuracy = $perfect_accuracy_team->fetchColumn() > 0;
    
    $achievements['perfect_accuracy'] = $reaction_accuracy || $team_accuracy;
    
    // Получаем средний балл по тестам
    $avg_score = $pdo->prepare("SELECT AVG(total_score) as avg_score FROM test_results WHERE user_id = ?");
    $avg_score->execute([$_SESSION['user_id']]);
    $avg_score = round($avg_score->fetchColumn() ?? 0);
    
    // Получаем активность пользователя
    $recent_activity = [];
    
    foreach ($completed_tests as $test) {
        $recent_activity[] = [
            'type' => 'test',
            'title' => $test['test_name'],
            'score' => $test['total_score'],
            'date' => $test['completed_at'],
            'level' => $test['level']
        ];
    }
    
    foreach ($played_games as $game) {
        $recent_activity[] = [
            'type' => 'game',
            'title' => $game['name'] ?? $game['game_name'] ?? 'Игра',
            'score' => $game['score'],
            'date' => $game['completed_at']
        ];
    }
    
    // Сортируем активность по дате и берем 6 последних
    usort($recent_activity, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
    $recent_activity = array_slice($recent_activity, 0, 6);
    
    // Получаем топовые рекомендации
    $top_recommendations = [];
    foreach ($recommendations as $rec) {
        if ($rec['type'] == 'primary') {
            $top_recommendations[] = $rec;
        }
    }
    if (empty($top_recommendations) && !empty($recommendations)) {
        $top_recommendations[] = $recommendations[0];
    }
    
    // Получаем общую статистику по типам игр
    $game_types_stats = [
        'reaction' => ['played' => 0, 'best_score' => 0, 'avg_accuracy' => 0],
        'tactical' => ['played' => 0, 'best_score' => 0],
        'team_sync' => ['played' => 0, 'best_score' => 0, 'best_sync' => 0]
    ];
    
    if (isset($games_data['reaction'])) {
        $game_types_stats['reaction']['played'] = $games_data['reaction']['count'];
        $game_types_stats['reaction']['best_score'] = $games_data['reaction']['high_score'];
        // Получаем среднюю точность
        $avg_acc = $pdo->prepare("SELECT AVG(accuracy) as avg_accuracy FROM reaction_results WHERE user_id = ?");
        $avg_acc->execute([$_SESSION['user_id']]);
        $game_types_stats['reaction']['avg_accuracy'] = round($avg_acc->fetchColumn() ?? 0, 1);
    }
    
    if (isset($games_data['tactical'])) {
        $game_types_stats['tactical']['played'] = $games_data['tactical']['count'];
        $game_types_stats['tactical']['best_score'] = $games_data['tactical']['high_score'];
    }
    
    if (isset($games_data['team_sync'])) {
        $game_types_stats['team_sync']['played'] = $games_data['team_sync']['count'];
        $game_types_stats['team_sync']['best_score'] = $games_data['team_sync']['high_score'];
        // Получаем лучшую синхронизацию
        $best_sync = $pdo->prepare("SELECT MAX(sync_score) as best_sync FROM team_sync_results WHERE user_id = ?");
        $best_sync->execute([$_SESSION['user_id']]);
        $game_types_stats['team_sync']['best_sync'] = $best_sync->fetchColumn();
    }
    
} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}

$page_title = "Личный кабинет - CyberOrient";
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
                /* Стили для личного кабинета */
        .dashboard-page {
            min-height: 100vh;
            background-color: var(--bg-light);
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 4rem 0 3rem;
            position: relative;
            overflow: hidden;
            margin-bottom: 3rem;
        }
        
        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255,255,255,0.05) 0%, transparent 50%);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            position: relative;
            z-index: 2;
        }
        
        .avatar-large {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 700;
            color: white;
            border: 4px solid white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .user-info h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }
        
        .user-info p {
            color: rgba(255,255,255,0.9);
            font-size: 1rem;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            position: relative;
            z-index: 2;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: white;
        }
        
        .stat-card p {
            color: rgba(255,255,255,0.8);
            font-size: 0.875rem;
        }
        
        .dashboard-content {
            padding: 0 0 3rem;
        }
        
        .section-title {
            font-size: 1.75rem;
            color: var(--text-dark);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .section-title i {
            color: var(--primary);
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .main-column, .sidebar {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .card {
            background-color: var(--bg-white);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .card-header h3 {
            font-size: 1.25rem;
            color: var(--text-dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-more {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .btn-more:hover {
            text-decoration: underline;
        }
        
        .activity-list, .recommendation-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .activity-item, .recommendation-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background-color: var(--bg-light);
            border-radius: 0.75rem;
            transition: background-color 0.3s ease;
        }
        
        .activity-item:hover, .recommendation-item:hover {
            background-color: rgba(44, 82, 130, 0.05);
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        
        .activity-icon.test {
            background-color: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .activity-icon.game {
            background-color: rgba(249, 115, 22, 0.1);
            color: #f97316;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-details h4 {
            font-size: 1rem;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }
        
        .activity-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .score-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .score-high { background-color: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .score-medium { background-color: rgba(245, 158, 11, 0.1); color: #d97706; }
        .score-low { background-color: rgba(239, 68, 68, 0.1); color: #dc2626; }
        
        .progress-section {
            margin-top: 1.5rem;
        }
        
        .progress-item {
            margin-bottom: 1rem;
        }
        
        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .progress-label {
            font-size: 0.875rem;
            color: var(--text-dark);
            font-weight: 500;
        }
        
        .progress-value {
            font-size: 0.875rem;
            color: var(--primary);
            font-weight: 600;
        }
        
        .progress-bar {
            height: 8px;
            background-color: var(--border-light);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--primary-dark));
            border-radius: 4px;
            transition: width 1s ease;
        }
        
        .recommendation-item {
            padding: 1.25rem;
            border-left: 3px solid var(--primary);
        }
        
        .recommendation-type {
            font-size: 0.75rem;
            color: var(--primary);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 0.5rem;
            letter-spacing: 0.5px;
        }
        
        .recommendation-title {
            font-size: 1rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .recommendation-desc {
            font-size: 0.875rem;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 0.75rem;
        }
        
        .recommendation-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-primary { background-color: var(--primary-light); color: var(--primary); }
        .badge-success { background-color: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .badge-warning { background-color: rgba(245, 158, 11, 0.1); color: #d97706; }
        
        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 1rem;
        }
        
        .achievement-item {
            text-align: center;
            padding: 1rem;
            background-color: var(--bg-light);
            border-radius: 0.75rem;
            transition: transform 0.3s ease;
        }
        
        .achievement-item:hover {
            transform: translateY(-3px);
        }
        
        .achievement-item.locked {
            opacity: 0.5;
        }
        
        .achievement-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.75rem;
            font-size: 1.25rem;
        }
        
        .achievement-icon.unlocked { background-color: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .achievement-icon.locked { background-color: var(--border-light); color: var(--text-muted); }
        
        .achievement-title {
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .achievement-desc {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .progress-stats {
            background: linear-gradient(135deg, rgba(44, 82, 130, 0.05), rgba(44, 82, 130, 0.1));
            border-radius: 1rem;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        
        .progress-stats h4 {
            font-size: 1rem;
            color: var(--text-dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .progress-stats h4 i {
            color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .avatar-large {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }
            
            .user-info h1 {
                font-size: 2rem;
            }
            
            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        .logout-btn {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.5rem 1.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
            z-index: 10;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border-light);
        }
        
        .empty-state h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        
        .empty-state p {
            margin-bottom: 1.5rem;
        }
        
        .btn-start {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            text-decoration: none;
            border-radius: 0.5rem;
            font-weight: 500;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .btn-start:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 82, 130, 0.3);
            color: white;
        }
        /* Стили остаются такими же, только добавлю классы для иконок игр */
        .activity-icon.reaction { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .activity-icon.tactical { background-color: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .activity-icon.team_sync { background-color: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .activity-icon.general { background-color: rgba(249, 115, 22, 0.1); color: #f97316; }
        
        .game-type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .badge-reaction { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .badge-tactical { background-color: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .badge-team_sync { background-color: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .badge-general { background-color: rgba(249, 115, 22, 0.1); color: #f97316; }
        
        /* Статистика по типам игр */
        .game-type-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .game-type-stat {
            background: var(--bg-light);
            border-radius: 0.75rem;
            padding: 1rem;
            text-align: center;
        }
        
        .game-type-stat h4 {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .game-type-stat .value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .game-type-stat .label {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }
    </style>
</head>
<body class="dashboard-page">
    <!-- Header уже включен через header.php -->
    
    <!-- Main Dashboard -->
    <main>
        <!-- Hero Dashboard Header -->
        <section class="dashboard-header">
            <div class="container">
                <!-- Кнопка выхода -->
                <a href="logout.php" class="logout-btn" onclick="return confirm('Вы уверены, что хотите выйти?');">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
                
                <!-- Профиль пользователя -->
                <div class="profile-header">
                    <div class="avatar-large">
                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                    </div>
                    <div class="user-info">
                        <h1><?= htmlspecialchars($user['username']) ?></h1>
                        <p>
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?> • 
                            Участник с <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                        </p>
                        <div class="progress-section" style="max-width: 400px; margin-top: 1rem;">
                            <div class="progress-item">
                                <div class="progress-header">
                                    <span class="progress-label">Общий прогресс</span>
                                    <span class="progress-value"><?= $overall_progress ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $overall_progress ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Основная статистика -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <h3><?= $tests_completed ?></h3>
                        <p>Пройдено тестов</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= $games_played ?></h3>
                        <p>Сыграно игр</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= $highest_score ?></h3>
                        <p>Лучший счет</p>
                    </div>
                    <div class="stat-card">
                        <h3><?= $avg_score ?></h3>
                        <p>Средний балл</p>
                    </div>
                </div>
                
                <!-- Статистика по типам игр (если есть игры) -->
                <?php if ($games_played > 0): ?>
                <div class="game-type-stats" style="margin-top: 2rem;">
                    <?php if ($game_types_stats['reaction']['played'] > 0): ?>
                    <div class="game-type-stat">
                        <h4><i class="fas fa-bolt" style="color: #ef4444;"></i> Скорость реакции</h4>
                        <div class="value"><?= $game_types_stats['reaction']['best_score'] ?></div>
                        <div class="label">Рекорд</div>
                        <?php if ($game_types_stats['reaction']['avg_accuracy'] > 0): ?>
                        <div class="label">Точность: <?= $game_types_stats['reaction']['avg_accuracy'] ?>%</div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($game_types_stats['tactical']['played'] > 0): ?>
                    <div class="game-type-stat">
                        <h4><i class="fas fa-chess" style="color: #3b82f6;"></i> Тактическое</h4>
                        <div class="value"><?= $game_types_stats['tactical']['best_score'] ?></div>
                        <div class="label">Лучший балл</div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($game_types_stats['team_sync']['played'] > 0): ?>
                    <div class="game-type-stat">
                        <h4><i class="fas fa-users" style="color: #16a34a;"></i> Командная</h4>
                        <div class="value"><?= $game_types_stats['team_sync']['best_score'] ?></div>
                        <div class="label">Рекорд</div>
                        <?php if ($game_types_stats['team_sync']['best_sync']): ?>
                        <div class="label">Синхр.: <?= $game_types_stats['team_sync']['best_sync'] ?>%</div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>
        
        <!-- Основное содержимое -->
        <section class="dashboard-content">
            <div class="container">
                <div class="content-grid">
                    <!-- Основная колонка -->
                    <div class="main-column">
                        <!-- Последняя активность -->
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-history"></i> Последняя активность</h3>
                                <?php if (!empty($recent_activity)): ?>
                                    <a href="activity.php" class="btn-more">Вся активность →</a>
                                <?php endif; ?>
                            </div>
                            <?php if (empty($recent_activity)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-calendar-plus"></i>
                                    <h3>У вас еще нет активности</h3>
                                    <p>Начните проходить тесты и играть в игры, чтобы отслеживать свой прогресс!</p>
                                    <a href="tests.php" class="btn-start">
                                        <i class="fas fa-play"></i> Начать тестирование
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="activity-list">
                                    <?php foreach ($recent_activity as $activity): 
                                        // Определяем тип иконки для игры
                                        $game_icon = 'gamepad';
                                        $game_class = 'game';
                                        if (isset($activity['game_type'])) {
                                            switch($activity['game_type']) {
                                                case 'reaction': 
                                                    $game_icon = 'bolt';
                                                    $game_class = 'reaction';
                                                    break;
                                                case 'tactical': 
                                                    $game_icon = 'chess';
                                                    $game_class = 'tactical';
                                                    break;
                                                case 'team_sync': 
                                                    $game_icon = 'users';
                                                    $game_class = 'team_sync';
                                                    break;
                                                default: 
                                                    $game_icon = 'gamepad';
                                                    $game_class = 'general';
                                            }
                                        }
                                    ?>
                                        <div class="activity-item">
                                            <div class="activity-icon <?= $activity['type'] == 'test' ? 'test' : $game_class ?>">
                                                <i class="fas fa-<?= $activity['type'] == 'test' ? 'clipboard-check' : $game_icon ?>"></i>
                                            </div>
                                            <div class="activity-details">
                                                <h4><?= htmlspecialchars($activity['title']) ?></h4>
                                                <div class="activity-meta">
                                                    <span><i class="far fa-clock"></i> <?= date('d.m.Y H:i', strtotime($activity['date'])) ?></span>
                                                    <?php if (isset($activity['score'])): 
                                                        $score_class = $activity['score'] >= 60 ? 'score-high' : 
                                                                    ($activity['score'] >= 40 ? 'score-medium' : 'score-low');
                                                    ?>
                                                        <span class="score-badge <?= $score_class ?>">
                                                            <i class="fas fa-chart-line"></i> <?= $activity['score'] ?> баллов
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($activity['type'] == 'game' && isset($activity['game_type'])): ?>
                                                        <?php $badge_class = 'badge-' . $activity['game_type']; ?>
                                                        <span class="game-type-badge <?= $badge_class ?>">
                                                            <?php 
                                                                switch($activity['game_type']) {
                                                                    case 'reaction': echo 'Реакция'; break;
                                                                    case 'tactical': echo 'Тактика'; break;
                                                                    case 'team_sync': echo 'Команда'; break;
                                                                    default: echo 'Игра';
                                                                }
                                                            ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Рекомендации -->
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-bullseye"></i> Персональные рекомендации</h3>
                                <?php if (!empty($top_recommendations)): ?>
                                    <a href="recommendations.php" class="btn-more">Все рекомендации →</a>
                                <?php endif; ?>
                            </div>
                            <?php if (empty($top_recommendations)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-lightbulb"></i>
                                    <h3>Нет рекомендаций</h3>
                                    <p>Пройдите тесты и игры, чтобы получить персональные рекомендации по киберспортивной карьере</p>
                                    <a href="tests.php" class="btn-start">
                                        <i class="fas fa-clipboard-check"></i> Пройти тесты
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="recommendation-list">
                                    <?php foreach ($top_recommendations as $rec): ?>
                                        <div class="recommendation-item">
                                            <div class="recommendation-type">
                                                <?= $rec['type'] == 'primary' ? 'Основная рекомендация' : 'Альтернативная роль' ?>
                                            </div>
                                            <h4 class="recommendation-title">
                                                <?= htmlspecialchars($rec['discipline'] ?? $rec['profession'] ?? 'Рекомендация') ?>
                                            </h4>
                                            <p class="recommendation-desc"><?= htmlspecialchars($rec['description']) ?></p>
                                            <div class="recommendation-meta">
                                                <?php if ($rec['role']): ?>
                                                    <span class="badge badge-primary"><?= $rec['role'] ?></span>
                                                <?php endif; ?>
                                                <?php if ($rec['readiness_level']): ?>
                                                    <?php 
                                                        $level_class = $rec['readiness_level'] == 'professional' ? 'badge-success' : 
                                                                    ($rec['readiness_level'] == 'semi-pro' ? 'badge-warning' : 'badge-primary');
                                                        $level_text = $rec['readiness_level'] == 'professional' ? 'Профессионал' :
                                                                    ($rec['readiness_level'] == 'semi-pro' ? 'Полупрофессионал' : 'Любитель');
                                                    ?>
                                                    <span class="badge <?= $level_class ?>"><?= $level_text ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Боковая колонка -->
                    <div class="sidebar">
                        <!-- Прогресс -->
                        <div class="card">
                            <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-chart-simple"></i> Ваш прогресс</h3>
                            <div class="progress-section">
                                <div class="progress-item">
                                    <div class="progress-header">
                                        <span class="progress-label">Тесты</span>
                                        <span class="progress-value"><?= $test_progress ?>%</span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $test_progress ?>%"></div>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                        <?= $tests_completed ?> из <?= $total_tests ?> тестов
                                    </div>
                                </div>
                                
                                <div class="progress-item">
                                    <div class="progress-header">
                                        <span class="progress-label">Мини-игры</span>
                                        <span class="progress-value"><?= $game_progress ?>%</span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $game_progress ?>%"></div>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                        <?= $games_played ?> из <?= $total_games ?> игр
                                    </div>
                                </div>
                            </div>
                            
                            <div class="progress-stats">
                                <h4><i class="fas fa-trophy"></i> Достижения</h4>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 10px; height: 10px; border-radius: 50%; background-color: #16a34a;"></div>
                                        <span style="font-size: 0.75rem; color: var(--text-dark);">
                                            <?= array_sum($achievements) ?> из 5 разблокировано
                                        </span>
                                    </div>
                                    <a href="achievements.php" style="font-size: 0.75rem; color: var(--primary); text-decoration: none;">
                                        Подробнее →
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Достижения -->
                        <div class="card">
                            <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-award"></i> Достижения</h3>
                            <div class="achievements-grid">
                                <div class="achievement-item <?= !$achievements['first_test'] ? 'locked' : '' ?>">
                                    <div class="achievement-icon <?= $achievements['first_test'] ? 'unlocked' : 'locked' ?>">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="achievement-title">Первый тест</div>
                                    <div class="achievement-desc">Пройдите свой первый тест</div>
                                </div>
                                
                                <div class="achievement-item <?= !$achievements['five_tests'] ? 'locked' : '' ?>">
                                    <div class="achievement-icon <?= $achievements['five_tests'] ? 'unlocked' : 'locked' ?>">
                                        <i class="fas fa-star"></i>
                                    </div>
                                    <div class="achievement-title">Эксперт тестов</div>
                                    <div class="achievement-desc">Пройдите 5 тестов</div>
                                </div>
                                
                                <div class="achievement-item <?= !$achievements['first_game'] ? 'locked' : '' ?>">
                                    <div class="achievement-icon <?= $achievements['first_game'] ? 'unlocked' : 'locked' ?>">
                                        <i class="fas fa-gamepad"></i>
                                    </div>
                                    <div class="achievement-title">Первый игрок</div>
                                    <div class="achievement-desc">Сыграйте в первую игру</div>
                                </div>
                                
                                <div class="achievement-item <?= !$achievements['high_scorer'] ? 'locked' : '' ?>">
                                    <div class="achievement-icon <?= $achievements['high_scorer'] ? 'unlocked' : 'locked' ?>">
                                        <i class="fas fa-trophy"></i>
                                    </div>
                                    <div class="achievement-title">Высокий балл</div>
                                    <div class="achievement-desc">Наберите 80+ очков</div>
                                </div>
                            </div>
                            
                            <?php if ($achievements['perfect_accuracy']): ?>
                                <div style="margin-top: 1rem; text-align: center;">
                                    <div class="badge badge-success" style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <i class="fas fa-bullseye"></i> 95%+ точности
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Анимация прогресс-баров при загрузке
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 300);
            });
            
            // Анимация карточек статистики
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Анимация карточек при скролле
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            document.querySelectorAll('.card').forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                observer.observe(card);
            });
        });
    </script>
</body>
</html>