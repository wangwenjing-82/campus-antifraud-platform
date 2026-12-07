<?php
// 图文学习记录上报接口 - 校园反诈科普平台
// 作用：接收前端发来的资源id，写入 material_record 表

$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    echo json_encode(['ok' => false, 'msg' => '数据库失败']);
    exit;
}
$conn->set_charset('utf8mb4');

// 权限校验：未登录禁止上报
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'msg' => '未登录']);
    exit;
}

// 1. 接收资源id，身份从 session 取（防伪造）
$student_id  = (int)$_SESSION['user_id'];
$resource_id = isset($_POST['resource_id']) ? (int)$_POST['resource_id'] : 0;

// 2. 写入数据库：同一学生+同一资源只存一条，重复点就更新状态
$stmt = $conn->prepare("INSERT INTO material_record (student_id, resource_id, status)
    VALUES (?, ?, 'finished')
    ON DUPLICATE KEY UPDATE status = 'finished', learn_time = NOW()");
$stmt->bind_param('ii', $student_id, $resource_id);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

// 3. 返回结果给前端（JSON）
echo json_encode(['ok' => $ok]);
?>
