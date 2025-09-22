<?php
$password_anda = "admin123"; // Ganti dengan password yang Anda inginkan
$password_hash = password_hash($password_anda, PASSWORD_DEFAULT);
echo $password_hash;
?>