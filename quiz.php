<?php
// 权限校验：未登录跳转登录页
include 'auth.php';

// 在线答题页 - 校园反诈科普平台
// 作用：按分类查试卷题目，渲染成表单供学生作答

// 1. 接收分类 id（来自资源详情页的小测入口）
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

// 2. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 3. 试卷 id = 分类 id（建数据时一一对应），查试卷名
$paper_id = $category_id;
$paper_title = '在线小测';
$stmt = $conn->prepare("SELECT title FROM paper WHERE id = ?");
$stmt->bind_param('i', $paper_id);
$stmt->execute();
$r = $stmt->get_result();
if ($row = $r->fetch_assoc()) {
    $paper_title = $row['title'];
}
$stmt->close();

// 4. 查这套试卷的题目（关联题目表取详情，按 sort 顺序）
$sql = "SELECT q.id, q.type, q.title, q.options, q.answer,
               pq.score
        FROM paper_question pq
        JOIN question q ON pq.question_id = q.id
        WHERE pq.paper_id = ?
        ORDER BY pq.sort";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $paper_id);
$stmt->execute();
$result = $stmt->get_result();

$questions = [];
while ($row = $result->fetch_assoc()) {
    $row['options_arr'] = json_decode($row['options'], true);  // 解析 JSON 选项
    $questions[] = $row;
}
$stmt->close();
$conn->close();

// 5. 容错：没题目就停止
if (empty($questions)) {
    die('该分类暂无测试题，<a href="home.php">返回首页</a>');
}

$typeMap = ['single' => '单选', 'multi' => '多选', 'judge' => '判断'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($paper_title, ENT_QUOTES, 'UTF-8'); ?> - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#eef3f9; margin:0; padding:24px; color:#333; line-height:1.6; }
.wrap { max-width:820px; margin:0 auto; }
h1 { color:#185fa5; }
.back { color:#666; text-decoration:none; }
.q { background:#fff; border:1px solid #d0e3f5; border-radius:10px; padding:18px 20px; margin-bottom:14px; }
.q-title { font-size:15px; font-weight:bold; margin:0 0 12px; line-height:1.6; }
.tag { font-size:12px; color:#fff; background:#185fa5; padding:2px 9px; border-radius:10px; margin-right:8px; }
.score { color:#888; font-size:13px; }
.opt { display:block; padding:7px 0; cursor:pointer; font-size:14px; }
.opt input { margin-right:8px; }
.submit-btn { display:block; width:100%; padding:14px; background:#185fa5; color:#fff; border:none; border-radius:8px; font-size:16px; font-weight:bold; cursor:pointer; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<a class="back" href="category.php?id=<?php echo $category_id; ?>">← 返回分类</a>
<h1><?php echo htmlspecialchars($paper_title, ENT_QUOTES, 'UTF-8'); ?></h1>
<p style="color:#66788a;font-size:14px;">共 <?php echo count($questions); ?> 题，满分 100 分。请认真作答。</p>

<form method="post" action="submit_quiz.php">
<!-- 隐藏字段：把试卷id传给判分页 -->
<input type="hidden" name="paper_id" value="<?php echo $paper_id; ?>">

<?php foreach ($questions as $i => $q): ?>
<div class="q">
<p class="q-title">
<span class="tag"><?php echo htmlspecialchars($typeMap[$q['type']] ?? $q['type'], ENT_QUOTES, 'UTF-8'); ?></span>
第 <?php echo $i + 1; ?> 题（<?php echo intval($q['score']); ?>分）：<?php echo htmlspecialchars($q['title'], ENT_QUOTES, 'UTF-8'); ?>
</p>

<?php if (is_array($q['options_arr'])): ?>
<?php foreach ($q['options_arr'] as $key => $text): ?>
<?php
// 单选/判断用 radio（name 相同只能选一个），多选用 checkbox（name 用数组）
$inputName = ($q['type'] === 'multi') ? "ans[{$q['id']}][]" : "ans[{$q['id']}]";
$inputType = ($q['type'] === 'multi') ? 'checkbox' : 'radio';
?>
<label class="opt">
<input type="<?php echo $inputType; ?>" name="<?php echo $inputName; ?>" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>. <?php echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); ?>
</label>
<?php endforeach; ?>
<?php endif; ?>
</div>
<?php endforeach; ?>

<button type="submit" class="submit-btn">提交试卷，查看成绩</button>
</form>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
