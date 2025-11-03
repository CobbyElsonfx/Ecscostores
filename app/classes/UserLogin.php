<?php

#require_once '../vendor/autoload.php';

namespace App\classes;

use App\classes\Database;
use App\classes\Session;
class UserLogin
{
    public static function roleCheck($username, $pass){
        $sql = "SELECT * FROM `users` WHERE `username` = ? AND `password` = ? AND `role` = 0";
        $result = Database::preparedQuery($sql, [$username, $pass], 'ss');
        
        if($result['success'] && !empty($result['data'])){
            return true;
        } else {
            return false;
        }
    }
    public static function userCheck($data)
    {
        session_start();
        $username = $data['username'];
        $pass = $data['password'];
        $keep = isset($data['keep']) ? $data['keep'] : '';
        
        $sql = "SELECT * FROM `users` WHERE `username` = ? AND `password` = ?";
        $result = Database::preparedQuery($sql, [$username, $pass], 'ss');
        
        if($result['success']){
            if(!empty($result['data'])){
                $user_data = $result['data'][0];
                if($user_data['role'] == 0){
                    $error_text = 'Your Account Are Blocked !!';
                    return $error_text;
                }
                $usr = $user_data['username'];
                $_SESSION['login-success'] = true;
                $_SESSION['username'] = $usr;
            
                header('location:index.php');
            } else {
                $error_text = 'Invalid Username or Password ';
                return $error_text;
            }
        } else {
            error_log("SQL problem in userCheck: " . $result['error']);
            return 'Database error occurred. Please try again.';
        }
    }
    public static function countActiveUser(){
        $sql = "SELECT COUNT(*) as count FROM `users` WHERE role != 0";
        $result = Database::preparedQuery($sql);
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'];
        } else {
            return false;
        }
    }
    public static function loginUserData($username){
        $sql = "SELECT * FROM `users` WHERE `username` = ?";
        $result = Database::preparedQuery($sql, [$username], 's');
        
        if($result['success'] && !empty($result['data'])){
            return $result['data'][0];
        } else {
            return false;
        }
    }
    public static function doubleUser($usr){
        $sql = "SELECT COUNT(*) as count FROM `users` WHERE `username` = ?";
        $result = Database::preparedQuery($sql, [$usr], 's');
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'] == 0;
        } else {
            return false;
        }
    }
    
    public static function doubleEmail($email){
        $sql = "SELECT COUNT(*) as count FROM `users` WHERE `email` = ?";
        $result = Database::preparedQuery($sql, [$email], 's');
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'] == 0;
        } else {
            return false;
        }
    }
    public  static  function passwordCheck($pass,$conpass){
        if($pass === $conpass){
            return true;
        }else{
            return false;
        }
    }

    public function addUser($data){
        $username = $data['user_name'];
        $email = $data['email'];
        $pass = $data['password'];
        $conpass = $data['conpassword'];
        $role = $data['status'];
        
        if(!$this->doubleUser($username)){
            $err_txt = "User exists!";
            return $err_txt;
        }
        
        if(!$this->passwordCheck($pass, $conpass)){
            $err_txt = "Password Doesn't match!";
            return $err_txt;
        }
        
        if(!$this->doubleEmail($email)){
            $err_txt = "Email exists!";
            return $err_txt;
        }
        
        $sql = "INSERT INTO `users`(`username`,`email`,`password`,`role`) VALUES (?, ?, ?, ?)";
        $result = Database::preparedQuery($sql, [$username, $email, $pass, $role], 'sssi');
        
        if($result['success']){
            $suc_txt = "User added Successfully!";
            return $suc_txt;
        } else {
            error_log("Error adding user: " . $result['error']);
            return "Database error occurred. Please try again.";
        }
    }
    public function updateUser($data){
        $fname = $data['fname'];
        $lname = $data['lname'];
        $bio = $data['bio'];
        $email = $data['email'];
        $username = $data['username'];
        $id = $data['id'];

        if($_FILES['image']['name'] == NULL){
            $sql = "UPDATE `users` SET `fname` = '$fname',`lname`='$lname',`username` = '$username',`email`='$email',`bio`= '$bio' WHERE `id` = $id";
        }else{
            $image = $_FILES['image']['name'];
            $img_ext = pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION);
            $image = rand(1,888888). '.' .$img_ext;
            $ext =  $this->imageChecker($img_ext);
            if($ext == false){
                Session::set('extError',"Image should be png");
                header('location:editprofile.php');
                return;
            }
            $sql = "UPDATE `users` SET `fname` = '$fname',`lname`='$lname',`username` = '$username',`email`='$email',`image` = '$image',`bio`= '$bio' WHERE `id` = '$id'";
            $upload = '../uploads/' . $image;
            move_uploaded_file($_FILES['image']['tmp_name'],$upload);
            $path=  $this->findSingleImage($id);
            $dltImg = '../uploads/'. $path;
            unlink($dltImg);
        }
        $result = mysqli_query(Database::db(),$sql);
        if($result){
          Session::set('successUserUpdate',"Update Successfully!");
            return ;
        }else{
            Session::set('failUserUpdate',"Update Not Successfully!");
            return ;
        }

    }
    public static function allUser(){
        $sql = "SELECT * FROM `users` ORDER BY id DESC";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }

    //Unblock
    public static function userUnblock($id){
        $sql = "UPDATE `users` SET `role` = '2' WHERE `users`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    
    //Block
    public static function userBlock($id){
        $sql = "UPDATE `users` SET `role` = '0' WHERE `users`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    
    //Make Admin
    public static function makeAdmin($id){
        $sql = "UPDATE `users` SET `role` = '1' WHERE `users`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    
    public static function deleteUser($id){
        $sql = "DELETE FROM `users` WHERE `id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            $dltTxt = "Successfully Delete!!";
            return $dltTxt;
        } else {
            $dltTxt = "Not Delete";
            return $dltTxt;
        }
    }
    public  static  function imageChecker($ext){
        if($ext == 'jpg' || $ext == 'jpeg' || $ext == 'png' || $ext == 'PNG' || $ext == 'JPG' || $ext == 'JPEG'){
            return true;
        }else{
            return false;
        }
    }
    public static function findSingleImage($id){
        $sql = "SELECT `image` FROM `users` WHERE `id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            if(empty($result['data'])){
                return true;
            }
            $path = $result['data'][0]['image'];
            return $path;
        } else {
            return false;
        }
    }
}