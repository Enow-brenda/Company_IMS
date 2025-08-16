<?php

require_once '../../config/config.php';
require_once '../../src/php/layout.php'; // Assuming database connection file
requireRole('admin');

// Get dashboard statistics
$database = new Database();
$pdo = $database->getConnection();
// Handle form submissions
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
        // Create new department
        $stmt = $pdo->prepare("INSERT INTO departments (code, name, description) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['code'], $_POST['name'], $_POST['description']]);
        $success = "Department created successfully!";
    } elseif (isset($_POST['update'])) {
        // Update department
        $stmt = $pdo->prepare("UPDATE departments SET code = ?, name = ?, description = ? WHERE id = ?");
        $stmt->execute([$_POST['code'], $_POST['name'], $_POST['description'], $_POST['id']]);
        $success = "Department updated successfully!";
    } elseif (isset($_GET['delete'])) {
        // Delete department
        echo 'nani';
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = "Department deleted successfully!";
    }
}

// Get all departments
$departments = $pdo->query("SELECT * FROM departments")->fetchAll(PDO::FETCH_ASSOC);

// Get department to edit (if any)
$editDept = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editDept = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (isset($_GET['delete'])) {
        // Delete department
        echo 'nani';
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success = "Department deleted successfully!";
        header("Location: departments.php");
        
    }

// Determine active tab
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'view';

ob_start();
?>


<body class="bg-gray-50">
     <!-- Main content area -->
                 <main class="content flex-1 px-4 ">
        
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= $success ?>
            </div>
        <?php endif; ?>
        
        <!-- Tab Navigation -->
        <div class="mb-6 ">
            <ul class="flex flex-wrap -mb-px">
                <li class="mr-2">
                    <a href="?tab=view" 
                       class="<?= $activeTab === 'view' ? 'text-green-600 border-green-600 font-bold' : 'dark:text-white ' ?> inline-block p-4 border-b-2 rounded-t-lg">
                        <i class="ri-list-unordered mr-2"></i>View Departments
                    </a>
                </li>
                <li class="mr-2">
                    <a href="?tab=create" 
                       class="<?= $activeTab === 'create' ? 'text-green-600 border-green-600 font-bold' : 'dark:text-white text-gray-500 ' ?> inline-block p-4 border-b-2 rounded-t-lg">
                        <i class="ri-add-circle-line mr-2"></i>Create Department
                    </a>
                </li>
                <?php if ($editDept): ?>
                <li class="mr-2">
                    <a href="?tab=edit&edit=<?= $editDept['id'] ?>" 
                       class="<?= $activeTab === 'edit' ? 'text-green-600 border-green-600 font-bold' : 'dark:text-white text-gray-500 ' ?> inline-block p-4 border-b-2 rounded-t-lg">
                        <i class="ri-edit-line mr-2"></i>Edit Department
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Tab Contents -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <?php if ($activeTab === 'view'): ?>
                <!-- View Departments Tab -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200">
                            <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($dept['code']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($dept['name']) ?></td>
                                <td class="px-6 py-4"><?= htmlspecialchars($dept['description']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="?tab=edit&edit=<?= $dept['id'] ?>" class="text-green-600 hover:text-blue-900 mr-3">
                                        <i class="ri-edit-line"></i> Edit
                                    </a>
                                    <a href="?delete=<?= $dept['id'] ?>" onclick="return confirm('Are you sure you want to delete this department?')" 
                                       class="text-red-600">
                                        <i class="ri-delete-bin-line"></i> Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($activeTab === 'create' || ($activeTab === 'edit' && $editDept)): ?>
                <!-- Create/Edit Department Form -->
                <form method="POST" class="">
                    <?php if ($editDept): ?>
                        <input type="hidden" name="id" value="<?= $editDept['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="mb-4">
                        <label for="code" class="block text-sm font-medium text-gray-700 dark:text-white">Department Code</label>
                        <input type="text" id="code" name="code" required
                               value="<?= $editDept ? htmlspecialchars($editDept['code']) : '' ?>" 
                               class="mt-1 block w-full rounded-md border p-4  dark:border-white border-black 0 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                    
                    <div class="mb-4">
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-white">Department Name</label>
                        <input type="text" id="name" name="name" required
                               value="<?= $editDept ? htmlspecialchars($editDept['name']) : '' ?>" 
                               class="mt-1 block w-full rounded-md border p-4  dark:border-white border-black shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-white">Description</label>
                        <textarea id="description" name="description" rows="3"
                                  class="mt-1 block w-full rounded-md border p-4  dark:border-white border-black  shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"><?= $editDept ? htmlspecialchars($editDept['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="flex justify-end">
                        <?php if ($editDept): ?>
                            <button type="submit" name="update" class="inline-flex items-center px-4 py-2 bg-green-500  rounded-md font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="ri-save-line mr-2"></i> Update Department
                            </button>
                        <?php else: ?>
                            <button type="submit" name="create" class="inline-flex items-center px-4 py-2 bg-green-500  rounded-md font-semibold text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                <i class="ri-add-line mr-2"></i> Create Department
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        
        
            </main>

     <script>
        // Simple client-side validation
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const code = document.getElementById('code').value.trim();
            const name = document.getElementById('name').value.trim();
            
            if (!code || !name) {
                e.preventDefault();
                alert('Department code and name are required!');
            }
        });
    </script>

<?php
$content = ob_get_clean();
echo renderLayout('Department Management', $content, 'admin', 'departments');
?>