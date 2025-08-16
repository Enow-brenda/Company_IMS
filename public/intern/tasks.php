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
        case 'update_task_status':
            updateTaskStatus($pdo, $_POST['task_id'], $_POST['status']);
            break;
        case 'submit_task':
            submitTask($pdo, $_POST['task_id'], $_FILES['file'] ?? null, $_POST['comment'] ?? '');
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit();
}

// Function to update task status
function updateTaskStatus($pdo, $task_id, $status) {
    try {
        $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
        $stmt->execute([$status, $task_id]);
        
        echo json_encode(['success' => true, 'message' => 'Task status updated successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating task: ' . $e->getMessage()]);
    }
}

// Function to submit task work
function submitTask($pdo, $task_id, $file, $comment) {
    try {
        $file_url = null;
        
        // Handle file upload
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/tasks/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $file_name = 'task_' . $task_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $file_url = $file_path;
            }
        }
        
        // Insert task submission
        $stmt = $pdo->prepare("INSERT INTO task_submissions (task_id, file_url, comment) VALUES (?, ?, ?)");
        $stmt->execute([$task_id, $file_url, $comment]);
        
        // Update task status to done
        $stmt = $pdo->prepare("UPDATE tasks SET status = 'done' WHERE id = ?");
        $stmt->execute([$task_id]);
        
        echo json_encode(['success' => true, 'message' => 'Task submitted successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error submitting task: ' . $e->getMessage()]);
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

