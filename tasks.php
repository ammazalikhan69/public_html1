<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$currency = getCurrency($user['country']);

$tasksFile = DATA_DIR . '/tasks.json';
$allTasks = file_exists($tasksFile) ? json_decode(file_get_contents($tasksFile), true) : [];
$tasks = array_filter($allTasks, function($t) { return isset($t['is_active']) ? $t['is_active'] : true; });

$completedTaskIds = isset($user['completed_tasks']) ? $user['completed_tasks'] : [];

$pageTitle = 'Tasks - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Tasks</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <div class="toast-warn anim" style="margin-bottom:16px;">
        <i class="fas fa-triangle-exclamation me-2"></i>Complete all tasks to unlock withdrawals
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="toast-ok anim"><i class="fas fa-check me-2"></i>Task completed! Coins added.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="toast-err anim"><i class="fas fa-xmark me-2"></i><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>

    <div class="sec-label anim" style="animation-delay:0.05s;"><?php echo count($completedTaskIds); ?> / <?php echo count($tasks); ?> Completed</div>

    <div class="progress-track anim" style="margin-bottom:20px;animation-delay:0.06s;">
        <div class="pf" style="width:<?php echo count($tasks) > 0 ? (count($completedTaskIds)/count($tasks)*100) : 0; ?>%;"></div>
    </div>

    <?php if (count($tasks) > 0): ?>
        <?php $delay = 0.1; foreach ($tasks as $task): ?>
        <div class="task-row anim" style="animation-delay:<?php echo $delay; ?>s;" id="task-<?php echo $task['id']; ?>">
            <div class="t-icon" style="background: <?php echo htmlspecialchars($task['icon_color']); ?>18; color: <?php echo htmlspecialchars($task['icon_color']); ?>;">
                <i class="<?php echo htmlspecialchars($task['icon']); ?>"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:0.88rem;margin-bottom:2px;"><?php echo htmlspecialchars($task['title']); ?></div>
                <?php if (isset($task['description']) && $task['description']): ?>
                <div style="font-size:0.72rem;color:var(--txt3);margin-bottom:4px;"><?php echo htmlspecialchars($task['description']); ?></div>
                <?php endif; ?>
                <div class="t-reward"><i class="fas fa-coins me-1"></i>+<?php echo number_format($task['reward']); ?></div>
            </div>
            <div>
                <?php if (in_array($task['id'], $completedTaskIds)): ?>
                <span class="tag-done"><i class="fas fa-check me-1"></i>Done</span>
                <?php else: ?>
                <button class="btn-warm start-task-btn" style="padding:8px 16px;font-size:0.78rem;border-radius:10px;"
                        data-task-id="<?php echo $task['id']; ?>"
                        data-link="<?php echo htmlspecialchars($task['link']); ?>">Go</button>
                <div class="d-none mt-2" id="timer-<?php echo $task['id']; ?>" style="min-width:100px;">
                    <div class="progress-track" style="margin-top:0;">
                        <div class="pf fill" style="width:0%"></div>
                    </div>
                    <small style="font-size:0.62rem;color:var(--txt3);">Verifying <span class="secs">40</span>s</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php $delay += 0.04; endforeach; ?>
    <?php else: ?>
        <div class="empty-box anim">
            <i class="fas fa-inbox"></i>
            <p>No tasks right now</p>
        </div>
    <?php endif; ?>

    <div style="height:20px;"></div>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab active"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<script>
document.querySelectorAll('.start-task-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const taskId = this.dataset.taskId;
        const link = this.dataset.link;
        window.open(link, '_blank');
        this.classList.add('d-none');
        const timerDiv = document.getElementById('timer-' + taskId);
        timerDiv.classList.remove('d-none');
        fetch('api/start_task.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'task_id=' + taskId
        });
        let seconds = 40;
        const fill = timerDiv.querySelector('.fill');
        const secsSpan = timerDiv.querySelector('.secs');
        const interval = setInterval(() => {
            seconds--;
            secsSpan.textContent = seconds;
            fill.style.width = ((40 - seconds) / 40 * 100) + '%';
            if (seconds <= 0) {
                clearInterval(interval);
                fetch('api/complete_task.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'task_id=' + taskId
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert(data.error || 'Error completing task');
                });
            }
        }, 1000);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
