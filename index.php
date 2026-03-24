<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header('Location: home.php');
} else {
    header('Location: login.php');
}
exit;
