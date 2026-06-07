<?php
$pageTitle = "Прохождение теста - CyberOrient";
include 'config.php';

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Проверка ID теста
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: tests.php");
    exit();
}

$test_id = intval($_GET['id']);

try {
    // Получаем данные теста
    $testQuery = "SELECT * FROM tests WHERE test_id = ?";
    $stmt = $pdo->prepare($testQuery);
    $stmt->execute([$test_id]);
    
    if ($stmt->rowCount() === 0) {
        header("Location: tests.php");
        exit();
    }
    
    $test = $stmt->fetch(PDO::FETCH_ASSOC);
    $pageTitle = htmlspecialchars($test['test_name']) . " - CyberOrient";

    // Получаем вопросы для теста
    $questionsQuery = "SELECT * FROM questions WHERE test_id = ? ORDER BY question_id";
    $stmt = $pdo->prepare($questionsQuery);
    $stmt->execute([$test_id]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Получаем ответы для каждого вопроса
    foreach ($questions as &$question) {
        $answersQuery = "SELECT * FROM answers WHERE question_id = ? ORDER BY answer_id";
        $stmt2 = $pdo->prepare($answersQuery);
        $stmt2->execute([$question['question_id']]);
        $question['answers'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($question);

    // Обработка отправки формы
    $isSubmitted = false;
    $totalScore = 0;
    $maxPossibleScore = 0;
    $resultMessage = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_test'])) {
        $isSubmitted = true;
        $answers = $_POST['answers'] ?? [];
        
        // Вычисляем общий балл
        foreach ($answers as $answerId) {
            $weightQuery = "SELECT weight FROM answers WHERE answer_id = ?";
            $stmt = $pdo->prepare($weightQuery);
            $stmt->execute([$answerId]);
            $weight = $stmt->fetch(PDO::FETCH_ASSOC)['weight'];
            $totalScore += $weight;
        }
        
        // Вычисляем максимально возможный балл
        foreach ($questions as $question) {
            $maxWeight = 0;
            foreach ($question['answers'] as $answer) {
                if ($answer['weight'] > $maxWeight) {
                    $maxWeight = $answer['weight'];
                }
            }
            $maxPossibleScore += $maxWeight;
        }
        
        $percentageScore = $maxPossibleScore > 0 ? round(($totalScore / $maxPossibleScore) * 100) : 0;
        
        // Определяем сообщение результата
        if ($percentageScore >= 80) {
            $resultMessage = "Высокий потенциал! У вас отличные способности для киберспорта.";
        } elseif ($percentageScore >= 60) {
            $resultMessage = "Средний потенциал. Вы можете развиваться с регулярной практикой.";
        } else {
            $resultMessage = "Начальный потенциал. Вам стоит начать с основ и постепенно улучшать навыки.";
        }
        
        // Сохраняем результат, если пользователь авторизован
        if (isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
            
            // Проверяем, проходил ли пользователь тест ранее
            $checkQuery = "SELECT * FROM test_results WHERE user_id = ? AND test_id = ?";
            $stmt = $pdo->prepare($checkQuery);
            $stmt->execute([$userId, $test_id]);
            
            if ($stmt->rowCount() > 0) {
                // Обновляем существующий результат
                $updateQuery = "UPDATE test_results SET total_score = ?, completed_at = NOW() 
                               WHERE user_id = ? AND test_id = ?";
                $stmt = $pdo->prepare($updateQuery);
                $stmt->execute([$totalScore, $userId, $test_id]);
            } else {
                // Добавляем новый результат
                $insertQuery = "INSERT INTO test_results (user_id, test_id, total_score, completed_at) 
                               VALUES (?, ?, ?, NOW())";
                $stmt = $pdo->prepare($insertQuery);
                $stmt->execute([$userId, $test_id, $totalScore]);
                        // Сохраняем результат
        $insertQuery = "INSERT INTO test_results (user_id, test_id, total_score) 
                       VALUES (?, ?, ?)";
        $stmt->execute([$userId, $test_id, $totalScore]);
        
        // Генерируем рекомендации
        require_once 'generate_recommendations.php';
        generate_user_recommendations($userId);
            }
            
            // Получаем ID только что сохраненного результата
            $resultIdQuery = "SELECT result_id FROM test_results WHERE user_id = ? AND test_id = ? ORDER BY completed_at DESC LIMIT 1";
            $stmt = $pdo->prepare($resultIdQuery);
            $stmt->execute([$userId, $test_id]);
            $resultData = $stmt->fetch(PDO::FETCH_ASSOC);
            $resultId = $resultData ? $resultData['result_id'] : null;
            
            // Генерируем рекомендацию
            $recommendation = generateRecommendationBasic($userId, $test_id, $totalScore, $maxPossibleScore, $test['test_name'], $percentageScore);
            
            // Сохраняем рекомендацию в таблицу recommendations
            try {
                // Проверяем структуру таблицы recommendations
                $checkTableQuery = "SHOW COLUMNS FROM recommendations";
                $stmt = $pdo->query($checkTableQuery);
                $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Определяем, какой запрос использовать
                if (in_array('result_id', $columns) && $resultId) {
                    // Удаляем старые рекомендации для этого результата, если они есть
                    $deleteQuery = "DELETE FROM recommendations WHERE result_id = ?";
                    $stmt = $pdo->prepare($deleteQuery);
                    $stmt->execute([$resultId]);
                    
                    // Добавляем новую рекомендацию с result_id
                    $insertRecommendation = "INSERT INTO recommendations (user_id, result_id, recommendation_text, created_at) 
                                           VALUES (?, ?, ?, NOW())";
                    $stmt = $pdo->prepare($insertRecommendation);
                    $stmt->execute([$userId, $resultId, $recommendation]);
                } elseif (in_array('recommendation_text', $columns)) {
                    // Используем старую структуру без result_id
                    $insertRecommendation = "INSERT INTO recommendations (user_id, recommendation_text) 
                                           VALUES (?, ?)";
                    $stmt = $pdo->prepare($insertRecommendation);
                    $stmt->execute([$userId, $recommendation]);
                } else {
                    // Создаем таблицу recommendations, если её нет
                    $createTableQuery = "CREATE TABLE IF NOT EXISTS recommendations (
                        recommendation_id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        result_id INT,
                        recommendation_text TEXT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )";
                    $pdo->exec($createTableQuery);
                    
                    // Добавляем рекомендацию
                    if ($resultId) {
                        $insertRecommendation = "INSERT INTO recommendations (user_id, result_id, recommendation_text, created_at) 
                                               VALUES (?, ?, ?, NOW())";
                        $stmt = $pdo->prepare($insertRecommendation);
                        $stmt->execute([$userId, $resultId, $recommendation]);
                    } else {
                        $insertRecommendation = "INSERT INTO recommendations (user_id, recommendation_text, created_at) 
                                               VALUES (?, ?, NOW())";
                        $stmt = $pdo->prepare($insertRecommendation);
                        $stmt->execute([$userId, $recommendation]);
                    }
                }
            } catch (PDOException $e) {
                // Логируем ошибку, но не прерываем выполнение
                error_log("Ошибка при сохранении рекомендации: " . $e->getMessage());
            }
        }
    }

} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}

