<?php

require_once '../../config/config.php';
require_once '../../src/php/layout.php'; // Assuming database connection file
requireRole('admin');

// Get dashboard statistics
$database = new Database();
$pdo = $database->getConnection();
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_user'])) {
        // First create user account
       
        $pdo->beginTransaction();
        
        try {
            // Create user
            $stmt = $pdo->prepare("INSERT INTO users (name, email,  role) VALUES (?, ?, 'supervisor')");
            $stmt->execute([$_POST['name'], $_POST['email']]);
            $user_id = $pdo->lastInsertId();
            
            // Then create supervisor
            $stmt = $pdo->prepare("INSERT INTO supervisors (user_id, department_id, title, phone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $_POST['department_id'], $_POST['title'], $_POST['phone']]);

            $token = random_int(100000, 999999);
            $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $stmt = $pdo->prepare("INSERT INTO email_tokens (user_id, token, purpose, expires_at) VALUES (?, ?, 'supervisor_profile', ?)");
            $stmt->execute([$user_id, $token, $expires]);
            
            $pdo->commit();
            $messageBody = "Your Supervisor account has been created on our internship management system.Access the platform and set your password using this token as verfication\n Token : ".$token ."\nIt expires on ".$expires ;
                
                // Send email (implement your email function)
            sendCustomEmail( $_POST['email'], $_POST['name'], "Set Account Password", $messageBody);
            $success = "Supervisor account created successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error creating supervisor: " . $e->getMessage();
        }
    } elseif (isset($_POST['update_supervisor'])) {
        // Update supervisor
        $stmt = $pdo->prepare("UPDATE supervisors SET department_id = ?, title = ?, phone = ? WHERE user_id = ?");
        $stmt->execute([$_POST['department_id'], $_POST['title'], $_POST['phone'], $_POST['user_id']]);
        
        // Update user info
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmt->execute([$_POST['name'], $_POST['email'], $_POST['user_id']]);
        
        $success = "Supervisor updated successfully!";
    } elseif (isset($_GET['delete'])) {
        // Delete supervisor (will cascade to user via foreign key)
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = "Supervisor deleted successfully!";
    }
}

