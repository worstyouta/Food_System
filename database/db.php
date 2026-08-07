<?php
$host = "localhost";
$user = "root";
$pass = "adm@12345";
$db   = "food_system";

$conn = new mysqli($host,$user,$pass,$db);

if($conn->connect_error){
    die("Connection Failed");
}
?>