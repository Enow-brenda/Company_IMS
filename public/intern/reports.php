<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('intern');

// Get intern's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$intern_id = $_SESSION['user_id'];

// Handle report submission
if ($_POST && isset($_POST['submit_report'])) {
    $internship_id = $_POST['internship_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $period_start = $_POST['period_start'];
    $period_end = $_POST['period_end'];
    
    // Handle file upload
    $report_url = null;
    if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] === 0) {
        $upload_dir = 'uploads/reports/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['report_file']['name'], PATHINFO_EXTENSION);
        $filename = 'report_' . $internship_id . '_' . time() . '.' . $file_extension;
        $report_url = $upload_dir . $filename;
        
        if (!move_uploaded_file($_FILES['report_file']['tmp_name'], $report_url)) {
            $error = "Failed to upload file.";
        }
    }
    
    if (!isset($error)) {
        $stmt = $pdo->prepare("
            INSERT INTO reports (internship_id, name, description, period_start, period_end, report_url) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$internship_id, $name, $description, $period_start, $period_end, $report_url])) {
            $success = "Report submitted successfully!";
        } else {
            $error = "Failed to submit report.";
        }
    }
}

// Fetch intern's internships
$stmt = $pdo->prepare("
    SELECT i.id, i.position, d.name as department_name, i.start_date, i.end_date,
           CONCAT(u.name) as supervisor_name
    FROM internships i
    JOIN departments d ON i.department_id = d.id
    JOIN supervisors s ON i.supervisor_id = s.user_id
    JOIN users u ON s.user_id = u.id
    WHERE i.intern_id = ?
    ORDER BY i.start_date DESC
");
$stmt->execute([$intern_id]);
$internships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch reports for the intern
$stmt = $pdo->prepare("
    SELECT r.*, i.position, d.name as department_name
    FROM reports r
    JOIN internships i ON r.internship_id = i.id
    JOIN departments d ON i.department_id = d.id
    WHERE i.intern_id = ?
    ORDER BY r.submitted_at DESC
");
$stmt->execute([$intern_id]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
ob_start();
?>


 <main class="flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Reports</h1>
                <button onclick="openModal('submitReportModal')" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg shadow-md transition-colors flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Submit Report
                </button>
            </div>

            <?php if (isset($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6 relative">
                    <span class="block sm:inline"><?php echo $success; ?></span>
                    <span class="absolute top-0 bottom-0 right-0 px-4 py-3 cursor-pointer" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6 relative">
                    <span class="block sm:inline"><?php echo $error; ?></span>
                    <span class="absolute top-0 bottom-0 right-0 px-4 py-3 cursor-pointer" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Reports List -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">My Reports</h2>
                </div>
                <div class="p-6">
                    <?php if (empty($reports)): ?>
                        <div class="text-center py-16">
                            <i class="fas fa-file-alt text-gray-300 text-6xl mb-4"></i>
                            <h3 class="text-xl text-gray-500 mb-2">No reports submitted yet</h3>
                            <p class="text-gray-400">Submit your first report to get started</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Report Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Period</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($reports as $report): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="font-medium text-gray-900"><?php echo htmlspecialchars($report['name']); ?></div>
                                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($report['position']); ?></div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo htmlspecialchars($report['department_name']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php if ($report['period_start'] && $report['period_end']): ?>
                                                    <?php echo date('M d', strtotime($report['period_start'])); ?> - 
                                                    <?php echo date('M d, Y', strtotime($report['period_end'])); ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400">Not specified</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($report['approved'] == 1): ?>
                                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                        Approved
                                                    </span>
                                                <?php elseif ($report['approved'] == -1): ?>
                                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                        Rejected
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                        Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo date('M d, Y', strtotime($report['submitted_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                                <button onclick="viewReport(<?php echo $report['id']; ?>)" 
                                                        class="text-blue-600 hover:text-blue-800 transition-colors">
                                                    <i class="fas fa-eye mr-1"></i>View
                                                </button>
                                                <?php if ($report['report_url']): ?>
                                                    <a href="<?php echo htmlspecialchars($report['report_url']); ?>" 
                                                       class="text-green-600 hover:text-green-800 transition-colors" download>
                                                        <i class="fas fa-download mr-1"></i>Download
                                                    </a>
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
        </main>
    </div>

    <!-- Submit Report Modal -->
    <div id="submitReportModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="text-xl font-semibold text-gray-900">Submit New Report</h3>
                    <button onclick="closeModal('submitReportModal')" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form method="POST" enctype="multipart/form-data" class="p-6">
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Internship</label>
                            <select name="internship_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Internship</option>
                                <?php foreach ($internships as $internship): ?>
                                    <option value="<?php echo $internship['id']; ?>">
                                        <?php echo htmlspecialchars($internship['position'] . ' - ' . $internship['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Report Name</label>
                            <input type="text" name="name" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="4" required 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"></textarea>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Period Start</label>
                                <input type="date" name="period_start" required 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Period End</label>
                                <input type="date" name="period_end" required 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Upload Report File</label>
                            <input type="file" name="report_file" accept=".pdf,.doc,.docx,.txt"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="text-sm text-gray-500 mt-1">Accepted formats: PDF, DOC, DOCX, TXT</p>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-200">
                        <button type="button" onclick="closeModal('submitReportModal')" 
                                class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" name="submit_report" 
                                class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                            Submit Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Report Modal -->
    <div id="viewReportModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="text-xl font-semibold text-gray-900">Report Details</h3>
                    <button onclick="closeModal('viewReportModal')" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                        Close
                    </button>
                </div>
                <div class="p-6" id="reportDetails">
                    <!-- Report details will be loaded here -->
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

        function viewReport(reportId) {
            // Fetch and display report details
            fetch(`get_report_details.php?id=${reportId}`)
                .then(response => response.json())
                .then(data => {
                    console.log(data);
                    document.getElementById('reportDetails').innerHTML = `
                        <div class="space-y-4">
                            <div>
                                <h6 class="font-semibold text-gray-900 mb-2">Report Name:</h6>
                                <p class="text-gray-700">${data.data.name}</p>
                            </div>
                            <div>
                                <h6 class="font-semibold text-gray-900 mb-2">Description:</h6>
                                <p class="text-gray-700">${data.data.description}</p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <h6 class="font-semibold text-gray-900 mb-2">Period Start:</h6>
                                    <p class="text-gray-700">${data.data.period_start || 'Not specified'}</p>
                                </div>
                                <div>
                                    <h6 class="font-semibold text-gray-900 mb-2">Period End:</h6>
                                    <p class="text-gray-700">${data.data.period_end || 'Not specified'}</p>
                                </div>
                            </div>
                            ${data.data.comment ? `
                            <div>
                                <h6 class="font-semibold text-gray-900 mb-2">Supervisor Comment:</h6>
                                <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                                    <p class="text-blue-700">${data.data.comment}</p>
                                </div>
                            </div>
                            ` : `<h6>Supervisor has not yet commented</h6>`}
                        </div>
                    `;
                    openModal('viewReportModal');
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load report details');
                });
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('bg-opacity-50')) {
                e.target.classList.add('hidden');
            }
        });
    </script>


<?php
$content = ob_get_clean();
echo renderLayout('Report Management', $content, 'intern', 'reports');
?>

