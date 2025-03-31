<?php
namespace App\Manager;

use Exception;
use Kreait\Firebase;
use Kreait\Firebase\Factory;
use Kreait\Firebase\ServiceAccount;
use Kreait\Firebase\Database;
use Kreait\Firebase\Exception\Auth\EmailExists as FirebaseEmailExists;
use \stdClass;

class FirebaseService
{
    /**
     * @var Firebase
     */
    protected $firebase;

    public function __construct()
    {
        /* $serviceAccount = ServiceAccount::fromJsonFile(public_path('agapi-mou-1628240410293-firebase-adminsdk-dfexz-f4d8c8a514.json'));
        $this->firebase = (new Factory)
            ->withServiceAccount($serviceAccount) 
            ->withDatabaseUri("https://agapi-mou-1628240410293-default-rtdb.firebaseio.com/")
            ->create(); */
        $this->msg = "Error in request.";
        $this->status = 405; 
        $this->data = new stdClass();
    }

    /**
     * Verify password agains firebase
     * @param $email
     * @param $password
     * @return bool|string
     */
    public function verifyPassword($email)
    {
       /*  try {
            $response     = $this->firebase->getAuth()->createUserWithEmailAndPassword($email."@agapimou.com","Octal@321");
            $this->status = 200;
            $this->msg    = "Success";
            $this->data   = $response->uid;
        } catch(FirebaseEmailExists $e) {
            $response     = $this->firebase->getAuth()->getUserByEmail($email.'@agapimou.com');
            $this->status = 200;
            $this->msg    = "Error login to firebase: Tried to create an already existent user";
            $this->data   = $response->uid;
        } catch(Exception $e) {
            $this->status = 401;
            $this->msg    = 'Error login to firebase: ' . $e->getMessage();
        } */
		
		
		$this->status = 200;
        $this->msg    = "Success";
        $this->data   = 1;
			
			
			
        return response()->json([
            'status' => $this->status,
            'msg'    => $this->msg,
            'data'   => $this->data
         ]);
    }

    public function getUser($email)
    {
        return $this->firebase->getAuth()->getUserByEmail($email.'user@agapimou.com');
    }

    public function getUserByUid($uid)
    {
        return $this->firebase->getDatabase()->getReference('users/'.$uid)->getValue();
    }

    public function createRow($uid,$data)
    {
         try {
            /* $database = $this->firebase->getDatabase();
            $database->getReference($uid)
            ->update($data); */
            return true;
        } catch(Exception $e) {
            logger()->error('Error login to firebase: ' . $e->getMessage());
        }
        return false;
    }

    /*public function removeUser($uid){
        $this->firebase->getAuth()->deleteUser($uid);
    }*/

    public function removeData($ref){
        try {
            $database = $this->firebase->getDatabase();
            $database->getReference($ref)->remove();
            return true;
        } catch(Exception $e) {
            logger()->error('Error login to firebase: ' . $e->getMessage());
        }
        return false;
    }

}