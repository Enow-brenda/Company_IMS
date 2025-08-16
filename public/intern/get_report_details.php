<?php


// Set description type to JSON
header('description-Type: application/json');

// Enable CORS for cross-origin requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: description-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Only GET requests are supported.',
        'code' => 'METHOD_NOT_ALLOWED'
    ]);
    exit();
}

// Include database configuration
require_once '../../config/database.php';

$database = new Database();
$pdo = $database->getConnection();

/**
 * Send JSON response and exit
 * 
 * @param array $data Response data
 * @param int $httpCode HTTP approved code
 */
function sendResponse($data, $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit();
}

/**
 * Validate and sanitize the report ID
 * 
 * @param mixed $id The report ID to validate
 * @return int|false Returns the validated ID or false if invalid
 */
function validateReportId($id) {
    // Check if ID is provided
    if (empty($id)) {
        return false;
    }
    
    // Check if ID is numeric
    if (!is_numeric($id)) {
        return false;
    }
    
    // Convert to integer and ensure it's positive
    $id = (int)$id;
    if ($id <= 0) {
        return false;
    }
    
    return $id;
}

try {
    // Get the report ID from query parameters
    $reportId = $_GET['id'] ?? null;
    
    // Validate the report ID
    $validatedId = validateReportId($reportId);
    if ($validatedId === false) {
        sendResponse([
            'success' => false,
            'error' => 'Invalid or missing report ID. Please provide a valid numeric ID.',
            'code' => 'INVALID_ID'
        ], 400);
    }
    
    
    // Prepare the SQL query to fetch report details
    $sql = "
        SELECT 
            *
        FROM reports r
        WHERE r.id = ?
    ";
    
    // Prepare and execute the statement
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$validatedId]);
    
    // Fetch the report details
    $report = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if report was found
    if (!$report) {
        sendResponse([
            'success' => false,
            'error' => 'Report not found. The specified report ID does not exist.',
            'code' => 'REPORT_NOT_FOUND'
        ], 404);
    }
    
    // Format the response data
    $responseData = [
        'success' => true,
        'data' => [
            
                'id' => (int)$report['id'],
                'name' => $report['name'],
                'description' => $report['description'],
                'approved' => $report['approved'],
                'submitted_at' => $report['submitted_at'],
                'report_url' => $report['report_url'],
                'comment' => $report['comment'],
                'has_file' => !empty($report['report_url']),
                 'period_start' => $report['period_start'] ?? null,
                'period_end'   => $report['period_end'] ?? null
        ]
    ];
    

    
    // Send successful response
    sendResponse($responseData);
    
} catch (PDOException $e) {
    // Database error
    error_log("Database error in get_report_details.php: " . $e->getMessage());
    
    sendResponse([
        'success' => false,
        'error' => 'Database error occurred. Please try again later.'.$e->getMessage(),
        'code' => 'DATABASE_ERROR'
    ], 500);
    
} catch (Exception $e) {
    // General error
    error_log("General error in get_report_details.php: " . $e->getMessage());
    
    sendResponse([
        'success' => false,
        'error' => 'An unexpected error occurred. Please try again later.',
        'code' => 'INTERNAL_ERROR'
    ], 500);
}
?>
