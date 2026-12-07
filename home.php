<?php
// 前台首页（门户）- 校园反诈科普平台
// 作用：从数据库读取分类、资源数、统计数字，渲染门户首页
// 同时读取登录状态：已登录显示欢迎，未登录显示登录入口

session_start();   // 启动会话，用于读取登录状态

$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 1. 查询分类，并用子查询统计每个分类下的资源数（数据驱动）
$cats = [];
$res = $conn->query("SELECT c.id, c.category_name, c.description,
    (SELECT COUNT(*) FROM resource r WHERE r.category_id = c.id AND r.status = 1) AS res_count
    FROM category c ORDER BY c.sort, c.id");
while ($row = $res->fetch_assoc()) {
    $cats[] = $row;
}

// 2. 数据概览：分类数、资源数、视频数、试题数
$stat = $conn->query("SELECT
    (SELECT COUNT(*) FROM category) AS cat_count,
    (SELECT COUNT(*) FROM resource WHERE status = 1) AS res_count,
    (SELECT COUNT(*) FROM resource WHERE type = 'video' AND status = 1) AS video_count,
    (SELECT COUNT(*) FROM question) AS q_count")->fetch_assoc();

// 4. 热门推荐：取最新 3 篇已发布资源
$hot = [];
$res = $conn->query("SELECT r.id, r.title, r.type, c.category_name
    FROM resource r LEFT JOIN category c ON r.category_id = c.id
    WHERE r.status = 1 ORDER BY r.id DESC LIMIT 3");
while ($row = $res->fetch_assoc()) {
    $hot[] = $row;
}

$conn->close();

// 3. 登录状态（供顶部栏显示）
$isLogin = isset($_SESSION['user_id']);
$welcomeName = $isLogin ? $_SESSION['real_name'] : '';
$userRole = $isLogin ? $_SESSION['role'] : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>校园反诈网络安全科普平台</title>
<style>
* { box-sizing:border-box; }
body { font-family:"微软雅黑", "PingFang SC", sans-serif; background:#eef3f9; margin:0; color:#33445a; line-height:1.6; }

/* 顶部导航栏：深蓝底，品牌 + 导航 + 登录入口 */
.topbar { background:#0c447c; color:#fff; display:flex; align-items:center; padding:0 28px; height:60px; }
.topbar .brand { font-size:17px; font-weight:bold; letter-spacing:1px; }
.topbar .nav { margin-left:auto; display:flex; align-items:center; gap:4px; }
.topbar .nav a { color:#cfe3f7; text-decoration:none; font-size:14px; padding:8px 14px; border-radius:6px; }
.topbar .nav a:hover { background:#185fa5; color:#fff; }
.topbar .nav a.btn { background:#185fa5; color:#fff; margin-left:8px; }
.topbar .nav .user { color:#fff; font-size:14px; padding:8px 12px; }

/* 欢迎横幅：渐变背景 + 装饰光斑 */
.banner { background:linear-gradient(120deg,#0c447c,#185fa5 55%,#1d9e75); color:#fff; padding:56px 44px 48px; position:relative; overflow:hidden; }
.banner::after { content:""; position:absolute; right:-80px; top:-80px; width:320px; height:320px; border-radius:50%; background:rgba(255,255,255,.08); }
.banner .inner { max-width:1080px; margin:0 auto; position:relative; z-index:1; }
.banner h1 { margin:0 0 12px; font-size:36px; letter-spacing:2px; }
.banner p { margin:0 0 22px; font-size:16px; color:#e4f0fb; }
.banner .cta { display:inline-block; background:#fff; color:#0c447c; padding:11px 26px; border-radius:24px; text-decoration:none; font-weight:bold; }
.banner .theme-line { font-size:14px; color:#ffe6a8; margin:0 0 20px; }

/* 数据概览条 */
.stats { background:#fff; border-bottom:1px solid #e3ebf4; }
.stats .inner { max-width:1080px; margin:0 auto; display:flex; }
.stat { flex:1; text-align:center; padding:20px 0; border-right:1px solid #eef2f7; }
.stat:last-child { border-right:none; }
.stat b { display:block; font-size:26px; color:#185fa5; }
.stat span { font-size:13px; color:#7a8ca0; }

/* 内容区 */
.wrap { max-width:1080px; margin:0 auto; padding:32px 24px 48px; }
.sec-title { font-size:19px; color:#0c447c; margin:0 0 18px; padding-left:12px; border-left:4px solid #185fa5; }

/* 分类卡片 */
.cards { display:flex; gap:20px; flex-wrap:wrap; margin-bottom:40px; }
.card { flex:1; min-width:250px; background:#fff; border:1px solid #e3ebf4; border-radius:12px; padding:24px; text-decoration:none; display:block; transition:transform .2s, box-shadow .2s; }
.card:hover { transform:translateY(-4px); box-shadow:0 10px 26px rgba(12,68,124,.12); }
.icon { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:20px; font-weight:bold; margin-bottom:14px; }
.card h2 { font-size:18px; margin:0 0 8px; }
.card p { font-size:13px; color:#7a8ca0; margin:0 0 16px; min-height:40px; }
.card .go { font-size:14px; font-weight:bold; }
.card .cnt { float:right; font-size:12px; color:#95a5b6; }
.c1 .icon { background:#378add; } .c1 h2, .c1 .go { color:#0c447c; }
.c2 .icon { background:#1d9e75; } .c2 h2, .c2 .go { color:#0f6e56; }
.c3 .icon { background:#ba7517; } .c3 h2, .c3 .go { color:#854f0b; }

/* 功能入口 */
.funcs { display:flex; gap:18px; flex-wrap:wrap; }
.func { flex:1; min-width:220px; background:#fff; border:1px solid #e3ebf4; border-radius:10px; padding:18px 20px; text-decoration:none; color:#33445a; transition:border-color .2s; }
.func:hover { border-color:#378add; }
.func b { display:block; color:#185fa5; font-size:15px; margin-bottom:4px; }
.func span { font-size:13px; color:#7a8ca0; }
.search-box { display:flex; gap:10px; margin-bottom:28px; }
.search-box input { flex:1; padding:13px 16px; border:1px solid #d0e3f5; border-radius:8px; font-size:15px; }
.search-box button { padding:13px 30px; background:#185fa5; color:#fff; border:none; border-radius:8px; font-size:15px; cursor:pointer; }

/* 热门推荐 */
.hot-list { display:flex; gap:16px; flex-wrap:wrap; margin-bottom:36px; }
.hot-item { flex:1; min-width:220px; background:#fff; border:1px solid #e3ebf4; border-radius:10px; padding:16px 18px; text-decoration:none; color:#33445a; border-left:4px solid #1d9e75; }
.hot-item:hover { box-shadow:0 6px 18px rgba(12,68,124,.1); }
.hot-item .tag { font-size:12px; color:#1d9e75; font-weight:bold; }
.hot-item h3 { font-size:15px; margin:6px 0 4px; line-height:1.5; }
.hot-item .cat { font-size:12px; color:#95a5b6; }

/* 底部署名 */
.footer { text-align:center; color:#8b9bb0; font-size:13px; padding:22px 0; border-top:1px solid #e3ebf4; background:#fff; }
.footer b { color:#55697d; }
</style>
</head>
<body>

<?php include 'nav.php'; ?>

<!-- 欢迎横幅 -->
<div class="banner">
<div class="inner">
<h1>守护网络安全，从识破骗局开始</h1>
<p>面向师生的反诈科普平台 · 学知识、识陷阱、做测试、看统计</p>
<p class="theme-line">以"五心"苏式工匠为统一主题 · 为学校设计数字形象 · 用数字技术讲好校园反诈故事</p>
<a class="cta" href="quiz.php?category_id=1">开始答题测试 →</a>
</div>
</div>
<!-- 数据概览 -->
<div class="stats">
<div class="inner">
<div class="stat"><b><?php echo intval($stat['cat_count']); ?></b><span>学习分类</span></div>
<div class="stat"><b><?php echo intval($stat['res_count']); ?></b><span>科普资源</span></div>
<div class="stat"><b><?php echo intval($stat['video_count']); ?></b><span>视频课程</span></div>
<div class="stat"><b><?php echo intval($stat['q_count']); ?></b><span>测试试题</span></div>
</div>
</div>

<!-- 主体内容 -->
<div class="wrap">
<form class="search-box" method="get" action="category.php">
<input type="text" name="keyword" placeholder="搜索反诈知识，如：刷单、钓鱼、木马">
<button type="submit">搜索</button>
</form>

<h2 class="sec-title">热门推荐</h2>
<div class="hot-list">
<?php foreach ($hot as $h): ?>
<a class="hot-item" href="resource.php?id=<?php echo $h['id']; ?>">
<span class="tag"><?php echo $h['type'] === 'video' ? '视频' : '图文'; ?></span>
<h3><?php echo htmlspecialchars($h['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
<span class="cat"><?php echo htmlspecialchars($h['category_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
</a>
<?php endforeach; ?>
</div>

<h2 class="sec-title">选择学习分类</h2>
<div class="cards">
<?php foreach ($cats as $c): ?>
<a class="card c<?php echo $c['id']; ?>" href="category.php?id=<?php echo $c['id']; ?>">
<div class="icon"><?php echo htmlspecialchars(mb_substr($c['category_name'], 0, 1), ENT_QUOTES, 'UTF-8'); ?></div>
<h2><?php echo htmlspecialchars($c['category_name'], ENT_QUOTES, 'UTF-8'); ?><span class="cnt"><?php echo intval($c['res_count']); ?> 篇资源</span></h2>
<p><?php echo htmlspecialchars($c['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
<span class="go">进入学习 →</span>
</a>
<?php endforeach; ?>
</div>

<h2 class="sec-title">平台功能</h2>
<div class="funcs">
<a class="func" href="quiz.php?category_id=1"><b>在线答题</b><span>学完就测，自动判分看成绩</span></a>
<?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'teacher')): ?>
<a class="func" href="stats.php"><b>学习统计</b><span>按班级、个人查看学习情况</span></a>
<a class="func" href="admin.php"><b>后台管理</b><span>用户、题库、记录统一管理</span></a>
<?php endif; ?>
</div>

</div>

<?php include 'footer.php'; ?>

</body>
</html>
