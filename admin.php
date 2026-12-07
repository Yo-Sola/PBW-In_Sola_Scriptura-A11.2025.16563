<?php 
session_start(); 

if (!isset($_SESSION['username'])) { 
	header("location:login.php"); 
}

echo "Selamat Datang ".$_SESSION['username'];
echo "<br><a href='logout.php'>Logout</a>";
?>