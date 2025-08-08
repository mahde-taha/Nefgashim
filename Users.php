<?php
class Users {
    public $user_id; // תעודת זהות
    public $email;
    public $password;
    public $full_name;
    public $age;
    public $location;


    public function __construct($user_id, $email, $password, $full_name, $age, $location) {
        $this->user_id = $user_id;
        $this->email = $email;
        $this->password = $password;
        $this->full_name = $full_name;
        $this->age = $age;
        $this->location = $location;
    }

    public function addUser($dbConn) {
        $hashedPassword = password_hash($this->password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (user_id, email, password, full_name, age, location) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $dbConn->prepare($sql);
        $stmt->bind_param("ssssis", $this->user_id, $this->email, $hashedPassword, $this->full_name, $this->age, $this->location);

        return $stmt->execute();
    }

    public function isUserExist($dbConn) {
        $sql = "SELECT * FROM users WHERE user_id = ? OR email = ?";
        $stmt = $dbConn->prepare($sql);
        $stmt->bind_param("ss", $this->user_id, $this->email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    public function userLogin($dbConn, $email, $password) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $dbConn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                return true;
            }
        }
        return false;
    }

    public function isAdmin($dbConn, $email, $password) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($dbConn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    
        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password']) && $row['is_admin'] == 1) {
                return true;
            }
        }
        return false;
    }
    public function isProfessional($dbConn, $email, $password) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($dbConn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    
        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password']) && $row['is_professional'] == 1) {
                return true;
            }
        }
        return false;
    }
    
    
    
    
}

?>
