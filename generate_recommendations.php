<?php
/**
 * Генерация персонализированных рекомендаций на основе 7 тестов (по 15 вопросов) и мини-игр
 * Совместимо с CyberOrient
 */

require_once 'config.php';

/**
 * Основная функция генерации рекомендаций
 * @param int $user_id
 * @return bool - успешность генерации
 */
function generate_recommendations(int $user_id): bool
{
    global $pdo;
    
    try {
        // 1. Получаем результаты всех 7 тестов
        $scores = [];
        for ($test_id = 1; $test_id <= 7; $test_id++) {
            $stmt = $pdo->prepare("SELECT total_score FROM test_results WHERE user_id = ? AND test_id = ?");
            $stmt->execute([$user_id, $test_id]);
            $score = $stmt->fetchColumn();
            $scores[$test_id] = $score !== false ? (int)$score : null;
        }
        
        // Проверяем, есть ли хоть какие-то результаты тестов
        $has_results = false;
        foreach ($scores as $score) {
            if ($score !== null) {
                $has_results = true;
                break;
            }
        }
        
        if (!$has_results) {
            return false;
        }

        // 2. Получаем метрики из мини-игр
        $game_metrics = [
            'reaction' => ['accuracy' => 0, 'score' => 0],
            'tactical' => ['score' => 0],
            'team_sync' => ['sync_score' => 0]
        ];
        
        // Скорость реакции
        try {
            $reaction_stmt = $pdo->prepare("
                SELECT AVG(accuracy) as avg_accuracy, MAX(score) as max_score
                FROM reaction_results 
                WHERE user_id = ?
            ");
            $reaction_stmt->execute([$user_id]);
            $reaction = $reaction_stmt->fetch(PDO::FETCH_ASSOC);
            if ($reaction && ($reaction['max_score'] > 0 || $reaction['avg_accuracy'] > 0)) {
                $game_metrics['reaction'] = [
                    'accuracy' => round($reaction['avg_accuracy'] ?? 0),
                    'score' => round($reaction['max_score'] ?? 0)
                ];
            }
        } catch (Exception $e) {}
        
        // Тактическое планирование
        try {
            $tactical_stmt = $pdo->prepare("
                SELECT MAX(total_score) as max_score
                FROM tactical_results 
                WHERE user_id = ?
            ");
            $tactical_stmt->execute([$user_id]);
            $tactical = $tactical_stmt->fetch(PDO::FETCH_ASSOC);
            if ($tactical && ($tactical['max_score'] ?? 0) > 0) {
                $game_metrics['tactical']['score'] = round($tactical['max_score'] ?? 0);
            }
        } catch (Exception $e) {}
        
        // Командное взаимодействие
        try {
            $team_stmt = $pdo->prepare("
                SELECT MAX(sync_score) as max_sync
                FROM team_sync_results 
                WHERE user_id = ?
            ");
            $team_stmt->execute([$user_id]);
            $team = $team_stmt->fetch(PDO::FETCH_ASSOC);
            if ($team && ($team['max_sync'] ?? 0) > 0) {
                $game_metrics['team_sync']['sync_score'] = round($team['max_sync'] ?? 0);
            }
        } catch (Exception $e) {}

        // 3. Нормализация баллов
        $normalize = function(?int $score): string {
            if ($score === null) return 'L';
            if ($score >= 60) return 'H';
            if ($score >= 40) return 'M';
            return 'L';
        };
        
        $prefs           = $normalize($scores[1] ?? null);
        $personality     = $normalize($scores[2] ?? null);
        $motivation      = $normalize($scores[3] ?? null);
        $cognition       = $normalize($scores[4] ?? null);
        $communication   = $normalize($scores[5] ?? null);
        $stressres       = $normalize($scores[6] ?? null);
        $careerinterests = $normalize($scores[7] ?? null);

        // 4. Корректировка на основе игр
        if ($game_metrics['reaction']['accuracy'] > 0) {
            if ($game_metrics['reaction']['accuracy'] >= 85 && $cognition === 'M') {
                $cognition = 'H';
            } elseif ($game_metrics['reaction']['accuracy'] < 60 && $cognition === 'H') {
                $cognition = 'M';
            }
        }
        
        if ($game_metrics['team_sync']['sync_score'] > 0) {
            if ($game_metrics['team_sync']['sync_score'] >= 80 && $communication === 'M') {
                $communication = 'H';
            } elseif ($game_metrics['team_sync']['sync_score'] < 60 && $communication === 'H') {
                $communication = 'M';
            }
        }

        // 5. Очистка старых рекомендаций для этого пользователя
        $pdo->prepare("DELETE FROM recommendations WHERE user_id = ?")->execute([$user_id]);

        // 6. ОСНОВНАЯ РЕКОМЕНДАЦИЯ (type = 'primary')
        if (in_array($motivation, ['H', 'M']) && in_array($prefs, ['H', 'M'])) {
            
            // Определение дисциплины
            if ($prefs === 'H' && $cognition === 'H' && $game_metrics['reaction']['accuracy'] >= 80) {
                $discipline = "CS2 / Valorant";
            } elseif ($prefs === 'H' && $cognition === 'H') {
                $discipline = "Dota 2 / League of Legends";
            } elseif ($prefs === 'H' && $game_metrics['reaction']['accuracy'] >= 70) {
                $discipline = "Apex Legends / Fortnite";
            } elseif ($prefs === 'M' && $cognition === 'H' && $game_metrics['tactical']['score'] >= 40) {
                $discipline = "StarCraft II / Warcraft III";
            } elseif ($prefs === 'M') {
                $discipline = "FIFA / NBA 2K";
            } else {
                $discipline = "Командные игры";
            }

            // Определение роли
            if ($personality === 'H' && $communication === 'H' && $stressres === 'H') {
                $role = "Капитан (IGL)";
            } elseif ($personality === 'H' && $stressres === 'H' && $game_metrics['reaction']['accuracy'] >= 75) {
                $role = "Entry Fragger / Инициатор";
            } elseif ($personality === 'L' && $stressres === 'H' && $game_metrics['reaction']['accuracy'] >= 80) {
                $role = "Снайпер / Кэрри";
            } elseif ($communication === 'H' && $game_metrics['team_sync']['sync_score'] >= 70) {
                $role = "Саппорт / Поддержка";
            } elseif ($game_metrics['tactical']['score'] >= 40) {
                $role = "Тактик / Драфтер";
            } else {
                $role = "Боец / Универсал";
            }

            // Уровень готовности
            if ($motivation === 'H' && $stressres === 'H' && $cognition === 'H') {
                $readiness_level = "professional";
                $level_desc = "профессионал";
            } elseif (in_array($motivation, ['H', 'M']) && in_array($stressres, ['H', 'M'])) {
                $readiness_level = "semi-pro";
                $level_desc = "полупрофессионал";
            } else {
                $readiness_level = "amateur";
                $level_desc = "любитель";
            }

            // Формирование описания
            $description = "🏆 Вам подходит дисциплина {$discipline} на позиции \"{$role}\".\n\n";
            $description .= "Ваш уровень готовности: {$level_desc}.\n";
            $description .= "Рекомендуем начать с 2-3 игр в день и анализировать свои матчи.";
            
            // Следующие шаги
            $next_steps = "1. Начните играть в {$discipline}\n";
            $next_steps .= "2. Смотрите профессиональные матчи для изучения тактик\n";
            $next_steps .= "3. Найдите команду или партнеров для совместной игры\n";
            
            if ($game_metrics['reaction']['accuracy'] < 70 && $game_metrics['reaction']['accuracy'] > 0) {
                $next_steps .= "4. Тренируйте скорость реакции в игре 'Скорость реакции'\n";
            }
            if ($game_metrics['tactical']['score'] < 40 && $game_metrics['tactical']['score'] > 0) {
                $next_steps .= "5. Развивайте стратегическое мышление в игре 'Тактическое планирование'\n";
            }
            if ($game_metrics['team_sync']['sync_score'] < 70 && $game_metrics['team_sync']['sync_score'] > 0) {
                $next_steps .= "6. Работайте над командной синхронизацией в игре 'Командное взаимодействие'";
            }
            
            // Сохраняем основную рекомендацию
            $stmt = $pdo->prepare("
                INSERT INTO recommendations 
                (user_id, type, discipline, role, readiness_level, description, next_steps) 
                VALUES (?, 'primary', ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id,
                $discipline,
                $role,
                $readiness_level,
                $description,
                $next_steps
            ]);

        } else {
            // Если мотивация или предпочтения низкие
            $description = "Соревновательная игра — не ваш приоритет. Рассмотрите нетигровые роли в киберспорте.";
            $next_steps = "1. Пройдите тест 'Профессиональные интересы'\n2. Изучите альтернативные карьерные пути ниже";
            
            $stmt = $pdo->prepare("
                INSERT INTO recommendations 
                (user_id, type, description, next_steps) 
                VALUES (?, 'primary', ?, ?)
            ");
            $stmt->execute([$user_id, $description, $next_steps]);
        }

        // 7. АЛЬТЕРНАТИВНЫЕ РЕКОМЕНДАЦИИ (type = 'alternative')
        if (in_array($careerinterests, ['H', 'M'])) {
            
            // Стример / Кастер
            if ($communication === 'H' && $personality === 'H') {
                $description = "Ведение трансляций и комментирование киберспортивных матчей.\n\n";
                $description .= "Первые шаги: настройте OBS Studio, изучите Twitch/YouTube, определите свою нишу.";
                $next_steps = "1. Настройте OBS Studio\n2. Создайте аккаунт на Twitch\n3. Проведите первую трансляцию";
                
                $stmt = $pdo->prepare("
                    INSERT INTO recommendations 
                    (user_id, type, profession, description, next_steps) 
                    VALUES (?, 'alternative', ?, ?, ?)
                ");
                $stmt->execute([$user_id, "Стример / Кастер", $description, $next_steps]);
            }
            
            // Аналитик матчей
            if (($cognition === 'H' || $game_metrics['tactical']['score'] >= 40) && $motivation === 'H') {
                $description = "Профессиональный разбор тактик, стратегий и статистики команд.\n\n";
                $description .= "Первые шаги: изучите HLTV/Dotabuff, проанализируйте матчи топ-команд, создайте портфолио.";
                $next_steps = "1. Изучите аналитические платформы\n2. Проанализируйте 10 матчей\n3. Создайте портфолио";
                
                $stmt = $pdo->prepare("
                    INSERT INTO recommendations 
                    (user_id, type, profession, description, next_steps) 
                    VALUES (?, 'alternative', ?, ?, ?)
                ");
                $stmt->execute([$user_id, "Аналитик матчей / Тренер", $description, $next_steps]);
            }
            
            // Организатор турниров
            if ($careerinterests === 'H' && ($personality === 'H' || $communication === 'H')) {
                $description = "Планирование и проведение киберспортивных ивентов и турниров.\n\n";
                $description .= "Первые шаги: изучите Challonge/Battlefy, проведите локальный турнир, свяжитесь с клубами.";
                $next_steps = "1. Изучите платформы для турниров\n2. Проведите онлайн-турнир\n3. Свяжитесь с киберспортивными клубами";
                
                $stmt = $pdo->prepare("
                    INSERT INTO recommendations 
                    (user_id, type, profession, description, next_steps) 
                    VALUES (?, 'alternative', ?, ?, ?)
                ");
                $stmt->execute([$user_id, "Организатор турниров", $description, $next_steps]);
            }
            
            // Контент-мейкер (если ничего не подошло)
            $check_count = $pdo->prepare("SELECT COUNT(*) FROM recommendations WHERE user_id = ? AND type = 'alternative'");
            $check_count->execute([$user_id]);
            if ($check_count->fetchColumn() == 0) {
                $description = "Создание обучающих материалов, гайдов и разборов для игроков.\n\n";
                $description .= "Первые шаги: заведите YouTube-канал, создайте обучающее видео, сотрудничайте с другими.";
                $next_steps = "1. Заведите YouTube-канал\n2. Создайте первый гайд\n3. Раскручивайте канал";
                
                $stmt = $pdo->prepare("
                    INSERT INTO recommendations 
                    (user_id, type, profession, description, next_steps) 
                    VALUES (?, 'alternative', ?, ?, ?)
                ");
                $stmt->execute([$user_id, "Контент-мейкер", $description, $next_steps]);
            }
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error generating recommendations for user {$user_id}: " . $e->getMessage());
        return false;
    }
}

// Функция для вызова после тестов/игр
function generate_user_recommendations(int $user_id): bool
{
    return generate_recommendations($user_id);
}
?>