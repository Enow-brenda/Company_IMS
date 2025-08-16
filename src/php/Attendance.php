<?php
/**
 * Attendance Class
 * Handles attendance tracking operations
 */

class Attendance {
    private $conn;
    private $table_name = "attendance";

    public $id;
    public $intern_id;
    public $date;
    public $check_in;
    public $check_out;
    public $supervisor_approved;
    public $approved_at;
    public $approved_by;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new attendance record
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET intern_id=:intern_id, date=:date, check_in=:check_in, check_out=:check_out";

        $stmt = $this->conn->prepare($query);

        // Bind values
        $stmt->bindParam(":intern_id", $this->intern_id);
        $stmt->bindParam(":date", $this->date);
        $stmt->bindParam(":check_in", $this->check_in);
        $stmt->bindParam(":check_out", $this->check_out);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Check in
    public function checkIn() {
        // Check if already checked in today
        if ($this->hasCheckedInToday()) {
            return false;
        }

        $this->date = date('Y-m-d');
        $this->check_in = date('H:i:s');
        $this->check_out = null;

        return $this->create();
    }

    // Check out
    public function checkOut() {
        $query = "UPDATE " . $this->table_name . " 
                  SET check_out=:check_out, updated_at=CURRENT_TIMESTAMP
                  WHERE intern_id=:intern_id AND date=:date AND check_out IS NULL";

        $stmt = $this->conn->prepare($query);

        $this->check_out = date('H:i:s');
        $this->date = date('Y-m-d');

        $stmt->bindParam(':check_out', $this->check_out);
        $stmt->bindParam(':intern_id', $this->intern_id);
        $stmt->bindParam(':date', $this->date);

        return $stmt->execute();
    }

    // Check if intern has checked in today
    public function hasCheckedInToday() {
        $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                  WHERE intern_id = :intern_id AND date = :date";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $this->intern_id);
        $stmt->bindParam(':date', date('Y-m-d'));
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    // Get today's attendance status
    public function getTodayStatus() {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE intern_id = :intern_id AND date = :date
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $this->intern_id);
        $stmt->bindParam(':date', date('Y-m-d'));
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Read attendance by ID
    public function readById() {
        $query = "SELECT a.*, u.name as intern_name
                  FROM " . $this->table_name . " a
                  LEFT JOIN users u ON a.intern_id = u.id
                  WHERE a.id = :id
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get attendance by intern
    public function readByIntern($start_date = null, $end_date = null) {
        $whereClause = "WHERE a.intern_id = :intern_id";
        $params = [':intern_id' => $this->intern_id];

        if ($start_date && $end_date) {
            $whereClause .= " AND a.date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $start_date;
            $params[':end_date'] = $end_date;
        }

        $query = "SELECT a.*, u.name as intern_name
                  FROM " . $this->table_name . " a
                  LEFT JOIN users u ON a.intern_id = u.id
                  " . $whereClause . "
                  ORDER BY a.date DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get attendance by supervisor's interns
    public function readBySupervisor($supervisor_id, $start_date = null, $end_date = null) {
        $whereClause = "WHERE i.supervisor_id = :supervisor_id";
        $params = [':supervisor_id' => $supervisor_id];

        if ($start_date && $end_date) {
            $whereClause .= " AND a.date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $start_date;
            $params[':end_date'] = $end_date;
        }

        $query = "SELECT a.*, u.name as intern_name, i.position
                  FROM " . $this->table_name . " a
                  LEFT JOIN users u ON a.intern_id = u.id
                  LEFT JOIN internships i ON a.intern_id = i.intern_id
                  " . $whereClause . "
                  ORDER BY a.date DESC, u.name ASC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Approve attendance
    public function approve($approved_by) {
        $query = "UPDATE " . $this->table_name . " 
                  SET supervisor_approved=1, approved_at=CURRENT_TIMESTAMP, approved_by=:approved_by
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':approved_by', $approved_by);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Reject attendance
    public function reject($approved_by) {
        $query = "UPDATE " . $this->table_name . " 
                  SET supervisor_approved=-1, approved_at=CURRENT_TIMESTAMP, approved_by=:approved_by
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':approved_by', $approved_by);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    // Get attendance statistics
    public function getStatistics($intern_id = null, $supervisor_id = null) {
        $stats = [];
        $whereClause = "";
        $params = [];

        if ($intern_id) {
            $whereClause = "WHERE a.intern_id = :intern_id";
            $params[':intern_id'] = $intern_id;
        } elseif ($supervisor_id) {
            $whereClause = "WHERE i.supervisor_id = :supervisor_id";
            $params[':supervisor_id'] = $supervisor_id;
        }

        $joinClause = $supervisor_id ? "LEFT JOIN internships i ON a.intern_id = i.intern_id" : "";

        // Total attendance records
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table_name . " a
                  " . $joinClause . "
                  " . $whereClause;
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // This month's attendance
        $query = "SELECT COUNT(*) as this_month 
                  FROM " . $this->table_name . " a
                  " . $joinClause . "
                  " . $whereClause . " AND MONTH(a.date) = MONTH(CURDATE()) AND YEAR(a.date) = YEAR(CURDATE())";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['this_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['this_month'];

        // Today's attendance
        $query = "SELECT COUNT(*) as today 
                  FROM " . $this->table_name . " a
                  " . $joinClause . "
                  " . $whereClause . " AND DATE(a.date) = CURDATE()";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['today'] = $stmt->fetch(PDO::FETCH_ASSOC)['today'];

        // Pending approvals
        $query = "SELECT COUNT(*) as pending 
                  FROM " . $this->table_name . " a
                  " . $joinClause . "
                  " . $whereClause . " AND a.supervisor_approved = 0";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->execute();
        $stats['pending'] = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

        return $stats;
    }

    // Get monthly attendance summary
    public function getMonthlyAttendance($intern_id, $year, $month) {
        $query = "SELECT DATE(date) as attendance_date, check_in, check_out, supervisor_approved
                  FROM " . $this->table_name . "
                  WHERE intern_id = :intern_id AND YEAR(date) = :year AND MONTH(date) = :month
                  ORDER BY date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':intern_id', $intern_id);
        $stmt->bindParam(':year', $year);
        $stmt->bindParam(':month', $month);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Calculate working hours
    public function calculateWorkingHours($check_in, $check_out) {
        if (!$check_in || !$check_out) {
            return 0;
        }

        $start = new DateTime($check_in);
        $end = new DateTime($check_out);
        $interval = $start->diff($end);

        return $interval->h + ($interval->i / 60);
    }
}
?>