// Get all supervisors with user and department info
$supervisors = $pdo->query("
    SELECT s.*, u.name, u.email, u.created_at, d.name as department_name 
    FROM supervisors s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN departments d ON s.department_id = d.id
")->fetchAll(PDO::FETCH_ASSOC);

// Get departments for dropdowns
$departments = $pdo->query("SELECT * FROM departments")->fetchAll(PDO::FETCH_ASSOC);

// Get supervisor to edit (if any)
$editSupervisor = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("
        SELECT s.*, u.name, u.email 
        FROM supervisors s
        JOIN users u ON s.user_id = u.id
        WHERE s.user_id = ?
    ");
    $stmt->execute([$_GET['edit']]);
    $editSupervisor = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get supervisor's internships (if viewing details)
$supervisorInternships = [];
if (isset($_GET['view_internships'])) {
    $stmt = $pdo->prepare("
       SELECT  i.*,
        u.name          AS intern_name,        -- actual person’s name
        i.position      AS internship_position,
        d.name          AS department_name
FROM      internships  i
JOIN      interns      it  ON it.user_id      = i.intern_id      
JOIN      users        u   ON u.id           = it.user_id        
JOIN      departments  d   ON d.id           = i.department_id   
WHERE     i.supervisor_id = ?;                                  

    ");
    $stmt->execute([$_GET['view_internships']]);
    $supervisorInternships = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Determine active tab
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'view';

ob_start();
?>


<body class="bg-gray-50">
     <!-- Main content area -->
            <div class="content px-4 ">
            
                <?php if (isset($success)): ?>
                    <div class="bg-green-100 dark:bg-green-900 border border-green-400 dark:border-green-700 text-green-700 dark:text-green-200 px-4 py-3 rounded mb-4">
                        <?= $success ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-200 px-4 py-3 rounded mb-4">
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <!-- Tab Navigation -->
                <div class="mb-6 border-b border-gray-200 dark:border-gray-700">
                    <ul class="flex flex-wrap -mb-px">
                        <li class="mr-2">
                            <a href="?tab=view" 
                               class="<?= $activeTab === 'view' ? 'text-green-600 dark:text-green-400 border-green-600 dark:border-green-400' : 'text-gray-500 dark:text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' ?> inline-block p-4 border-b-2 rounded-t-lg">
                                <i class="ri-list-unordered mr-2"></i>View Supervisors
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="?tab=create" 
                               class="<?= $activeTab === 'create' ? 'text-green-600 dark:text-green-400 border-green-600 dark:border-green-400' : 'text-gray-500 dark:text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' ?> inline-block p-4 border-b-2 rounded-t-lg">
                                <i class="ri-add-circle-line mr-2"></i>Create Supervisor
                            </a>
                        </li>
                        <?php if ($editSupervisor): ?>
                        <li class="mr-2">
                            <a href="?tab=edit&edit=<?= $editSupervisor['user_id'] ?>" 
                               class="<?= $activeTab === 'edit' ? 'text-green-600 dark:text-green-400 border-green-600 dark:border-green-400' : 'text-gray-500 dark:text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' ?> inline-block p-4 border-b-2 rounded-t-lg">
                                <i class="ri-edit-line mr-2"></i>Edit Supervisor
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Tab Contents -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border border-gray-200 dark:border-gray-700">
                    <?php if (isset($_GET['view_internships'])): ?>
                        <!-- View Supervisor's Internships -->
                        <div class="mb-6">
                            <h2 class="text-xl font-semibold mb-2">Internships Supervised by <?= htmlspecialchars($supervisors[array_search($_GET['view_internships'], array_column($supervisors, 'user_id'))]['name']) ?></h2>
                            <a href="?tab=view" class="text-green-600 dark:text-green-400 hover:underline mb-4 inline-block">
                                <i class="ri-arrow-left-line mr-1"></i> Back to supervisors
                            </a>
                            
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Intern</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Department</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Position</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Duration</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Rating</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                        <?php foreach ($supervisorInternships as $internship): ?>
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                            <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($internship['intern_name']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($internship['department_name']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($internship['position']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-gray-700 dark:text-gray-300">
                                                <?= date('M j, Y', strtotime($internship['start_date'])) ?> - 
                                                <?= date('M j, Y', strtotime($internship['end_date'])) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($internship['overall_rating']): ?>
                                                    <span class="px-2 py-1 rounded-full bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200">
                                                        <?= number_format($internship['overall_rating'], 1) ?>/5
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-500">Not rated</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                    <?php elseif ($activeTab === 'view'): ?>
                        <!-- View Supervisors Tab -->
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Department</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Title</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    <?php foreach ($supervisors as $supervisor): ?>
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($supervisor['name']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($supervisor['email']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($supervisor['department_name'] ?? 'N/A') ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-gray-100"><?= htmlspecialchars($supervisor['title']) ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="?tab=edit&edit=<?= $supervisor['user_id'] ?>" class="text-green-600 dark:text-green-400 hover:text-green-800 dark:hover:text-green-300 mr-3">
                                                <i class="ri-edit-line"></i> Edit
                                            </a>
                                            <a href="?view_internships=<?= $supervisor['user_id'] ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 mr-3">
                                                <i class="ri-team-line"></i> View Internships
                                            </a>
                                            <a href="?delete=<?= $supervisor['user_id'] ?>" onclick="return confirm('Are you sure you want to delete this supervisor?')" 
                                               class="text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300">
                                                <i class="ri-delete-bin-line"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                    <?php elseif ($activeTab === 'create' || ($activeTab === 'edit' && $editSupervisor)): ?>
                        <!-- Create/Edit Supervisor Form -->
                        <form method="POST" class="w-full">
                            <?php if ($editSupervisor): ?>
                                <input type="hidden" name="user_id" value="<?= $editSupervisor['user_id'] ?>">
                            <?php endif; ?>
                            
                            <h2 class="text-lg font-semibold mb-4"><?= $editSupervisor ? 'Edit' : 'Create' ?> Supervisor</h2>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Full Name*</label>
                                    <input type="text" id="name" name="name" required
                                           value="<?= $editSupervisor ? htmlspecialchars($editSupervisor['name']) : '' ?>" 
                                           class="mt-1 block w-full p-4 rounded-md bg-gray-200  border-gray-300 dark:border-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500  dark:bg-gray-700 text-gray-900 dark:text-gray-100 sm:text-sm p-2">
                                </div>
                                
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email*</label>
                                    <input type="email" id="email" name="email" required
                                           value="<?= $editSupervisor ? htmlspecialchars($editSupervisor['email']) : '' ?>" 
                                           class="mt-1 block w-full p-4 rounded-md bg-gray-200  border-gray-300 dark:border-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500  dark:bg-gray-700 text-gray-900 dark:text-gray-100 sm:text-sm p-2">
                                </div>
                                
                                
                                
                                <div>
                                    <label for="department_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Department*</label>
                                    <select id="department_id" name="department_id" required
                                            class="mt-1 block w-full p-4 rounded-md border-gray-300 bg-gray-200 dark:border-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500 dark:bg-gray-700 text-gray-900 dark:text-gray-100 sm:text-sm p-2">
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?= $dept['id'] ?>" <?= ($editSupervisor && $editSupervisor['department_id'] == $dept['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($dept['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Title</label>
                                    <input type="text" id="title" name="title"
                                           value="<?= $editSupervisor ? htmlspecialchars($editSupervisor['title']) : '' ?>" 
                                           class="mt-1 block w-full p-4 rounded-md border-gray-300 dark:border-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500 bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-gray-100 sm:text-sm p-2">
                                </div>
                                
                                <div>
                                    <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                                    <input type="tel" id="phone" name="phone"
                                           value="<?= $editSupervisor ? htmlspecialchars($editSupervisor['phone']) : '' ?>" 
                                           class="mt-1 block w-full p-4 rounded-md border-gray-300 dark:border-gray-600 shadow-sm focus:border-green-500 focus:ring-green-500 bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-gray-100 sm:text-sm p-2">
                                </div>
                            </div>
                            
                            <div class="flex justify-end">
                                <?php if ($editSupervisor): ?>
                                    <button type="submit" name="update_supervisor" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 dark:focus:ring-offset-gray-800">
                                        <i class="ri-save-line mr-2"></i> Update Supervisor
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="create_user" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 dark:focus:ring-offset-gray-800">
                                        <i class="ri-add-line mr-2"></i> Create Supervisor
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        function viewIntern(internId) {
            // Implement view intern functionality
            console.log('View intern:', internId);
        }

        function editIntern(internId) {
            // Implement edit intern functionality
            console.log('Edit intern:', internId);
        }

        function viewInternship(internshipId) {
            // Implement view internship functionality
            console.log('View internship:', internshipId);
        }

        function editInternship(internshipId) {
            // Implement edit internship functionality
            console.log('Edit internship:', internshipId);
        }

       let tab1 = document.getElementById("tab1");
       let tab2 = document.getElementById("tab2");

       tab1.classList.add('bg-green-500','text-white','rounded-md','px-4')
       
       let content1 = document.getElementById("content0");
       let content2 = document.getElementById("content1");

       tab1.addEventListener('click',function(event){
        content1.classList.remove('hidden');
        content2.classList.add('hidden');
        tab1.classList.add('bg-green-500','text-white','rounded-md','px-4')
        tab2.classList.remove('bg-blue-500','text-white','rounded-md','px-4')
       })

       tab2.addEventListener('click',function(event){
        content1.classList.add('hidden');
        content2.classList.remove('hidden');
        tab1.classList.remove('bg-green-500','text-white','rounded-md','px-4')
        tab2.classList.add('bg-blue-500','text-white','rounded-md','px-4')
       })

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modals = ['addInternModal', 'addInternshipModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target === modal) {
                    closeModal(modalId);
                }
            });
        });
    </script>
</body>
<?php
$content = ob_get_clean();
echo renderLayout('Supervisor Management', $content, 'admin', 'supervisors');
?>