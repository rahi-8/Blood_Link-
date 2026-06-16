<?php
$pdo = new PDO("mysql:host=localhost;dbname=test1;charset=utf8", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
?>
