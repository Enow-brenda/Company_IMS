<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('intern');

// Get intern's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$intern_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'check_in':
            checkIn($pdo, $intern_id);
            break;
        case 'check_out':
            checkOut($pdo, $intern_id);
            break;
        case 'get_attendance':
            getAttendanceData($pdo, $intern_id, $_POST['filter'] ?? 'all');
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit();
}

// Function to check in
function checkIn($pdo, $intern_id) {
    try {
        $today = date('Y-m-d');
        $now = date('H:i:s');
        
        // Check if already checked in today
        $stmt = $pdo->prepare("SELECT id FROM attendance WHERE intern_id = ? AND date = ?");
        $stmt->execute([$intern_id, $today]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You have already checked in today']);
            return;
        }
        
        // Insert new attendance record
        $stmt = $pdo->prepare("INSERT INTO attendance (intern_id, date, check_in) VALUES (?, ?, ?)");
        $stmt->execute([$intern_id, $today, $now]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Checked in successfully',
            'check_in_time' => $now,
            'date' => $today
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error checking in: ' . $e->getMessage()]);
    }
}

// Function to check out
function checkOut($pdo, $intern_id) {
    try {
        $today = date('Y-m-d');
        $now = date('H:i:s');
        
        // Find today's attendance record
        $stmt = $pdo->prepare("SELECT id, check_in FROM attendance WHERE intern_id = ? AND date = ?");
        $stmt->execute([$intern_id, $today]);
        $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$attendance) {
            echo json_encode(['success' => false, 'message' => 'No check-in record found for today']);
            return;
        }
        
        if (!$attendance['check_in']) {
            echo json_encode(['success' => false, 'message' => 'You must check in first']);
            return;
        }
        
        // Update with check out time
        $stmt = $pdo->prepare("UPDATE attendance SET check_out = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$now, $attendance['id']]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Checked out successfully',
            'check_out_time' => $now,
            'date' => $today
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error checking out: ' . $e->getMessage()]);
    }
}

// Function to get attendance data
function getAttendanceData($pdo, $intern_id, $filter) {
    try {
        $whereClause = "";
        $params = [$intern_id];
        
        switch ($filter) {
            case 'week':
                $whereClause = " AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $whereClause = " AND date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
                break;
        }
        
        $stmt = $pdo->prepare("
            SELECT a.*, u.name as approved_by_name
            FROM attendance a
            LEFT JOIN users u ON a.approved_by = u.id
            WHERE a.intern_id = ? $whereClause
            ORDER BY a.date DESC
        ");
        $stmt->execute($params);
        
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching attendance: ' . $e->getMessage()]);
    }
}

// Get current internship details
function getCurrentInternship($pdo, $intern_id) {
    $stmt = $pdo->prepare("
        SELECT i.*, d.name as department_name, u.name as supervisor_name
        FROM internships i
        JOIN departments d ON i.department_id = d.id
        JOIN users u ON i.supervisor_id = u.id
        WHERE i.intern_id = ? AND i.end_date >= CURDATE()
        ORDER BY i.start_date DESC
        LIMIT 1
    ");
    $stmt->execute([$intern_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get today's attendance
function getTodayAttendance($pdo, $intern_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM attendance 
        WHERE intern_id = ? AND date = CURDATE()
    ");
    $stmt->execute([$intern_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get attendance history
function getAttendanceHistory($pdo, $intern_id, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as approved_by_name
        FROM attendance a
        LEFT JOIN users u ON a.approved_by = u.id
        WHERE a.intern_id = ?
        ORDER BY a.date DESC
        LIMIT " . intval($limit) . "
    ");
    $stmt->execute([$intern_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get intern info
$stmt = $pdo->prepare("SELECT u.name FROM users u WHERE u.id = ?");
$stmt->execute([$intern_id]);
$intern = $stmt->fetch(PDO::FETCH_ASSOC);

// Get current internship
$internship = getCurrentInternship($pdo, $intern_id);


if (!$internship) {
    echo '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>No Internship Found</title>
        <script src="../../tailwind-cdn.js"></script>
    </head>
    <body class="bg-gray-100 flex items-center justify-center h-screen">
        <div class="bg-white p-8 rounded-2xl shadow-xl max-w-md text-center">
            <h2 class="text-2xl font-bold text-red-500 mb-4">⚠ No Active Internship</h2>
            <p class="text-gray-600 mb-6">It looks like there is no active internship associated with your account.</p>
            <button onclick="window.history.back()" 
                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                Go Back
            </button>
        </div>
    </body>
    </html>';
    exit;
}



// Get today's attendance
$todayAttendance = getTodayAttendance($pdo, $intern_id);

// Get attendance history
$attendanceHistory = getAttendanceHistory($pdo, $intern_id);

ob_start();
?>

 <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900">My Attendance</h2>
            <p class="text-gray-600 mt-1">Track your daily attendance and work hours</p>
        </div>

        <!-- Internship Info Card -->
        <div class="bg-white rounded-lg shadow-sm border mb-6">
            <div class="p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($internship['position']); ?></h3>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($internship['department_name']); ?></p>
                        <p class="text-sm text-gray-500 mt-1">
                            <?php echo date('F j, Y', strtotime($internship['start_date'])); ?> - 
                            <?php echo date('F j, Y', strtotime($internship['end_date'])); ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-500">Supervisor</p>
                        <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($internship['supervisor_name']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Attendance Card -->
        <div class="bg-white rounded-lg shadow-sm border mb-6" id="todayAttendanceCard">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Today's Attendance</h3>
                    <span class="text-sm text-gray-500"><?php echo date('F j, Y'); ?></span>
                </div>
                
                <!-- Check-in/Check-out Section -->
                <div id="attendanceActions" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Check In -->
                    <div class="border rounded-lg p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center">
                                <i data-lucide="log-in" class="w-5 h-5 text-green-600 mr-2"></i>
                                <span class="font-medium text-gray-900">Check In</span>
                            </div>
                            <span id="checkInTime" class="text-sm text-gray-500">
                                <?php echo $todayAttendance && $todayAttendance['check_in'] ? 
                                    date('g:i A', strtotime($todayAttendance['check_in'])) : 'Not recorded'; ?>
                            </span>
                        </div>
                        <button id="checkInBtn" 
                                class="w-full py-2 px-4 rounded-md transition-colors
                                <?php if ($todayAttendance && $todayAttendance['check_in']): ?>
                                    bg-gray-400 cursor-not-allowed text-white
                                <?php else: ?>
                                    bg-green-600 text-white hover:bg-green-700
                                <?php endif; ?>"
                                <?php if ($todayAttendance && $todayAttendance['check_in']): ?>disabled<?php endif; ?>>
                            <?php echo ($todayAttendance && $todayAttendance['check_in']) ? 'Already Checked In' : 'Check In Now'; ?>
                        </button>
                    </div>
                    
                    <!-- Check Out -->
                    <div class="border rounded-lg p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center">
                                <i data-lucide="log-out" class="w-5 h-5 text-red-600 mr-2"></i>
                                <span class="font-medium text-gray-900">Check Out</span>
                            </div>
                            <span id="checkOutTime" class="text-sm text-gray-500">
                                <?php echo $todayAttendance && $todayAttendance['check_out'] ? 
                                    date('g:i A', strtotime($todayAttendance['check_out'])) : 'Not recorded'; ?>
                            </span>
                        </div>
                        <button id="checkOutBtn" 
                                class="w-full py-2 px-4 rounded-md transition-colors
                                <?php if (!$todayAttendance || !$todayAttendance['check_in'] || $todayAttendance['check_out']): ?>
                                    bg-gray-400 cursor-not-allowed text-white
                                <?php else: ?>
                                    bg-red-600 text-white hover:bg-red-700
                                <?php endif; ?>"
                                <?php if (!$todayAttendance || !$todayAttendance['check_in'] || $todayAttendance['check_out']): ?>disabled<?php endif; ?>>
                            <?php 
                            if ($todayAttendance && $todayAttendance['check_out']) {
                                echo 'Already Checked Out';
                            } elseif (!$todayAttendance || !$todayAttendance['check_in']) {
                                echo 'Check In First';
                            } else {
                                echo 'Check Out Now';
                            }
                            ?>
                        </button>
                    </div>
                </div>
                
                <!-- Today's Summary -->
                <div id="todaySummary" class="mt-4 p-4 bg-gray-50 rounded-lg">
                    <div class="grid grid-cols-3 gap-4 text-center">
                        <div>
                            <p class="text-sm text-gray-500">Hours Worked</p>
                            <p class="text-lg font-semibold text-gray-900" id="hoursWorked">
                                <?php echo calculateHoursWorked($todayAttendance); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Status</p>
                            <p class="text-lg font-semibold" id="attendanceStatus">
                                <?php echo getAttendanceStatusBadge($todayAttendance); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Approval</p>
                            <p class="text-lg font-semibold" id="approvalStatus">
                                <?php echo getApprovalStatusBadge($todayAttendance); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance History -->
        <div class="bg-white rounded-lg shadow-sm border">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-medium text-gray-900">Attendance History</h3>
                    <div class="flex items-center space-x-4">
                        <!-- Date Range Filter -->
                        <select id="dateRangeFilter" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="all">All Time</option>
                            <option value="week">This Week</option>
                            <option value="month">This Month</option>
                        </select>
                    </div>
                </div>

                <!-- Attendance Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Check In</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Check Out</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hours</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval</th>
                            </tr>
                        </thead>
                        <tbody id="attendanceTableBody" class="bg-white divide-y divide-gray-200">
                            <?php if (empty($attendanceHistory)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-12">
                                        <div class="text-center">
                                            <i data-lucide="calendar-x" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                                            <h3 class="text-lg font-medium text-gray-900 mb-2">No attendance records</h3>
                                            <p class="text-gray-600">Start by checking in to create your first attendance record.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendanceHistory as $record): ?>
                                    <tr data-date="<?php echo $record['date']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?php echo date('F j, Y', strtotime($record['date'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo $record['check_in'] ? date('g:i A', strtotime($record['check_in'])) : 'Not recorded'; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo $record['check_out'] ? date('g:i A', strtotime($record['check_out'])) : 'Not recorded'; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo calculateHoursWorked($record); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo getAttendanceStatus($record); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo getApprovalStatusBadge($record); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmationModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
                <div class="p-6">
                    <div class="flex items-center justify-center mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                            <i data-lucide="clock" class="w-6 h-6 text-blue-600"></i>
                        </div>
                    </div>
                    
                    <h3 class="text-lg font-medium text-gray-900 text-center mb-2" id="modalTitle">Confirm Check In</h3>
                    <p class="text-gray-600 text-center mb-6" id="modalMessage">
                        Are you sure you want to check in now?
                    </p>
                    <p class="text-center text-sm text-gray-500 mb-6">
                        Current time: <span id="currentTime" class="font-medium"></span>
                    </p>
                    
                    <div class="flex justify-center space-x-3">
                        <button id="cancelBtn" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button id="confirmBtn" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Confirm
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        let confirmAction = null;
        
        // Show confirmation modal
        function showConfirmationModal(action) {
            const modal = document.getElementById('confirmationModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const currentTime = document.getElementById('currentTime');
            
            confirmAction = action;
            
            if (action === 'check_in') {
                modalTitle.textContent = 'Confirm Check In';
                modalMessage.textContent = 'Are you sure you want to check in now?';
            } else if (action === 'check_out') {
                modalTitle.textContent = 'Confirm Check Out';
                modalMessage.textContent = 'Are you sure you want to check out now?';
            }
            
            // Update current time
            updateCurrentTime();
            
            modal.classList.remove('hidden');
        }
        
        // Hide confirmation modal
        function hideConfirmationModal() {
            document.getElementById('confirmationModal').classList.add('hidden');
            confirmAction = null;
        }
        
        // Update current time in modal
        function updateCurrentTime() {
            const currentTimeElement = document.getElementById('currentTime');
            if (currentTimeElement) {
                currentTimeElement.textContent = new Date().toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                });
            }
        }
        
        // Perform attendance action
        function performAttendanceAction(action) {
            const formData = new FormData();
            formData.append('action', action);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload(); // Reload to show updated data
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing your request.');
            });
        }
        
        // Filter attendance records
        function filterAttendanceRecords() {
            const filterValue = document.getElementById('dateRangeFilter').value;
            const formData = new FormData();
            formData.append('action', 'get_attendance');
            formData.append('filter', filterValue);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateAttendanceTable(data.data);
                } else {
                    console.error('Error fetching attendance:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
        
        // Update attendance table
        function updateAttendanceTable(records) {
            const tbody = document.getElementById('attendanceTableBody');
            
            if (records.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center py-12">
                            <div class="text-center">
                                <i data-lucide="calendar-x" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900 mb-2">No attendance records</h3>
                                <p class="text-gray-600">No records found for the selected period.</p>
                            </div>
                        </td>
                    </tr>
                `;
            } else {
                tbody.innerHTML = records.map(record => `
                    <tr data-date="${record.date}">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            ${new Date(record.date).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'})}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${record.check_in ? new Date('1970-01-01T' + record.check_in).toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true}) : 'Not recorded'}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${record.check_out ? new Date('1970-01-01T' + record.check_out).toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true}) : 'Not recorded'}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${calculateHours(record.check_in, record.check_out)}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${getAttendanceStatus(record.check_in, record.check_out)}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${getApprovalBadge(record.supervisor_approved)}
                        </td>
                    </tr>
                `).join('');
            }
            
            // Re-initialize icons
            lucide.createIcons();
        }
        
        // Helper functions for JavaScript
        function calculateHours(checkIn, checkOut) {
            if (!checkIn || !checkOut) return '0:00';
            
            const start = new Date('1970-01-01T' + checkIn);
            const end = new Date('1970-01-01T' + checkOut);
            const diff = end - start;
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            
            return `${hours}:${minutes.toString().padStart(2, '0')}`;
        }
        
        function getAttendanceStatus(checkIn, checkOut) {
            if (!checkIn && !checkOut) return 'Not Started';
            if (checkIn && !checkOut) return 'Checked In';
            if (checkIn && checkOut) return 'Complete';
            return 'Unknown';
        }
        
        function getApprovalBadge(approved) {
            const badges = {
                1: '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Approved</span>',
                0: '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
                '-1': '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Rejected</span>'
            };
            return badges[approved] || badges[0];
        }
        
        // Event listeners
        document.getElementById('checkInBtn').addEventListener('click', function() {
            if (!this.disabled) {
                showConfirmationModal('check_in');
            }
        });
        
        document.getElementById('checkOutBtn').addEventListener('click', function() {
            if (!this.disabled) {
                showConfirmationModal('check_out');
            }
        });
        
        document.getElementById('dateRangeFilter').addEventListener('change', filterAttendanceRecords);
        
        document.getElementById('cancelBtn').addEventListener('click', hideConfirmationModal);
        
        document.getElementById('confirmBtn').addEventListener('click', function() {
            if (confirmAction) {
                performAttendanceAction(confirmAction);
                hideConfirmationModal();
            }
        });
        
        // Close modal when clicking outside
        document.getElementById('confirmationModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideConfirmationModal();
            }
        });
        
        // Update current time in modal every second
        setInterval(function() {
            if (!document.getElementById('confirmationModal').classList.contains('hidden')) {
                updateCurrentTime();
            }
        }, 1000);
    </script>
</body>
</html>

<?php
// Helper functions
function calculateHoursWorked($attendance) {
    if (!$attendance || !$attendance['check_in'] || !$attendance['check_out']) {
        return '0:00';
    }
    
    $checkIn = new DateTime($attendance['check_in']);
    $checkOut = new DateTime($attendance['check_out']);
    $diff = $checkIn->diff($checkOut);
    
    return sprintf('%d:%02d', $diff->h, $diff->i);
}

function getAttendanceStatus($attendance) {
    if (!$attendance) return 'Not Started';
    if ($attendance['check_in'] && !$attendance['check_out']) return 'Checked In';
    if ($attendance['check_in'] && $attendance['check_out']) return 'Complete';
    return 'Not Started';
}

function getAttendanceStatusBadge($attendance) {
    $status = getAttendanceStatus($attendance);
    
    $badges = [
        'Not Started' => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Not Started</span>',
        'Checked In' => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Checked In</span>',
        'Complete' => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Complete</span>'
    ];
    
    return $badges[$status] ?? $badges['Not Started'];
}

function getApprovalStatusBadge($attendance) {
    if (!$attendance) {
        return '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>';
    }
    
    $badges = [
        1 => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Approved</span>',
        0 => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
        -1 => '<span class="inline-flex px-2 py-1 text-xs font-semibull rounded-full bg-red-100 text-red-800">Rejected</span>'
    ];
    
    return $badges[$attendance['supervisor_approved']] ?? $badges[0];
}
?>

<?php
$content = ob_get_clean();
echo renderLayout('Attendance Management', $content, 'intern', 'attendance');
?>

