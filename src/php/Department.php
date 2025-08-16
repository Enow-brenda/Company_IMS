<?php
/**
 * Department Class
 * Handles department management operations
 */

class Department {
    private $conn;
    private $table_name = "departments";

    public $id;
    public $code;
    public $name;
    public $description;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new department
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET code=:code, name=:name, description=:description";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->code = htmlspecialchars(strip_tags($this->code));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));

        // Bind values
        $stmt->bindParam(":code", $this->code);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Read department by ID
    public function readById() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->code = $row['code'];
            $this->name = $row['name'];
            $this->description = $row['description'];
            return $row;
        }

        return false;
    }

    // Get all departments
    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update department
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET code=:code, name=:name, description=:description
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->code = htmlspecialchars(strip_tags($this->code));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));

        // Bind values
        $stmt->bindParam(':code', $this->code);
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Delete department
    public function delete() {
        // Check if department has associated internships
        if ($this->hasInternships()) {
            return false;
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Check if department has internships
    public function hasInternships() {
        $query = "SELECT COUNT(*) as count FROM internships WHERE department_id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    // Check if code exists
    public function codeExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE code = :code";
        
        if ($this->id) {
            $query .= " AND id != :id";
        }
        
        $query .= " LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':code', $this->code);
        
        if ($this->id) {
            $stmt->bindParam(':id', $this->id);
        }
        
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Get department statistics
    public function getStatistics() {
        $stats = [];

        // Total departments
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Departments with internships
        $query = "SELECT d.id, d.name, COUNT(i.id) as internship_count
                  FROM " . $this->table_name . " d
                  LEFT JOIN internships i ON d.id = i.department_id
                  GROUP BY d.id, d.name
                  ORDER BY internship_count DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['by_internships'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }

    // Get departments with intern count
    public function getDepartmentsWithInternCount() {
        $query = "SELECT d.*, COUNT(i.id) as intern_count
                  FROM " . $this->table_name . " d
                  LEFT JOIN internships i ON d.id = i.department_id
                  GROUP BY d.id, d.code, d.name, d.description
                  ORDER BY d.name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

