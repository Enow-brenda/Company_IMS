<?php
/**
 * Internship Class
 * Handles internship management operations
 */

class Internship {
    private $conn;
    private $table_name = "internships";

    public $id;
    public $intern_id;
    public $department_id;
    public $position;
    public $type;
    public $supervisor_id;
    public $start_date;
    public $end_date;
    public $supervisor_feedback;
    public $overall_rating;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new internship
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET intern_id=:intern_id, department_id=:department_id, position=:position, 
                      type=:type, supervisor_id=:supervisor_id, start_date=:start_date, end_date=:end_date";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->position = htmlspecialchars(strip_tags($this->position));
        $this->type = htmlspecialchars(strip_tags($this->type));

        // Bind values
        $stmt->bindParam(":intern_id", $this->intern_id);
        $stmt->bindParam(":department_id", $this->department_id);
        $stmt->bindParam(":position", $this->position);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":supervisor_id", $this->supervisor_id);
        $stmt->bindParam(":start_date", $this->start_date);
        $stmt->bindParam(":end_date", $this->end_date);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Read internship by ID
    public function readById() {
        $query = "SELECT i.*, d.name as department_name, u.name as intern_name, s.name as supervisor_name
                  FROM " . $this->table_name . " i
                  LEFT JOIN departments d ON i.department_id = d.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  LEFT JOIN users s ON i.supervisor_id = s.id
                  WHERE i.id = :id
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->intern_id = $row['intern_id'];
            $this->department_id = $row['department_id'];
            $this->position = $row['position'];
            $this->type = $row['type'];
            $this->supervisor_id = $row['supervisor_id'];
            $this->start_date = $row['start_date'];
            $this->end_date = $row['end_date'];
            $this->supervisor_feedback = $row['supervisor_feedback'];
            $this->overall_rating = $row['overall_rating'];
            return $row;
        }

        return false;
    }

    // Read internship by intern ID
    public function readByInternId() {
        $query = "SELECT i.*, d.name as department_name, s.name as supervisor_name
                  FROM " . $this->table_name . " i
                  LEFT JOIN departments d ON i.department_id = d.id
                  LEFT JOIN users s ON i.supervisor_id = s.id
                  WHERE i.intern_id = :intern_id
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $this->intern_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all internships
    public function readAll() {
        $query = "SELECT i.*, d.name as department_name, u.name as intern_name, s.name as supervisor_name
                  FROM " . $this->table_name . " i
                  LEFT JOIN departments d ON i.department_id = d.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  LEFT JOIN users s ON i.supervisor_id = s.id
                  ORDER BY i.start_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get internships by supervisor
    public function readBySupervisor($supervisor_id) {
        $query = "SELECT i.*, d.name as department_name, u.name as intern_name, u.email as intern_email
                  FROM " . $this->table_name . " i
                  LEFT JOIN departments d ON i.department_id = d.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  WHERE i.supervisor_id = :supervisor_id
                  ORDER BY i.start_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':supervisor_id', $supervisor_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update internship
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET department_id=:department_id, position=:position, type=:type, 
                      supervisor_id=:supervisor_id, start_date=:start_date, end_date=:end_date
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->position = htmlspecialchars(strip_tags($this->position));
        $this->type = htmlspecialchars(strip_tags($this->type));

        // Bind values
        $stmt->bindParam(':department_id', $this->department_id);
        $stmt->bindParam(':position', $this->position);
        $stmt->bindParam(':type', $this->type);
        $stmt->bindParam(':supervisor_id', $this->supervisor_id);
        $stmt->bindParam(':start_date', $this->start_date);
        $stmt->bindParam(':end_date', $this->end_date);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Update supervisor feedback and rating
    public function updateFeedback() {
        $query = "UPDATE " . $this->table_name . " 
                  SET supervisor_feedback=:supervisor_feedback, overall_rating=:overall_rating
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->supervisor_feedback = htmlspecialchars(strip_tags($this->supervisor_feedback));

        $stmt->bindParam(':supervisor_feedback', $this->supervisor_feedback);
        $stmt->bindParam(':overall_rating', $this->overall_rating);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Delete internship
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Get internship statistics
    public function getStatistics() {
        $stats = [];

        // Total internships
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Active internships (current date between start and end date)
        $query = "SELECT COUNT(*) as active FROM " . $this->table_name . " 
                  WHERE CURDATE() BETWEEN start_date AND end_date";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['active'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

        // Completed internships
        $query = "SELECT COUNT(*) as completed FROM " . $this->table_name . " 
                  WHERE end_date < CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['completed'] = $stmt->fetch(PDO::FETCH_ASSOC)['completed'];

        // Upcoming internships
        $query = "SELECT COUNT(*) as upcoming FROM " . $this->table_name . " 
                  WHERE start_date > CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['upcoming'] = $stmt->fetch(PDO::FETCH_ASSOC)['upcoming'];

        // By department
        $query = "SELECT d.name, COUNT(*) as count 
                  FROM " . $this->table_name . " i
                  LEFT JOIN departments d ON i.department_id = d.id
                  GROUP BY d.name
                  ORDER BY count DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['by_department'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }

    // Check if intern already has an active internship
    public function hasActiveInternship($intern_id) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                  WHERE intern_id = :intern_id AND CURDATE() BETWEEN start_date AND end_date";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $intern_id);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }
}
?>

