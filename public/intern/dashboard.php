<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('intern');

// Get intern's dashboard data
$database = new Database();
$db = $database->getConnection();
$intern_id = $_SESSION['user_id'];

try {
    // Get intern's internship info
    $stmt = $db->prepare("
        SELECT i.*, d.name as department_name, s.name as supervisor_name 
        FROM internships i 
        JOIN departments d ON i.department_id = d.id 
        JOIN users s ON i.supervisor_id = s.id 
        WHERE i.intern_id = ?
    ");
    $stmt->execute([$intern_id]);
    $internship = $stmt->fetch();
    
    // Get task statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_tasks,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks
        FROM tasks t 
        JOIN internships i ON t.internship_id = i.id 
        WHERE i.intern_id = ?
    ");
    $stmt->execute([$intern_id]);
    $task_stats = $stmt->fetch();
    
    // Get attendance this month
    $stmt = $db->prepare("
        SELECT COUNT(*) as attendance_count 
        FROM attendance 
        WHERE intern_id = ? AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
    ");
    $stmt->execute([$intern_id]);
    $monthly_attendance = $stmt->fetch()['attendance_count'];
    
    // Get submitted reports count
    $stmt = $db->prepare("
        SELECT COUNT(*) as submitted_reports 
        FROM reports r 
        JOIN internships i ON r.internship_id = i.id 
        WHERE i.intern_id = ?
    ");
    $stmt->execute([$intern_id]);
    $submitted_reports = $stmt->fetch()['submitted_reports'];
    
    // Get recent tasks
    $stmt = $db->prepare("
        SELECT t.*, i.id as internship_id
        FROM tasks t 
        JOIN internships i ON t.internship_id = i.id 
        WHERE i.intern_id = ? 
        ORDER BY t.assigned_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$intern_id]);
    $recent_tasks = $stmt->fetchAll();
    
    // Calculate progress percentage
    $progress_percentage = $task_stats['total_tasks'] > 0 ? 
        round(($task_stats['completed_tasks'] / $task_stats['total_tasks']) * 100) : 0;
    
} catch (PDOException $e) {
    $internship = null;
    $task_stats = ['total_tasks' => 0, 'completed_tasks' => 0, 'pending_tasks' => 0, 'in_progress_tasks' => 0];
    $monthly_attendance = 0;
    $submitted_reports = 0;
    $recent_tasks = [];
    $progress_percentage = 0;
}

ob_start();
?>

<div class="space-y-6">
    <!-- Welcome Section -->
    <?php if ($internship): ?>
        <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                    <p class="text-blue-100">
                        <?php echo htmlspecialchars($internship['position']); ?> - <?php echo htmlspecialchars($internship['department_name']); ?>
                    </p>
                    <p class="text-blue-100 text-sm mt-1">
                        Supervised by <?php echo htmlspecialchars($internship['supervisor_name']); ?>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-blue-100 text-sm">Internship Period</p>
                    <p class="font-semibold">
                        <?php echo formatDate($internship['start_date']); ?> - <?php echo formatDate($internship['end_date']); ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Tasks</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $task_stats['total_tasks']; ?></p>
                </div>
                <div class="bg-blue-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-blue-600 font-medium"><?php echo $task_stats['completed_tasks']; ?> completed</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Progress</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $progress_percentage; ?>%</p>
                </div>
                <div class="bg-green-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-green-600 h-2 rounded-full" style="width: <?php echo $progress_percentage; ?>%"></div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">This Month Attendance</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $monthly_attendance; ?></p>
                </div>
                <div class="bg-purple-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 9l2 2 4-4"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-purple-600 font-medium">Days present</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Reports Submitted</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $submitted_reports; ?></p>
                </div>
                <div class="bg-orange-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-orange-600 font-medium">Total submitted</span>
            </div>
        </div>
    </div>

    <!-- Recent Tasks and Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Tasks -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">Recent Tasks</h3>
                    <a href="tasks.php" class="text-sm text-blue-600 hover:text-blue-500">View All</a>
                </div>
            </div>
            <div class="p-6">
                <?php if (empty($recent_tasks)): ?>
                    <p class="text-gray-500 text-center py-8">No tasks assigned yet.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recent_tasks as $task): ?>
                            <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                <div class="flex-shrink-0">
                                    <?php
                                    $statusColors = [
                                        'pending' => 'bg-orange-100 text-orange-800',
                                        'in_progress' => 'bg-blue-100 text-blue-800',
                                        'done' => 'bg-green-100 text-green-800'
                                    ];
                                    $statusColor = $statusColors[$task['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $statusColor; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($task['title']); ?></p>
                                    <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars($task['description'] ?? ''); ?></p>
                                </div>
                                <?php if ($task['due_date']): ?>
                                    <div class="text-sm text-gray-500">
                                        Due: <?php echo formatDate($task['due_date']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Quick Actions</h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-2 gap-4">
                    <a href="attendance.php?action=checkin" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors duration-200">
                        <div class="bg-green-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Check In</span>
                    </a>

                    <a href="reports.php?action=submit" class="flex flex-col items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-200">
                        <div class="bg-blue-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Submit Report</span>
                    </a>

                    <a href="tasks.php" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors duration-200">
                        <div class="bg-purple-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">View Tasks</span>
                    </a>

                    <a href="profile.php" class="flex flex-col items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors duration-200">
                        <div class="bg-orange-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">My Profile</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Task Status Overview -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Task Status Overview</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-2xl font-bold text-orange-600"><?php echo $task_stats['pending_tasks']; ?></span>
                    </div>
                    <p class="text-sm font-medium text-gray-900">Pending Tasks</p>
                    <p class="text-xs text-gray-500">Waiting to start</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-2xl font-bold text-blue-600"><?php echo $task_stats['in_progress_tasks']; ?></span>
                    </div>
                    <p class="text-sm font-medium text-gray-900">In Progress</p>
                    <p class="text-xs text-gray-500">Currently working on</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-2xl font-bold text-green-600"><?php echo $task_stats['completed_tasks']; ?></span>
                    </div>
                    <p class="text-sm font-medium text-gray-900">Completed</p>
                    <p class="text-xs text-gray-500">Successfully finished</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderLayout('Intern Dashboard', $content, 'intern', 'dashboard');
?>

