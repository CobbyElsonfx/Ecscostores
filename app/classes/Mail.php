<?php


namespace App\classes;
use App\classes\Database;
use App\classes\Helper;
use App\classes\Session;

class Mail
{
    public  static  function sendMail($data){
        if(empty($data['name'])){
            Session::set('emptyName',"Name must use");
            return;
        }
        if(empty($data['email'])){
            Session::set('emptyEmail',"Email must use");
            return;
        }
        if(empty($data['phone'])){
            Session::set('emptyPhone',"Phone must use");
            return;
        }
        if(empty($data['subject'])){
            Session::set('emptySubject',"Sub must use");
            return;
        }
        if(empty($data['message'])){
            Session::set('emptyMsg',"Name must use");
            return;
        }
        else{
            $name = Helper::filter($data['name']);
            $email = $data['email'];
            $phone = $data['phone'];
            $sub = $data['subject'];
            $msg = Helper::filter($data['message']);
            
            $sql = "INSERT INTO `mails`(`name`, `email`, `subject`, `phone`, `message`, `status`) VALUES (?, ?, ?, ?, ?, '1')";
            $result = Database::preparedQuery($sql, [$name, $email, $sub, $phone, $msg], 'sssss');
            
            if($result['success']){
                Session::set('succesMail',"Mail sent successfully");
                $to = "mdshahinmije96@gmail.com";
                $subject = $sub;
                $txt = $msg;
                $headers = "From: $email" . "\r\n" .
                    "CC: $email";
               mail($to,$subject,$txt,$headers);
                return;
            } else {
                error_log("Failed to send mail: " . $result['error']);
                Session::set('failMail',"Mail not sent. Please try again.");
                return;
            }
        }
    }

    public static function showAllMail(){
        $sql = "SELECT * FROM `mails` WHERE status !=0 ORDER BY id DESC";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
    
    public static function showTrashMail(){
        $sql = "SELECT * FROM `mails` WHERE status = 0 ORDER BY id DESC";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }

    //COUNT ALL MAIL
    public static function countAllMail(){
        $sql = "SELECT COUNT(*) as count FROM `mails`";
        $result = Database::preparedQuery($sql);
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'];
        } else {
            return false;
        }
    }
    
    //COUNT ALL new mail
    public static function countNewMail(){
        $sql = "SELECT COUNT(*) as count FROM `mails` WHERE status = 1";
        $result = Database::preparedQuery($sql);
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'];
        } else {
            return false;
        }
    }
    
    //COUNT TRASH MAIL
    public static function countAllTrashMail(){
        $sql = "SELECT COUNT(*) as count FROM `mails` WHERE status = 0";
        $result = Database::preparedQuery($sql);
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'];
        } else {
            return false;
        }
    }
//SEEN MSG
    public static function seenMail($id){
        $sql = "UPDATE `mails` SET `status` = '2' WHERE `mails`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    
    //SEEN MSG
    public static function makeTrashMail($id){
        $sql = "UPDATE `mails` SET `status` = '0' WHERE `mails`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    
    //DELETE MAIL
    public static function deleteMail($id){
        $sql = "DELETE FROM `mails` WHERE `id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    //SINGLE MAIL
    public static function singleMail($id){
        $sql = "SELECT * FROM `mails` WHERE `id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            if(empty($result['data'])){
                return false;
            }
            return $result['data'][0];
        } else {
            return false;
        }
    }
    
    public static function saveReply($data){
        $id = $data['id'];
        $user = $_SESSION['username'];
        $rep = $data['reply'];
        $email = $data['email'];
        
        $sql = "INSERT INTO `replies`(`email_id`, `user`, `reply`) VALUES (?, ?, ?)";
        $result = Database::preparedQuery($sql, [$id, $user, $rep], 'iss');
        
        if($result['success']){
            Session::set('replysent',"Reply sent!!");
            mail($email,'reply',$rep);
            return;
        } else {
            error_log("Failed to save reply: " . $result['error']);
            Session::set('replynotsent',"Reply not sent. Please try again.");
            return;
        }
    }
    
    public static function displayNewMail(){
        $sql = "SELECT * FROM `mails` WHERE status = 1 ORDER BY id DESC";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
}