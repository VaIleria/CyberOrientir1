class MultiTaskGame {
    constructor() {
        this.canvas = document.getElementById('game-canvas');
        this.ctx = this.canvas.getContext('2d');
        this.score = 0;
        this.tasksCompleted = 0;
        this.accuracy = 100;
        this.playTime = 60;
        this.activeTasks = [];
        this.objects = [];
        this.distractors = [];
        this.gameInterval = null;
        this.clickCount = 0;
        this.correctClicks = 0;
        
        this.initEventListeners();
    }

    initEventListeners() {
        document.getElementById('start-game').addEventListener('click', () => this.startGame());
        document.getElementById('play-again').addEventListener('click', () => location.reload());
        document.getElementById('back-to-dashboard').addEventListener('click', () => window.location.href = 'dashboard.php');
        
        this.canvas.addEventListener('click', (e) => {
            if (!this.gameInterval) return;
            
            const rect = this.canvas.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            this.clickCount++;
            
            // Check objects
            let objectClicked = false;
            this.objects.forEach((obj, index) => {
                if (this.isPointInObject(x, y, obj)) {
                    objectClicked = true;
                    this.correctClicks++;
                    this.processObjectClick(obj, index);
                }
            });
            
            // Check distractors
            if (!objectClicked) {
                this.distractors.forEach((dist, index) => {
                    if (this.isPointInObject(x, y, dist)) {
                        this.accuracy = Math.max(50, this.accuracy - 5);
                        this.distractors.splice(index, 1);
                    }
                });
            }
            
            this.updateAccuracy();
        });
    }

    startGame() {
        document.getElementById('start-game').disabled = true;
        this.resetGame();
        this.gameInterval = setInterval(() => {
            this.updateGame();
            this.spawnObjects();
            this.spawnTasks();
            
            if (this.playTime <= 0) this.endGame();
            else this.playTime--;
            
            this.updateUI();
        }, 1000);
    }

    resetGame() {
        this.score = 0;
        this.tasksCompleted = 0;
        this.accuracy = 100;
        this.playTime = 60;
        this.activeTasks = [];
        this.objects = [];
        this.distractors = [];
        this.clickCount = 0;
        this.correctClicks = 0;
        this.clearCanvas();
        document.getElementById('task-display').innerHTML = '';
        document.getElementById('results-modal').classList.add('hidden');
    }

    spawnObjects() {
        if (this.objects.length + this.distractors.length >= 15) return;
        
        const types = ['circle', 'square', 'triangle'];
        const colors = ['#4cc9f0', '#f72585', '#7209b7', '#3a0ca3', '#4361ee'];
        
        const newObj = {
            type: types[Math.floor(Math.random() * types.length)],
            x: Math.random() * (this.canvas.width - 60) + 30,
            y: Math.random() * (this.canvas.height - 60) + 30,
            size: 30 + Math.random() * 20,
            color: colors[Math.floor(Math.random() * colors.length)],
            changeTimer: Math.floor(Math.random() * 5) + 3,
            isDistractor: Math.random() < 0.2
        };
        
        if (newObj.isDistractor) {
            this.distractors.push(newObj);
        } else {
            this.objects.push(newObj);
        }
    }

    spawnTasks() {
        if (this.activeTasks.length >= 3) return;
        
        const taskTypes = [
            { type: 'circle', count: 2 },
            { type: 'square', count: 1 },
            { type: 'triangle', count: 3 }
        ];
        
        const comboTask = {
            requirements: [],
            timeLimit: 5 + Math.floor(Math.random() * 5),
            completed: false
        };
        
        // Create task combination (2 requirements)
        for (let i = 0; i < 2; i++) {
            const randomTask = taskTypes[Math.floor(Math.random() * taskTypes.length)];
            comboTask.requirements.push({
                type: randomTask.type,
                count: randomTask.count,
                collected: 0
            });
        }
        
        this.activeTasks.push(comboTask);
        this.updateTaskDisplay();
    }

    processObjectClick(obj, index) {
        // Chain reaction for circles
        if (obj.type === 'circle') {
            this.spawnChainReaction('square', 2);
        }
        
        // Update tasks
        this.activeTasks.forEach(task => {
            if (task.completed) return;
            
            task.requirements.forEach(req => {
                if (req.type === obj.type && req.collected < req.count) {
                    req.collected++;
                    
                    // Check if task is completed
                    const allCompleted = task.requirements.every(r => r.collected >= r.count);
                    if (allCompleted) {
                        task.completed = true;
                        this.tasksCompleted++;
                        this.score += 100 * task.requirements.length;
                        this.updateTaskDisplay();
                    }
                }
            });
        });
        
        // Change object properties randomly
        if (Math.random() < 0.3) {
            const newTypes = ['circle', 'square', 'triangle'].filter(t => t !== obj.type);
            obj.type = newTypes[Math.floor(Math.random() * newTypes.length)];
        }
        
        // Remove object
        this.objects.splice(index, 1);
    }

    spawnChainReaction(type, count) {
        const colors = ['#4cc9f0', '#f72585', '#7209b7', '#3a0ca3', '#4361ee'];
        
        for (let i = 0; i < count; i++) {
            this.objects.push({
                type: type,
                x: Math.random() * (this.canvas.width - 60) + 30,
                y: Math.random() * (this.canvas.height - 60) + 30,
                size: 30,
                color: colors[Math.floor(Math.random() * colors.length)],
                changeTimer: 5,
                isDistractor: false
            });
        }
    }

    updateGame() {
        this.clearCanvas();
        
        // Update and draw objects
        this.objects.forEach(obj => {
            obj.changeTimer--;
            if (obj.changeTimer <= 0) {
                obj.changeTimer = Math.floor(Math.random() * 5) + 3;
                obj.size = 30 + Math.random() * 20;
            }
            
            this.drawObject(obj);
        });
        
        // Draw distractors
        this.distractors.forEach(dist => {
            this.drawObject(dist);
        });
        
        // Update tasks timers
        this.activeTasks.forEach((task, index) => {
            task.timeLimit--;
            
            if (task.timeLimit <= 0) {
                this.activeTasks.splice(index, 1);
                this.updateTaskDisplay();
            }
        });
    }

    drawObject(obj) {
        this.ctx.fillStyle = obj.color;
        
        switch(obj.type) {
            case 'circle':
                this.ctx.beginPath();
                this.ctx.arc(obj.x, obj.y, obj.size/2, 0, Math.PI * 2);
                this.ctx.fill();
                break;
                
            case 'square':
                this.ctx.fillRect(obj.x - obj.size/2, obj.y - obj.size/2, obj.size, obj.size);
                break;
                
            case 'triangle':
                this.ctx.beginPath();
                this.ctx.moveTo(obj.x, obj.y - obj.size/2);
                this.ctx.lineTo(obj.x - obj.size/2, obj.y + obj.size/2);
                this.ctx.lineTo(obj.x + obj.size/2, obj.y + obj.size/2);
                this.ctx.closePath();
                this.ctx.fill();
                break;
        }
    }

    updateTaskDisplay() {
        const taskDisplay = document.getElementById('task-display');
        taskDisplay.innerHTML = '';
        
        this.activeTasks.forEach((task, index) => {
            if (task.completed) return;
            
            const taskElement = document.createElement('div');
            taskElement.className = 'task-item';
            
            let taskHTML = `<strong>Задача ${index + 1}</strong> (${task.timeLimit}с)<br>`;
            task.requirements.forEach(req => {
                taskHTML += `${req.type}: ${req.collected}/${req.count}<br>`;
            });
            
            taskElement.innerHTML = taskHTML;
            taskDisplay.appendChild(taskElement);
        });
    }

    updateUI() {
        document.getElementById('time').textContent = this.playTime;
        document.getElementById('score').textContent = this.score;
        document.getElementById('accuracy').textContent = this.accuracy.toFixed(0);
        document.getElementById('tasks').textContent = this.tasksCompleted;
    }

    updateAccuracy() {
        if (this.clickCount > 0) {
            this.accuracy = (this.correctClicks / this.clickCount) * 100;
        }
    }

    clearCanvas() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    }

    isPointInObject(x, y, obj) {
        switch(obj.type) {
            case 'circle':
                const dist = Math.sqrt((x - obj.x) ** 2 + (y - obj.y) ** 2);
                return dist <= obj.size / 2;
                
            case 'square':
                return x >= obj.x - obj.size/2 && x <= obj.x + obj.size/2 &&
                       y >= obj.y - obj.size/2 && y <= obj.y + obj.size/2;
                
            case 'triangle':
                // Simplified triangle collision detection
                return x >= obj.x - obj.size/2 && x <= obj.x + obj.size/2 &&
                       y >= obj.y - obj.size/2 && y <= obj.y + obj.size/2;
        }
        return false;
    }

    endGame() {
        clearInterval(this.gameInterval);
        this.saveResults();
        this.showResults();
    }

    saveResults() {
        fetch('save_multitask.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                userId: <?= $_SESSION['user_id'] ?? 0 ?>,
                score: this.score,
                tasksCompleted: this.tasksCompleted,
                accuracy: this.accuracy,
                playTime: 60 - this.playTime
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.status !== 'success') {
                console.error('Error saving results:', data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }

    showResults() {
        document.getElementById('completed-tasks').textContent = this.tasksCompleted;
        document.getElementById('final-score').textContent = this.score;
        document.getElementById('final-accuracy').textContent = this.accuracy.toFixed(0);
        document.getElementById('results-modal').classList.remove('hidden');
    }
}

// Initialize game when page loads
document.addEventListener('DOMContentLoaded', () => {
    const game = new MultiTaskGame();
});