<?php
require_once 'db_con.php';
date_default_timezone_set('Europe/Berlin');
class Logger{
    /*
        //Log typen
        - Transaction log  sqlite = 'transaction' (Log for history of transfers for the useres) -> bei jedem SQL transactions log wird zusätzlich unabhänig ein praivate log gespeicher, für zusätzliche dokumenation
        - Private Log       (General log for devs)
        
        //user action types
        -login
        -logout
        -sent/recievd money
        -chaged job (fired/applied)
        -changed salary



    */
    
    private $db;
    private $logging;
    function __construct(){
        $this->db= Db_con::getDb();
        $this->logging = false;
    }
    public function logTransaction(int $amount,int $empfaenger,int $user_id,String $vwdz){
    $para =[
        ':transfer_type' => "Transfer Log",
        ':amount' => $amount,
        ':absender_id' => $user_id,
        ":empfaenger_id" => $empfaenger,
    ];
    //Wichtig! typ des logs = transaction
    $this->sendLog("transaction",$para);
    //pravate log zusätzlich
    $para =[
        'user' => $user_id,
        'value' => $amount,
        'vwdz' => $vwdz,
        "empfaenger_id" => $empfaenger,
    ];

    $this->sendLog("transfers", $para);
    }

    //logic
    public function privateLog(int $userId,$activity,$value){
        $para =[
            'activity' => $activity,
            'value' => $value,
            "user" => $userId,
        ];
        $this->sendLog("activity",$para);
    }
    public function errorLog(int $userId,$activity,$value){
        $para =[
            'activity' => $activity,
            'value' => $value,
            "user" => $userId,
        ];
        $this->sendLog("error",$para);
    }


    private function sendLog(String $log_type,array $para){
        

        //                                                  PRIVATE LOGS
        //private log = user acctivity 
        
        match ($log_type){
            'activity' => $logEntry = "[". date('Y-m-d H:i:s') . "]" . " User: " . $para['user'] . "; Activity: " . $para['activity'] . "; Value: " . $para['value']. ";" . PHP_EOL,
            'error' => $logEntry = "[". date('Y-m-d H:i:s') . "]" . " User: " . $para['user'] . "; Activity: " . $para['activity'] . "; Value: " . $para['value']. ";" . PHP_EOL ,
            'transfers' => $logEntry = "[". date('Y-m-d H:i:s') . "]" ." By: " . $para['user']. "; To: " . $para['empfaenger_id']. "; Amount: ". $para['value']  . " VWDZ: ".  $para['vwdz'] . PHP_EOL,
            default => $logEntry = 'NULL'
        };
        if($log_type!="transaction"){file_put_contents(__DIR__ .'/../logs/'. $log_type .'.log', $logEntry, FILE_APPEND | LOCK_EX);
        }


        
        /*
                                            DB VERBINDUNG LOGS
        */
        try{
        if(!$this->logging&&!$this->db->inTransaction()&& $log_type =="transaction"){
            $this->db->beginTransaction();
            $this->logging = true;
            }
        // log tranascion SQL
        if($log_type =='transaction'){
        $log_payload = $this->db->prepare("
        INSERT INTO transaction_log (amount, empfaenger_id, absender_id, type_of_transfer) 
        VALUES (:amount, :empfaenger_id, :absender_id, :transfer_type);
        "
    
        );
        

        //andere fälle comming soon maby

        //data loadiong
        if(isset($log_payload)){
        $log_payload->execute($para);
        }
        }
    }
    catch(PDOException $e) {

        echo "Datenbank Fehler: " . $e->getMessage();
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    } 
    }
    //
    public function save_log(){
            if($this->logging){
                $this->db->commit();
                $this->logging = false;
            }
    }


}