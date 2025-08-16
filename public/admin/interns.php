<?php

require_once '../../config/config.php';
require_once '../../src/php/layout.php';
require_once './sendEmail.php';
// Assuming database connection file
requireRole('admin');

// Get dashboard statistics
$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_intern':
                $name = $_POST['name'];
                $email = $_POST['email'];
                $university = $_POST['university'];
                $phone = $_POST['phone'];
                $bio = $_POST['bio'];
                
                // Insert user
                $stmt = $db->prepare("INSERT INTO users (name, email, role) VALUES (?, ?, 'intern')");
                $stmt->execute([$name, $email]);
                $user_id = $db->lastInsertId();
                
                // Insert intern details
                $stmt = $db->prepare("INSERT INTO interns (user_id, university, phone, bio) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $university, $phone, $bio]);
                
                // Generate token and send email
                $token = random_int(100000, 999999);
                $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $stmt = $db->prepare("INSERT INTO email_tokens (user_id, token, purpose, expires_at) VALUES (?, ?, 'intern_profile', ?)");
                $stmt->execute([$user_id, $token, $expires]);

                $messageBody = "Your Intern account has been created on our internship management system.Access the platform and set your password using this token as verfication\n Token : ".$token ."\nIt expires on ".$expires;
                
                // Send email (implement your email function)
                sendCustomEmail($email, $name, "Set Account Password", $messageBody);
                
                $success_message = "Intern added successfully! Setup email sent.";
                break;
                
            case 'edit_intern':
                $intern_id = $_POST['intern_id'];
                $name = $_POST['name'];
                $email = $_POST['email'];
                $university = $_POST['university'];
                $phone = $_POST['phone'];
                $bio = $_POST['bio'];
                
                // Update user details
                $stmt = $db->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $email, $intern_id]);
                
                // Update intern details
                $stmt = $db->prepare("UPDATE interns SET university = ?, phone = ?, bio = ? WHERE user_id = ?");
                $stmt->execute([$university, $phone, $bio, $intern_id]);
                
                $success_message = "Intern updated successfully!";
                break;
                
            case 'add_internship':
                $intern_id = $_POST['intern_id'];
                $department_id = $_POST['department_id'];
                $position = $_POST['position'];
                $type = $_POST['type'];
                $supervisor_id = $_POST['supervisor_id'];
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                
                $stmt = $db->prepare("INSERT INTO internships (intern_id, department_id, position, type, supervisor_id, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$intern_id, $department_id, $position, $type, $supervisor_id, $start_date, $end_date]);
                
                $success_message = "Internship created successfully!";
                break;
                
            case 'edit_internship':
                $internship_id = $_POST['internship_id'];
                $intern_id = $_POST['intern_id'];
                $department_id = $_POST['department_id'];
                $position = $_POST['position'];
                $type = $_POST['type'];
                $supervisor_id = $_POST['supervisor_id'];
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                
                $stmt = $db->prepare("UPDATE internships SET intern_id = ?, department_id = ?, position = ?, type = ?, supervisor_id = ?, start_date = ?, end_date = ? WHERE id = ?");
                $stmt->execute([$intern_id, $department_id, $position, $type, $supervisor_id, $start_date, $end_date, $internship_id]);
                
                $success_message = "Internship updated successfully!";
                break;
        }
    }
}

// Handle AJAX requests for fetching data
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'get_intern' && isset($_GET['id'])) {
        $intern_id = $_GET['id'];
        $stmt = $db->prepare("SELECT u.id, u.name, u.email, i.university, i.phone, i.bio, u.created_at FROM users u LEFT JOIN interns i ON u.id = i.user_id WHERE u.id = ? AND u.role = 'intern'");
        $stmt->execute([$intern_id]);
        $intern = $stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode($intern);
        exit;
    }
    
    if ($_GET['action'] === 'get_internship' && isset($_GET['id'])) {
        $internship_id = $_GET['id'];
        $stmt = $db->prepare("SELECT i.*, u.name as intern_name, d.name as department_name, s.name as supervisor_name FROM internships i JOIN users u ON i.intern_id = u.id JOIN departments d ON i.department_id = d.id JOIN users s ON i.supervisor_id = s.id WHERE i.id = ?");
        $stmt->execute([$internship_id]);
        $internship = $stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode($internship);
        exit;
    }
}

// Get all interns with their details
$interns_query = "SELECT u.id, u.name, u.email, i.university, i.phone, i.bio, u.created_at 
                  FROM users u 
                  LEFT JOIN interns i ON u.id = i.user_id 
                  WHERE u.role = 'intern' 
                  ORDER BY u.created_at DESC";
$interns = $db->query($interns_query)->fetchAll();

