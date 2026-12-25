<?php
require_once __DIR__ . '/session_guard.php';
end_session();
header('Location: login.php');
exit;
