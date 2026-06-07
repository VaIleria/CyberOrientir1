<?php
// results.php - Универсальный обработчик сохранения результатов всех игр
session_start();

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Требуется авторизация']);
    exit();
}

// Подключаем конфигурацию базы данных
require_once 'config.php';

// Получаем данные из POST запроса
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректные данные']);
    exit();
}

// Проверяем обязательные поля
if (!isset($data['user_id']) || !isset($data['game_type']) || !isset($data['score'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Отсутствуют обязательные поля']);
    exit();
}

// Проверяем соответствие user_id с сессией
if ($data['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['error' => 'Несоответствие ID пользователя']);
    exit();
}

try {
    // Определяем game_id по типу игры
    $gameTypes = [
        'reaction' => 1,     // Скорость реакции
        'tactical' => 2,     // Тактическое планирование
        'team_sync' => 3,    // Командное взаимодействие
        'multitask' => 4     // Когнитивный вызов
    ];
    
    if (!isset($gameTypes[$data['game_type']])) {
        http_response_code(400);
        echo json_encode(['error' => 'Неизвестный тип игры']);
        exit();
    }
    
    $game_id = $gameTypes[$data['game_type']];
    
    // Начинаем транзакцию
    $pdo->beginTransaction();
    
    // 1. Сохраняем основной результат в game_results
    $stmt = $pdo->prepare("
        INSERT INTO game_results (user_id, game_id, score, completed_at) 
        VALUES (?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $data['user_id'],
        $game_id,
        $data['score']
    ]);
    
    $game_result_id = $pdo->lastInsertId();
    
    // 2. Сохраняем в специфическую таблицу в зависимости от типа игры
    switch ($data['game_type']) {
        case 'reaction':
            $stmt = $pdo->prepare("
                INSERT INTO reaction_results 
                (user_id, score, accuracy, avg_reaction_time, targets_hit, targets_spawned, play_time) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['score'],
                $data['accuracy'] ?? 0,
                $data['reaction_time'] ?? 0,
                $data['targets_hit'] ?? 0,
                $data['targets_spawned'] ?? 0,
                $data['play_time'] ?? 0
            ]);
            break;
            
        case 'tactical':
            $stmt = $pdo->prepare("
                INSERT INTO tactical_results 
                (user_id, total_score, resource_score, strategy_score, training_score, play_time) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['total_score'] ?? $data['score'],
                json_encode($data['resource_score'] ?? []),
                json_encode($data['strategy_score'] ?? []),
                json_encode($data['training_score'] ?? []),
                $data['play_time'] ?? 0
            ]);
            break;
            
        case 'team_sync':
            $stmt = $pdo->prepare("
                INSERT INTO team_sync_results 
                (user_id, score, sync_score, accuracy, tasks_completed, total_tasks, play_time, actions_taken, sync_actions) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['score'],
                $data['sync_score'] ?? 0,
                $data['accuracy'] ?? 0,
                $data['tasks_completed'] ?? 0,
                $data['total_tasks'] ?? 0,
                $data['play_time'] ?? 0,
                $data['actions_taken'] ?? 0,
                $data['sync_actions'] ?? 0
            ]);
            break;
    }
    
    // 3. Обновляем прогресс пользователя
    $checkTable = $pdo->query("SHOW TABLES LIKE 'user_progress'");
    
    if ($checkTable->rowCount() > 0) {
        // Увеличиваем счетчик пройденных игр
        $stmt = $pdo->prepare("
            UPDATE user_progress 
            SET games_progress = games_progress + 1, 
                overall_progress = overall_progress + 5 
            WHERE user_id = ?
        ");
        $stmt->execute([$data['user_id']]);
    }
    
    // Фиксируем транзакцию
    $pdo->commit();
    
    // Генерируем рекомендации после сохранения игры
    require_once 'generate_recommendations.php';
    generate_user_recommendations($data['user_id']);

    
    // Возвращаем успешный ответ
    echo json_encode([
        'success' => true,
        'result_id' => $game_result_id,
        'game_type' => $data['game_type'],
        'score' => $data['score'],
        'message' => 'Результаты успешно сохранены'
    ]);
    
} catch (Exception $e) {
    // Откатываем транзакцию при ошибке
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        'error' => 'Ошибка при сохранении результатов',
        'details' => $e->getMessage()
    ]);
    error_log("Game results save error: " . $e->getMessage());
}
?>