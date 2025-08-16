<?php
require_once '../../config/config.php';
require_once '../../src/php/layout.php';

requireRole('supervisor');

// Get supervisor's dashboard data
$database = new Database();
$db = $database->getConnection();
$supervisor_id = $_SESSION['user_id'];


ob_start();
?>



<?php
$content = ob_get_clean();
echo renderLayout('My Interns Management', $content, 'supervisor', 'interns');
?>

