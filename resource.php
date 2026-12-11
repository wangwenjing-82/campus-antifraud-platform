<?php
// 资源详情页 - 校园反诈科普平台
// 作用：接收资源 id，查出这一条；图文显示正文，视频在线播放
session_start();
// 1. 接收资源 id（来自分类页链接 resource.php?id=...）
$resource_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 2. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 3. 按 id 查这一条资源（只查已上架 status=1），用预处理防注入
$res = null;
$stmt = $conn->prepare("SELECT id, title, category_id, type, content, file_path, duration FROM resource WHERE id = ? AND status = 1");
$stmt->bind_param('i', $resource_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $res = $row;          // 查到了就存进 $res
}
$stmt->close();

// 4. 容错：没查到（id 不存在或已下架）就提示并停止
//    注意：这句必须放在下面"查题目数"之前，否则 $res 为 null 时取 $res['category_id'] 会报错
if ($res === null) {
    $conn->close();
    die('资源不存在或已下架，<a href="home.php">返回首页</a>');
}

// 5. 查该分类下有多少道题，用于显示"小测入口"（此时 $res 一定有值）
$quizCount = 0;
$stmt2 = $conn->prepare("SELECT COUNT(*) AS cnt FROM question WHERE category_id = ?");
$stmt2->bind_param('i', $res['category_id']);
$stmt2->execute();
$r2 = $stmt2->get_result();
if ($row2 = $r2->fetch_assoc()) {
    $quizCount = intval($row2['cnt']);
}
$stmt2->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($res['title'], ENT_QUOTES, 'UTF-8'); ?> - 校园反诈科普平台</title>
<style>
* { box-sizing:border-box; }
body { font-family:"微软雅黑","PingFang SC",sans-serif; background:linear-gradient(180deg,#e7f0fa 0%,#f4f8fd 35%,#eef3f9 100%); margin:0; color:#33445a; line-height:1.6; min-height:100vh; }
.wrap { max-width:860px; margin:0 auto; padding:26px 24px 50px; }
.back { color:#66788a; text-decoration:none; font-size:14px; }
.title-bar { background:#fff; border-radius:14px; padding:20px 24px; margin:16px 0 20px; box-shadow:0 4px 18px rgba(28,80,140,.07); }
.title-bar h1 { color:#0c447c; font-size:24px; margin:0 0 10px; }
.tag { font-size:12px; color:#fff; background:#185fa5; padding:3px 11px; border-radius:10px; }
.content { background:#fff; border-radius:14px; padding:24px 28px; box-shadow:0 4px 18px rgba(28,80,140,.07); line-height:2; color:#3a4a5c; font-size:15px; }
video { width:100%; border-radius:14px; background:#000; box-shadow:0 8px 24px rgba(12,68,124,.18); }
.vid-note { color:#7a8ca0; font-size:13px; margin-top:10px; }
.btn-learned { display:inline-block; margin-top:16px; padding:11px 26px; background:linear-gradient(90deg,#1d9e75,#0f6e56); color:#fff; border:none; border-radius:24px; font-weight:bold; cursor:pointer; box-shadow:0 4px 14px rgba(15,110,86,.25); }
.btn-learned:disabled { background:#9bb3aa; cursor:default; box-shadow:none; }
.learn-msg { margin-left:12px; color:#66788a; font-size:14px; }
.quiz-entry { margin-top:22px; background:linear-gradient(120deg,#0c447c,#185fa5); color:#fff; border-radius:16px; padding:24px 28px; box-shadow:0 8px 24px rgba(12,68,124,.2); }
.quiz-entry h2 { margin:0 0 8px; font-size:19px; }
.quiz-entry p { margin:0 0 16px; font-size:14px; color:#cfe3f7; }
.quiz-entry a { display:inline-block; padding:10px 24px; background:#fff; color:#0c447c; border-radius:22px; text-decoration:none; font-weight:bold; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<a class="back" href="category.php?id=<?php echo $res['category_id']; ?>">← 返回分类</a>
<div class="title-bar">
<h1><?php echo htmlspecialchars($res['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
<span class="tag"><?php echo $res['type'] === 'video' ? '视频' : '图文'; ?></span>
</div>

<?php if ($res['type'] === 'article'): ?>
<!-- 图文：显示正文，nl2br 把换行变成网页的换行 -->
<div class="content"><?php echo nl2br(htmlspecialchars($res['content'], ENT_QUOTES, 'UTF-8')); ?></div>
<!-- 图文：标记已学按钮 -->
<button id="btnLearned" class="btn-learned" type="button">✓ 标记已学</button>
<span id="learnMsg" class="learn-msg"></span>
<script>
// 图文标记已学：点按钮异步上报，写入 material_record
var btn = document.getElementById('btnLearned');
btn.addEventListener('click', function() {
    var data = new FormData();
    data.append('resource_id', <?php echo $res['id']; ?>);   // 只传资源id，身份由后端从session取

    fetch('save_material.php', { method: 'POST', body: data })
        .then(function(resp) { return resp.json(); })
        .then(function(result) {
            var msg = document.getElementById('learnMsg');
            if (result.ok) {
                msg.textContent = '已记录，可在「我的学习」里查看';
                msg.style.color = '#0f6e56';
                btn.disabled = true;          // 记录成功就禁用按钮，防重复点
            } else {
                msg.textContent = '记录失败：' + result.msg + '，请先登录';
                msg.style.color = '#a32d2d';
            }
        })
        .catch(function(err) { console.log('上报失败：', err); });
});
</script>

<?php else: ?>
<!-- 视频：HTML5 播放器，controls 显示控制条 -->
<video id="myVideo" controls preload="metadata" src="<?php echo htmlspecialchars($res['file_path'], ENT_QUOTES, 'UTF-8'); ?>">
您的浏览器不支持视频播放。
</video>
<p class="vid-note">视频总时长：<?php echo intval($res['duration']); ?> 秒</p>
<script>
var video = document.getElementById('myVideo');
var watched = 0;
var lastTime = 0;
var resourceId = <?php echo $res['id']; ?>;
var studentId = <?php echo isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0; ?>;
var duration = <?php echo intval($res['duration']); ?>;

// ===== 新增①：异步上报函数 =====
function report(isFinished) {
    var data = new FormData();
    data.append('student_id', studentId);
    data.append('resource_id', resourceId);
    data.append('watched', Math.round(watched));
    data.append('duration', duration);
    data.append('finished', isFinished ? 1 : 0);

    fetch('save_progress.php', { method: 'POST', body: data })
        .then(function(resp) { return resp.json(); })
        .then(function(result) {
            console.log('上报成功：', result);
        })
        .catch(function(err) {
            console.log('上报失败：', err);
        });
}

// 事件1：开始播放
video.addEventListener('play', function() {
    lastTime = video.currentTime;
    console.log('开始/继续播放，当前位置 ' + lastTime.toFixed(1) + ' 秒');
});

// 事件2：暂停
video.addEventListener('pause', function() {
    watched += video.currentTime - lastTime;
    console.log('暂停，累计观看 ' + watched.toFixed(1) + ' 秒');
    report(false);          // 暂停时上报一次（未完成）
});

// 事件3：播放结束
video.addEventListener('ended', function() {
    watched += video.currentTime - lastTime;
    console.log('播放结束，累计观看 ' + watched.toFixed(1) + ' 秒');
    report(true);           // 结束时上报（标记完成）
});
</script>

<?php endif; ?>

<div class="quiz-entry">
<h2>📝 学完了？来做个小测</h2>
<p>本分类共有 <strong><?php echo $quizCount; ?></strong> 道题，检验一下你的学习成果吧。</p>
<a href="quiz.php?category_id=<?php echo $res['category_id']; ?>">开始答题 →</a>
</div>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