/**
 * Базовая функция генерации рекомендаций (запасной вариант)
 */
function generateRecommendationBasic($userId, $testId, $totalScore, $maxScore, $testName, $percentage) {
    $recommendations = [
        "На основе вашего результата в тесте \"{$testName}\" ({$percentage}%), мы рекомендуем: ",
        "Ваш результат теста \"{$testName}\" составляет {$percentage}%. "
    ];
    
    if ($percentage >= 80) {
        $recommendations[] = "Поздравляем! У вас отличный потенциал для киберспорта. Рассмотрите возможность профессиональной карьеры.";
        $recommendations[] = "Продолжайте тренироваться и участвовать в турнирах.";
    } elseif ($percentage >= 60) {
        $recommendations[] = "У вас хорошие задатки. Продолжайте развивать навыки через регулярные тренировки.";
        $recommendations[] = "Рекомендуем сосредоточиться на одной-двух играх для углубленного изучения.";
    } else {
        $recommendations[] = "Вам стоит начать с основ киберспорта. Начните с популярных игр для новичков.";
        $recommendations[] = "Рекомендуем пройти обучение основам и регулярно практиковаться.";
    }
    
    $recommendations[] = "Также советуем изучить наши курсы и материалы для дальнейшего развития.";
    
    return implode(" ", $recommendations);
}

