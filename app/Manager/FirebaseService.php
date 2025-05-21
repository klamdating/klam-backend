<?php
namespace App\Manager;

use Exception;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Auth;
use Kreait\Firebase\Database;
use Kreait\Firebase\Exception\Auth\EmailExists as FirebaseEmailExists;
use stdClass;

class FirebaseService
{
    protected Auth $auth;
    protected Database $database;

    protected string $msg;
    protected int $status;
    protected stdClass $data;

    public function __construct()
    {
        // Initialize the Firebase app only if needed.
        try {
            $factory = (new Factory)
                ->withServiceAccount(public_path('agapi-mou-1628240410293-firebase-adminsdk-dfexz-f4d8c8a514.json'))
                ->withDatabaseUri("https://agapi-mou-1628240410293-default-rtdb.firebaseio.com/");

            $firebase = $factory->create();

            $this->auth = $firebase->getAuth();
            $this->database = $firebase->getDatabase();

            $this->msg = "Initialized successfully.";
            $this->status = 200;
        } catch (Exception $e) {
            $this->msg = "Firebase initialization failed: " . $e->getMessage();
            $this->status = 500;
        }

        $this->data = new stdClass();
    }

    /**
     * Verify password against Firebase by trying to create user or get user by email.
     *
     * @param string $email
     * @return \Illuminate\Http\JsonResponse
     */
    public function verifyPassword(string $email)
    {
        try {
            $fullEmail = $email . '@agapimou.com';

            // Try to create user - if exists, catch and fetch instead
            $user = $this->auth->createUserWithEmailAndPassword($fullEmail, 'Octal@321');

            $this->status = 200;
            $this->msg = "User created successfully.";
            $this->data = (object)['uid' => $user->uid];
        } catch (FirebaseEmailExists $e) {
            $user = $this->auth->getUserByEmail($fullEmail);
            $this->status = 200;
            $this->msg = "User already exists, fetched successfully.";
            $this->data = (object)['uid' => $user->uid];
        } catch (Exception $e) {
            $this->status = 401;
            $this->msg = "Error verifying user: " . $e->getMessage();
            $this->data = new stdClass();
        }

        return response()->json([
            'status' => $this->status,
            'msg' => $this->msg,
            'data' => $this->data,
        ]);
    }

    /**
     * Get user by email.
     *
     * @param string $email
     * @return \Kreait\Firebase\Auth\UserRecord|null
     */
    public function getUser(string $email)
    {
        try {
            return $this->auth->getUserByEmail($email . 'user@agapimou.com');
        } catch (Exception $e) {
            logger()->error("Firebase getUser error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get user data from realtime database by UID.
     *
     * @param string $uid
     * @return array|null
     */
    public function getUserByUid(string $uid)
    {
        try {
            return $this->database->getReference('users/' . $uid)->getValue();
        } catch (Exception $e) {
            logger()->error("Firebase getUserByUid error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update or create data row in Firebase realtime database.
     *
     * @param string $uid
     * @param array $data
     * @return bool
     */
    public function createRow(string $uid, array $data): bool
    {
        try {
            $this->database->getReference($uid)->update($data);
            return true;
        } catch (Exception $e) {
            logger()->error("Firebase createRow error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove data from Firebase realtime database reference.
     *
     * @param string $ref
     * @return bool
     */
    public function removeData(string $ref): bool
    {
        try {
            $this->database->getReference($ref)->remove();
            return true;
        } catch (Exception $e) {
            logger()->error("Firebase removeData error: " . $e->getMessage());
            return false;
        }
    }
}
