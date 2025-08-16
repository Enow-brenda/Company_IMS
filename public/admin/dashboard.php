<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('admin');

// Get dashboard statistics
$database = new Database();
$db = $database->getConnection();

   // Fetch all departments from the table
$deptStmt = $db->query("SELECT id, name FROM departments");
$departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);

// Count ongoing internships
$stmt1 = $db->query("SELECT COUNT(*) as count FROM internships WHERE start_date <= CURDATE() AND end_date >= CURDATE()");
$intern_count = $stmt1->fetch()['count'];

// Count supervisors
$stmt2 = $db->query("SELECT COUNT(*) as count FROM supervisors");
$supervisor_count = $stmt2->fetch()['count'];

// Sum them in PHP
$total_positions = $intern_count + $supervisor_count;

$dept_distribution = [];

foreach ($departments as $dept) {
    $deptId = $dept['id'];
    $deptName = $dept['name'];

    // Count ongoing internships in this department
    $stmtInterns = $db->prepare("SELECT COUNT(*) as count FROM internships WHERE department_id = ? AND start_date <= CURDATE() AND end_date >= CURDATE();");
    $stmtInterns->execute([$deptId]);
    $intern_count = $stmtInterns->fetch()['count'];

    // Count active supervisors in this department
    $stmtSup = $db->prepare("SELECT COUNT(*) as count FROM supervisors WHERE department_id = ? ");
    $stmtSup->execute([$deptId]);
    $supervisor_count = $stmtSup->fetch()['count'];

    $total_dept = $intern_count + $supervisor_count;

    // Calculate percentage
    $percentage = $total_positions > 0 ? round(($total_dept / $total_positions) * 100) : 0;

    $dept_distribution[] = [
        'name' => $deptName,
        'count' => $total_dept,
        'percentage' => $percentage
    ];
}

try {
        // Ending this month
    $stmt = $db->query("
        SELECT COUNT(*) AS ending_this_month
        FROM internships
        WHERE MONTH(end_date) = MONTH(CURDATE())
        AND YEAR(end_date) = YEAR(CURDATE())
       
    ");
    $ending_this_month = $stmt->fetch()['ending_this_month'];

    // Starting this month
    $stmt = $db->query("
        SELECT COUNT(*) AS starting_this_month
        FROM internships
        WHERE MONTH(start_date) = MONTH(CURDATE())
        AND YEAR(start_date) = YEAR(CURDATE())
       
    ");
    $starting_this_month = $stmt->fetch()['starting_this_month'];

    
    // Get total counts
    $stmt = $db->query("SELECT COUNT(*) as total_interns FROM interns");
    $total_interns = $stmt->fetch()['total_interns'];
    
    $stmt = $db->query("SELECT COUNT(*) as total_supervisors FROM supervisors");
    $total_supervisors = $stmt->fetch()['total_supervisors'];
    
    $stmt = $db->query("SELECT COUNT(*) as total_internships FROM internships");
    $total_internships = $stmt->fetch()['total_internships'];

    $stmt = $db->prepare("
    SELECT COUNT(*) AS pending_reports
    FROM internships
    WHERE overall_rating IS NULL OR supervisor_feedback IS NULL
    AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");
$stmt->execute();
$pending_reports = $stmt->fetch()['pending_reports'];


    
    // Get recent activities
    $stmt = $db->query("
        SELECT u.name, i.position, i.start_date,i.end_date, d.name as department 
        FROM internships i 
        JOIN interns intern ON i.intern_id = intern.user_id 
        JOIN users u ON intern.user_id = u.id 
        JOIN departments d ON i.department_id = d.id 
        ORDER BY i.start_date DESC 
        LIMIT 5
    ");
    $recent_internships = $stmt->fetchAll();

 
    
} catch (PDOException $e) {
    $total_interns = $total_supervisors = $total_internships = $pending_reports = 0;
    $recent_internships = [];
}

ob_start();
?>

<div class="space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Interns</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $total_interns; ?></p>
                </div>
                <div class="bg-blue-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"></path>
                    </svg>
                </div>
               
            </div>
            <div class="mt-4">
                <span class="text-sm text-blue-600 font-medium"><?php echo $starting_this_month; ?> starting this month</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Supervisors</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $total_supervisors; ?></p>
                </div>
                <div class="bg-green-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
            
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Active Internships</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $total_internships; ?></p>
                </div>
                <div class="bg-purple-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-blue-600 font-medium"><?php echo $ending_this_month; ?> ending this month</span>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Pending Evaluations</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $pending_reports; ?></p>
                </div>
                <div class="bg-orange-100 p-3 rounded-lg">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-sm text-orange-600 font-medium">Requires attention</span>
            </div>
        </div>
    </div>

    <!-- Recent Activity and Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Internships -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Recent Internships</h3>
            </div>
            <div class="p-6">
                <?php if (empty($recent_internships)): ?>
                    <p class="text-gray-500 text-center py-8">No recent internships found.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recent_internships as $internship): ?>
                            <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium"><?php echo strtoupper(substr($internship['name'], 0, 1)); ?></span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($internship['name']); ?></p>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($internship['position']); ?> - <?php echo htmlspecialchars($internship['department']); ?></p>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo formatDate($internship['start_date']); ?> -
                                    <?php echo formatDate($internship['end_date']); ?>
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
                    <a href="interns.php?action=add" class="flex flex-col items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-200">
                        <div class="bg-blue-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Add Intern</span>
                    </a>

                    <a href="supervisors.php?action=add" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors duration-200">
                        <div class="bg-green-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Add Supervisor</span>
                    </a>

                    <a href="departments.php" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors duration-200">
                        <div class="bg-purple-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">Manage Departments</span>
                    </a>

                    <a href="reports.php" class="flex flex-col items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors duration-200">
                        <div class="bg-orange-600 p-3 rounded-lg mb-3">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">View Reports</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Internship Status Chart -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Internship Status Overview</h3>
            </div>
            <div class="p-6">
                <div class="flex items-center justify-center h-64">
                    <div class="text-center">
                        <div class="w-32 h-32 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <span class="text-white text-2xl font-bold"><?php echo $total_internships; ?></span>
                        </div>
                        <p class="text-gray-600">Active Internships</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Department Distribution -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Department Distribution</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <?php foreach ($dept_distribution as $dept): ?>
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-700"><?= htmlspecialchars($dept['name']) ?></span>
                        <div class="flex items-center space-x-2">
                            <div class="w-24 bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?= $dept['percentage'] ?>%"></div>
                            </div>
                            <span class="text-sm text-gray-600"><?= $dept['percentage'] ?>%</span>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderLayout('Admin Dashboard', $content, 'admin', 'dashboard');
?>

