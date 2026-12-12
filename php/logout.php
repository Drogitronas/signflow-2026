<?php
session_start();


$_SESSION = [];
session_unset();


session_destroy();


header("Location: ../Wanderer%20programa/wander.html");
exit;
?>
