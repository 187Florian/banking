<?php
require_once "log.php";
require_once 'user.php';
class Organization extends User{
    private $owner;
    private $db;
    protected function __construct($pId) {
        parent::__construct($pId);
        $this->db=$this->getDb();
        $this->logger = new Logger();
        $id = $this->getId();
    }
    
//





    


    //getter // setter // infofunktionen
    private function getOwner($id){
    
    }
    public function getDescription(): String{
        if($this->testForUser($this->id)){
            try{
                $descriptionSQLpayload = $this->db->prepare(
                    "SELECT description
                    FROM user
                    WHERE id = :pId;");
                $descriptionSQLpayload->execute([':pId' => $this->id]);
                $resultDesc = $descriptionSQLpayload->fetch(PDO::FETCH_ASSOC);
                return (String) $resultDesc['description'];
            }
            catch(PDOException $e){
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getDescription" ,$e->getMessage());
            }
        }
        return "";
    }
    public function isMinistry() : bool {
        if($this->type=="ministry"){
        return true;
        }
        return false;
    }
    public function isBusiness() : bool {
        if($this->type=="business"){
            return true;
            }
            return false;
    }
    public function getAngestellte() : array|false {
        try{
            $getAngestellte = $this->db->prepare(
        'SELECT id, real_name, salary, position, attendance from user where organization = :pid 
		ORDER BY 
        CASE WHEN 
		id = (SELECT owner_id from user WHERE id = :pid LIMIT 1)
		THEN 0 
        ELSE 1
		END ASC,
        id DESC ;'    
            );
            $getAngestellte->execute([':pid'=>$this->id]);
            $rawArray = (array) $getAngestellte->fetchAll(PDO::FETCH_ASSOC);
            //print_r($rawArray);
            if(!empty($rawArray[0])){
            return $rawArray;
            }
        }
        catch(PDOException $e){
            echo "Datenbank Fehler: " . $e->getMessage();
            $this->logger->errorLog($this->id, "Datenbank Fehler: Organzation; Function:  getAngestellte" ,$e->getMessage());
        }
        return false;
    }


}