// Get tasks for current internship
function getInternshipTasks($pdo, $internship_id) {
    $stmt = $pdo->prepare("
        SELECT t.*, ts.submitted_at, ts.file_url, ts.comment as submission_comment, ts.grade
        FROM tasks t
        LEFT JOIN task_submissions ts ON t.id = ts.task_id
        WHERE t.internship_id = ?
        ORDER BY t.assigned_at DESC
    ");
    $stmt->execute([$internship_id]);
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

// Get tasks
$tasks = getInternshipTasks($pdo, $internship['id']);

ob_start();
?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900">My Tasks</h2>
            <p class="text-gray-600 mt-1">Track and manage your assigned tasks</p>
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

        <!-- Tasks Section -->
        <div class="bg-white rounded-lg shadow-sm border">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-medium text-gray-900">Assigned Tasks</h3>
                    <div class="flex items-center space-x-4">
                        <!-- Status Filter -->
                        <select id="statusFilter" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="all">All Tasks</option>
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                </div>

                <!-- Tasks List -->
                <div id="tasksList" class="space-y-4">
                    <?php if (empty($tasks)): ?>
                        <!-- Empty State -->
                        <div class="text-center py-12">
                            <i data-lucide="clipboard-list" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No tasks found</h3>
                            <p class="text-gray-600">You don't have any tasks assigned yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow cursor-pointer task-item border-l-4 <?php echo getPriorityClass($task['due_date']); ?>" 
                                 data-task-id="<?php echo $task['id']; ?>" 
                                 data-task='<?php echo htmlspecialchars(json_encode($task)); ?>'>
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3 mb-2">
                                            <h4 class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($task['title']); ?></h4>
                                            <?php echo getStatusBadge($task['status']); ?>
                                            <?php if ($task['rating']): ?>
                                                <div class="flex items-center text-yellow-500">
                                                    <i data-lucide="star" class="w-4 h-4 fill-current"></i>
                                                    <span class="text-sm font-medium text-gray-700 ml-1"><?php echo $task['rating']; ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-gray-600 text-sm mb-3"><?php echo htmlspecialchars($task['description'] ?? ''); ?></p>
                                        <div class="flex items-center text-sm text-gray-500 space-x-4">
                                            <div class="flex items-center">
                                                <i data-lucide="calendar" class="w-4 h-4 mr-1"></i>
                                                Assigned: <?php echo date('M j, Y g:i A', strtotime($task['assigned_at'])); ?>
                                            </div>
                                            <?php if ($task['due_date']): ?>
                                                <div class="flex items-center">
                                                    <i data-lucide="clock" class="w-4 h-4 mr-1"></i>
                                                    Due: <?php echo date('M j, Y g:i A', strtotime($task['due_date'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <button class="text-gray-400 hover:text-gray-600 ml-4">
                                        <i data-lucide="chevron-right" class="w-5 h-5"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Task Detail Modal -->
    <div id="taskModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full">
                <form id="taskForm" enctype="multipart/form-data">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900" id="modalTaskTitle">Task Details</h3>
                            <button type="button" id="closeModal" class="text-gray-400 hover:text-gray-600">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                <p class="text-gray-900 bg-gray-50 p-3 rounded-md" id="modalTaskDescription"></p>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Assigned Date</label>
                                    <p class="text-gray-900" id="modalAssignedDate"></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Due Date</label>
                                    <p class="text-gray-900" id="modalDueDate"></p>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Current Status</label>
                                <select name="status" id="modalTaskStatus" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="pending">Pending</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="done">Done</option>
                                </select>
                            </div>
                            
                            <div id="submissionSection" class="hidden">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Submit Your Work</label>
                                <div class="space-y-3">
                                    <input type="file" name="file" id="submissionFile" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <textarea name="comment" id="submissionComment" rows="3" placeholder="Add a comment about your submission..." class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-3 mt-6">
                            <button type="button" id="cancelBtn" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                Cancel
                            </button>
                            <button type="submit" id="updateTaskBtn" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                Update Task
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="action" value="update_task_status">
                    <input type="hidden" name="task_id" id="currentTaskId">
                </form>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        let currentTask = null;
        
        // Get status badge HTML
        function getStatusBadge(status) {
            const badges = {
                pending: '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
                in_progress: '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">In Progress</span>',
                done: '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Done</span>'
            };
            return badges[status] || badges.pending;
        }
        
        // Filter tasks
        function filterTasks() {
            const statusFilter = document.getElementById('statusFilter').value;
            const taskItems = document.querySelectorAll('.task-item');
            
            taskItems.forEach(item => {
                const taskData = JSON.parse(item.dataset.task);
                if (statusFilter === 'all' || taskData.status === statusFilter) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        // Open task detail modal
        function openTaskModal(taskElement) {
            currentTask = JSON.parse(taskElement.dataset.task);
            
            const modal = document.getElementById('taskModal');
            const submissionSection = document.getElementById('submissionSection');
            
            // Populate modal
            document.getElementById('modalTaskTitle').textContent = currentTask.title;
            document.getElementById('modalTaskDescription').textContent = currentTask.description || 'No description provided';
            document.getElementById('modalAssignedDate').textContent = new Date(currentTask.assigned_at).toLocaleDateString('en-US', {
                year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
            });
            document.getElementById('modalDueDate').textContent = currentTask.due_date ? 
                new Date(currentTask.due_date).toLocaleDateString('en-US', {
                    year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
                }) : 'No due date';
            document.getElementById('modalTaskStatus').value = currentTask.status;
            document.getElementById('currentTaskId').value = currentTask.id;
            
            // Show/hide submission section based on status
            if (currentTask.status === 'done') {
                submissionSection.classList.remove('hidden');
            } else {
                submissionSection.classList.add('hidden');
            }
            
            modal.classList.remove('hidden');
        }
        
        // Close modal
        function closeTaskModal() {
            document.getElementById('taskModal').classList.add('hidden');
            currentTask = null;
            document.getElementById('taskForm').reset();
        }
        
        // Handle form submission
        document.getElementById('taskForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const status = formData.get('status');
            
            // If status is done and we have file/comment, submit task work
            if (status === 'done' && (formData.get('file').size > 0 || formData.get('comment').trim())) {
                formData.set('action', 'submit_task');
            }
            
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
                alert('An error occurred while updating the task.');
            });
        });
        
        // Event listeners
        document.getElementById('statusFilter').addEventListener('change', filterTasks);
        document.getElementById('closeModal').addEventListener('click', closeTaskModal);
        document.getElementById('cancelBtn').addEventListener('click', closeTaskModal);
        
        // Handle status change in modal
        document.getElementById('modalTaskStatus').addEventListener('change', function() {
            const submissionSection = document.getElementById('submissionSection');
            if (this.value === 'done') {
                submissionSection.classList.remove('hidden');
            } else {
                submissionSection.classList.add('hidden');
            }
        });
        
        // Add click listeners to task items
        document.querySelectorAll('.task-item').forEach(item => {
            item.addEventListener('click', function() {
                openTaskModal(this);
            });
        });
        
        // Close modal when clicking outside
        document.getElementById('taskModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTaskModal();
            }
        });
    </script>

<?php
$content = ob_get_clean();
echo renderLayout('Task Management', $content, 'intern', 'tasks');

// Helper functions
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
        'in_progress' => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">In Progress</span>',
        'done' => '<span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Done</span>'
    ];
    return $badges[$status] ?? $badges['pending'];
}

function getPriorityClass($dueDate) {
    if (!$dueDate) return 'border-l-gray-500';
    
    $now = new DateTime();
    $due = new DateTime($dueDate);
    $diff = $now->diff($due);
    $daysUntilDue = $diff->invert ? -$diff->days : $diff->days;
    
    if ($daysUntilDue < 1) return 'border-l-red-500';
    if ($daysUntilDue < 3) return 'border-l-orange-500';
    if ($daysUntilDue < 7) return 'border-l-yellow-500';
    return 'border-l-green-500';
}
?>

