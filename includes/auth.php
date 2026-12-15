<?php
require_once __DIR__ . '/bootstrap.php';

// Une session n'est valable que tant que le compte existe encore.
if (isset($_SESSION['user_id'])) {
    $stmt = mysqli_prepare($conn, 'SELECT id, fullname, email, role FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $current_user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$current_user) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('login.php');
    }
    $_SESSION['user_name'] = $current_user['fullname'];
    $_SESSION['user_email'] = $current_user['email'];
    $_SESSION['user_role'] = $current_user['role'];
}
