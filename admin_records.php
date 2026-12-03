<?php
// 权限校验：需登录且角色为管理员/教师
include 'auth.php';
require_role('admin', 'teacher');

// 后台-学习记录管理页 - 校园反诈科普平台
// 作用：关联用户表、资源表，展示学生的视频学习记录

// 1. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 2. 三表关联查询：从学习记录表取记录，同时查出学生姓名和资源标题
//    LEFT JOIN 保证即使关联不到，记录也不会丢失
$sql = "SELECT vr.id, u.real_name, u.username, r.title,
               vr.watched_duration, vr.progress, vr.status, vr.last_update_time
        FROM video_record vr
        LEFT JOIN user u ON vr.student_id = u.id
        LEFT JOIN resource r ON vr.resource_id = r.id
        ORDER BY vr.last_update_time DESC";
$result = $conn->query($sql);

$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = $row;   // 每条记录存进数组
}
$conn->close();

// 3. 状态英文转中文
$statusMap = ['finished' => '已完成', 'ongoing' => '学习中'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>学习记录管理 - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#f5f7fa; margin:0; padding:24px; color:#333; }
.wrap { max-width:1100px; margin:0 auto; }
h1 { color:#1a5fb4; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
th, td { padding:12px 12px; text-align:left; border-bottom:1px solid #eef2f7; font-size:14px; }
th { background:#185fa5; color:#fff; }
tr:hover td { background:#f7fafd; }
.badge { display:inline-block; padding:2px 10px; border-radius:10px; font-size:12px; }
.done { background:#e6f4ee; color:#0f6e56; }
.ing { background:#fff4e5; color:#a32d2d; }
.bar { width:100px; height:8px; background:#e8edf3; border-radius:4px; overflow:hidden; }
.bar i { display:block; height:100%; background:#378add; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<h1>学习记录管理</h1>
<table>
<tr>
<th>ID</th><th>学生</th><th>账号</th><th>学习资源</th>
<th>观看时长</th><th>进度</th><th>状态</th><th>更新时间</th>
</tr>
<?php foreach ($records as $rec): ?>
<tr>
<td><?php echo $rec['id']; ?></td>
<td><?php echo htmlspecialchars($rec['real_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($rec['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($rec['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo intval($rec['watched_duration']); ?> 秒</td>
<td>
<div class="bar"><i style="width:<?php echo min(100, floatval($rec['progress'])); ?>%"></i></div>
<?php echo $rec['progress']; ?>%
</td>
<td>
<?php if ($rec['status'] === 'finished'): ?>
<span class="badge done">已完成</span>
<?php else: ?>
<span class="badge ing">学习中</span>
<?php endif; ?>
</td>
<td><?php echo htmlspecialchars($rec['last_update_time'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php include 'footer.php'; ?>

</div>
</body>
</html>
