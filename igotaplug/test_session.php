<?php
session_start();
echo json_encode([
    'session_id' => session_id(),
    'user_id' => $_SESSION['user_id'] ?? 'NOT SET',
    'user_role' => $_SESSION['user_role'] ?? 'NOT SET',
    'all_session' => $_SESSION
]);