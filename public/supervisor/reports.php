<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('supervisor');

// Get supervisor's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$supervisor_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        
        
        if ($_POST['action'] === 'approve_report') {
            $report_id = $_POST['report_id'];
            $decision = $_POST['decision']; // 1 for approve, 2 for reject
            $comment = $_POST['comment'] ?? '';

           
            
            $stmt = $pdo->prepare("
                UPDATE reports 
                SET approved = ?, comment = ? 
                WHERE id = ? AND internship_id IN (
                    SELECT id FROM internships WHERE supervisor_id = ?
                )
            ");
            
            $stmt->execute([$decision, $comment, $report_id, $supervisor_id]);
            
            if ($stmt->rowCount() > 0) {
                $status = ($decision == 1) ? 'approved' : 'rejected';
                echo json_encode(['success' => true, 'message' => "Report {$status} successfully"]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update report']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit();
}

// Fetch reports for interns under this supervisor
try {
 
    
    // Get filter parameters
    $status_filter = $_GET['status'] ?? 'all';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Base query
    $query = "
        SELECT 
            r.id,
            r.name as report_name,
            r.description,
            r.approved,
            r.comment,
            r.period_start,
            r.period_end,
            r.report_url,
            r.submitted_at,
            u.name as intern_name,
            d.name as department_name,
            ins.position,
            ins.id as internship_id
        FROM reports r
        JOIN internships ins ON r.internship_id = ins.id
        JOIN interns i ON ins.intern_id = i.user_id
        JOIN users u ON i.user_id = u.id
        JOIN departments d ON ins.department_id = d.id
        WHERE ins.supervisor_id = ?
    ";
    
    $params = [$supervisor_id];
    
    // Add filters
    if ($status_filter !== 'all') {
        if ($status_filter === 'pending') {
            $query .= " AND r.approved = 0";
        } elseif ($status_filter === 'approved') {
            $query .= " AND r.approved = 1";
        } elseif ($status_filter === 'rejected') {
            $query .= " AND r.approved = 2";
        }
    }
    
    if ($date_from) {
        $query .= " AND r.submitted_at >= ?";
        $params[] = $date_from . ' 00:00:00';
    }
    
    if ($date_to) {
        $query .= " AND r.submitted_at <= ?";
        $params[] = $date_to . ' 23:59:59';
    }
    
    $query .= " ORDER BY r.submitted_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();
    
    // Get summary statistics
    $summary_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN approved = 0 THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN approved = 1 THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN approved = 2 THEN 1 ELSE 0 END) as rejected
        FROM reports r
        JOIN internships ins ON r.internship_id = ins.id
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
                            <i class="fas fa-file-alt text-blue-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-500">Total Reports</p>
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
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Filter Reports</h3>
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                                <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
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

            <!-- Reports Table -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Submitted Reports</h3>
                    
                    <?php if (empty($reports)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-file-times text-gray-400 text-4xl mb-4"></i>
                            <p class="text-gray-500">No reports found.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-6">
                            <?php foreach ($reports as $report): ?>
                                <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center space-x-4 mb-3">
                                                <h4 class="text-lg font-semibold text-gray-900">
                                                    <?php echo htmlspecialchars($report['report_name'] ?: 'Untitled Report'); ?>
                                                </h4>
                                                <?php
                                                if ($report['approved'] === 0) {
                                                    echo '<span class="px-3 py-1 text-sm font-medium rounded-full bg-yellow-100 text-yellow-800">Pending Review</span>';
                                                } elseif ($report['approved'] == 1) {
                                                    echo '<span class="px-3 py-1 text-sm font-medium rounded-full bg-green-100 text-green-800">Approved</span>';
                                                } else {
                                                    echo '<span class="px-3 py-1 text-sm font-medium rounded-full bg-red-100 text-red-800">Rejected</span>';
                                                }
                                                ?>
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                                <div>
                                                    <p class="text-sm font-medium text-gray-500">Intern</p>
                                                    <p class="text-sm text-gray-900"><?php echo htmlspecialchars($report['intern_name']); ?></p>
                                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($report['position']); ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-medium text-gray-500">Department</p>
                                                    <p class="text-sm text-gray-900"><?php echo htmlspecialchars($report['department_name']); ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-medium text-gray-500">Submitted</p>
                                                    <p class="text-sm text-gray-900"><?php echo date('M d, Y H:i', strtotime($report['submitted_at'])); ?></p>
                                                </div>
                                            </div>

                                            <?php if ($report['period_start'] && $report['period_end']): ?>
                                                <div class="mb-4">
                                                    <p class="text-sm font-medium text-gray-500">Report Period</p>
                                                    <p class="text-sm text-gray-900">
                                                        <?php echo date('M d, Y', strtotime($report['period_start'])); ?> - 
                                                        <?php echo date('M d, Y', strtotime($report['period_end'])); ?>
                                                    </p>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($report['description']): ?>
                                                <div class="mb-4">
                                                    <p class="text-sm font-medium text-gray-500">Description</p>
                                                    <p class="text-sm text-gray-900"><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($report['report_url']): ?>
                                                <div class="mb-4">
                                                    <a href="<?php echo '../intern/'.htmlspecialchars($report['report_url']); ?>" 
                                                       target="_blank" 
                                                       class="inline-flex items-center text-blue-600 hover:text-blue-800">
                                                        <i class="fas fa-download mr-2"></i>Download Report
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($report['comment']): ?>
                                                <div class="mb-4 bg-gray-50 rounded-lg p-4">
                                                    <p class="text-sm font-medium text-gray-700 mb-2">Supervisor Comment:</p>
                                                    <p class="text-sm text-gray-900"><?php echo nl2br(htmlspecialchars($report['comment'])); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if ($report['approved'] === 0): ?>
                                        <div class="mt-4 pt-4 border-t border-gray-200">
                                            <div class="flex items-center space-x-4">
                                                <button onclick="showReviewModal(<?php echo $report['id']; ?>, 1, '<?php echo htmlspecialchars($report['report_name'] ?: 'this report'); ?>')" 
                                                        class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                                                    <i class="fas fa-check mr-2"></i>Approve
                                                </button>
                                                <button onclick="showReviewModal(<?php echo $report['id']; ?>, 2, '<?php echo htmlspecialchars($report['report_name'] ?: 'this report'); ?>')" 
                                                        class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                    <i class="fas fa-times mr-2"></i>Reject
                                                </button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div id="reviewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full mb-4" id="reviewModalIcon">
                    <i id="reviewModalIconClass" class="text-xl"></i>
                </div>
                <h3 id="reviewModalTitle" class="text-lg font-medium text-gray-900 text-center mb-4"></h3>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Comment </label>
                    <textarea id="reviewComment" 
                              placeholder="Add your feedback or comments..." 
                              rows="4" 
                              class="w-full rounded-md border-2 p-4 border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 resize-none"></textarea>
                </div>
                <div class="flex justify-center space-x-3">
                    <button onclick="closeReviewModal()" 
                            class="px-4 py-2 bg-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500">
                        Cancel
                    </button>
                    <button id="confirmReviewBtn" 
                            onclick="confirmReview()" 
                            class="px-4 py-2 text-white text-sm font-medium rounded-md focus:outline-none focus:ring-2">
                        Confirm
                    </button>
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
                <p class="text-sm text-gray-500 mt-1">Please wait while we update the report.</p>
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
        let currentReportId = null;
        let currentDecision = null;

        function showReviewModal(reportId, decision, reportName) {
            currentReportId = reportId;
            currentDecision = decision;
            
            const modal = document.getElementById('reviewModal');
            const icon = document.getElementById('reviewModalIcon');
            const iconClass = document.getElementById('reviewModalIconClass');
            const title = document.getElementById('reviewModalTitle');
            const confirmBtn = document.getElementById('confirmReviewBtn');
            
            if (decision === 1) {
                // Approve
                icon.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4';
                iconClass.className = 'fas fa-check text-green-600 text-xl';
                title.textContent = `Approve ${reportName}?`;
                confirmBtn.className = 'px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-md focus:outline-none focus:ring-2 focus:ring-green-500';
                confirmBtn.textContent = 'Approve Report';
            } else {
                // Reject
                icon.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4';
                iconClass.className = 'fas fa-times text-red-600 text-xl';
                title.textContent = `Reject ${reportName}?`;
                confirmBtn.className = 'px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-md focus:outline-none focus:ring-2 focus:ring-red-500';
                confirmBtn.textContent = 'Reject Report';
            }
            
            // Clear previous comment
            document.getElementById('reviewComment').value = '';
            
            modal.classList.remove('hidden');
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').classList.add('hidden');
           
        }

        function confirmReview() {
            const comment = document.getElementById('reviewComment').value.trim();
            
            // Close review modal and show loading
            closeReviewModal();
            document.getElementById('loadingModal').classList.remove('hidden');
            
            // Make AJAX request
            fetch('reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'approve_report',
                    report_id: currentReportId,
                    decision: currentDecision,
                    comment: comment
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
        document.getElementById('reviewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReviewModal();
            }
        });

        document.getElementById('loadingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });

        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeMessageModal();
            }
        });
    </script>

<?php
$content = ob_get_clean();
echo renderLayout('Reports Management', $content, 'supervisor', 'reports');
?>

