<?php

require_once __DIR__ . '/../../core/common/session.php';

class Audit_log
{
    private $pdo;
    private $userId;
    private $username;

    public function __construct(PDO $pdo, int $userID = null)
    {
        $this->pdo = $pdo;

        // Prefer the explicitly given user (e.g. while logging in), otherwise
        // fall back to the user of the current session.
        $resolvedUserId = $userID ?? currentUserId($pdo);

        if ($resolvedUserId !== null) {
            $this->userId = $resolvedUserId;

            $sql = "SELECT username FROM users WHERE id = :id";
            $query = $this->pdo->prepare($sql);
            $query->execute(['id' => $this->userId]);
            $user = $query->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $this->username = $user['username'];
            } else {
                throw new Exception("User not found.");
            }
        } else {
            if (function_exists('writeLog')) {
                writeLog("No authenticated user for the audit log entry.");
            }
            // commented this out because i cannot login because it throws exception
            // throw new Exception("User ID not found in cookies.");
        }
    }

    public function userLog($action)
    {
        try {
            $query = "INSERT INTO audit_log 
                    (user_id, username, action, time_and_date) 
                    VALUES 
                    (:user_id, :username, :action, NOW())";
            $stmt = $this->pdo->prepare($query);

            $stmt->execute([
                ':user_id' => $this->userId,
                ':username' => $this->username,
                ':action' => $action,
            ]);
            return true;
        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
            return false;
        }
    }
}
