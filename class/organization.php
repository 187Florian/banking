<?php
require_once "log.php";
require_once 'user.php';
class Organization extends User
{
    private $owner;
    private $db;
    protected function __construct($pId)
    {
        parent::__construct($pId);
        $this->db = $this->getDb();
        $this->logger = new Logger();
    }

    // Angestllten Optionen
    public function hire(int $pUserID): bool
    {
        if (!$this->testIfUserIsEmployed($pUserID)) {
            $hire = $this->db->prepare('UPDATE user SET organization = :pThisOrga WHERE id = :pTargetetUser;');
            $hire->execute([':pThisOrga' => $this->id, ":pTargetetUser" => $pUserID]);
            if ($hire->rowCount() == 1) {
                return true;
            }
        }
        return false;
    }
    public function fire(int $pUserID): bool
    {
        //abruch wenn er der boss ist
        if ($this->getOwner() == $pUserID) {
            return false;
        }


        if ($this->getOrganization($pUserID) == $this->id) {
            $fire = $this->db->prepare('UPDATE user SET organization = null WHERE id = :pTargetetUser;');
            $fire->execute([":pTargetetUser" => $pUserID]);
            if ($fire->rowCount() == 1) {
                return true;
            }
        }
        return false;
    }
    public function changeOwner(int $newOwnerId): bool{
        if($this->getOwner()!==$newOwnerId && $this->testIfUserIsEmployed($newOwnerId)){
            try {
                $SQLpayloadChangeOwner = $this->db->prepare('UPDATE user SET owner_id = :pNewOwnerId WHERE id = :pOrgaId AND type != "user";');
                $SQLpayloadChangeOwner->execute([':pNewOwnerId'=> $newOwnerId, ':pOrgaId'=>$this->id]);
                if($SQLpayloadChangeOwner->rowCount()==1){
                    return true;
                }

            } catch (PDOException $e) {
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: Organization; Function:  changeOwner; ", $e->getMessage());
            }
        }
        return false;
    }
    public function changeSalary(int $pUserId, int $newSallary): bool{
        if($this->testIfUserIsEmployed($pUserId) && $this->getType($pUserId)=="user"){
            try {
                $SQLpayload = $this->db->prepare('UPDATE user SET salary = :pSalary where id = :pUserId and organization = :pOrgaId');
                $SQLpayload->execute([':pSalary'=> $newSallary, ':pOrgaId'=>$this->id, ':pUserId' => $pUserId]);
                if($SQLpayload->rowCount()==1){
                    return true;
                }

            } catch (PDOException $e) {
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: Organization; Function:  changeSalary; ", $e->getMessage());
            }
        }
        return false;
    }






    //getter // setter // infofunktionen
    public function testIfUserIsEmployed($pId): bool
    {
        if ($pId == $this->id) {
            return false;
        }

        try {
            $testForUserIsEmployed = $this->db->prepare("SELECT EXISTS(SELECT 1 FROM user WHERE id = :pUserId AND organization = :pOrgaId);");
            $testForUserIsEmployed->execute([':pUserId' => $pId, ':pOrgaId' => $this->id]);
            return (bool) $testForUserIsEmployed->fetchColumn();
        } catch (PDOException $e) {
            echo "Datenbank Fehler: " . $e->getMessage();
            $this->logger->errorLog($this->id, "Datenbank Fehler: Organization; Function:  testIfUserIsEmployed; ", $e->getMessage());
        }
        return false;
    }
    public function getOwner(): int|false
    {
        try {
            $dbRequest = $this->db->prepare("SELECT owner_id FROM user where id = :pId;");
            $dbRequest->execute([':pId' => $this->id]);
            $resultID = $dbRequest->fetch(PDO::FETCH_ASSOC);


            if (!empty($resultID['owner_id'])) {
                return (int) $resultID['owner_id'];
            }
        } catch (PDOException $e) {
            echo "Datenbank Fehler: " . $e->getMessage();
            $this->logger->errorLog($this->id, "Datenbank Fehler: Organization; Function:  getOwner; ", $e->getMessage());
        }
        return false;
    }

    public function getDescription(): String
    {
        if ($this->testForUser($this->id)) {
            try {
                $descriptionSQLpayload = $this->db->prepare(
                    "SELECT description
                    FROM user
                    WHERE id = :pId;"
                );
                $descriptionSQLpayload->execute([':pId' => $this->id]);
                $resultDesc = $descriptionSQLpayload->fetch(PDO::FETCH_ASSOC);
                return (string) $resultDesc['description'];
            } catch (PDOException $e) {
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getDescription", $e->getMessage());
            }
        }
        return "";
    }
    public function isMinistry(): bool
    {
        if ($this->type == "ministry") {
            return true;
        }
        return false;
    }
    public function isBusiness(): bool
    {
        if ($this->type == "business") {
            return true;
        }
        return false;
    }
    public function getAngestellte(): array|false
    {
        try {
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
            $getAngestellte->execute([':pid' => $this->id]);
            $rawArray = (array) $getAngestellte->fetchAll(PDO::FETCH_ASSOC);
            //print_r($rawArray);
            if (!empty($rawArray[0])) {
                return $rawArray;
            }
        } catch (PDOException $e) {
            echo "Datenbank Fehler: " . $e->getMessage();
            $this->logger->errorLog($this->id, "Datenbank Fehler: Organzation; Function:  getAngestellte", $e->getMessage());
        }
        return false;
    }
}
