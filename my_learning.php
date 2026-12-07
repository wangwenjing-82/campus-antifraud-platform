<?php
// 我的学习 - 学生查看自己的学习记录
// 第一步：视频观看记录

// 1. 权限校验：必须登录才能看
include 'auth.php';

// 2. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 3. 当前登录者的 id（从 session 拿，不写死）
$my_id = (int)$_SESSION['user_id'];

// 4. 查我的视频观看记录，JOIN 资源表拿标题
$sql = "SELECT r.title, r.duration, vr.progress, vr.status, vr.watched_duration, vr.last_update_time
        FROM video_record vr
        JOIN resource r ON vr.resource_id = r.id
        WHERE vr.student_id = $my_id
        ORDER BY vr.last_update_time DESC";
$videos = [];
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
    $videos[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>我的学习 - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#f5f7fa; margin:0; padding:24px; color:#333; }
.wrap { max-width:1000px; margin:0 auto; }
h1 { color:#185fa5; }
h2 { color:#0f6e56; font-size:20px; margin-top:28px; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
th, td { padding:11px 12px; text-align:center; border-bottom:1px solid #eef2f7; font-size:14px; }
th { background:#185fa5; color:#fff; }
.bar { width:90px; height:8px; background:#e8edf3; border-radius:4px; overflow:hidden; display:inline-block; vertical-align:middle; }
.bar i { display:block; height:100%; background:#378add; }
.ok { color:#0f6e56; font-weight:bold; }
.ongoing { color:#ba7517; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>
<div class="wrap">
<h1>我的学习记录</h1>
<h2>一、视频学习</h2>
<table>
<tr><th>资源标题</th><th>时长</th><th>观看进度</th><th>状态</th><th>最近更新</th></tr>
<?php foreach ($videos as $v): ?>
<tr>
<td><?php echo htmlspecialchars($v['title'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo intval($v['duration']); ?> 秒</td>
<td>
<span class="bar"><i style="width:<?php echo min(100, floatval($v['progress'])); ?>%"></i></span>
<?php echo $v['progress']; ?>%
</td>
<td class="<?php echo $v['status']==='finished' ? 'ok' : 'ongoing'; ?>">
<?php echo $v['status']==='finished' ? '已完成' : '学习中'; ?>
</td>
<td><?php echo htmlspecialchars($v['last_update_time'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
