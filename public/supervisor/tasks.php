<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('supervisor');

// Get supervisor's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$supervisor_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'delete_task') {
        $task_id = intval($_POST['task_id']);

        // Verify task belongs to supervised internship
        $stmt = $pdo->prepare("
            SELECT t.id FROM tasks t 
            JOIN internships i ON t.internship_id = i.id
            WHERE t.id = ? AND i.supervisor_id = ?
        ");
        $stmt->execute([$task_id, $supervisor_id]);

        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$task_id]);
            $_SESSION['success'] = "Task deleted successfully!";
        } else {
            $_SESSION['error'] = "You are not allowed to delete this task.";
        }

        header('Location: tasks.php');
        exit();
    }
    if ($_POST['action'] === 'edit_task') {
        $task_id = intval($_POST['task_id']);
        $title = $_POST['title'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date'];

        // Verify task belongs to supervised internship
        $stmt = $pdo->prepare("
            SELECT t.id FROM tasks t 
            JOIN internships i ON t.internship_id = i.id
            WHERE t.id = ? AND i.supervisor_id = ?
        ");
        $stmt->execute([$task_id, $supervisor_id]);

        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE tasks SET title = ?, description = ?, due_date = ? WHERE id = ?");
            $stmt->execute([$title, $description, $due_date, $task_id]);
            $_SESSION['success'] = "Task updated successfully!";
        } else {
            $_SESSION['error'] = "You are not allowed to edit this task.";
        }

        header('Location: tasks.php');
        exit();
    }
    if ($_POST['action'] === 'add_task') {
        $internship_id = intval($_POST['internship_id']);
        $title = $_POST['title'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date'];
        
        // Verify internship belongs to this supervisor
        $stmt = $pdo->prepare("SELECT id FROM internships WHERE id = ? AND supervisor_id = ?");
        $stmt->execute([$internship_id, $supervisor_id]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO tasks (internship_id, title, description, due_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$internship_id, $title, $description, $due_date]);
            $_SESSION['success'] = "Task assigned successfully!";
        } else {
            $_SESSION['error'] = "Invalid internship selected.";
        }
        header('Location: tasks.php');
        exit();
    }
    
    if ($_POST['action'] === 'update_task_status') {
        $task_id = intval($_POST['task_id']);
        $status = $_POST['status'];
        
        // Verify task belongs to supervised internship
        $stmt = $pdo->prepare("
            SELECT t.id FROM tasks t 
            JOIN internships i ON t.internship_id = i.id 
            WHERE t.id = ? AND i.supervisor_id = ?
        ");
        $stmt->execute([$task_id, $supervisor_id]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
            $stmt->execute([$status, $task_id]);
            $_SESSION['success'] = "Task status updated!";
        }
        header('Location: tasks.php');
        exit();
    }
    
    if ($_POST['action'] === 'grade_submission') {
        $submission_id = intval($_POST['submission_id']);
        $grade = floatval($_POST['grade']);
        
        $stmt = $pdo->prepare("UPDATE task_submissions SET grade = ?, graded_by = ? WHERE id = ?");
        $stmt->execute([$grade, $supervisor_id, $submission_id]);
        $_SESSION['success'] = "Submission graded successfully!";
        header('Location: tasks.php');
        exit();
    }
}

// Get supervisor's internships for task assignment
$stmt = $pdo->prepare("
    SELECT i.id, i.position, u.name as intern_name, d.name as department_name
    FROM internships i
    JOIN users u ON i.intern_id = u.id
    JOIN departments d ON i.department_id = d.id
    WHERE i.supervisor_id = ? AND i.end_date >= CURDATE()
    ORDER BY u.name
");
$stmt->execute([$supervisor_id]);
$active_internships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all tasks for supervised internships
$stmt = $pdo->prepare("
    SELECT 
        t.*,
        u.name as intern_name,
        i.position,
        d.name as department_name,
        ts.id as submission_id,
        ts.submitted_at,
        ts.file_url,
        ts.comment as submission_comment,
        ts.grade
    FROM tasks t
    JOIN internships i ON t.internship_id = i.id
    JOIN users u ON i.intern_id = u.id
    JOIN departments d ON i.department_id = d.id
    LEFT JOIN task_submissions ts ON t.id = ts.task_id
    WHERE i.supervisor_id = ?
    ORDER BY t.assigned_at DESC, t.due_date ASC
");
$stmt->execute([$supervisor_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get supervisor info
$stmt = $pdo->prepare("SELECT u.name, s.title FROM users u JOIN supervisors s ON u.id = s.user_id WHERE u.id = ?");
$stmt->execute([$supervisor_id]);
$supervisor = $stmt->fetch(PDO::FETCH_ASSOC);

ob_start();
?>

 <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                
                <p class="mt-2 text-gray-600">Assign tasks and review submissions</p>
            </div>
            <button onclick="openAddTaskModal()" 
                    class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                <i class="fas fa-plus mr-2"></i>Add New Task
            </button>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" id="successMessage">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" id="errorMessage">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Task Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <div class="flex space-x-4">
                <select id="statusFilter" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="done">Completed</option>
                </select>
                <input type="text" id="searchTasks" placeholder="Search tasks..." 
                       class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                <button onclick="clearFilters()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                    Clear Filters
                </button>
            </div>
        </div>

        <!-- Tasks List -->
        <?php if (empty($tasks)): ?>
            <div class="text-center py-12">
                <i class="fas fa-tasks text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl text-gray-500">No tasks assigned yet</h3>
                <p class="text-gray-400 mt-2">Start by adding tasks for your interns</p>
            </div>
        <?php else: ?>
            <div class="space-y-4" id="tasksContainer">
                <?php foreach ($tasks as $task): ?>
                    <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow task-card" 
                         data-task-id="<?= htmlspecialchars($task['id']) ?>" 
                         data-status="<?= htmlspecialchars($task['status']) ?>" 
                         data-title="<?= htmlspecialchars(strtolower($task['title'])) ?>"
                         data-description="<?= htmlspecialchars(strtolower($task['description'])) ?>"
                         data-due-date="<?= htmlspecialchars($task['due_date']) ?>" 
                         data-internship-id="<?= $task['internship_id'] ?>">
                         
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($task['title']) ?></h3>
                                        <div class="flex items-center space-x-2">
                                            <!-- Status Badge -->
                                            <span class="px-3 py-1 rounded-full text-xs font-medium 
                                                <?php
                                                switch($task['status']) {
                                                    case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                    case 'in_progress': echo 'bg-blue-100 text-blue-800'; break;
                                                    case 'done': echo 'bg-green-100 text-green-800'; break;
                                                    default: echo 'bg-gray-100 text-gray-800';
                                                }
                                                ?>">
                                                <?= ucwords(str_replace('_', ' ', $task['status'])) ?>
                                            </span>
                                            
                                            <!-- Due Date Warning -->
                                            <?php if ($task['due_date'] && strtotime($task['due_date']) < time() && $task['status'] !== 'done'): ?>
                                                <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs font-medium">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i>Overdue
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center mt-2 text-sm text-gray-600">
                                        <i class="fas fa-user mr-2"></i>
                                        <span><?= htmlspecialchars($task['intern_name']) ?> - <?= htmlspecialchars($task['position']) ?></span>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-building mr-1"></i>
                                        <span><?= htmlspecialchars($task['department_name']) ?></span>
                                    </div>
                                    
                                    <?php if ($task['due_date']): ?>
                                        <div class="flex items-center mt-1 text-sm text-gray-600">
                                            <i class="fas fa-calendar mr-2"></i>
                                            <span class="due-date">Due: <?= date('M j, Y g:i A', strtotime($task['due_date'])) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Task Description -->
                            <?php if ($task['description']): ?>
                                <div class="mb-4">
                                    <p class="text-gray-700"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                                </div>
                            <?php endif; ?>

                            <!-- Submission Info -->
                            <?php if ($task['submission_id']): ?>
                                <div class="bg-gray-50 rounded-lg p-4 mb-4">
                                    <h4 class="font-medium text-gray-900 mb-2">
                                        <i class="fas fa-upload mr-2"></i>Submission
                                    </h4>
                                    <div class="space-y-2">
                                        <div class="flex items-center text-sm text-gray-600">
                                            <i class="fas fa-clock mr-2"></i>
                                            <span>Submitted: <?= date('M j, Y g:i A', strtotime($task['submitted_at'])) ?></span>
                                        </div>
                                        
                                        <?php if ($task['file_url']): ?>
                                            <div class="flex items-center text-sm">
                                                <i class="fas fa-file mr-2 text-blue-500"></i>
                                                <a href="<?= '../intern/'.htmlspecialchars($task['file_url']) ?>" 
                                                   target="_blank" 
                                                   class="text-blue-600 hover:text-blue-800 hover:underline">
                                                    View Submitted File
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($task['submission_comment']): ?>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-700">
                                                    <strong>Comment:</strong> <?= nl2br(htmlspecialchars($task['submission_comment'])) ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Grading -->
                                        <div class="mt-3 pt-3 border-t border-gray-200">
                                            <?php if ($task['grade']): ?>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-sm font-medium text-gray-700">Grade:</span>
                                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded font-medium">
                                                        <?= number_format($task['grade'], 1) ?>/5.0
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <button onclick="openGradingModal(<?= $task['submission_id'] ?>, '<?= htmlspecialchars($task['title']) ?>', '<?= htmlspecialchars($task['intern_name']) ?>')" 
                                                        class="w-full bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded text-sm font-medium transition-colors">
                                                    <i class="fas fa-star mr-1"></i>Grade Submission
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Action Buttons -->
                            <div class="flex space-x-2">
                                
                                
                                <button onclick="editTask(<?= $task['id'] ?>)" 
                                        class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded text-sm font-medium transition-colors">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                                
                                <button onclick="deleteTask(<?= $task['id'] ?>)" 
                                        class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded text-sm font-medium transition-colors">
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Task Modal -->
    <div id="addTaskModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-900" id="heading">Add New Task</h3>
                <button onclick="closeAddTaskModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" id="addTaskForm">
                <input type="hidden" name="action" id="formAction" value="add_task">
                <input type="hidden" name="task_id" id="editTaskId">

                
                <div class="grid grid-cols-1 gap-4">
                    <!-- Intern Selection -->
                    <div>
                        <label for="internship_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Select Intern <span class="text-red-500">*</span>
                        </label>
                        <select name="internship_id" id="internship_id" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="">Choose an intern...</option>
                            <?php foreach ($active_internships as $internship): ?>
                                <option value="<?= $internship['id'] ?>">
                                    <?= htmlspecialchars($internship['intern_name']) ?> - <?= htmlspecialchars($internship['position']) ?> (<?= htmlspecialchars($internship['department_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Task Title -->
                    <div>
                        <label for="task_title" class="block text-sm font-medium text-gray-700 mb-2">
                            Task Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" id="task_title" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500"
                               placeholder="Enter task title...">
                    </div>

                    <!-- Task Description -->
                    <div>
                        <label for="task_description" class="block text-sm font-medium text-gray-700 mb-2">
                            Description
                        </label>
                        <textarea name="description" id="task_description" rows="4"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500"
                                  placeholder="Provide detailed instructions for the task..."></textarea>
                    </div>

                    <!-- Due Date -->
                    <div>
                        <label for="due_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Due Date & Time
                        </label>
                        <input type="datetime-local" name="due_date" id="due_date"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeAddTaskModal()" 
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors" id="buttonText">
                        <i class="fas fa-plus mr-1"></i>Add Task
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Grading Modal -->
    <div id="gradingModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-900" id="gradingModalTitle">Grade Submission</h3>
                <button onclick="closeGradingModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" id="gradingForm">
                <input type="hidden" name="action" value="grade_submission">
                <input type="hidden" name="submission_id" id="submissionId">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Grade (0-5)</label>
                        <div class="flex items-center space-x-2">
                            <input type="number" name="grade" id="gradeInput" min="0" max="5" step="0.1" required
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <span class="text-gray-600">/ 5.0</span>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeGradingModal()" 
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 transition-colors">
                        Submit Grade
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Auto-hide messages
        setTimeout(() => {
            const successMsg = document.getElementById('successMessage');
            const errorMsg = document.getElementById('errorMessage');
            if (successMsg) successMsg.style.display = 'none';
            if (errorMsg) errorMsg.style.display = 'none';
        }, 5000);

        // Add Task Modal Functions
        function openAddTaskModal() {
            document.getElementById('addTaskModal').classList.remove('hidden');
        }

        function closeAddTaskModal() {
            document.getElementById('addTaskModal').classList.add('hidden');
            document.getElementById('addTaskForm').reset();
        }

        // Grading Modal Functions
        function openGradingModal(submissionId, taskTitle, internName) {
            document.getElementById('submissionId').value = submissionId;
            document.getElementById('gradingModalTitle').textContent = `Grade: ${taskTitle} (${internName})`;
            document.getElementById('gradingModal').classList.remove('hidden');
        }

        function closeGradingModal() {
            document.getElementById('gradingModal').classList.add('hidden');
            document.getElementById('gradingForm').reset();
        }

        // Task Management Functions
        function updateTaskStatus(taskId, newStatus) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            form.innerHTML = `
                <input name="action" value="update_task_status">
                <input name="task_id" value="${taskId}">
                <input name="status" value="${newStatus}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

function editTask(taskId) {
    const taskCard = document.querySelector(`.task-card[data-task-id='${taskId}']`);
    if (!taskCard) return alert('Task not found!');

    const title = taskCard.dataset.title;
    const description = taskCard.dataset.description;
    const dueDate = taskCard.dataset.dueDate;
    const internshipId = taskCard.dataset.internshipId;

    document.getElementById('task_title').value = title || '';
    document.getElementById('task_description').value = description || '';
    if (dueDate) {
        document.getElementById('due_date').value = dueDate;
    }

    if (internshipId) {
        document.getElementById('internship_id').value = internshipId;
    }
document.getElementById("heading").innerText = "Edit Task";
document.getElementById("buttonText").innerText = "Edit Task";

    document.getElementById('editTaskId').value = taskId;
    document.getElementById('formAction').value = 'edit_task';

    openAddTaskModal(); // Open the modal

    
}



        function deleteTask(taskId) {
    if (confirm('Are you sure you want to delete this task?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        form.innerHTML = `
            <input name="action" value="delete_task">
            <input name="task_id" value="${taskId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}


        // Filter Functions
        function filterTasks() {
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
            const searchTerm = document.getElementById('searchTasks').value.toLowerCase();
            const taskCards = document.querySelectorAll('.task-card');

            taskCards.forEach(card => {
                const cardStatus = card.dataset.status;
                const cardTitle = card.dataset.title;
                
                const statusMatch = !statusFilter || cardStatus === statusFilter;
                const searchMatch = !searchTerm || cardTitle.includes(searchTerm);
                
                if (statusMatch && searchMatch) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function clearFilters() {
            document.getElementById('statusFilter').value = '';
            document.getElementById('searchTasks').value = '';
            filterTasks();
        }

        // Event Listeners
        document.getElementById('statusFilter').addEventListener('change', filterTasks);
        document.getElementById('searchTasks').addEventListener('input', filterTasks);

        // Close modals when clicking outside
        window.onclick = function(event) {
            const addTaskModal = document.getElementById('addTaskModal');
            const gradingModal = document.getElementById('gradingModal');
            
            if (event.target === addTaskModal) {
                closeAddTaskModal();
            }
            if (event.target === gradingModal) {
                closeGradingModal();
            }
        }

        // Set minimum due date to current date
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            const minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
            document.getElementById('due_date').min = minDateTime;
        });
    </script>

<?php
$content = ob_get_clean();
echo renderLayout('Task Management', $content, 'supervisor', 'tasks');
?>

