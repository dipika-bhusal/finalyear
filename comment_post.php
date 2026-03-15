<?php
require_once 'includes/db_connect.php';

// Get the news ID from the URL
$news_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch the news article
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name 
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       WHERE n.id = ?");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();
$article = $result->fetch_assoc();

// If article not found, redirect to home
if (!$article) {
    header('Location: index.php');
    exit();
}

include 'includes/header.php';

session_start();

function validate($data)
{
    if (empty($data['username'])) {
        $_SESSION['errors']['username'] = "User name is required";
        
    }
    elseif (!preg_match("/^[a-zA-Z\s]+$/", $data['username'])) {
        $_SESSION['errors']['username'] = "Only String character required";
    }
    if (empty($data['email'])) {
        $_SESSION['errors']['email'] = "Email is required";
    }
    elseif (!filter_var($data['email'],FILTER_VALIDATE_EMAIL)) {
       $_SESSION['errors']['email'] = "Email Format is incorrect"; 
    }
    
    if (empty($data['comment'])) {
        $_SESSION['errors']['comment'] = "Comment is required";
    }
    
    if(isset($_SESSION['errors']))
    {
        return true;
    }
    else{
        return false;
    }
   
}




if (isset($_POST['news_comment']))
{

    $data = $_POST;
    $error = validate($data);

    $name = $_POST['username'];
    $email = $_POST['email'];
    $comment = $_POST['comment'];

    if ($error == false) {
    $qry = "insert into comments(username,email,comment,is_approve,news_id,created_at,updated_at) values('".$name."','".$email."','".$comment."',1,'".$news_id."',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)";
    $result=$conn->query($qry);
    include 'includes/db_close.php';

    if($result==true)
    {
        $response = [
            'status' => 'success',
            'message' => 'Your Comment Posted Successfully',
        ];
        
        
        $_SESSION['alert'] = $response;
        echo
        "<script>
            window.location='content.php?id=".$news_id."';
        </script>       
        ";
        }
    }
    else
    {

        $_SESSION['old_data']=$data;
        $response = [
            'status' => 'error',
            'message' => 'Opps! Something Went Wrong',
        ];
        $_SESSION['alert'] = $response;
        echo
        "<script>
            window.location='content.php?id=".$news_id."';
        </script>       
        ";
    }
    
}

session_write_close();
?>