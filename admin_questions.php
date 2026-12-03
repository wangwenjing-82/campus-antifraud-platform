<?php
// 权限校验：需登录且角色为管理员/教师
include 'auth.php';
require_role('admin', 'teacher');

// 后台-题库管理页 - 校园反诈科普平台
// 作用：列出所有题目，解析 JSON 选项，供管理员查看

// 1. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 2. 查询题目，同时关联分类表取分类名
$sql = "SELECT q.id, q.type, q.title, q.options, q.answer, q.analysis, q.difficulty, c.category_name
        FROM question q
        LEFT JOIN category c ON q.category_id = c.id
        ORDER BY q.id";
$result = $conn->query($sql);

// 3. 类型对照表
$typeMap = ['single' => '单选', 'multi' => '多选', 'judge' => '判断'];

$questions = [];
while ($row = $result->fetch_assoc()) {
    // 关键：把 JSON 选项字符串解成数组
    $row['options_arr'] = json_decode($row['options'], true);
    $questions[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>题库管理 - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#f5f7fa; margin:0; padding:24px; color:#333; }
.wrap { max-width:1100px; margin:0 auto; }
h1 { color:#1a5fb4; }
.q { background:#fff; border:1px solid #e3ebf4; border-radius:10px; padding:18px 20px; margin-bottom:14px; }
.q-head { display:flex; gap:10px; align-items:center; margin-bottom:10px; }
.q-id { color:#95a5b6; font-size:13px; }
.tag { font-size:12px; color:#fff; background:#1a5fb4; padding:2px 9px; border-radius:10px; }
.tag.cate { background:#0f6e56; }
.q-title { font-size:15px; font-weight:bold; margin:0 0 10px; line-height:1.6; }
.opt { color:#55697d; font-size:14px; padding:3px 0; }
.opt.right { color:#0f6e56; font-weight:bold; }
.analysis { color:#888; font-size:13px; margin-top:10px; padding-top:10px; border-top:1px dashed #e3ebf4; }
.answer-badge { color:#a32d2d; font-weight:bold; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<h1>题库管理</h1>

<?php foreach ($questions as $q): ?>
<div class="q">
<div class="q-head">
<span class="q-id">#<?php echo $q['id']; ?></span>
<span class="tag"><?php echo htmlspecialchars($typeMap[$q['type']] ?? $q['type'], ENT_QUOTES, 'UTF-8'); ?></span>
<span class="tag cate"><?php echo htmlspecialchars($q['category_name'] ?? '未分类', ENT_QUOTES, 'UTF-8'); ?></span>
<span class="q-id">难度：<?php echo intval($q['difficulty']); ?>/3</span>
</div>
<p class="q-title"><?php echo htmlspecialchars($q['title'], ENT_QUOTES, 'UTF-8'); ?></p>

<?php if (is_array($q['options_arr'])): ?>
<?php foreach ($q['options_arr'] as $key => $text): ?>
<?php $isRight = strpos($q['answer'], $key) !== false; ?>
<div class="opt <?php echo $isRight ? 'right' : ''; ?>">
<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>. <?php echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); ?>
<?php if ($isRight): ?> ✓<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>

<p class="analysis">正确答案：<span class="answer-badge"><?php echo htmlspecialchars($q['answer'], ENT_QUOTES, 'UTF-8'); ?></span>　|　解析：<?php echo htmlspecialchars($q['analysis'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
</div>
<?php endforeach; ?>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
