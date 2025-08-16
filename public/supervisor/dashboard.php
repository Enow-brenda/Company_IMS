<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('supervisor');

// Get supervisor's dashboard data
$database = new Database();
$db = $database->getConnection();
$supervisor_id = $_SESSION['user_id'];

try {
    // Get supervisor's interns count
    $stmt = $db->prepare("SELECT COUNT(*) as my_interns FROM internships WHERE supervisor_id = ?");
    $stmt->execute([$supervisor_id]);
    $my_interns = $stmt->fetch()['my_interns'];
    
    // Get pending tasks count
    $stmt = $db->prepare("
        SELECT COUNT(*) as pending_tasks 
        FROM tasks t 
        JOIN internships i ON t.internship_id = i.id 
        WHERE i.supervisor_id = ? AND t.status = 'pending'
    ");
    $stmt->execute([$supervisor_id]);
    $pending_tasks = $stmt->fetch()['pending_tasks'];
    
    // Get pending reports count
    $stmt = $db->prepare("
        SELECT COUNT(*) as pending_reports 
        FROM reports r 
        JOIN internships i ON r.internship_id = i.id 
        WHERE i.supervisor_id = ? AND r.approved = 0
    ");
    $stmt->execute([$supervisor_id]);
    $pending_reports = $stmt->fetch()['pending_reports'];
    
    // Get today's attendance count
    $stmt = $db->prepare("
        SELECT COUNT(*) as todays_attendance 
        FROM attendance a 
        JOIN interns intern ON a.intern_id = intern.user_id 
        JOIN internships i ON intern.user_id = i.intern_id 
        WHERE i.supervisor_id = ? AND DATE(a.date) = CURDATE()
    ");
    $stmt->execute([$supervisor_id]);
    $todays_attendance = $stmt->fetch()['todays_attendance'];
    
    // Get my interns list
    $stmt = $db->prepare("
        SELECT u.name, i.position, i.start_date, d.name as department, u.id as user_id
        FROM internships i 
        JOIN interns intern ON i.intern_id = intern.user_id 
        JOIN users u ON intern.user_id = u.id 
        JOIN departments d ON i.department_id = d.id 
        WHERE i.supervisor_id = ?
        ORDER BY i.start_date DESC 
        LIMIT 5
    ");
    $stmt->execute([$supervisor_id]);
    $my_interns_list = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $my_interns = $pending_tasks = $pending_reports = $todays_attendance = 0;
    $my_interns_list = [];
}

ob_start();
?>

<div class="space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">My Interns</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $my_interns; ?></p>
                </div>
                <div class="bg-blue-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-blue-600 font-medium">Currently supervising</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Pending Tasks</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $pending_tasks; ?></p>
                </div>
                <div class="bg-orange-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-orange-600 font-medium">Awaiting completion</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Pending Reports</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $pending_reports; ?></p>
                </div>
                <div class="bg-red-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-red-600 font-medium">Need review</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Today's Attendance</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $todays_attendance; ?></p>
                </div>
                <div class="bg-green-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 9l2 2 4-4"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-green-600 font-medium">Checked in today</span>
            </div>
        </div>
    </div>

    <!-- My Interns and Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- My Interns -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">My Interns</h3>
                    <a href="interns.php" class="text-sm text-blue-600 hover:text-blue-500">View All</a>
                </div>
            </div>
            <div class="p-6">
                <?php if (empty($my_interns_list)): ?>
                    <p class="text-gray-500 text-center py-8">No interns assigned yet.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($my_interns_list as $intern): ?>
                            <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium"><?php echo strtoupper(substr($intern['name'], 0, 1)); ?></span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($intern['name']); ?></p>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($intern['position']); ?> - <?php echo htmlspecialchars($intern['department']); ?></p>
                                </div>
                                <div class="text-sm text-gray-500">
                                    Started <?php echo formatDate($intern['start_date']); ?>
                                </div>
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
                    <a href="tasks.php?action=create" class="flex flex-col items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-200">
                        <div class="bg-blue-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Create Task</span>
                    </a>

                    <a href="attendance.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors duration-200">
                        <div class="bg-green-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 9l2 2 4-4"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">View Attendance</span>
                    </a>

                    <a href="reports.php" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors duration-200">
                        <div class="bg-purple-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Review Reports</span>
                    </a>

                    <a href="interns.php" class="flex flex-col items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors duration-200">
                        <div class="bg-orange-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Manage Interns</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

  
</div>

<?php
$content = ob_get_clean();
echo renderLayout('Supervisor Dashboard', $content, 'supervisor', 'dashboard');
?>

