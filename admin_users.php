<?php
// 权限校验：需登录且角色为管理员/教师
include 'auth.php';
require_role('admin');

// 后台-用户管理页 - 校园反诈科普平台
// 作用：列出所有用户（学生/教师/管理员），供管理员查看

// 1. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 2. 查询用户表，同时关联班级表取班级名
//    LEFT JOIN：即使学生没分配班级，也能显示出来（班级名留空）
$users = [];
$sql = "SELECT u.id, u.username, u.real_name, u.role, u.status, c.class_name
        FROM user u
        LEFT JOIN class c ON u.class_id = c.id
        ORDER BY u.id";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$conn->close();

// 3. 角色英文转中文的对照表
$roleMap = ['admin' => '管理员', 'teacher' => '教师', 'student' => '学生'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>用户管理 - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#f5f7fa; margin:0; padding:24px; color:#333; }
.wrap { max-width:1000px; margin:0 auto; }
h1 { color:#1a5fb4; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
th, td { padding:12px 14px; text-align:left; border-bottom:1px solid #eef2f7; font-size:14px; }
th { background:#185fa5; color:#fff; }
tr:hover td { background:#f7fafd; }
.badge { display:inline-block; padding:2px 10px; border-radius:10px; font-size:12px; }
.on { background:#e6f4ee; color:#0f6e56; }
.off { background:#fdecea; color:#a32d2d; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<h1>用户管理</h1>
<table>
<tr>
<th>ID</th><th>账号</th><th>姓名</th><th>角色</th><th>班级</th><th>状态</th>
</tr>
<?php foreach ($users as $u): ?>
<tr>
<td><?php echo $u['id']; ?></td>
<td><?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($u['real_name'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($roleMap[$u['role']] ?? $u['role'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($u['class_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td>
<?php if ($u['status'] == 1): ?>
<span class="badge on">正常</span>
<?php else: ?>
<span class="badge off">禁用</span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php include 'footer.php'; ?>

</div>
</body>
</html>
