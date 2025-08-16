<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('intern');

// Get intern's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$intern_id = $_SESSION['user_id'];
// $intern_id = isset($_GET['intern_id']) ? $_GET['intern_id'] : $_SESSION['user_id'];

// // Check if current user can view this profile
// $can_edit = ($_SESSION['user_id'] == $intern_id && $_SESSION['role'] == 'intern');
// $can_view_all = ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'supervisor');

// if (!$can_edit && !$can_view_all) {
//     header('Location: dashboard.php');
//     exit();
// }

$can_edit = true;
$can_view_all = true;

// Handle profile update
if ($_POST && isset($_POST['update_profile']) && $can_edit) {
    $university = $_POST['university'];
    $phone = $_POST['phone'];
    $bio = $_POST['bio'];
    $name = $_POST['name'];
    
    try {
        $pdo->beginTransaction();
        
        // Update user name
        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt->execute([$name, $intern_id]);
        
        // Update intern profile
        $stmt = $pdo->prepare("
            INSERT INTO interns (user_id, university, phone, bio) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            university = VALUES(university), 
            phone = VALUES(phone), 
            bio = VALUES(bio)
        ");
        $stmt->execute([$intern_id, $university, $phone, $bio]);
        
        $pdo->commit();
        $success = "Profile updated successfully!";
        
    } catch (Exception $e) {
        $pdo->rollback();
        $error = "Failed to update profile.";
    }
}

// Fetch intern information
$stmt = $pdo->prepare("
    SELECT u.*, i.university, i.phone, i.bio
    FROM users u
    LEFT JOIN interns i ON u.id = i.user_id
    WHERE u.id = ? AND u.role = 'intern'
");
$stmt->execute([$intern_id]);
$intern = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$intern) {
    header('Location: dashboard.php');
    exit();
}

// Fetch internship information
$stmt = $pdo->prepare("
    SELECT i.*, d.name as department_name, d.code as department_code,
           CONCAT(u.name) as supervisor_name, s.title as supervisor_title,
           s.phone as supervisor_phone
    FROM internships i
    JOIN departments d ON i.department_id = d.id
    JOIN supervisors s ON i.supervisor_id = s.user_id
    JOIN users u ON s.user_id = u.id
    WHERE i.intern_id = ?
    ORDER BY i.start_date DESC
");
$stmt->execute([$intern_id]);
$internships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For each internship, get tasks, reports, and attendance
$internship_details = [];
foreach ($internships as $internship) {
    $internship_id = $internship['id'];
    
    // Fetch tasks
    $stmt = $pdo->prepare("
        SELECT * FROM tasks 
        WHERE internship_id = ? 
        ORDER BY assigned_at DESC
    ");
    $stmt->execute([$internship_id]);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch reports
    $stmt = $pdo->prepare("
        SELECT * FROM reports 
        WHERE internship_id = ? 
        ORDER BY submitted_at DESC
    ");
    $stmt->execute([$internship_id]);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch attendance summary
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN check_in IS NOT NULL AND check_out IS NOT NULL THEN 1 ELSE 0 END) as complete_days,
            SUM(CASE WHEN supervisor_approved = 1 THEN 1 ELSE 0 END) as approved_days,
            AVG(CASE WHEN check_in IS NOT NULL AND check_out IS NOT NULL 
                THEN TIMESTAMPDIFF(MINUTE, check_in, check_out) END) as avg_hours_minutes
        FROM attendance 
        WHERE intern_id = ?
    ");
    $stmt->execute([$intern_id]);
    $attendance_summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Recent attendance records
    $stmt = $pdo->prepare("
        SELECT * FROM attendance 
        WHERE intern_id = ? 
        ORDER BY date DESC 
        LIMIT 10
    ");
    $stmt->execute([$intern_id]);
    $recent_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $internship_details[$internship_id] = [
        'tasks' => $tasks,
        'reports' => $reports,
        'attendance_summary' => $attendance_summary,
        'recent_attendance' => $recent_attendance
    ];
}

ob_start();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo htmlspecialchars($intern['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#64748b',
                    }
                }
            }
        }
    </script>
    <style>
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .progress-bar {
            background: linear-gradient(90deg, #3b82f6 0%, #8b5cf6 100%);
        }
        .modal {
            transition: opacity 0.3s ease;
        }
        .modal.hidden {
            opacity: 0;
            pointer-events: none;
        }
        .modal:not(.hidden) {
            opacity: 1;
            pointer-events: auto;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Success/Error Messages -->
    <?php if (isset($success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 mx-6 mt-6">
            <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 mx-6 mt-6">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="bg-gradient-to-br from-blue-600 to-purple-700 text-white">
        <div class="container mx-auto px-6 py-12">
            <div class="flex flex-col lg:flex-row items-center justify-between">
                <div class="flex flex-col lg:flex-row items-center space-y-4 lg:space-y-0 lg:space-x-6">
                    <div class="w-24 h-24 bg-white bg-opacity-20 rounded-full flex items-center justify-center text-4xl">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="text-center lg:text-left">
                        <h1 class="text-4xl font-bold mb-2"><?php echo htmlspecialchars($intern['name']); ?></h1>
                        <div class="space-y-1 text-blue-100">
                            <p class="flex items-center justify-center lg:justify-start">
                                <i class="fas fa-envelope mr-2"></i>
                                <?php echo htmlspecialchars($intern['email']); ?>
                            </p>
                            <?php if ($intern['university']): ?>
                                <p class="flex items-center justify-center lg:justify-start">
                                    <i class="fas fa-university mr-2"></i>
                                    <?php echo htmlspecialchars($intern['university']); ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($intern['phone']): ?>
                                <p class="flex items-center justify-center lg:justify-start">
                                    <i class="fas fa-phone mr-2"></i>
                                    <?php echo htmlspecialchars($intern['phone']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="flex space-x-4 mt-6 lg:mt-0">
                    <?php if ($can_edit): ?>
                        <button onclick="openModal('editProfileModal')" class="bg-white text-blue-600 px-6 py-3 rounded-lg hover:bg-blue-50 transition-colors">
                            <i class="fas fa-edit mr-2"></i>Edit Profile
                        </button>
                    <?php endif; ?>
                    <a href="dashboard.php" class="bg-blue-500 bg-opacity-50 text-white px-6 py-3 rounded-lg hover:bg-opacity-70 transition-colors inline-block">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        <!-- Bio Section -->
        <?php if ($intern['bio']): ?>
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8 card-hover">
                <h2 class="text-2xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-user-circle text-blue-600 mr-2"></i>About
                </h2>
                <p class="text-gray-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($intern['bio'])); ?></p>
            </div>
        <?php endif; ?>

        <!-- Internships Section -->
        <?php if (!empty($internships)): ?>
            <div class="space-y-8">
                <?php foreach ($internships as $internship): ?>
                    <?php $details = $internship_details[$internship['id']]; ?>
                    
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover">
                        <!-- Internship Header -->
                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 text-white p-6">
                            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center">
                                <div>
                                    <h2 class="text-2xl font-bold mb-2">
                                        <?php echo htmlspecialchars($internship['department_name']); ?>
                                        <span class="text-blue-200 text-lg">(<?php echo htmlspecialchars($internship['department_code']); ?>)</span>
                                    </h2>
                                    <p class="text-blue-100">
                                        <i class="fas fa-calendar mr-2"></i>
                                        <?php echo date('M d, Y', strtotime($internship['start_date'])); ?> - 
                                        <?php echo date('M d, Y', strtotime($internship['end_date'])); ?>
                                    </p>
                                </div>
                                <div class="mt-4 lg:mt-0 text-right">
                                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                                        <p class="text-sm text-blue-100">Supervisor</p>
                                        <p class="font-semibold"><?php echo htmlspecialchars($internship['supervisor_name']); ?></p>
                                        <p class="text-sm text-blue-200"><?php echo htmlspecialchars($internship['supervisor_title']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Internship Content -->
                        <div class="p-6">
                            <!-- Stats Overview -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                                <div class="bg-blue-50 rounded-lg p-4 text-center">
                                    <div class="text-2xl font-bold text-blue-600"><?php echo count($details['tasks']); ?></div>
                                    <div class="text-sm text-gray-600">Total Tasks</div>
                                </div>
                                <div class="bg-green-50 rounded-lg p-4 text-center">
                                    <div class="text-2xl font-bold text-green-600"><?php echo count($details['reports']); ?></div>
                                    <div class="text-sm text-gray-600">Reports Submitted</div>
                                </div>
                                <div class="bg-purple-50 rounded-lg p-4 text-center">
                                    <div class="text-2xl font-bold text-purple-600"><?php echo $details['attendance_summary']['complete_days'] ?? 0; ?></div>
                                    <div class="text-sm text-gray-600">Days Attended</div>
                                </div>
                                <div class="bg-orange-50 rounded-lg p-4 text-center">
                                    <div class="text-2xl font-bold text-orange-600">
                                        <?php 
                                        $avg_hours = ($details['attendance_summary']['avg_hours_minutes'] ?? 0) / 60;
                                        echo number_format($avg_hours, 1); 
                                        ?>h
                                    </div>
                                    <div class="text-sm text-gray-600">Avg. Daily Hours</div>
                                </div>
                            </div>

                            <!-- Tabs -->
                            <div class="border-b border-gray-200 mb-6">
                                <nav class="-mb-px flex space-x-8">
                                    <button onclick="showTab('tasks-<?php echo $internship['id']; ?>')" 
                                            class="tab-button py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm active">
                                        <i class="fas fa-tasks mr-2"></i>Tasks
                                    </button>
                                    <button onclick="showTab('reports-<?php echo $internship['id']; ?>')" 
                                            class="tab-button py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                                        <i class="fas fa-file-alt mr-2"></i>Reports
                                    </button>
                                    <button onclick="showTab('attendance-<?php echo $internship['id']; ?>')" 
                                            class="tab-button py-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium text-sm">
                                        <i class="fas fa-clock mr-2"></i>Attendance
                                    </button>
                                </nav>
                            </div>

                            <!-- Tab Content -->
                            <!-- Tasks Tab -->
                            <div id="tasks-<?php echo $internship['id']; ?>" class="tab-content">
                                <?php if (!empty($details['tasks'])): ?>
                                    <div class="space-y-4">
                                        <?php foreach ($details['tasks'] as $task): ?>
                                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                                <div class="flex justify-between items-start mb-2">
                                                    <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($task['title']); ?></h4>
                                                    <span class="px-3 py-1 rounded-full text-xs font-medium
                                                        <?php 
                                                        switch($task['status']) {
                                                            case 'completed': echo 'bg-green-100 text-green-800'; break;
                                                            case 'in_progress': echo 'bg-yellow-100 text-yellow-800'; break;
                                                            case 'pending': echo 'bg-gray-100 text-gray-800'; break;
                                                            default: echo 'bg-blue-100 text-blue-800';
                                                        }
                                                        ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                                    </span>
                                                </div>
                                                <p class="text-gray-600 text-sm mb-2"><?php echo htmlspecialchars($task['description']); ?></p>
                                                <div class="flex justify-between text-xs text-gray-500">
                                                    <span><i class="fas fa-calendar mr-1"></i>Assigned: <?php echo date('M d, Y', strtotime($task['assigned_at'])); ?></span>
                                                    <?php if ($task['due_date']): ?>
                                                        <span><i class="fas fa-clock mr-1"></i>Due: <?php echo date('M d, Y', strtotime($task['due_date'])); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-8 text-gray-500">
                                        <i class="fas fa-tasks text-4xl mb-4"></i>
                                        <p>No tasks assigned yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Reports Tab -->
                            <div id="reports-<?php echo $internship['id']; ?>" class="tab-content hidden">
                                <?php if (!empty($details['reports'])): ?>
                                    <div class="space-y-4">
                                        <?php foreach ($details['reports'] as $report): ?>
                                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                                <div class="flex justify-between items-start mb-2">
                                                    <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($report['name']); ?></h4>
                                                    <span class="px-3 py-1 rounded-full text-xs font-medium
    <?php 
        switch($report['approved']) {
            case '1': echo 'bg-green-100 text-green-800'; break; // Approved
            case '2': echo 'bg-red-100 text-red-800'; break;     // Rejected
            case '0': echo 'bg-yellow-100 text-yellow-800'; break; // Pending
            default: echo 'bg-blue-100 text-blue-800';           // Unknown
        }
    ?>">
    <?php 
        // Display label based on approval
        switch($report['approved']) {
            case '1': echo "Approved"; break;
            case '2': echo "Rejected"; break;
            case '0': echo "Pending"; break;
            default: echo ucfirst($report['status']); // fallback
        }
    ?>
</span>

                                                </div>
                                                <p class="text-gray-600 text-sm mb-2"><?php echo nl2br(htmlspecialchars(substr($report['description'], 0, 200))); ?>...</p>
                                                <div class="flex justify-between text-xs text-gray-500">
                                                    <span><i class="fas fa-calendar mr-1"></i>Submitted: <?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></span>
                                                    <?php if ($report['report_url']): ?>
                                                        <a href="<?php echo htmlspecialchars($report['report_url']); ?>" class="text-blue-600 hover:text-blue-800">
                                                            <i class="fas fa-download mr-1"></i>Download
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-8 text-gray-500">
                                        <i class="fas fa-file-alt text-4xl mb-4"></i>
                                        <p>No reports submitted yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Attendance Tab -->
                            <div id="attendance-<?php echo $internship['id']; ?>" class="tab-content hidden">
                                <!-- Attendance Summary -->
                                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                                    <h4 class="font-semibold text-gray-800 mb-3">Attendance Summary</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <div class="text-lg font-bold text-blue-600"><?php echo $details['attendance_summary']['complete_days'] ?? 0; ?></div>
                                            <div class="text-sm text-gray-600">Complete Days</div>
                                        </div>
                                        <div>
                                            <div class="text-lg font-bold text-green-600"><?php echo $details['attendance_summary']['approved_days'] ?? 0; ?></div>
                                            <div class="text-sm text-gray-600">Approved Days</div>
                                        </div>
                                        <div>
                                            <div class="text-lg font-bold text-purple-600">
                                                <?php 
                                                $attendance_rate = $details['attendance_summary']['total_days'] > 0 ? 
                                                    ($details['attendance_summary']['complete_days'] / $details['attendance_summary']['total_days']) * 100 : 0;
                                                echo number_format($attendance_rate, 1); 
                                                ?>%
                                            </div>
                                            <div class="text-sm text-gray-600">Attendance Rate</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Recent Attendance -->
                                <?php if (!empty($details['recent_attendance'])): ?>
                                    <div class="space-y-3">
                                        <h4 class="font-semibold text-gray-800">Recent Attendance</h4>
                                        <?php foreach ($details['recent_attendance'] as $attendance): ?>
                                            <div class="border border-gray-200 rounded-lg p-3">
                                                <div class="flex justify-between items-center">
                                                    <div>
                                                        <div class="font-medium text-gray-800">
                                                            <?php echo date('M d, Y', strtotime($attendance['date'])); ?>
                                                        </div>
                                                        <div class="text-sm text-gray-600">
                                                            <?php if ($attendance['check_in'] && $attendance['check_out']): ?>
                                                                <i class="fas fa-clock mr-1"></i>
                                                                <?php echo date('H:i', strtotime($attendance['check_in'])); ?> - 
                                                                <?php echo date('H:i', strtotime($attendance['check_out'])); ?>
                                                            <?php elseif ($attendance['check_in']): ?>
                                                                <i class="fas fa-sign-in-alt mr-1"></i>
                                                                Checked in at <?php echo date('H:i', strtotime($attendance['check_in'])); ?>
                                                            <?php else: ?>
                                                                <i class="fas fa-times mr-1"></i>No check-in recorded
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="text-right">
                                                        <?php if ($attendance['supervisor_approved']): ?>
                                                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
                                                                <i class="fas fa-check mr-1"></i>Approved
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs">
                                                                <i class="fas fa-clock mr-1"></i>Pending
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-8 text-gray-500">
                                        <i class="fas fa-clock text-4xl mb-4"></i>
                                        <p>No attendance records found.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-xl shadow-lg p-8 text-center">
                <i class="fas fa-briefcase text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">No Internships Found</h3>
                <p class="text-gray-500">This intern hasn't been assigned to any internships yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Profile Modal -->
    <?php if ($can_edit): ?>
        <div id="editProfileModal" class="modal fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 max-h-screen overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-gray-800">Edit Profile</h3>
                        <button onclick="closeModal('editProfileModal')" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($intern['name']); ?>" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">University</label>
                            <input type="text" name="university" value="<?php echo htmlspecialchars($intern['university'] ?? ''); ?>" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($intern['phone'] ?? ''); ?>" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Bio</label>
                            <textarea name="bio" rows="4" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                      placeholder="Tell us about yourself..."><?php echo htmlspecialchars($intern['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="flex space-x-3 pt-4">
                            <button type="submit" name="update_profile" 
                                    class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                            <button type="button" onclick="closeModal('editProfileModal')" 
                                    class="flex-1 bg-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-400 transition-colors">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }
        
        // Tab functions
        function showTab(tabId) {
            // Hide all tab contents in the same internship
            const internshipId = tabId.split('-')[1];
            const tabContents = document.querySelectorAll(`[id^="tasks-${internshipId}"], [id^="reports-${internshipId}"], [id^="attendance-${internshipId}"]`);
            tabContents.forEach(content => content.classList.add('hidden'));
            
            // Remove active class from all tab buttons in the same internship
            const tabButtons = document.querySelectorAll('.tab-button');
            tabButtons.forEach(button => {
                button.classList.remove('active', 'border-blue-500', 'text-blue-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            document.getElementById(tabId).classList.remove('hidden');
            
            // Add active class to clicked button
            event.target.classList.add('active', 'border-blue-500', 'text-blue-600');
            event.target.classList.remove('border-transparent', 'text-gray-500');
        }
        
        // Initialize first tab as active for each internship
        document.addEventListener('DOMContentLoaded', function() {
            const firstTabs = document.querySelectorAll('.tab-button');
            firstTabs.forEach((tab, index) => {
                if (index % 3 === 0) { // Every third button (first tab of each internship)
                    tab.classList.add('active', 'border-blue-500', 'text-blue-600');
                    tab.classList.remove('border-transparent', 'text-gray-500');
                }
            });
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>
<?php
$content = ob_get_clean();
echo renderLayout('Intern Profile', $content, 'intern', 'profile');
?>

