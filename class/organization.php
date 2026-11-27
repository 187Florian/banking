<?php
require_once "log.php";
require_once 'user.php';
class Organization extends User{
    private $owner;
    private $db;
    public function __construct($pId) {
        parent::__construct($pId);
        $this->db=$this->getDb();
        $this->logger = new Logger();
        $id = $this->getId();
    }
    
    


    //getter // setter
    private function getOwner($id){
    
    }
    public function getDescription(): String{
        
        return "descr.";
    }
    public function isMinistry() : bool {
        if($this->type=="ministry"){
        return true;
        }
        return false;
    }
    protected function isBusiness() : bool {
        if($this->type=="business"){
            return true;
            }
            return false;
    }


}