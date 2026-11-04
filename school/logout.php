<?php
session_start();
unset($_SESSION['staff_id']);
unset($_SESSION['staff_name']);
unset($_SESSION['staff_role']);
unset($_SESSION['school_id']);
unset($_SESSION['school_code']);
header("Location: login.php");
exit;
?>
