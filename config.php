<?php
class Database {
    private $servername = "localhost";
    private $username = "root";
    private $password = "Abcd@12345";
    private $dbname = "social_network";
    public $conn;

    public function __construct() {
        $this->conn = new mysqli($this->servername, $this->username, $this->password, $this->dbname);
        
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
        
        $this->conn->set_charset("utf8mb4");
    }

    public function getConnection() {
        return $this->conn;
    }
}
?>
<?php
class Student{
    private $name;
    
    public function __construct(){

    }

    public function getConnect($a, $b){
        
    }
}


?>
