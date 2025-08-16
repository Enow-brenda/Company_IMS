<?php
/**
 * Report Class
 * Handles report submission and management
 */

class Report {
    private $conn;
    private $table_name = "reports";

    public $id;
    public $internship_id;
    public $name;
    public $description;
    public $approved;
    public $comment;
    public $period_start;
    public $period_end;
    public $report_url;
    public $submitted_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new report
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET internship_id=:internship_id, name=:name, description=:description, 
                      period_start=:period_start, period_end=:period_end, report_url=:report_url";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->report_url = htmlspecialchars(strip_tags($this->report_url));

        // Bind values
        $stmt->bindParam(":internship_id", $this->internship_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":period_start", $this->period_start);
        $stmt->bindParam(":period_end", $this->period_end);
        $stmt->bindParam(":report_url", $this->report_url);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Read report by ID
    public function readById() {
        $query = "SELECT r.*, i.intern_id, u.name as intern_name, i.position, d.name as department_name
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  LEFT JOIN departments d ON i.department_id = d.id
                  WHERE r.id = :id
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->internship_id = $row['internship_id'];
            $this->name = $row['name'];
            $this->description = $row['description'];
            $this->approved = $row['approved'];
            $this->comment = $row['comment'];
            $this->period_start = $row['period_start'];
            $this->period_end = $row['period_end'];
            $this->report_url = $row['report_url'];
            $this->submitted_at = $row['submitted_at'];
            return $row;
        }

        return false;
    }

    // Get reports by internship ID
    public function readByInternshipId() {
        $query = "SELECT r.*, u.name as intern_name
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  WHERE r.internship_id = :internship_id
                  ORDER BY r.submitted_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':internship_id', $this->internship_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get reports by intern
    public function readByIntern($intern_id) {
        $query = "SELECT r.*, i.id as internship_id
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  WHERE i.intern_id = :intern_id
                  ORDER BY r.submitted_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $intern_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get reports by supervisor
    public function readBySupervisor($supervisor_id) {
        $query = "SELECT r.*, i.intern_id, u.name as intern_name, i.position, d.name as department_name
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  LEFT JOIN departments d ON i.department_id = d.id
                  WHERE i.supervisor_id = :supervisor_id
                  ORDER BY r.submitted_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':supervisor_id', $supervisor_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all reports (admin)
    public function readAll() {
        $query = "SELECT r.*, i.intern_id, u.name as intern_name, i.position, d.name as department_name, s.name as supervisor_name
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  LEFT JOIN departments d ON i.department_id = d.id
                  LEFT JOIN users s ON i.supervisor_id = s.id
                  ORDER BY r.submitted_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update report
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET name=:name, description=:description, period_start=:period_start, 
                      period_end=:period_end, report_url=:report_url
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->report_url = htmlspecialchars(strip_tags($this->report_url));

        // Bind values
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':period_start', $this->period_start);
        $stmt->bindParam(':period_end', $this->period_end);
        $stmt->bindParam(':report_url', $this->report_url);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Approve report
    public function approve($comment = null) {
        $query = "UPDATE " . $this->table_name . " 
                  SET approved=1, comment=:comment
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->comment = $comment ? htmlspecialchars(strip_tags($comment)) : null;

        $stmt->bindParam(':comment', $this->comment);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Reject report
    public function reject($comment) {
        $query = "UPDATE " . $this->table_name . " 
                  SET approved=-1, comment=:comment
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->comment = htmlspecialchars(strip_tags($comment));

        $stmt->bindParam(':comment', $this->comment);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Delete report
    public function delete() {
        // Delete file if exists
        if ($this->report_url && file_exists($this->report_url)) {
            unlink($this->report_url);
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Get report statistics
    public function getStatistics($supervisor_id = null, $intern_id = null) {
        $stats = [];
        $whereClause = "";
        $params = [];

        if ($supervisor_id) {
            $whereClause = "WHERE i.supervisor_id = :supervisor_id";
            $params[':supervisor_id'] = $supervisor_id;
        } elseif ($intern_id) {
            $whereClause = "WHERE i.intern_id = :intern_id";
            $params[':intern_id'] = $intern_id;
        }

        // Total reports
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  " . $whereClause;
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Approved reports
        $query = "SELECT COUNT(*) as approved 
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  " . $whereClause . " AND r.approved = 1";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['approved'] = $stmt->fetch(PDO::FETCH_ASSOC)['approved'];

        // Pending reports
        $query = "SELECT COUNT(*) as pending 
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  " . $whereClause . " AND r.approved = 0";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['pending'] = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

        // Rejected reports
        $query = "SELECT COUNT(*) as rejected 
                  FROM " . $this->table_name . " r
                  LEFT JOIN internships i ON r.internship_id = i.id
                  " . $whereClause . " AND r.approved = -1";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['rejected'] = $stmt->fetch(PDO::FETCH_ASSOC)['rejected'];

        return $stats;
    }

    // Handle file upload
    public function uploadFile($file, $upload_dir = '../uploads/reports/') {
        if (!isset($file['error']) || is_array($file['error'])) {
            return false;
        }

        // Check upload errors
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return false;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return false;
            default:
                return false;
        }

        // Check file size (max 10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            return false;
        }

        // Check file type
        $allowed_types = ['pdf', 'doc', 'docx', 'txt'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_types)) {
            return false;
        }

        // Generate unique filename
        $filename = uniqid() . '_' . time() . '.' . $file_extension;
        $filepath = $upload_dir . $filename;

        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return $filepath;
        }

        return false;
    }
}
?>

