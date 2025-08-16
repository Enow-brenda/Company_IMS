<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('supervisor');

// Get supervisor's dashboard data
$database = new Database();
$pdo = $database->getConnection();
$supervisor_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rate_intern' && isset($_POST['internship_id']) && isset($_POST['rating'])) {
    $internship_id = intval($_POST['internship_id']);
    $rating = floatval($_POST['rating']);
    $feedback = $_POST['feedback'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE internships SET overall_rating = ?, supervisor_feedback = ? WHERE id = ? AND supervisor_id = ?");
    $stmt->execute([$rating, $feedback, $internship_id, $supervisor_id]);
    
    $_SESSION['success'] = "Intern rated successfully!";
    header('Location: interns.php');
    exit();
}

// Get all internships supervised by this supervisor
$stmt = $pdo->prepare("
    SELECT 
        i.*,
        u.name as intern_name,
        u.email as intern_email,
        d.name as department_name,
        intern_details.university,
        intern_details.phone as intern_phone,
        intern_details.bio
    FROM internships i
    JOIN users u ON i.intern_id = u.id
    JOIN departments d ON i.department_id = d.id
    JOIN interns intern_details ON i.intern_id = intern_details.user_id
    WHERE i.supervisor_id = ?
    ORDER BY i.start_date DESC
");
$stmt->execute([$supervisor_id]);
$internships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get supervisor info
$stmt = $pdo->prepare("SELECT u.name, s.title FROM users u JOIN supervisors s ON u.id = s.user_id WHERE u.id = ?");
$stmt->execute([$supervisor_id]);
$supervisor = $stmt->fetch(PDO::FETCH_ASSOC);

ob_start();
?>

<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">

            <p class="mt-2 text-gray-600">Manage and evaluate your supervised interns</p>
        </div>

        <!-- Success Message -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" id="successMessage">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <!-- Interns Grid -->
        <?php if (empty($internships)): ?>
            <div class="text-center py-12">
                <i class="fas fa-user-friends text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl text-gray-500">No interns assigned yet</h3>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($internships as $internship): ?>
                    <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow">
                        <div class="p-6">
                            <!-- Intern Header -->
                            <div class="flex items-center mb-4">
                                <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center text-white font-bold text-lg">
                                    <?= strtoupper(substr($internship['intern_name'], 0, 2)) ?>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($internship['intern_name']) ?></h3>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($internship['position']) ?></p>
                                </div>
                            </div>

                            <!-- Internship Details -->
                            <div class="space-y-2 mb-4">
                                <div class="flex items-center text-sm text-gray-600">
                                    <i class="fas fa-building w-4"></i>
                                    <span class="ml-2"><?= htmlspecialchars($internship['department_name']) ?></span>
                                </div>
                                <div class="flex items-center text-sm text-gray-600">
                                    <i class="fas fa-calendar w-4"></i>
                                    <span class="ml-2"><?= date('M j, Y', strtotime($internship['start_date'])) ?> - <?= date('M j, Y', strtotime($internship['end_date'])) ?></span>
                                </div>
                                <div class="flex items-center text-sm text-gray-600">
                                    <i class="fas fa-graduation-cap w-4"></i>
                                    <span class="ml-2"><?= htmlspecialchars($internship['university']) ?></span>
                                </div>
                                <div class="flex items-center text-sm text-gray-600">
                                    <i class="fas fa-tag w-4"></i>
                                    <span class="ml-2 capitalize"><?= htmlspecialchars($internship['type']) ?></span>
                                </div>
                            </div>

                            <!-- Current Rating -->
                            <div class="mb-4">
                                <?php if ($internship['overall_rating']): ?>
                                    <div class="flex items-center">
                                        <span class="text-sm text-gray-600">Current Rating:</span>
                                        <div class="flex ml-2">
                                            <?php 
                                            $rating = floatval($internship['overall_rating']);
                                            for ($i = 1; $i <= 5; $i++): 
                                            ?>
                                                <i class="fas fa-star <?= $i <= $rating ? 'text-yellow-400' : 'text-gray-300' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="ml-2 text-sm font-semibold"><?= number_format($rating, 1) ?>/5</span>
                                    </div>
                                    <p class="text-sm text-gray-600 mt-1"><span class="font-bold text-lg">"</span><?= htmlspecialchars($internship['supervisor_feedback']) ?><span class="font-bold text-lg">"</span></p>
                                <?php else: ?>
                                    <span class="text-sm text-orange-500">Not rated yet</span>
                                <?php endif; ?>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex space-x-2">
                                <button onclick="viewProfile(<?= $internship['intern_id'] ?>)" 
                                        class="flex-1 bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm font-medium transition-colors">
                                    <i class="fas fa-user mr-1"></i>Profile
                                </button>
                                <button onclick="openRatingModal(<?= $internship['id'] ?>, '<?= htmlspecialchars($internship['intern_name']) ?>', <?= $internship['overall_rating'] ?: 0 ?>, '<?= htmlspecialchars($internship['supervisor_feedback']) ?>')" 
                                        class="flex-1 bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded text-sm font-medium transition-colors">
                                    <i class="fas fa-star mr-1"></i>Rate
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Rating Modal -->
    <div id="ratingModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalTitle">Rate Intern</h3>
                <form id="ratingForm" method="POST" class="mt-4">
                    <input type="hidden" name="action" value="rate_intern">
                    <input type="hidden" name="internship_id" id="internshipId">
                    
                    <!-- Star Rating -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Overall Rating</label>
                        <div class="flex justify-center space-x-1" id="starRating">
                            <i class="fas fa-star text-2xl cursor-pointer text-yellow-400 hover:text-yellow-400" data-rating="1"></i>

                            <input type="text" name="rating" id="ratingValue" class="border-2 border-blue-500 p-2" required >
                        </div>
                        
                    </div>

                    <!-- Feedback -->
                    <div class="mb-4">
                        <label for="feedback" class="block text-sm font-medium text-gray-700 mb-2">Feedback</label>
                        <textarea name="feedback" id="feedback" rows="4" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500"
                                placeholder="Provide feedback about the intern's performance..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeRatingModal()" 
                                class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors">
                            Submit Rating
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Intern Profile Modal -->
    <div id="profileModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold text-gray-900">Intern Profile</h3>
                <button onclick="closeProfileModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="profileContent">
                <!-- Profile content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Auto-hide success message
        setTimeout(() => {
            const msg = document.getElementById('successMessage');
            if (msg) msg.style.display = 'none';
        }, 5000);

        // Rating Modal Functions
        function openRatingModal(internshipId, internName, currentRating, currentFeedback) {
            document.getElementById('internshipId').value = internshipId;
            document.getElementById('modalTitle').textContent = `Rate ${internName}`;
            document.getElementById('feedback').value = currentFeedback || '';
            
            // Set current rating
            setStarRating(currentRating);
            
            document.getElementById('ratingModal').classList.remove('hidden');
        }

        function closeRatingModal() {
            document.getElementById('ratingModal').classList.add('hidden');
            document.getElementById('ratingForm').reset();
            clearStarRating();
        }

        function setStarRating(rating) {
            console.log("rating",rating)
            const stars = document.querySelectorAll('#starRating i');
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.remove('text-gray-300');
                    star.classList.add('text-yellow-400');
                } else {
                    star.classList.remove('text-yellow-400');
                    star.classList.add('text-gray-300');
                }
            });
            document.getElementById('ratingValue').value = rating;
        }

        function clearStarRating() {
            const stars = document.querySelectorAll('#starRating i');
            stars.forEach(star => {
                star.classList.remove('text-yellow-400');
                star.classList.add('text-gray-300');
            });
            document.getElementById('ratingValue').value = '';
        }

        // Star rating click handlers
        document.querySelectorAll('#starRating i').forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.dataset.rating;
                setStarRating(rating);
            });
            
            star.addEventListener('mouseenter', function() {

                const rating = this.dataset.rating;
                const stars = document.querySelectorAll('#starRating i');
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.add('text-yellow-400');
                    } else {
                        s.classList.remove('text-yellow-400');
                    }
                });
            });
        });

        document.getElementById('starRating').addEventListener('mouseleave', function() {
            const currentRating = document.getElementById('ratingValue').value;
            if (currentRating) {
                setStarRating(currentRating);
            } else {
                clearStarRating();
            }
        });

        // Profile Modal Functions
        function viewProfile(internId) {
                window.location.href=`intern_profile.php?id=${internId}`;
            
            
        }

        function closeProfileModal() {
            document.getElementById('profileModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const ratingModal = document.getElementById('ratingModal');
            const profileModal = document.getElementById('profileModal');
            
            if (event.target === ratingModal) {
                closeRatingModal();
            }
            if (event.target === profileModal) {
                closeProfileModal();
            }
        }
    </script>

<?php
$content = ob_get_clean();
echo renderLayout('My Interns Management', $content, 'supervisor', 'interns');
?>

