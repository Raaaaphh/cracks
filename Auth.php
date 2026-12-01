<?php

/**
 * Description of Auth
 *
 * @author 
 */
class Auth {
    use tSingleton;
    
    protected function __construct(){
        session_start();
    }
    
    public function subscribe($login, $pwd): bool {
        global $db;
        $q = 'insert into users(login, pwd, isadmin) values(:login, :pwd, 0)';
        $stmt = $db->prepare($q);
        $stmt->bindParam(':login', $login);
        $pwdHash = password_hash($pwd, PASSWORD_DEFAULT);
        $stmt->bindParam(':pwd', $pwdHash);
        try {
            $stmt->execute();
            return true;
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                return false; // login déjà utilisé
            }
            throw $exception;
        }
    }
    
    public function tryLog($login, $pwd): bool {
        global $db;
        $q = 'select * from users where login=:login';
        $stmt = $db->prepare($q);
        $stmt->bindParam(':login', $login);
        $stmt->execute();
        $found = $stmt->fetch(PDO::FETCH_ASSOC);
        if($found && password_verify($pwd, $found['pwd'])) {
            $this->log($found['id']);
            return true;
        } else {
            return false;
        }
    }
    
    public function log($id) {
        $_SESSION['userid'] = $id;
    }
    
    public function logoff() {
        $_SESSION['userid'] = null;
    }
    
    public function isLogged() {
        return !empty($_SESSION['userid']);
    }
    
    public function getSid() {
        return session_id();
    }
    
    public function getCodeFromLogin($login) {
        global $db;
        $q = 'select id, pwd from users where login=:login';
        $stmt = $db->prepare($q);
        $stmt->bindParam(':login', $login);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function resetPwd($id, $code, $newPwd) {
        global $db;
        $q = 'update users set pwd=:newPwd where id=:id and pwd=:code';
        $stmt = $db->prepare($q);
        $stmt->bindParam(':newPwd', password_hash($newPwd, PASSWORD_DEFAULT));
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':code', $code);
        $stmt->execute();
    }
}
