<?php

namespace App\classes;

use App\classes\Database;
use App\classes\Session;

class Category
{
    public static function addCategory($data){
        $catName = $data['category_name'];
        $status = $data['status'];
        $admin = $_SESSION['username'];
        
        $sql = "INSERT INTO `categories`(`category_name`, `status`,`admin_name`) VALUES (?, ?, ?)";
        $result = Database::preparedQuery($sql, [$catName, $status, $admin], 'sis');
        
        if($result['success']){
            $txt = "Category Save successfully!";
            return $txt;
        } else {
            error_log("Failed to add category: " . $result['error']);
            $txt = "Category Not Save. Please try again.";
            return $txt;
        }
    }
    public static function showAllCategory(){
        $sql = "SELECT * FROM `categories` ORDER BY id DESC";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
    
    public static function showLimitCategory(){
        $sql = "SELECT * FROM `categories` ORDER BY id DESC LIMIT 1,5";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
    public static function countCategoryPost($id){
        $sql = "SELECT COUNT(*) as count FROM blog WHERE cat_id = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'];
        } else {
            return false;
        }
    }
    
    public static function countCategory(){
        $sql = "SELECT COUNT(*) as count FROM `categories`";
        $result = Database::preparedQuery($sql);
        
        if($result['success'] && !empty($result['data'])){
            return (int)$result['data'][0]['count'];
        } else {
            return false;
        }
    }
    public static function inactiveCategory($id){
        $sql = "UPDATE `categories` SET `status` = '0' WHERE `categories`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }
    
    public static function activeCategory($id){
        $sql = "UPDATE `categories` SET `status` = '1' WHERE `categories`.`id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return true;
        } else {
            return false;
        }
    }

    public static function updateCategory($data){
        $id = $data['id'];
        $catName = $data['catName'];
        $admin = Session::get('username');
        
        $sql = "UPDATE `categories` SET `category_name`= ?, `admin_name` = ? WHERE `id` = ?";
        $result = Database::preparedQuery($sql, [$catName, $admin, $id], 'ssi');
        
        if($result['success']){
            $uptxt = "Category Updated Successfully!";
            return $uptxt;
        } else {
            error_log("Failed to update category: " . $result['error']);
            $uptxt = "Category Not Update. Please try again.";
            return $uptxt;
        }
    }

    public static function deleteCategory($id){
        $sql = "DELETE FROM `categories` WHERE `id` = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            $dltTxt = "Successfully Delete!!";
            return $dltTxt;
        } else {
            error_log("Failed to delete category: " . $result['error']);
            $dltTxt = "Not Delete. Please try again.";
            return $dltTxt;
        }
    }
    
    public static function activeCategories(){
        $sql = "SELECT * FROM `categories` WHERE `status` = 1 ORDER BY id DESC";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
}