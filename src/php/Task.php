<?php
/**
 * Task Class
 * Handles task management operations
 */

class Task {
    private $conn;
    private $table_name = "tasks";

    public $id;
    public $internship_id;
    public $title;
    public $description;
    public $assigned_at;
    public $due_date;
    public $status;
    public $rating;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new task
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET internship_id=:internship_id, title=:title, description=:description, 
                      due_date=:due_date, status=:status";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->status = $this->status ?: 'pending';

        // Bind values
        $stmt->bindParam(":internship_id", $this->internship_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":due_date", $this->due_date);
        $stmt->bindParam(":status", $this->status);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Read task by ID
    public function readById() {
        $query = "SELECT t.*, i.intern_id, u.name as intern_name
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  WHERE t.id = :id
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->internship_id = $row['internship_id'];
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->assigned_at = $row['assigned_at'];
            $this->due_date = $row['due_date'];
            $this->status = $row['status'];
            $this->rating = $row['rating'];
            return $row;
        }

        return false;
    }

    // Get tasks by internship ID
    public function readByInternshipId() {
        $query = "SELECT t.*, u.name as intern_name
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  WHERE t.internship_id = :internship_id
                  ORDER BY t.assigned_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':internship_id', $this->internship_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get tasks by supervisor
    public function readBySupervisor($supervisor_id) {
        $query = "SELECT t.*, i.intern_id, u.name as intern_name, i.position
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  WHERE i.supervisor_id = :supervisor_id
                  ORDER BY t.assigned_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':supervisor_id', $supervisor_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get tasks by intern
    public function readByIntern($intern_id) {
        $query = "SELECT t.*, i.id as internship_id
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  WHERE i.intern_id = :intern_id
                  ORDER BY t.assigned_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $intern_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update task
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET title=:title, description=:description, due_date=:due_date, status=:status
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Bind values
        $stmt->bindParam(':title', $this->title);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':due_date', $this->due_date);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Update task status
    public function updateStatus() {
        $query = "UPDATE " . $this->table_name . " 
                  SET status=:status
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->status = htmlspecialchars(strip_tags($this->status));

        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Update task rating
    public function updateRating() {
        $query = "UPDATE " . $this->table_name . " 
                  SET rating=:rating
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':rating', $this->rating);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Delete task
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Get task statistics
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

        // Total tasks
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  " . $whereClause;
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Tasks by status
        $query = "SELECT status, COUNT(*) as count 
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  " . $whereClause . "
                  GROUP BY status";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        
        $statusCounts = ['pending' => 0, 'in_progress' => 0, 'done' => 0];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statusCounts[$row['status']] = $row['count'];
        }
        $stats = array_merge($stats, $statusCounts);

        // Overdue tasks
        $query = "SELECT COUNT(*) as overdue 
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  " . $whereClause . " AND t.due_date < CURDATE() AND t.status != 'done'";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['overdue'] = $stmt->fetch(PDO::FETCH_ASSOC)['overdue'];

        return $stats;
    }

    // Get overdue tasks
    public function getOverdueTasks($supervisor_id = null) {
        $whereClause = "WHERE t.due_date < CURDATE() AND t.status != 'done'";
        $params = [];

        if ($supervisor_id) {
            $whereClause .= " AND i.supervisor_id = :supervisor_id";
            $params[':supervisor_id'] = $supervisor_id;
        }

        $query = "SELECT t.*, i.intern_id, u.name as intern_name
                  FROM " . $this->table_name . " t
                  LEFT JOIN internships i ON t.internship_id = i.id
                  LEFT JOIN users u ON i.intern_id = u.id
                  " . $whereClause . "
                  ORDER BY t.due_date ASC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

