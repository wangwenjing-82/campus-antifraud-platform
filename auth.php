<?php
// 权限校验公共文件 - 校园反诈科普平台
// 用法：需要保护的页面在开头加上 include 'auth.php';
// 作用：①未登录踢回登录页 ②角色校验函数

// 1. 启动会话（已启动则不重复，避免和 submit_quiz.php 的 session_start 冲突）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. 没登录就踢回登录页
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// 3. 角色校验函数：require_role('admin') 表示只允许管理员
//    传多个值如 require_role('admin','teacher') 表示两者都可
function require_role() {
    $allowed = func_get_args();
    if (!in_array($_SESSION['role'], $allowed)) {
        http_response_code(403);
        die('无权限访问该页面，<a href="home.php">返回首页</a>');
    }
}
?>