// Если функция generateRecommendation не определена, создаем её
if (!function_exists('generateRecommendation')) {
    function generateRecommendation($userId, $testId, $totalScore, $maxScore, $testName) {
        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100) : 0;
        return generateRecommendationBasic($userId, $testId, $totalScore, $maxScore, $testName, $percentage);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .test-header {
            background-color: #f1f5f9;
            padding: 2rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .test-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #0f172a;
        }
        
        .test-description {
            max-width: 700px;
            margin: 0 auto 1.5rem;
            color: #64748b;
        }
        
        .question-list {
            max-width: 800px;
            margin: 0 auto 3rem;
        }
        
        .question-box {
            background-color: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .question-text {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            color: #0f172a;
        }
        
        .answer-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .answer-option {
            position: relative;
            padding-left: 2.5rem;
            cursor: pointer;
        }
        
        .answer-radio {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }
        
        .answer-checkmark {
            position: absolute;
            top: 0;
            left: 0;
            height: 1.5rem;
            width: 1.5rem;
            background-color: #edf2f7;
            border-radius: 50%;
            border: 1px solid #cbd5e0;
            transition: all 0.2s ease;
        }
        
        .answer-option:hover .answer-checkmark {
            background-color: #e2e8f0;
        }
        
        .answer-radio:checked ~ .answer-checkmark {
            background-color: #3b82f6;
            border-color: #3b82f6;
        }
        
        .answer-radio:checked ~ .answer-checkmark:after {
            content: '';
            position: absolute;
            display: block;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 0.5rem;
            height: 0.5rem;
            border-radius: 50%;
            background: white;
        }
        
        .answer-text {
            display: inline-block;
            padding: 0.375rem 0;
            font-size: 1rem;
            color: #0f172a;
        }
        
        .submit-wrapper {
            text-align: center;
            margin-top: 2rem;
        }
        
        .btn-submit {
            background-color: #3b82f6;
            color: white;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.2s ease;
        }
        
        .btn-submit:hover {
            background-color: #2563eb;
        }
        
        .test-result {
            background-color: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            max-width: 800px;
            margin: 2rem auto;
            text-align: center;
        }
        
        .result-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #0f172a;
        }
        
        .score-display {
            font-size: 3rem;
            font-weight: 700;
            color: #3b82f6;
            margin: 1.5rem 0;
        }
        
        .score-percent {
            display: block;
            font-size: 1.5rem;
            color: #64748b;
            margin-top: 0.5rem;
        }
        
        .result-message {
            font-size: 1.125rem;
            margin-bottom: 1.5rem;
            color: #0f172a;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn-back {
            background-color: #f1f5f9;
            color: #0f172a;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .btn-back:hover {
            background-color: #e2e8f0;
        }
        
        .btn-dashboard {
            background-color: #3b82f6;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .btn-dashboard:hover {
            background-color: #2563eb;
        }
        
        .instructions {
            background-color: #f8fafc;
            border-left: 4px solid #3b82f6;
            padding: 1.25rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .instructions-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #0f172a;
        }
        
        .instructions-text {
            color: #64748b;
            font-size: 0.875rem;
            line-height: 1.6;
        }
        
        .instructions-text a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }
        
        .instructions-text a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Header/Navbar -->
    <?php include 'header.php'; ?>
    
    <main class="main-content">
        <?php if (!$isSubmitted): ?>
            <!-- Test Header -->
            <section class="test-header">
                <div class="container">
                    <h1 class="test-title"><?php echo htmlspecialchars($test['test_name']); ?></h1>
                    <p class="test-description"><?php echo htmlspecialchars($test['description']); ?></p>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="instructions">
                            <h3 class="instructions-title">Инструкции</h3>
                            <p class="instructions-text">
                                Ответьте на все вопросы честно и в соответствии с вашими предпочтениями. 
                                После завершения теста вы получите оценку вашего потенциала и рекомендации.
                                Тест займет примерно <?php echo count($questions); ?> минут.
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="instructions">
                            <h3 class="instructions-title">Внимание</h3>
                            <p class="instructions-text">
                                Чтобы сохранить результаты теста и получить персональные рекомендации, 
                                пожалуйста, <a href="auth.php?action=login">войдите в систему</a> или 
                                <a href="auth.php?action=register">зарегистрируйтесь</a>. Вы можете пройти тест без регистрации, 
                                но результаты не будут сохранены.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
            
            <!-- Test Questions Form -->
            <section class="container">
                <form method="POST" action="">
                    <div class="question-list">
                        <?php foreach ($questions as $index => $question): ?>
                            <div class="question-box">
                                <div class="question-text">
                                    <?php echo ($index + 1) . '. ' . htmlspecialchars($question['question_text']); ?>
                                </div>
                                
                                <div class="answer-list">
                                    <?php foreach ($question['answers'] as $answer): ?>
                                        <label class="answer-option">
                                            <input type="radio" name="answers[<?php echo $question['question_id']; ?>]" 
                                                   value="<?php echo $answer['answer_id']; ?>" class="answer-radio" required>
                                            <span class="answer-checkmark"></span>
                                            <span class="answer-text"><?php echo htmlspecialchars($answer['answer_text']); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="submit-wrapper">
                        <button type="submit" name="submit_test" class="btn-submit">
                            Завершить тест
                        </button>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <!-- Test Results -->
            <section class="container">
                <div class="test-result">
                    <h2 class="result-title">Результаты теста</h2>
                    
                    <div class="score-display">
                        <?php echo $totalScore; ?> / <?php echo $maxPossibleScore; ?>
                        <span class="score-percent">
                            <?php echo round(($totalScore / $maxPossibleScore) * 100); ?>%
                        </span>
                    </div>
                    
                    <p class="result-message">
                        <?php echo $resultMessage; ?>
                    </p>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <p>
                            Ваши результаты сохранены. Вы можете увидеть более подробный анализ в личном кабинете.
                        </p>
                    <?php else: ?>
                        <p>
                            Чтобы сохранить ваши результаты и получить персональные рекомендации, 
                            пожалуйста, <a href="auth.php?action=login">войдите в систему</a> или 
                            <a href="auth.php?action=register">зарегистрируйтесь</a>.
                        </p>
                    <?php endif; ?>
                    
                    <div class="action-buttons">
                        <a href="tests.php" class="btn-back">
                            <i class="fas fa-arrow-left"></i> Вернуться к тестам
                        </a>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="dashboard.php" class="btn-dashboard">
                                <i class="fas fa-user"></i> Мой кабинет
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>
    
    <script src="js/main.js"></script>
</body>
</html>