<?php
require_once __DIR__ . '/includes/functions.php';
header('Location: ' . (current_user() ? 'news_list.php' : 'login.php'));
exit;
