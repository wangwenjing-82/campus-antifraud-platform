<?php
// 我的学习 - 学生查看自己的学习记录
// 第一步：视频观看记录

// 1. 权限校验：必须登录，且只有学生能看（管理员/教师不学习，无个人学习记录）
include 'auth.php';
require_role('student');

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

// 5. 查我的答题记录，JOIN 试卷表拿试卷标题
$sql2 = "SELECT p.title, ar.score, ar.correct_rate, ar.submit_time
        FROM answer_record ar
        JOIN paper p ON ar.paper_id = p.id
        WHERE ar.student_id = $my_id
        ORDER BY ar.submit_time DESC";
$quizzes = [];
$res2 = $conn->query($sql2);
while ($row = $res2->fetch_assoc()) {
    $quizzes[] = $row;
}
// 6. 查我的图文学习记录，JOIN 资源表拿标题
$sql3 = "SELECT r.title, mr.status, mr.learn_time
        FROM material_record mr
        JOIN resource r ON mr.resource_id = r.id
        WHERE mr.student_id = $my_id
        ORDER BY mr.learn_time DESC";
$materials = [];
$res3 = $conn->query($sql3);
while ($row = $res3->fetch_assoc()) {
    $materials[] = $row;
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
.warn { color:#a32d2d; font-weight:bold; }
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
<h2>二、答题成绩</h2>
<table>
<tr><th>试卷名称</th><th>得分</th><th>正确率</th><th>提交时间</th></tr>
<?php foreach ($quizzes as $q): ?>
<tr>
<td><?php echo htmlspecialchars($q['title'], ENT_QUOTES, 'UTF-8'); ?></td>
<td class="<?php echo $q['score'] >= 60 ? 'ok' : 'warn'; ?>"><?php echo $q['score']; ?> 分</td>
<td><?php echo $q['correct_rate']; ?>%</td>
<td><?php echo htmlspecialchars($q['submit_time'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
<?php endforeach; ?>
</table>
<h2>三、图文学习</h2>
<table>
<tr><th>资源标题</th><th>状态</th><th>学习时间</th></tr>
<?php foreach ($materials as $m): ?>
<tr>
<td><?php echo htmlspecialchars($m['title'], ENT_QUOTES, 'UTF-8'); ?></td>
<td class="<?php echo $m['status']==='finished' ? 'ok' : 'ongoing'; ?>">
<?php echo $m['status']==='finished' ? '已完成' : '学习中'; ?>
</td>
<td><?php echo htmlspecialchars($m['learn_time'], ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