// Get all internships with details
$internships_query = "SELECT i.id, u.name as intern_name, d.name as department_name, i.position, i.type, 
                      s.name as supervisor_name, i.start_date, i.end_date, i.overall_rating
                      FROM internships i
                      JOIN users u ON i.intern_id = u.id
                      JOIN departments d ON i.department_id = d.id
                      JOIN users s ON i.supervisor_id = s.id
                      ORDER BY i.start_date DESC";
$internships = $db->query($internships_query)->fetchAll();

// Get departments and supervisors for dropdowns
$departments = $db->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$supervisors = $db->query("SELECT u.id, u.name FROM users u JOIN supervisors s ON u.id = s.user_id ORDER BY u.name")->fetchAll();
ob_start();
?>

<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->

            <?php if (isset($success_message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?= $success_message ?>
                </div>
            <?php endif; ?>

            <!-- Tabs Navigation -->
            <div x-data="{ activeTab: 'interns' }" class="w-full">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8">
                        <button click="activeTab = 'interns'" 
                        id="tab1"
                                :class="activeTab === 'interns' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                            Interns
                        </button>
                        <button @click="activeTab = 'internships'"
                        id="tab2"
                                :class="activeTab === 'internships' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                            Internships
                        </button>
                    </nav>
                </div>

               
                <!-- Interns Tab -->
                <div class="mt-6" id="content0">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-semibold text-gray-900">Interns List</h2>
                        <button onclick="openModal('addInternModal')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                            Add New Intern
                        </button>
                    </div>

                    <!-- Interns Table -->
                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-blue-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">University</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($interns as $intern): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($intern['name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($intern['email']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($intern['university'] ?? 'N/A') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($intern['phone'] ?? 'N/A') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('M j, Y', strtotime($intern['created_at'])) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="viewIntern(<?= $intern['id'] ?>)" class="text-blue-600 hover:text-blue-900 mr-3">View Profile</button>
                                        <!-- <button onclick="editIntern(<?= $intern['id'] ?>)" class="text-green-600 hover:text-green-900 mr-3">Edit</button> -->
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Internships Tab -->
                <div x-show="activeTab === 'internships'" class="mt-6 hidden" id="content1">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-semibold text-gray-900">Internships List</h2>
                        <button onclick="openModal('addInternshipModal')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">
                            Create New Internship
                        </button>
                    </div>

                    <!-- Internships Table -->
                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-blue-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Intern</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Position</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supervisor</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rating</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($internships as $internship): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($internship['intern_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($internship['position']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($internship['department_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($internship['supervisor_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $internship['type'] === 'academic' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' ?>">
                                            <?= ucfirst($internship['type']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('M j', strtotime($internship['start_date'])) ?> - <?= date('M j, Y', strtotime($internship['end_date'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= $internship['overall_rating'] ? number_format($internship['overall_rating'], 1) . '/5.0' : 'Not rated' ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="viewInternship(<?= $internship['id'] ?>)" class="text-blue-600 hover:text-blue-900 mr-3">View</button>
                                        <button onclick="editInternship(<?= $internship['id'] ?>)" class="text-green-600 hover:text-green-900">Edit</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Intern Modal -->
    <div id="addInternModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Add New Intern</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_intern">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Full Name</label>
                                <input type="text" name="name" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">University</label>
                                <input type="text" name="university" class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Phone</label>
                                <input type="text" name="phone" class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Bio</label>
                                <textarea name="bio" rows="3" class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeModal('addInternModal')" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Add Intern</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- View Intern Modal -->
    <div id="viewInternModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Intern Profile</h3>
                        <button onclick="closeModal('viewInternModal')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div id="viewInternContent" class="space-y-4">
                        <!-- Content will be populated by JavaScript -->
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button onclick="closeModal('viewInternModal')" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Intern Modal -->
    <div id="editInternModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-md">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Edit Intern</h3>
                    <form method="POST" id="editInternForm">
                        <input type="hidden" name="action" value="edit_intern">
                        <input type="hidden" name="intern_id" id="edit_intern_id">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Full Name</label>
                                <input type="text" name="name" id="edit_intern_name" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" id="edit_intern_email" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">University</label>
                                <input type="text" name="university" id="edit_intern_university" class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Phone</label>
                                <input type="text" name="phone" id="edit_intern_phone" class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Bio</label>
                                <textarea name="bio" id="edit_intern_bio" rows="3" class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeModal('editInternModal')" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Update Intern</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Internship Modal -->
    <div id="addInternshipModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Create New Internship</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_internship">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Intern</label>
                                <select name="intern_id" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Intern</option>
                                    <?php foreach ($interns as $intern): ?>
                                    <option value="<?= $intern['id'] ?>"><?= htmlspecialchars($intern['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Department</label>
                                <select name="department_id" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Position</label>
                                <input type="text" name="position" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Type</label>
                                <select name="type" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Type</option>
                                    <option value="academic">Academic</option>
                                    <option value="professional">Professional</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Supervisor</label>
                                <select name="supervisor_id" required class="mt-1 block w-full border-2 border-blue-500 py-4 rounded-md shadow-sm  focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Supervisor</option>
                                    <?php foreach ($supervisors as $supervisor): ?>
                                    <option value="<?= $supervisor['id'] ?>"><?= htmlspecialchars($supervisor['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Start Date</label>
                                    <input type="date" name="start_date" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">End Date</label>
                                    <input type="date" name="end_date" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeModal('addInternshipModal')" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Create Internship</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- View Internship Modal -->
    <div id="viewInternshipModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Internship Details</h3>
                        <button onclick="closeModal('viewInternshipModal')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div id="viewInternshipContent" class="space-y-4">
                        <!-- Content will be populated by JavaScript -->
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button onclick="closeModal('viewInternshipModal')" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Internship Modal -->
    <div id="editInternshipModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Edit Internship</h3>
                    <form method="POST" id="editInternshipForm">
                        <input type="hidden" name="action" value="edit_internship">
                        <input type="hidden" name="internship_id" id="edit_internship_id">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Intern</label>
                                <select name="intern_id" id="edit_internship_intern_id" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Intern</option>
                                    <?php foreach ($interns as $intern): ?>
                                    <option value="<?= $intern['id'] ?>"><?= htmlspecialchars($intern['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Department</label>
                                <select name="department_id" id="edit_internship_department_id" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Position</label>
                                <input type="text" name="position" id="edit_internship_position" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Type</label>
                                <select name="type" id="edit_internship_type" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Type</option>
                                    <option value="academic">Academic</option>
                                    <option value="professional">Professional</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Supervisor</label>
                                <select name="supervisor_id" id="edit_internship_supervisor_id" required class="mt-1 block w-full border-2 border-blue-500 py-4 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Supervisor</option>
                                    <?php foreach ($supervisors as $supervisor): ?>
                                    <option value="<?= $supervisor['id'] ?>"><?= htmlspecialchars($supervisor['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Start Date</label>
                                    <input type="date" name="start_date" id="edit_internship_start_date" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">End Date</label>
                                    <input type="date" name="end_date" id="edit_internship_end_date" required class="mt-1 block border-2 border-blue-500 py-4 w-full rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeModal('editInternshipModal')" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Update Internship</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // View Intern Function
        async function viewIntern(internId) {
            window.location.href = `intern_profile.php?id=${internId}`;

            // try {
            //     const response = await fetch(`?action=get_intern&id=${internId}`);
            //     const intern = await response.json();
                
            //     if (intern) {
            //         const content = document.getElementById('viewInternContent');
            //         content.innerHTML = `
            //             <div class="bg-gray-50 p-4 rounded-lg">
            //                 <div class="grid grid-cols-1 gap-4">
            //                     <div>
            //                         <label class="block text-sm font-medium text-gray-700">Full Name</label>
            //                         <p class="mt-1 text-sm text-gray-900">${intern.name || 'N/A'}</p>
            //                     </div>
            //                     <div>
            //                         <label class="block text-sm font-medium text-gray-700">Email</label>
            //                         <p class="mt-1 text-sm text-gray-900">${intern.email || 'N/A'}</p>
            //                     </div>
            //                     <div>
            //                         <label class="block text-sm font-medium text-gray-700">University</label>
            //                         <p class="mt-1 text-sm text-gray-900">${intern.university || 'N/A'}</p>
            //                     </div>
            //                     <div>
            //                         <label class="block text-sm font-medium text-gray-700">Phone</label>
            //                         <p class="mt-1 text-sm text-gray-900">${intern.phone || 'N/A'}</p>
            //                     </div>
            //                     <div>
            //                         <label class="block text-sm font-medium text-gray-700">Bio</label>
            //                         <p class="mt-1 text-sm text-gray-900">${intern.bio || 'N/A'}</p>
            //                     </div>
            //                     <div>
            //                         <label class="block text-sm font-medium text-gray-700">Joined Date</label>
            //                         <p class="mt-1 text-sm text-gray-900">${new Date(intern.created_at).toLocaleDateString()}</p>
            //                     </div>
            //                 </div>
            //             </div>
            //         `;
            //         openModal('viewInternModal');
            //     } else {
            //         alert('Error loading intern data');
            //     }
            // } catch (error) {
            //     console.error('Error:', error);
            //     alert('Error loading intern data');
            // }
        }

        // Edit Intern Function
        async function editIntern(internId) {
            try {
                const response = await fetch(`?action=get_intern&id=${internId}`);
                const intern = await response.json();
                
                if (intern) {
                    document.getElementById('edit_intern_id').value = intern.id;
                    document.getElementById('edit_intern_name').value = intern.name || '';
                    document.getElementById('edit_intern_email').value = intern.email || '';
                    document.getElementById('edit_intern_university').value = intern.university || '';
                    document.getElementById('edit_intern_phone').value = intern.phone || '';
                    document.getElementById('edit_intern_bio').value = intern.bio || '';
                    
                    openModal('editInternModal');
                } else {
                    alert('Error loading intern data');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error loading intern data');
            }
        }

        // View Internship Function
        async function viewInternship(internshipId) {
            try {
                const response = await fetch(`?action=get_internship&id=${internshipId}`);
                const internship = await response.json();
                
                if (internship) {
                    const content = document.getElementById('viewInternshipContent');
                    const typeClass = internship.type === 'academic' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800';
                    
                    content.innerHTML = `
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Intern Name</label>
                                    <p class="mt-1 text-sm text-gray-900">${internship.intern_name || 'N/A'}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Position</label>
                                    <p class="mt-1 text-sm text-gray-900">${internship.position || 'N/A'}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Department</label>
                                    <p class="mt-1 text-sm text-gray-900">${internship.department_name || 'N/A'}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Supervisor</label>
                                    <p class="mt-1 text-sm text-gray-900">${internship.supervisor_name || 'N/A'}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Type</label>
                                    <span class="mt-1 px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${typeClass}">
                                        ${internship.type ? internship.type.charAt(0).toUpperCase() + internship.type.slice(1) : 'N/A'}
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Start Date</label>
                                        <p class="mt-1 text-sm text-gray-900">${internship.start_date ? new Date(internship.start_date).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">End Date</label>
                                        <p class="mt-1 text-sm text-gray-900">${internship.end_date ? new Date(internship.end_date).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Overall Rating</label>
                                    <p class="mt-1 text-sm text-gray-900">${internship.overall_rating ? parseFloat(internship.overall_rating).toFixed(1) + '/5.0' : 'Not rated'}</p>
                                </div>
                            </div>
                        </div>
                    `;
                    openModal('viewInternshipModal');
                } else {
                    alert('Error loading internship data');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error loading internship data');
            }
        }

        // Edit Internship Function
        async function editInternship(internshipId) {
            try {
                const response = await fetch(`?action=get_internship&id=${internshipId}`);
                const internship = await response.json();
                
                if (internship) {
                    document.getElementById('edit_internship_id').value = internship.id;
                    document.getElementById('edit_internship_intern_id').value = internship.intern_id || '';
                    document.getElementById('edit_internship_department_id').value = internship.department_id || '';
                    document.getElementById('edit_internship_position').value = internship.position || '';
                    document.getElementById('edit_internship_type').value = internship.type || '';
                    document.getElementById('edit_internship_supervisor_id').value = internship.supervisor_id || '';
                    document.getElementById('edit_internship_start_date').value = internship.start_date || '';
                    document.getElementById('edit_internship_end_date').value = internship.end_date || '';
                    
                    openModal('editInternshipModal');
                } else {
                    alert('Error loading internship data');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error loading internship data');
            }
        }

        // Tab functionality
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
            const modals = ['addInternModal', 'addInternshipModal', 'viewInternModal', 'editInternModal', 'viewInternshipModal', 'editInternshipModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target === modal) {
                    closeModal(modalId);
                }
            });
        });

        // Form validation
        document.getElementById('editInternForm').addEventListener('submit', function(e) {
            const name = document.getElementById('edit_intern_name').value.trim();
            const email = document.getElementById('edit_intern_email').value.trim();
            
            if (!name || !email) {
                e.preventDefault();
                alert('Name and Email are required fields.');
                return false;
            }
        });

        document.getElementById('editInternshipForm').addEventListener('submit', function(e) {
            const position = document.getElementById('edit_internship_position').value.trim();
            const startDate = document.getElementById('edit_internship_start_date').value;
            const endDate = document.getElementById('edit_internship_end_date').value;
            
            if (!position) {
                e.preventDefault();
                alert('Position is a required field.');
                return false;
            }
            
            if (startDate && endDate && new Date(startDate) >= new Date(endDate)) {
                e.preventDefault();
                alert('End date must be after start date.');
                return false;
            }
        });
    </script>
</body>
<?php
$content = ob_get_clean();
echo renderLayout('Interns Management', $content, 'admin', 'interns');
?>