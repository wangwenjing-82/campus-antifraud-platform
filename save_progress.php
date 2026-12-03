<?php
// 观看时长上报接口 - 校园反诈科普平台
// 作用：接收前端发来的观看数据，写入 video_record 表

$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    echo json_encode(['ok' => false, 'msg' => '数据库失败']);
    exit;
}
$conn->set_charset('utf8mb4');

// 权限校验：未登录禁止上报（AJAX 接口返回 JSON）
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'msg' => '未登录']);
    exit;
}



// 1. 接收前端 POST 过来的数据，(int) 强制转整数防注入
$student_id   = (int)$_SESSION['user_id'];   // 从登录会话取，防止伪造
$resource_id  = isset($_POST['resource_id']) ? (int)$_POST['resource_id'] : 0;
$watched      = isset($_POST['watched']) ? (int)$_POST['watched'] : 0;
$duration     = isset($_POST['duration']) ? (int)$_POST['duration'] : 0;
$finished     = isset($_POST['finished']) ? (int)$_POST['finished'] : 0;

// 2. 算进度百分比：观看秒数 / 总时长 × 100，最多 100%
$progress = $duration > 0 ? min(100, round($watched / $duration * 100, 2)) : 0;

// 3. 完成状态：收到 finished=1 就标记 finished，否则 ongoing
$status = $finished === 1 ? 'finished' : 'ongoing';

// 4. 写入数据库：同一个学生+同一个视频只存一条，重复上报就更新
//    ON DUPLICATE KEY UPDATE 是靠表里的唯一索引 uk_student_resource 实现的
$stmt = $conn->prepare("INSERT INTO video_record (student_id, resource_id, watched_duration, progress, status)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
    watched_duration = VALUES(watched_duration),
    progress = VALUES(progress),
    status = VALUES(status)");
$stmt->bind_param('iiiis', $student_id, $resource_id, $watched, $progress, $status);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

// 5. 返回结果给前端（JSON 格式）
echo json_encode(['ok' => $ok, 'watched' => $watched, 'progress' => $progress]);
?>
