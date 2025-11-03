<?php


namespace App\classes;
use App\classes\Database;
use App\classes\Session;

class Site
{
    public static function display(){
        $sql = "SELECT * FROM `site`";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
    public function updateSite($data){
        $footer = $data['footer-txt'];
        $title  = $data['title'];
        $post = $data['post'];

        if($_FILES['logo']['name'] == NULL){
            $sql = "UPDATE `site` SET `footer`=?,`title`=?,`postdisplay`=? WHERE `id` = 1";
            $result = Database::preparedQuery($sql, [$footer, $title, $post], 'sss');
            if($result['success']){
                Session::set('updatesite',"Update Successfully!");
                return;
            } else {
                error_log("Failed to update site: " . $result['error']);
                Session::set('extNotmatch',"Update failed. Please try again.");
                return;
            }
        }else{
            $image = $_FILES['logo']['name'];
            $img_ext = pathinfo($_FILES['logo']['name'],PATHINFO_EXTENSION);
            $image = 'logo'. '.' .$img_ext;
            $ext =  $this->imageChecker($img_ext);
            if($ext == false){
                Session::set('extNotmatch',"Logo should be png format !");
                return;
            }else{
                $sql = "UPDATE `site` SET `logo`=?,`footer`=?,`title`=?,`postdisplay`=? WHERE `id` = 1";
                $result = Database::preparedQuery($sql, [$image, $footer, $title, $post], 'ssss');
                if($result['success']){
                    $upload = '../uploads/' . $image;
                    move_uploaded_file($_FILES['logo']['tmp_name'],$upload);
                    Session::set('updatesite',"Update Successfully!");
                    return;
                } else {
                    error_log("Failed to update site with logo: " . $result['error']);
                    Session::set('extNotmatch',"Update failed. Please try again.");
                    return;
                }
            }
        }


    }
    public  static  function imageChecker($ext){
        if($ext == 'png' || $ext == 'PNG'){
            return true;
        }else{
            return false;
        }
    }
    public static function displaySocialLink(){
        $sql = "SELECT * FROM `social_links`";
        $result = Database::preparedQuery($sql);
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }

    public static function useSecretApi(){
        $id = 1; 
        $sql = "SELECT * FROM secret_urls WHERE id = ?";
        $result = Database::preparedQuery($sql, [$id], 'i');
        
        if($result['success']){
            return $result['data'];
        } else {
            return false;
        }
    }
    public static function updateSocialLink($data){
        $fb = $data['fb'];
        $tw = $data['tw'];
        $lin = $data['lin'];
        $ins = $data['ins'];
        $git = $data['git'];
        $flink = $data['footer-link'];
        $ftxt = $data['footer-txt'];
        
        $sql = "UPDATE `social_links` SET `facebook` = ?,`twitter` = ?,`instagram`=?,`linkedin` = ?,`github` = ?,`footerlink`= ?,`footertxt` = ? WHERE id = 1";
        $result = Database::preparedQuery($sql, [$fb, $tw, $ins, $lin, $git, $flink, $ftxt], 'sssssss');
        
        if($result['success']){
            Session::set('updatelink',"Update Successfully!");
            return;
        } else {
            error_log("Failed to update social links: " . $result['error']);
            Session::set('notupdatelink',"Update failed. Please try again.");
            return;
        }
    }

}