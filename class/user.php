<?php
require_once 'tool.php';
require_once 'db_con.php';
require_once 'log.php';
class User{
protected readonly int $id;
private PDO $db;
protected Logger $logger;
protected readonly String $type;
protected readonly float $steuern;
function __construct(int $pId){
$this->db= Db_con::getDb();
$this->logger = new Logger();
$this->id = $pId;
$this->type = $this->getType($pId);
$this->steuern = 0.2;
}

/*
    id: 1...* User/ ministry / business
    id: -1 temp test id
    id 0 admin pobably
*/

public function changePassword($newPassword){
try{
    $pwChange = $this->db->prepare("
    UPDATE user SET pwHash = :newPw WHERE id = :pid;
    ");
    $pwChange->execute([':newPw' => password_hash($newPassword,PASSWORD_DEFAULT),':pid'=> $this->id]);
    if($pwChange->rowCount()==1){
        
        $this->logger->privateLog($this->id,"Changed PW", "NONE");
        return true;
    }
    return false;
}
catch(PDOException $e) {
        echo "Datenbank Fehler: " . $e->getMessage();
        $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function: changePassword" ,$e->getMessage());
        return false;
}
}

public function testForUser($id): bool{
try{
    $testForUser = $this->db->prepare("SELECT EXISTS(SELECT 1 FROM user WHERE id = :id);");
    $testForUser->execute([':id'=>$id]);
    $result = (bool) $testForUser->fetchColumn();
    return $result;
}
catch(PDOException $e) {
    echo "Datenbank Fehler: " . $e->getMessage();
    $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  testForUser" ,$e->getMessage());
    return false;

}
}
public static function newUser(String $name,String $pw,String $userType, String $echter_name): bool{
    $Templogger= new Logger();
    try{
        $tempUser = new user(-1);
        
        //test if already an user with this email
        $bereinigterName = $name; 
        //!!!! Fehlend noch test valider name!  
        $nameOk= true;
        
        $testAnfrageName = $tempUser->db->prepare("SELECT EXISTS(SELECT 1 FROM user WHERE name = :pName);");
        $testAnfrageName->execute(['pName'=>$bereinigterName]);
        $result = (bool) $testAnfrageName->fetchColumn();


        if(!$result&&$nameOk){  
        $createNewUserSQL = $tempUser->db->prepare(
        "INSERT INTO user ('name','pwHash','type', 'real_name')
        VALUES (:pname,:pwHash,:pType,:pechter_name);");
        $createNewUserSQL->execute([':pname'=>$bereinigterName,':pwHash'=>password_hash($pw,PASSWORD_DEFAULT),':pType'=>$userType,':pechter_name'=>$echter_name]);
        $Templogger->privateLog($bereinigterName,"new Account","Account Type: " . $userType);
        return true;
        }
        
        return false;
        }
    catch(PDOException $e){
        echo "Datenbank Fehler: " . $e->getMessage();
        $Templogger->errorLog(-1, "Datenbank Fehler: User; Function:  newUser" ,$e->getMessage());
        return false;
    }

}
public function getGeld(): float{
    if($this->testForUser($this->id)){
    try{
        $geldSQLpayload = $this->db->prepare(
            "SELECT geld
            FROM user
            WHERE id = :pId;");
        $geldSQLpayload->execute([':pId' => $this->id]);
        $resultGeld = $geldSQLpayload->fetch(PDO::FETCH_ASSOC);
        return (int) $resultGeld['geld'];
    }
    catch(PDOException $e){
        echo "Datenbank Fehler: " . $e->getMessage();
        $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getGeld" ,$e->getMessage());
        return 0;
    }
}
return 0;
}
public function fullTransfer(int $amount, int $empfaengerId, String $VWDZ): bool{
//kein selber geld übnerweisen! und betrag >0
    if($this->getId()==$empfaengerId || $amount<=0 || $this->getGeld()<$amount){
    return false;
}





//kurzer test ob er genug hat
    //erst seuern ans Steurkonto senden 1 , auf 2 Nachkommerstellen
    $steuernAmount = round($amount * $this->steuern,2);
    //Staatskonto = 1 

    //Startt überweisung
    $this->db->beginTransaction();
    if($this->ueberweisung($steuernAmount,1,"Steuern für: " . $VWDZ)){
        //richtigeUeberweisung
       $netto = $amount - $steuernAmount;
       if($this->ueberweisung($netto,$empfaengerId,$VWDZ)){
        //wen alles geklappt hat:
        if($this->db->inTransaction()){
            $this->db->commit();
            return true;
        }

       }
    }

    if ($this->db->inTransaction()) {
        $this->db->rollBack();
    }
return false;
}
private function ueberweisung(float $amount, int $empfaengerId, String $VWDZ): bool{
    try{//rollback funtion mit begint transk. in parrent function

        //1. absender
        $geldChange = $this->db->prepare("UPDATE user
        SET geld = geld - :pAmount
        WHERE id = :pid
        AND geld >= :pAmount;
        ");
        $geldChange->execute([':pAmount' => $amount,':pid'=> $this->id]);

        //2. empfänger
        if($geldChange->rowCount()==1){
            //fals das abuchen erfolgreich war
            $empaengerGeld = $this->db->prepare(
            "UPDATE user
            SET geld = geld + :pAmountEmpfaenger
            WHERE id = :pid"
            );
            $empaengerGeld->execute([':pAmountEmpfaenger' => $amount,':pid'=> $empfaengerId]);
            if($empaengerGeld->rowCount() !== 1) {
                //beim geld senden gab es einen fehler!
                $this->db->rollBack();
                $this->logger->errorLog($this->id, "Function: Transaktion" ,"Fehler beim Geld drauf tuen (STEP 2) -User does not exist?");
                return false;
            }    
        }
        else{
            $this->db->rollBack(); 
            //Fehler error log 
            $this->logger->errorLog($this->id, "Function: Transaktion" ,"Fehler beim Geld abziehen (STEP 1) -User does not exist?");
            return false;
            
        }
        //wenn alles geklappt hat, log wird geschrieben!
        $this->logger->logTransaction($amount,$empfaengerId,$this->id,$VWDZ);
        return true;
         // speichern allem (GELD + log)
        //änmderung permanent schreiben-> in gesld shcken


        //Fehler error log-> geld senden
    }
    catch(PDOException $e) {
        // fals mitten in der transaktion:
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
        //Fehler error log
        $this->logger->errorLog($this->id, "Datenbank Fehler: Function: Transaktion" ,$e->getMessage());
    }

    return false;
}
public final function getType(int $pid ): String|false {
    try{
$dbRequest = $this->db->prepare("SELECT type FROM user WHERE id=:pId;");
$dbRequest->execute([':pId'=>$pid]);
$resultType = $dbRequest->fetch(PDO::FETCH_ASSOC);
if(empty($resultType['type'])){
    return false;
}
$AccTyp= match($resultType['type']){
    "user" => (String) "user",
    "business" => (String) "business",
    default => null
};



return (String) $AccTyp;
    }catch(PDOException $e){
        echo "Datenbank Fehler: " . $e->getMessage();
        $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getType" ,$e->getMessage());
        return 0;
    }
}
public function getRealName($pid) : String|false {
    try{
        $dbRequest = $this->db->prepare("SELECT real_name FROM user WHERE id=:pId;");
        $dbRequest->execute([':pId'=>$pid]);
        $resultname = $dbRequest->fetch(PDO::FETCH_ASSOC);
        
        
        if(!empty($resultname['real_name'])){ 
        return (String) $resultname['real_name'];
        }
        return false;
            }catch(PDOException $e){
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getRealName" ,$e->getMessage());
                return false;
            }
}
public function getOrganization($pid) : int|false {
    try{
        $dbRequest = $this->db->prepare("SELECT organization FROM user WHERE id=:pId;");
        $dbRequest->execute([':pId'=>$pid]);
        $resultname = $dbRequest->fetch(PDO::FETCH_ASSOC);
    
        if(!empty($resultname['organization'])){ 
        return (int) $resultname['organization'];
        }
            }catch(PDOException $e){
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getOrganization" ,$e->getMessage());
            }
    return false;
}
public function getSalary($pid) : int|false {
    try{
        $dbRequest = $this->db->prepare("SELECT salary FROM user WHERE id=:pId;");
        $dbRequest->execute([':pId'=>$pid]);
        $resultname = $dbRequest->fetch(PDO::FETCH_ASSOC);
    
        if(!empty($resultname['salary'])){ 
        return (int) $resultname['salary'];
        }
            }catch(PDOException $e){
                echo "Datenbank Fehler: " . $e->getMessage();
                $this->logger->errorLog($this->id, "Datenbank Fehler: User; Function:  getSalary" ,$e->getMessage());
            }
    return false;
}

public function getId(): int {
    return $this->id;
}
public function getSteuern(): float {
    return $this->steuern;
}
protected function getDb():PDO|null  {
    try{
    return $this->db;
    }
    catch(PDOException $e){
        echo "Datenbank Fehler: " . $e->getMessage();
        $this->logger->errorLog($this->id, "Datenbank Fehler: DB Pull" ,$e->getMessage());
        return null;
    }
}
public function getTransaction(): array|false {
try{
    $getTransact = $this->db->prepare('SELECT * FROM transaction_log WHERE empfaenger_id = :pid or absender_id = :pid  ORDER BY id DESC LIMIT 5;');
    $getTransact->execute([':pid'=>$this->id]);
    $rawArray = $getTransact->fetchAll(PDO::FETCH_ASSOC);
    //print_r($rawArray);
    if(!empty($rawArray[0])){
    return $rawArray;
    }
}
catch(PDOException $e){
        echo "Datenbank Fehler: " . $e->getMessage();
        $this->logger->errorLog($this->id, "Datenbank Fehler: getTransaction" ,$e->getMessage());
}
return false;
}


}