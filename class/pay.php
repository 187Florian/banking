<?php
require_once('organization.php');
class Pay{
private Organization $organization;  
public function __construct(Organization $pOrganization){
$this->organization=$pOrganization;
    }
    public function payOneUser(int $userId): bool{
        //arbeitet er da?
            if($this->organization->testIfUserIsEmployed($userId)){


            }

        //get der betrieb das geld
    
}
}