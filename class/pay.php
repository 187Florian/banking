<?php
require_once('organization.php');
class Pay{
private Organization $organization;  
public function __construct(Organization $pOrganization){
$this->organization=$pOrganization;
    }
    public function payOneUser(int $userId): bool{
        //arbeitet er da? && hat der betrieb das geld?
            if($this->organization->testIfUserIsEmployed($userId)  &&  $this->organization->getGeld()>= $this->organization->getSalary($userId)){
                if($this->organization->fullTransfer($this->organization->getSalary($userId),$userId,"Eine Gehaltsüberweisung, ". $this->organization->getSalary($userId). "€" . "Möglicherweise ". $this->organization->getSteuern() * 100 ."€")){
                return true;
                }
            }
        return false;
}
}