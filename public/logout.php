<?php
/**
 * ログアウト処理
 */

require_once __DIR__ . '/../includes/auth.php';

logoutUser();
header('Location: index.php');
exit;
