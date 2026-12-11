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
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
* { box-sizing:border-box; }
body { font-family:"微软雅黑","PingFang SC",sans-serif; background:linear-gradient(180deg,#e7f0fa 0%,#f4f8fd 35%,#eef3f9 100%); margin:0; color:#33445a; line-height:1.6; min-height:100vh; }
.wrap { max-width:860px; margin:0 auto; padding:26px 24px 50px; }
.back { color:#66788a; text-decoration:none; font-size:14px; }
.paper-head { background:linear-gradient(120deg,#0c447c,#185fa5); color:#fff; border-radius:16px; padding:24px 30px; margin:16px 0 22px; box-shadow:0 8px 24px rgba(12,68,124,.2); }
.paper-head h1 { margin:0 0 6px; font-size:25px; }
.paper-head p { margin:0; font-size:14px; color:#cfe3f7; }
.progress { height:9px; background:rgba(255,255,255,.25); border-radius:5px; margin-top:16px; overflow:hidden; }
.progress i { display:block; height:100%; width:0; background:linear-gradient(90deg,#ffe6a8,#ffd166); border-radius:5px; transition:width .3s; }
.q { background:#fff; border:1px solid #e3ebf4; border-radius:14px; padding:20px 24px; margin-bottom:15px; box-shadow:0 4px 16px rgba(28,80,140,.06); }
.q-title { font-size:15px; font-weight:bold; margin:0 0 14px; display:flex; align-items:flex-start; gap:10px; line-height:1.6; }
.num { flex:none; width:28px; height:28px; border-radius:50%; background:#185fa5; color:#fff; font-size:14px; display:flex; align-items:center; justify-content:center; }
.tag { flex:none; font-size:12px; color:#fff; background:#1d9e75; padding:2px 10px; border-radius:10px; font-weight:normal; }
.score { color:#95a5b6; font-size:12px; font-weight:normal; margin-left:auto; white-space:nowrap; }
.opt { display:block; padding:10px 14px; margin:7px 0 7px 38px; border:1px solid #eef2f7; border-radius:9px; font-size:14px; cursor:pointer; transition:background .15s,border-color .15s; }
.opt:hover { background:#f0f7ff; border-color:#185fa5; }
.opt input { margin-right:10px; accent-color:#185fa5; }
.submit { width:100%; padding:15px; background:linear-gradient(90deg,#185fa5,#1d9e75); color:#fff; border:none; border-radius:26px; font-size:16px; font-weight:bold; cursor:pointer; margin-top:10px; box-shadow:0 6px 18px rgba(12,68,124,.25); }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<a class="back" href="category.php?id=<?php echo $category_id; ?>">← 返回分类</a>
<div class="paper-head">
<h1><?php echo htmlspecialchars($paper_title, ENT_QUOTES, 'UTF-8'); ?></h1>
<p>共 <?php echo count($questions); ?> 题，满分 100 分 · <span id="progText">已答 0 题，请认真作答</span></p>
<div class="progress"><i id="progBar"></i></div>
</div>

<form method="post" action="submit_quiz.php" id="quizForm">
<!-- 隐藏字段：把试卷id传给判分页 -->
<input type="hidden" name="paper_id" value="<?php echo $paper_id; ?>">

<?php foreach ($questions as $i => $q): ?>
<div class="q">
<p class="q-title">
<span class="num"><?php echo $i + 1; ?></span>
<span class="tag"><?php echo htmlspecialchars($typeMap[$q['type']] ?? $q['type'], ENT_QUOTES, 'UTF-8'); ?></span>
<span><?php echo htmlspecialchars($q['title'], ENT_QUOTES, 'UTF-8'); ?></span>
<span class="score"><?php echo intval($q['score']); ?>分</span>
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

<button type="submit" class="submit">提交试卷，查看成绩 →</button>
</form>

<?php include 'footer.php'; ?>

</div>
<script>
// 答题进度：每个题目块里只要选了任意一个选项，就算已答
(function () {
    var form = document.getElementById('quizForm');
    var qs = form.querySelectorAll('.q');
    var bar = document.getElementById('progBar');
    var text = document.getElementById('progText');
    function refresh() {
        var done = 0;
        for (var i = 0; i < qs.length; i++) {
            if (qs[i].querySelector('input:checked')) done++;
        }
        bar.style.width = (done / qs.length * 100) + '%';
        text.textContent = '已答 ' + done + ' / ' + qs.length + ' 题';
    }
    form.addEventListener('change', refresh);
    refresh();
})();
</script>
</body>
</html>
