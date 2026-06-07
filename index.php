<?php
session_start();
require_once 'config.php';

$page_title = "CyberOrientir - Найдите свое призвание в киберспорте";
include 'header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="section hero" style="background: linear-gradient(180deg, var(--primary-light) 0%, var(--bg-light) 100%);">
        <div class="container">
            <div class="section-header">
                <h1>Найди свое призвание в киберспорте</h1>
                <p class="text-muted" style="max-width: 600px; margin: 0 auto 2rem;">
                    Определите свои сильные стороны и начните свой путь в мире киберспорта с CyberOrientir
                </p>
                <div class="hero-buttons" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-bottom: 3rem;">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="tests.php" class="btn btn-primary">Пройти тестирование</a>
                        <a href="dashboard.php" class="btn btn-secondary">Личный кабинет</a>
                    <?php else: ?>
                        <a href="tests.php" class="btn btn-primary">Пройти тестирование</a>
                        <a href="register.php" class="btn btn-secondary">Зарегистрироваться</a>
                    <?php endif; ?>
                </div>
                <div class="grid grid-cols-3" style="max-width: 800px; margin: 0 auto;">
                    <div class="text-center">
                        <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">7</div>
                        <div class="text-muted">Профессиональных тестов</div>
                    </div>
                    <div class="text-center">
                        <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">3</div>
                        <div class="text-muted">Мини-игры</div>
                    </div>
                    <div class="text-center">
                        <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">∞</div>
                        <div class="text-muted">Возможностей</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2>Откройте свой потенциал в киберспорте</h2>
                <p class="text-muted">Наша платформа поможет определить ваши таланты и проложить путь к успеху</p>
            </div>
            <div class="grid grid-cols-2">
                <div class="card" style="padding: 2rem;">
                    <div class="feature-icon" style="width: 60px; height: 60px; background-color: var(--primary-light); color: var(--primary); border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-brain"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Персонализированные тесты</h3>
                    <p class="text-muted">Определите свои способности с помощью 7 тестов: личности, мотивации, когнитивных способностей и других</p>
                </div>
                <div class="card" style="padding: 2rem;">
                    <div class="feature-icon" style="width: 60px; height: 60px; background-color: var(--accent-light); color: var(--accent); border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-gamepad"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Игровые вызовы</h3>
                    <p class="text-muted">Проверьте свои навыки в 3 уникальных мини-играх на реакцию, тактику и командную работу</p>
                </div>
                <div class="card" style="padding: 2rem;">
                    <div class="feature-icon" style="width: 60px; height: 60px; background-color: var(--primary-light); color: var(--primary); border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Детальная аналитика</h3>
                    <p class="text-muted">Отслеживайте свой прогресс и получайте подробные отчеты о ваших сильных сторонах</p>
                </div>
                <div class="card" style="padding: 2rem;">
                    <div class="feature-icon" style="width: 60px; height: 60px; background-color: var(--accent-light); color: var(--accent); border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Персональные рекомендации</h3>
                    <p class="text-muted">Получите индивидуальные рекомендации по игровым дисциплинам и ролям в команде</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Tests Section -->
    <section class="section" style="background-color: var(--bg-light);">
        <div class="container">
            <div class="section-header">
                <h2>Наши тесты</h2>
                <p class="text-muted">Полная система тестирования для определения вашего потенциала</p>
            </div>
            <div class="grid grid-cols-3">
                <?php
                $tests = $pdo->query("SELECT * FROM tests ORDER BY test_id LIMIT 3")->fetchAll();
                foreach ($tests as $test): 
                    // Определяем цвет и иконку для теста
                    switch($test['test_id']) {
                        case 1:
                            $icon = 'fas fa-gamepad';
                            $color = 'var(--primary)';
                            $bg_color = 'var(--primary-light)';
                            break;
                        case 2:
                            $icon = 'fas fa-user';
                            $color = 'var(--accent)';
                            $bg_color = 'var(--accent-light)';
                            break;
                        case 3:
                            $icon = 'fas fa-bolt';
                            $color = 'var(--success)';
                            $bg_color = 'rgba(34, 197, 94, 0.1)';
                            break;
                        default:
                            $icon = 'fas fa-brain';
                            $color = 'var(--primary)';
                            $bg_color = 'var(--primary-light)';
                    }
                ?>
                <div class="card fade-in">
                    <div style="padding: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                            <div style="width: 48px; height: 48px; background-color: <?= $bg_color ?>; color: <?= $color ?>; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                                <i class="<?= $icon ?>"></i>
                            </div>
                            <div>
                                <h3 style="margin: 0; font-size: 1.25rem;"><?= htmlspecialchars($test['test_name']) ?></h3>
                                <span style="color: var(--text-muted); font-size: 0.875rem;">15 вопросов</span>
                            </div>
                        </div>
                        <p class="text-muted" style="margin-bottom: 1.5rem; line-height: 1.6;"><?= htmlspecialchars($test['description']) ?></p>
                        <a href="test.php?id=<?= $test['test_id'] ?>" class="btn btn-primary" style="width: 100%;">Пройти тест</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center" style="margin-top: 2rem;">
                <a href="tests.php" class="btn btn-secondary">Смотреть все тесты</a>
            </div>
        </div>
    </section>

    <!-- Mini-Games Section -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2>Игровые вызовы</h2>
                <p class="text-muted">Проверьте и улучшите свои ключевые игровые навыки</p>
            </div>
            <div class="grid grid-cols-3">
                <?php
                $games = $pdo->query("SELECT * FROM mini_games WHERE game_id IN (1,2,3)")->fetchAll();
                foreach ($games as $game): 
                    // Определяем цвет, иконку и описание для каждой игры
                    switch($game['game_id']) {
                        case 1: // Скорость реакции
                            $game_icon = 'fas fa-bolt';
                            $game_color = '#ef4444';
                            $game_bg = 'rgba(239, 68, 68, 0.1)';
                            $game_features = ['Мгновенная реакция', 'Точность кликов', 'Визуальное внимание'];
                            break;
                        case 2: // Тактическое планирование
                            $game_icon = 'fas fa-chess';
                            $game_color = '#3b82f6';
                            $game_bg = 'rgba(59, 130, 246, 0.1)';
                            $game_features = ['Стратегия', 'Распределение ресурсов', 'Планирование'];
                            break;
                        case 3: // Командное взаимодействие
                            $game_icon = 'fas fa-users';
                            $game_color = '#16a34a';
                            $game_bg = 'rgba(34, 197, 94, 0.1)';
                            $game_features = ['Синхронизация', 'Командная работа', 'Координация'];
                            break;
                        default:
                            $game_icon = 'fas fa-gamepad';
                            $game_color = 'var(--accent)';
                            $game_bg = 'var(--accent-light)';
                            $game_features = ['Навык 1', 'Навык 2', 'Навык 3'];
                    }
                ?>
                <div class="card fade-in">
                    <div style="padding: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                            <div style="width: 60px; height: 60px; background-color: <?= $game_bg ?>; color: <?= $game_color ?>; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.75rem;">
                                <i class="<?= $game_icon ?>"></i>
                            </div>
                            <div>
                                <h3 style="margin: 0 0 0.5rem 0; font-size: 1.25rem;"><?= htmlspecialchars($game['game_name']) ?></h3>
                                <div style="display: flex; gap: 0.75rem; color: var(--text-muted); font-size: 0.875rem;">
                                    <span><i class="fas fa-clock"></i> <?= $game['duration'] ?></span>
                                    <span><i class="fas fa-chart-line"></i> Навыки</span>
                                </div>
                            </div>
                        </div>
                        <p class="text-muted" style="margin-bottom: 1.5rem; line-height: 1.6; min-height: 60px;">
                            <?= htmlspecialchars($game['description']) ?>
                        </p>
                        <ul style="list-style: none; padding: 0; margin-bottom: 1.5rem;">
                            <?php foreach ($game_features as $feature): ?>
                            <li style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; color: var(--text-dark); font-size: 0.875rem;">
                                <i class="fas fa-check-circle" style="color: <?= $game_color ?>;"></i>
                                <span><?= $feature ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php 
                        $game_files = [
                            1 => 'games/reaction.php',
                            2 => 'games/tactical.php',
                            3 => 'games/team_sync.php'
                        ];
                        ?>
                        <a href="<?= isset($game_files[$game['game_id']]) ? $game_files[$game['game_id']] : '#' ?>" 
                           class="btn btn-primary" style="width: 100%; background-color: <?= $game_color ?>; border-color: <?= $game_color ?>;">
                            Играть сейчас
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center" style="margin-top: 2rem;">
                <a href="tests.php?tab=games" class="btn btn-secondary">Подробнее об играх</a>
            </div>
        </div>
    </section>

    <!-- Skills Development Section -->
    <section class="section" style="background-color: var(--bg-light);">
        <div class="container">
            <div class="section-header">
                <h2>Какие навыки вы развиваете?</h2>
                <p class="text-muted">Наши игры тренируют ключевые способности для киберспорта</p>
            </div>
            <div class="grid grid-cols-3">
                <div class="card" style="padding: 2rem; text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #ef4444, #dc2626); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Скорость реакции</h3>
                    <p class="text-muted">Развивает мгновенное реагирование на события в игре, критически важное для шутеров и MOBA</p>
                </div>
                <div class="card" style="padding: 2rem; text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #3b82f6, #1e40af); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
                        <i class="fas fa-chess"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Тактическое мышление</h3>
                    <p class="text-muted">Тренирует планирование и стратегические решения, необходимые для командных стратегий</p>
                </div>
                <div class="card" style="padding: 2rem; text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #16a34a, #15803d); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 style="margin-bottom: 1rem;">Командная работа</h3>
                    <p class="text-muted">Развивает навыки синхронизации и координации с партнерами по команде</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2>Как это работает?</h2>
                <p class="text-muted">Простой путь к вашим рекомендациям</p>
            </div>
            <div class="grid grid-cols-4" style="gap: 1.5rem;">
                <div class="text-center">
                    <div style="width: 64px; height: 64px; background-color: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin: 0 auto 1rem;">1</div>
                    <h4 style="margin-bottom: 0.5rem;">Регистрация</h4>
                    <p class="text-muted" style="font-size: 0.875rem;">Создайте аккаунт для сохранения прогресса</p>
                </div>
                <div class="text-center">
                    <div style="width: 64px; height: 64px; background-color: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin: 0 auto 1rem;">2</div>
                    <h4 style="margin-bottom: 0.5rem;">Тестирование</h4>
                    <p class="text-muted" style="font-size: 0.875rem;">Пройдите 7 тестов и 3 мини-игры</p>
                </div>
                <div class="text-center">
                    <div style="width: 64px; height: 64px; background-color: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin: 0 auto 1rem;">3</div>
                    <h4 style="margin-bottom: 0.5rem;">Анализ</h4>
                    <p class="text-muted" style="font-size: 0.875rem;">Система анализирует ваши результаты</p>
                </div>
                <div class="text-center">
                    <div style="width: 64px; height: 64px; background-color: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin: 0 auto 1rem;">4</div>
                    <h4 style="margin-bottom: 0.5rem;">Рекомендации</h4>
                    <p class="text-muted" style="font-size: 0.875rem;">Получите персонализированные рекомендации</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="section" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: white;">
        <div class="container">
            <div class="section-header" style="color: white;">
                <h2 style="color: white;">Готовы найти свой путь в киберспорте?</h2>
                <p style="opacity: 0.9;">Начните свое путешествие сегодня с персонализированных тестов и игр</p>
            </div>
            <div class="text-center">
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="tests.php" class="btn" style="background-color: white; color: var(--primary);">Продолжить тестирование</a>
                        <a href="dashboard.php" class="btn" style="background-color: transparent; color: white; border: 2px solid white;">Личный кабинет</a>
                        <a href="games.php" class="btn" style="background-color: rgba(255,255,255,0.1); color: white; border: 2px solid white;">Играть в игры</a>
                    <?php else: ?>
                        <a href="register.php" class="btn" style="background-color: white; color: var(--primary);">Создать аккаунт</a>
                        <a href="tests.php" class="btn" style="background-color: transparent; color: white; border: 2px solid white;">Изучить тесты</a>
                        <a href="#games" class="btn" style="background-color: rgba(255,255,255,0.1); color: white; border: 2px solid white;">Посмотреть игры</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    // Анимация появления элементов при скролле
    document.addEventListener('DOMContentLoaded', function() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, {
            threshold: 0.1
        });

        // Наблюдаем за карточками
        document.querySelectorAll('.card').forEach(card => {
            observer.observe(card);
        });

        // Анимация статистики
        function animateNumbers() {
            const stats = document.querySelectorAll('.stats-grid .stat-number');
            stats.forEach(stat => {
                const target = parseInt(stat.textContent);
                let current = 0;
                const increment = target / 50;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    stat.textContent = Math.round(current);
                }, 50);
            });
        }

        // Запускаем анимацию при появлении статистики
        const statsSection = document.querySelector('.stats-section');
        if (statsSection) {
            const statsObserver = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    animateNumbers();
                    statsObserver.unobserve(statsSection);
                }
            });
            statsObserver.observe(statsSection);
        }

        // Плавный скролл для якорей
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Анимация карточек игр
        const gameCards = document.querySelectorAll('.card.fade-in');
        gameCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 150);
        });

        // Эффект hover для кнопок игр
        const gameButtons = document.querySelectorAll('.btn[href*="games/"]');
        gameButtons.forEach(button => {
            button.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 8px 20px rgba(0,0,0,0.2)';
            });
            
            button.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '';
            });
        });
    });
</script>

<?php include 'footer.php'; ?>