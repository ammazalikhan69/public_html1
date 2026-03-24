<?php
session_start();
unset($_SESSION['admin_authenticated']);
header('Location: admin_login.php');
exit;
