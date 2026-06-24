<?php
require __DIR__ . '/config.php';

unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role']);

header('Location: index.php');
exit;
