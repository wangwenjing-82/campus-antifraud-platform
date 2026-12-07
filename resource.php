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

// 查该分类下有多少道题，用于显示"小测入口"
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

// 4. 容错：没查到（id 不存在或已下架）就提示并停止
if ($res === null) {
    die('资源不存在或已下架，<a href="home.php">返回首页</a>');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($res['title'], ENT_QUOTES, 'UTF-8'); ?> - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#eef3f9; margin:0; padding:24px; line-height:1.6; }
.wrap { max-width:800px; margin:0 auto; }
.back { color:#666; text-decoration:none; }
h1 { color:#185fa5; }
.content { background:#fff; border:1px solid #d0e3f5; border-radius:10px; padding:20px; line-height:1.9; color:#333; }
video { width:100%; border-radius:10px; background:#000; }
.tag { font-size:12px; color:#fff; background:#185fa5; padding:2px 8px; border-radius:10px; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<a class="back" href="category.php?id=<?php echo $res['category_id']; ?>">← 返回分类</a>
<h1><?php echo htmlspecialchars($res['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
<p><span class="tag"><?php echo $res['type'] === 'video' ? '视频' : '图文'; ?></span></p>

<?php if ($res['type'] === 'article'): ?>
<!-- 图文：显示正文，nl2br 把换行变成网页的换行 -->
<div class="content"><?php echo nl2br(htmlspecialchars($res['content'], ENT_QUOTES, 'UTF-8')); ?></div>
<!-- 图文：标记已学按钮 -->
<div style="margin-top:16px;">
<button id="btnLearned" type="button"
        style="padding:10px 24px;background:#0f6e56;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:bold;">
标记已学
</button>
<span id="learnMsg" style="margin-left:12px;color:#66788a;font-size:14px;"></span>
</div>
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
<p style="color:#888;font-size:13px;">视频总时长：<?php echo intval($res['duration']); ?> 秒</p>
<script>
var video = document.getElementById('myVideo');
var watched = 0;
var lastTime = 0;
var resourceId = <?php echo $res['id']; ?>;
var studentId = <?php echo isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0; ?>;
var duration = <?php echo intval($res['duration']); ?>;

// ===== 新增①：异步上报函数（放在变量下面、事件上面）=====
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
    report(false);          // ← 新增②：暂停时上报一次（未完成）
});

// 事件3：播放结束
video.addEventListener('ended', function() {
    watched += video.currentTime - lastTime;
    console.log('播放结束，累计观看 ' + watched.toFixed(1) + ' 秒');
    report(true);           // ← 新增②：结束时上报（标记完成）
});
</script>

<?php endif; ?>

</div>
<div class="quiz-entry" style="background:#fff;border:1px solid #d0e3f5;border-radius:10px;padding:18px 20px;margin-top:20px;">
<h2 style="color:#0f6e56;font-size:18px;margin:0 0 8px;">📝 学完了？来做个小测</h2>
<p style="color:#66788a;font-size:14px;margin:0 0 12px;">
本分类共有 <strong><?php echo $quizCount; ?></strong> 道题，检验一下你的学习成果吧。
</p>
<a href="quiz.php?category_id=<?php echo $res['category_id']; ?>"
   style="display:inline-block;padding:9px 22px;background:#185fa5;color:#fff;border-radius:6px;text-decoration:none;font-weight:bold;">
开始答题 →
</a>
</div>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
