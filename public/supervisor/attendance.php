<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('supervisor');

// Get supervisor's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$supervisor_id = $_SESSION['user_id'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
       
        
        if ($_POST['action'] === 'approve_attendance') {
            $attendance_id = $_POST['attendance_id'];
            $decision = $_POST['decision']; // 1 for approve, -1 for reject
            
            $stmt = $pdo->prepare("
                UPDATE attendance 
                SET supervisor_approved = ?, approved_at = NOW(), approved_by = ? 
                WHERE id = ? AND id IN (
                    SELECT a.id FROM attendance a
                    JOIN interns i ON a.intern_id = i.user_id
                    JOIN internships ins ON i.user_id = ins.intern_id
                    WHERE ins.supervisor_id = ?
                )
            ");
            
            $stmt->execute([$decision, $supervisor_id, $attendance_id, $supervisor_id]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Attendance record updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update attendance record']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit();
}

// Fetch attendance records for interns under this supervisor
try {
    
    // Get filter parameters
    $status_filter = $_GET['status'] ?? 'all';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Base query
    $query = "
        SELECT 
            a.id,
            a.date,
            a.check_in,
            a.check_out,
            a.supervisor_approved,
            a.approved_at,
            u.name as intern_name,
            d.name as department_name,
            ins.position
        FROM attendance a
        JOIN interns i ON a.intern_id = i.user_id
        JOIN users u ON i.user_id = u.id
        JOIN internships ins ON i.user_id = ins.intern_id
        JOIN departments d ON ins.department_id = d.id
        WHERE ins.supervisor_id = ?
    ";
    
    $params = [$supervisor_id];
    
    // Add filters
    if ($status_filter !== 'all') {
        $query .= " AND a.supervisor_approved = ?";
        $params[] = $status_filter;
    }
    
    if ($date_from) {
        $query .= " AND a.date >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $query .= " AND a.date <= ?";
        $params[] = $date_to;
    }
    
    $query .= " ORDER BY a.date DESC, a.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $attendance_records = $stmt->fetchAll();
    
    // Get summary statistics
    $summary_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN supervisor_approved = 0 THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN supervisor_approved = 1 THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN supervisor_approved = -1 THEN 1 ELSE 0 END) as rejected
        FROM attendance a
        JOIN interns i ON a.intern_id = i.user_id
        JOIN internships ins ON i.user_id = ins.intern_id
        WHERE ins.supervisor_id = ?
    ");
    $summary_stmt->execute([$supervisor_id]);
    $summary = $summary_stmt->fetch();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}

ob_start();
?>


      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-calendar-alt text-blue-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-500">Total Records</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $summary['total']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <i class="fas fa-clock text-yellow-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-500">Pending</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $summary['pending']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-check text-green-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-500">Approved</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $summary['approved']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <i class="fas fa-times text-red-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-500">Rejected</p>
                            <p class="text-2xl font-bold text-gray-900"><?php echo $summary['rejected']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Filter Records</h3>
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Pending</option>
                                <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Approved</option>
                                <option value="-1" <?php echo $status_filter === '-1' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" 
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" 
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div class="flex items-end">
                            <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <i class="fas fa-search mr-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attendance Records Table -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Attendance Records</h3>
                    
                    <?php if (empty($attendance_records)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-calendar-times text-gray-400 text-4xl mb-4"></i>
                            <p class="text-gray-500">No attendance records found.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Intern</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Check In</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Check Out</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hours</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($attendance_records as $record): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($record['intern_name']); ?></div>
                                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($record['position']); ?></div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo htmlspecialchars($record['department_name']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo date('M d, Y', strtotime($record['date'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo $record['check_in'] ? date('H:i', strtotime($record['check_in'])) : '-'; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo $record['check_out'] ? date('H:i', strtotime($record['check_out'])) : '-'; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php
                                                if ($record['check_in'] && $record['check_out']) {
                                                    $checkin = strtotime($record['check_in']);
                                                    $checkout = strtotime($record['check_out']);
                                                    $hours = ($checkout - $checkin) / 3600;
                                                    echo number_format($hours, 1) . 'h';
                                                } else {
                                                    echo '-';
                                                }
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                switch ($record['supervisor_approved']) {
                                                    case 0:
                                                        echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>';
                                                        break;
                                                    case 1:
                                                        echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Approved</span>';
                                                        break;
                                                    case -1:
                                                        echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Rejected</span>';
                                                        break;
                                                }
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <?php if ($record['supervisor_approved'] == 0): ?>
                                                    <div class="flex space-x-2">
                                                        <button onclick="approveAttendance(<?php echo $record['id']; ?>, 1)" 
                                                                class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                                                            <i class="fas fa-check mr-1"></i>Approve
                                                        </button>
                                                        <button onclick="approveAttendance(<?php echo $record['id']; ?>, -1)" 
                                                                class="bg-red-600 text-white px-3 py-1 rounded text-xs hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                            <i class="fas fa-times mr-1"></i>Reject
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-gray-400 text-xs">
                                                        <?php echo $record['approved_at'] ? 'Processed on ' . date('M d, Y', strtotime($record['approved_at'])) : 'No action needed'; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Modal -->
    <div id="loadingModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                    <i class="fas fa-spinner fa-spin text-blue-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mt-2">Processing...</h3>
                <p class="text-sm text-gray-500 mt-1">Please wait while we update the attendance record.</p>
            </div>
        </div>
    </div>

    <!-- Success/Error Modal -->
    <div id="messageModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div id="messageIcon" class="mx-auto flex items-center justify-center h-12 w-12 rounded-full">
                    <i id="messageIconClass" class="text-xl"></i>
                </div>
                <h3 id="messageTitle" class="text-lg font-medium text-gray-900 mt-2"></h3>
                <p id="messageText" class="text-sm text-gray-500 mt-1"></p>
                <div class="mt-4">
                    <button onclick="closeMessageModal()" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function approveAttendance(attendanceId, decision) {
            // Show loading modal
            document.getElementById('loadingModal').classList.remove('hidden');
            
            // Make AJAX request
            fetch('attendance.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'approve_attendance',
                    attendance_id: attendanceId,
                    decision: decision
                })
            })
            .then(response => response.json())
            .then(data => {
                // Hide loading modal
                document.getElementById('loadingModal').classList.add('hidden');
                
                if (data.success) {
                    showMessage('Success', data.message, 'success');
                    // Refresh the page after a short delay
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showMessage('Error', data.message, 'error');
                }
            })
            .catch(error => {
                // Hide loading modal
                document.getElementById('loadingModal').classList.add('hidden');
                showMessage('Error', 'An unexpected error occurred. Please try again.', 'error');
                console.error('Error:', error);
            });
        }
        
        function showMessage(title, message, type) {
            const modal = document.getElementById('messageModal');
            const icon = document.getElementById('messageIcon');
            const iconClass = document.getElementById('messageIconClass');
            const titleElement = document.getElementById('messageTitle');
            const textElement = document.getElementById('messageText');
            
            titleElement.textContent = title;
            textElement.textContent = message;
            
            if (type === 'success') {
                icon.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100';
                iconClass.className = 'fas fa-check text-green-600 text-xl';
            } else {
                icon.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100';
                iconClass.className = 'fas fa-times text-red-600 text-xl';
            }
            
            modal.classList.remove('hidden');
        }
        
        function closeMessageModal() {
            document.getElementById('messageModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.getElementById('loadingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });
    </script>
<?php
$content = ob_get_clean();
echo renderLayout('Interns Attendance', $content, 'supervisor', 'attendance');
?>

