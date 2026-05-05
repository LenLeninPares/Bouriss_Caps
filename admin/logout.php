<?php
session_start();
session_destroy();
header('Location: /scms/admin/login.php');
exit;
