<?php
// 退出登录 - 校园反诈科普平台
// 作用：清空 session，跳回登录页

// 1. 启动会话
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. 清空所有 session 变量
$_SESSION = [];

// 3. 如果浏览器用 cookie 保存 session_id，也让它失效
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. 销毁会话
session_destroy();

// 5. 跳回登录页
header('Location: login.php');
exit;
?>
