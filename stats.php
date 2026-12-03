<?php
// 权限校验：未登录跳转登录页，且只允许管理员和教师查看统计
include 'auth.php';
require_role('admin', 'teacher');

// 学习统计页 - 校园反诈科普平台
// 作用：按班级/个人维度统计完成情况与正确率

// 1. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 视频/图文资源总数（算完成率的分母）
$videoTotal = $conn->query("SELECT COUNT(*) AS c FROM resource WHERE type='video' AND status=1")->fetch_assoc()['c'];
$materialTotal = $conn->query("SELECT COUNT(*) AS c FROM resource WHERE type='article' AND status=1")->fetch_assoc()['c'];

// 2. 学生明细：每人完成几个视频、几篇图文、答题次数、平均分、平均正确率
//    用 LEFT JOIN 保证没学习记录的学生也显示
$studentSql = "SELECT u.id, u.real_name, u.username, c.class_name,
    (SELECT COUNT(*) FROM video_record vr WHERE vr.student_id=u.id AND vr.status='finished') AS video_done,
    (SELECT COUNT(*) FROM material_record mr WHERE mr.student_id=u.id AND mr.status='finished') AS material_done,
    (SELECT COUNT(*) FROM answer_record ar WHERE ar.student_id=u.id) AS quiz_times,
    (SELECT ROUND(AVG(ar.score),2) FROM answer_record ar WHERE ar.student_id=u.id) AS avg_score,
    (SELECT ROUND(AVG(ar.correct_rate),2) FROM answer_record ar WHERE ar.student_id=u.id) AS avg_rate
    FROM user u
    LEFT JOIN class c ON u.class_id = c.id
    WHERE u.role='student'
    ORDER BY c.class_name, u.id";
$students = [];
$res = $conn->query($studentSql);
while ($row = $res->fetch_assoc()) {
    $students[] = $row;
}

// 3. 班级汇总：按班级分组，算平均完成率和平均正确率
$classSql = "SELECT c.id, c.class_name,
    COUNT(DISTINCT u.id) AS student_count,
    ROUND(AVG(vr_done.cnt),2) AS avg_video,
    ROUND(AVG(ar_rate.rate),2) AS avg_rate
    FROM class c
    LEFT JOIN user u ON u.class_id = c.id AND u.role='student'
    LEFT JOIN (SELECT student_id, COUNT(*) AS cnt FROM video_record WHERE status='finished' GROUP BY student_id) vr_done ON vr_done.student_id = u.id
    LEFT JOIN (SELECT student_id, AVG(correct_rate) AS rate FROM answer_record GROUP BY student_id) ar_rate ON ar_rate.student_id = u.id
    GROUP BY c.id
    ORDER BY c.id";
$classes = [];
$res = $conn->query($classSql);
while ($row = $res->fetch_assoc()) {
    $classes[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>学习统计 - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#f5f7fa; margin:0; padding:24px; color:#333; }
.wrap { max-width:1100px; margin:0 auto; }
h1 { color:#1a5fb4; }
h2 { color:#0f6e56; font-size:20px; margin-top:32px; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; margin-bottom:12px; }
th, td { padding:11px 12px; text-align:center; border-bottom:1px solid #eef2f7; font-size:14px; }
th { background:#185fa5; color:#fff; }
tr:hover td { background:#f7fafd; }
.bar { width:90px; height:8px; background:#e8edf3; border-radius:4px; overflow:hidden; display:inline-block; vertical-align:middle; }
.bar i { display:block; height:100%; background:#378add; }
.ok { color:#0f6e56; font-weight:bold; }
.warn { color:#a32d2d; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<h1>学习情况统计</h1>

<h2>一、班级汇总</h2>
<table>
<tr>
<th>班级</th><th>学生数</th><th>人均完成视频数</th><th>平均正确率</th>
</tr>
<?php foreach ($classes as $cl): ?>
<tr>
<td><?php echo htmlspecialchars($cl['class_name'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo intval($cl['student_count']); ?></td>
<td><?php echo $cl['avg_video'] !== null ? $cl['avg_video'] : '0'; ?> / <?php echo $videoTotal; ?></td>
<td>
<?php if ($cl['avg_rate'] !== null): ?>
<span class="bar"><i style="width:<?php echo min(100, floatval($cl['avg_rate'])); ?>%"></i></span>
<?php echo $cl['avg_rate']; ?>%
<?php else: ?>—<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>

<h2>二、学生明细</h2>
<table>
<tr>
<th>班级</th><th>姓名</th><th>账号</th>
<th>视频完成</th><th>图文完成</th><th>答题次数</th><th>平均分</th><th>正确率</th>
</tr>
<?php foreach ($students as $s): ?>
<?php
// 算视频/图文完成率百分比
$videoPct = $videoTotal > 0 ? round($s['video_done'] / $videoTotal * 100, 1) : 0;
$materialPct = $materialTotal > 0 ? round($s['material_done'] / $materialTotal * 100, 1) : 0;
?>
<tr>
<td><?php echo htmlspecialchars($s['class_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($s['real_name'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($s['username'], ENT_QUOTES, 'UTF-8'); ?></td>
<td>
<span class="bar"><i style="width:<?php echo min(100, $videoPct); ?>%"></i></span>
<?php echo $s['video_done']; ?>/<?php echo $videoTotal; ?>
</td>
<td>
<span class="bar"><i style="width:<?php echo min(100, $materialPct); ?>%"></i></span>
<?php echo $s['material_done']; ?>/<?php echo $materialTotal; ?>
</td>
<td><?php echo intval($s['quiz_times']); ?></td>
<td><?php echo $s['avg_score'] !== null ? $s['avg_score'] : '—'; ?></td>
<td class="<?php echo ($s['avg_rate'] !== null && $s['avg_rate'] >= 60) ? 'ok' : 'warn'; ?>">
<?php echo $s['avg_rate'] !== null ? $s['avg_rate'] . '%' : '—'; ?>
</td>
</tr>
<?php endforeach; ?>
</table>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
