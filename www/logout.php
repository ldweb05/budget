<?php
session_name('budget_sid');
session_start();
$_SESSION = [];
session_destroy();

header("Location: login.php");
exit;
?>
