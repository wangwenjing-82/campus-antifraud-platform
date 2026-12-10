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
body { font-family:"微软雅黑", "PingFang SC", sans-serif; background:linear-gradient(180deg,#e7f0fa 0%,#f4f8fd 35%,#eef3f9 100%); margin:0; color:#33445a; line-height:1.6; }

/* 顶部导航栏：深蓝底，品牌 + 导航 + 登录入口 */
.topbar { background:#0c447c; color:#fff; display:flex; align-items:center; padding:0 28px; height:60px; }
.topbar .brand { font-size:17px; font-weight:bold; letter-spacing:1px; }
.topbar .nav { margin-left:auto; display:flex; align-items:center; gap:4px; }
.topbar .nav a { color:#cfe3f7; text-decoration:none; font-size:14px; padding:8px 14px; border-radius:6px; }
.topbar .nav a:hover { background:#185fa5; color:#fff; }
.topbar .nav a.btn { background:#185fa5; color:#fff; margin-left:8px; }
.topbar .nav .user { color:#fff; font-size:14px; padding:8px 12px; }

/* 欢迎横幅：三张反诈宣传图轮播 */
.banner { position:relative; height:380px; overflow:hidden; background:#0c447c; color:#fff; }
.banner img { position:absolute; top:0; left:0; width:100%; height:100%; object-fit:cover; opacity:0; transition:opacity .8s ease; }
.banner img.active { opacity:1; }
.banner .arrow { position:absolute; top:50%; transform:translateY(-50%); width:42px; height:42px; border:none; border-radius:50%; background:rgba(0,0,0,.35); color:#fff; font-size:22px; cursor:pointer; z-index:3; }
.banner .arrow:hover { background:rgba(0,0,0,.6); }
.banner .arrow.prev { left:20px; }
.banner .arrow.next { right:20px; }
.banner .dots { position:absolute; bottom:18px; left:50%; transform:translateX(-50%); display:flex; gap:12px; z-index:3; }
.banner .dot { width:13px; height:13px; border-radius:50%; background:rgba(255,255,255,.65); border:2px solid rgba(0,0,0,.2); cursor:pointer; }
.banner .dot.active { background:#185fa5; transform:scale(1.25); }

/* 数据概览条 */
.stats { background:#fff; border-bottom:1px solid #e3ebf4; }
.stats .inner { max-width:1320px; margin:0 auto; display:flex; }
.stat { flex:1; text-align:center; padding:20px 0; border-right:1px solid #eef2f7; }
.stat:last-child { border-right:none; }
.stat b { display:block; font-size:26px; color:#185fa5; }
.stat span { font-size:13px; color:#7a8ca0; }

/* 内容区 */
.wrap { max-width:1320px; margin:0 auto; padding:34px 32px 56px; }
.sec-title { font-size:19px; color:#0c447c; margin:0 0 18px; padding-left:12px; border-left:4px solid #185fa5; }

/* 分类卡片：顶部大图 */
.cards { display:flex; gap:20px; flex-wrap:wrap; margin-bottom:40px; }
.card { flex:1; min-width:250px; background:#fff; border:1px solid #e3ebf4; border-radius:14px; overflow:hidden; text-decoration:none; display:block; transition:transform .2s, box-shadow .2s; }
.card:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(12,68,124,.14); }
.card .cover { height:120px; position:relative; }
.card .cover img { width:100%; height:100%; object-fit:cover; display:block; }
.card .inner-pad { padding:18px 20px 20px; }
.card h2 { font-size:18px; margin:0 0 8px; color:#0c447c; }
.card p { font-size:13px; color:#7a8ca0; margin:0 0 14px; min-height:40px; }
.card .go { font-size:14px; font-weight:bold; color:#185fa5; }
.card .cnt { float:right; font-size:12px; color:#95a5b6; font-weight:normal; }

/* 功能入口 */
.funcs { display:flex; gap:18px; flex-wrap:wrap; }
.func { flex:1; min-width:220px; background:#fff; border:1px solid #e3ebf4; border-radius:10px; padding:18px 20px; text-decoration:none; color:#33445a; transition:border-color .2s; }
.func:hover { border-color:#378add; }
.func b { display:block; color:#185fa5; font-size:15px; margin-bottom:4px; }
.func span { font-size:13px; color:#7a8ca0; }
.search-box { display:flex; gap:10px; margin-bottom:28px; }
.search-box input { flex:1; padding:13px 16px; border:1px solid #d0e3f5; border-radius:8px; font-size:15px; }
.search-box button { padding:13px 30px; background:#185fa5; color:#fff; border:none; border-radius:8px; font-size:15px; cursor:pointer; }

/* 防骗口诀装饰区 */
.motto { background:linear-gradient(120deg,#0c447c,#185fa5 60%,#1d9e75); border-radius:16px; padding:26px 28px 22px; margin:0 0 30px; box-shadow:0 10px 30px rgba(12,68,124,.2); }
.motto h2 { margin:0 0 4px; color:#fff; font-size:22px; letter-spacing:2px; }
.motto .sub { margin:0 0 20px; color:#cfe3f7; font-size:13px; }
.motto-row { display:flex; gap:16px; flex-wrap:wrap; }
.motto-card { flex:1; min-width:150px; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.28); border-radius:12px; padding:18px 14px; text-align:center; color:#fff; }
.motto-card .num { font-size:30px; }
.motto-card b { display:block; font-size:20px; letter-spacing:2px; margin:6px 0; }
.motto-card span { font-size:12px; color:#e4f0fb; line-height:1.5; display:block; }
.hotline { margin-top:18px; text-align:center; background:#ffe6a8; color:#7a4b06; font-weight:bold; font-size:15px; padding:10px; border-radius:8px; letter-spacing:1px; }

/* 热门推荐 */
.hot-list { display:flex; gap:18px; flex-wrap:wrap; margin-bottom:36px; }
.hot-item { flex:1; min-width:230px; background:#fff; border:1px solid #e3ebf4; border-radius:14px; overflow:hidden; text-decoration:none; color:#33445a; transition:transform .2s, box-shadow .2s; }
.hot-item:hover { transform:translateY(-5px); box-shadow:0 12px 26px rgba(12,68,124,.15); }
.hot-item .pic { height:130px; position:relative; overflow:hidden; }
.hot-item .pic img { width:100%; height:100%; object-fit:cover; display:block; }
.hot-item .tag { position:absolute; top:10px; left:10px; font-size:12px; color:#fff; background:#1d9e75; padding:3px 10px; border-radius:10px; }
.hot-item .body { padding:14px 16px; }
.hot-item h3 { font-size:15px; margin:0 0 6px; line-height:1.5; }
.hot-item .cat { font-size:12px; color:#95a5b6; }


/* 底部署名 */
.footer { text-align:center; color:#8b9bb0; font-size:13px; padding:22px 0; border-top:1px solid #e3ebf4; background:#fff; }
.footer b { color:#55697d; }
</style>
</head>
<body>

<?php include 'nav.php'; ?>

<!-- 欢迎横幅 -->
<div class="banner" id="banner">
<img src="images/banner1.jpg" class="active" alt="反诈宣传图 1">
<img src="images/banner2.jpg" alt="反诈宣传图 2">
<img src="images/banner3.jpg" alt="反诈宣传图 3">
<img src="images/banner4.jpg" alt="反诈宣传图 4">
<img src="images/banner5.jpg" alt="反诈宣传图 5">
<button class="arrow prev" id="prevBtn" aria-label="上一张">&#10094;</button>
<button class="arrow next" id="nextBtn" aria-label="下一张">&#10095;</button>
<div class="dots" id="dots">
<div class="dot active" data-i="0"></div>
<div class="dot" data-i="1"></div>
<div class="dot" data-i="2"></div>
<div class="dot" data-i="3"></div>
<div class="dot" data-i="4"></div>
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

<!-- 反诈口诀装饰区 -->
<div class="motto">
<h2>反诈口诀 · 记心间</h2>
<p class="sub">面对花样翻新的诈骗套路，守住这四道关口</p>
<div class="motto-row">
<div class="motto-card"><div class="num">🚫</div><b>不轻信</b><span>陌生来电与短信<br>先核实再相信</span></div>
<div class="motto-card"><div class="num">🔒</div><b>不透露</b><span>验证码和密码<br>绝不告诉他人</span></div>
<div class="motto-card"><div class="num">💰</div><b>不转账</b><span>凡是要求汇款<br>先多方核实</span></div>
<div class="motto-card"><div class="num">🎁</div><b>不贪心</b><span>天上不掉馅饼<br>小利藏大陷阱</span></div>
</div>
<div class="hotline">☎ 遇到可疑情况拨打 96110 反诈专线 · 下载"国家反诈中心"App</div>
</div>

<h2 class="sec-title">热门推荐</h2>
<div class="hot-list">
<?php
// 配图数组：按顺序对应三条热门推荐
$hotPics = ['images/hot-service.jpg', 'images/hot-shua.jpg', 'images/hot-loan.jpg'];
$i = 0; // 图片序号
?>
<?php foreach ($hot as $h): ?>
<a class="hot-item" href="resource.php?id=<?php echo $h['id']; ?>">
<div class="pic">
<img src="<?php echo $hotPics[$i % 3]; ?>" alt="">
<span class="tag"><?php echo $h['type'] === 'video' ? '视频' : '图文'; ?></span>
</div>
<div class="body">
<h3><?php echo htmlspecialchars($h['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
<span class="cat"><?php echo htmlspecialchars($h['category_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
</div>
</a>
<?php $i++; ?>
<?php endforeach; ?>
</div>

<h2 class="sec-title">选择学习分类</h2>
<div class="cards">
<?php
// 分类配图：用分类 id 作下标，正好对应 1反诈/2钓鱼/3病毒
$catPics = [
    1 => 'images/cat-fraud.jpg',
    2 => 'images/cat-phishing.jpg',
    3 => 'images/cat-virus.jpg',
];
?>
<?php foreach ($cats as $c): ?>
<a class="card" href="category.php?id=<?php echo $c['id']; ?>">
<div class="cover"><img src="<?php echo $catPics[$c['id']]; ?>" alt=""></div>
<div class="inner-pad">
<h2><?php echo htmlspecialchars($c['category_name'], ENT_QUOTES, 'UTF-8'); ?><span class="cnt"><?php echo intval($c['res_count']); ?> 篇资源</span></h2>
<p><?php echo htmlspecialchars($c['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
<span class="go">进入学习 →</span>
</div>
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
<script>
  var imgs  = document.querySelectorAll('#banner img');
  var dots  = document.querySelectorAll('#dots .dot');
  var index = 0;
  var timer = null;

  // 显示第 i 张图，同时高亮对应的小圆点
  function show(i) {
    index = (i + imgs.length) % imgs.length;
    for (var k = 0; k < imgs.length; k++) {
      imgs[k].classList.toggle('active', k === index);
      dots[k].classList.toggle('active', k === index);
    }
  }

  // 每 3 秒切到下一张
  function play() {
    timer = setInterval(function () { show(index + 1); }, 3000);
  }
  function stop() { clearInterval(timer); }

  // 点左右箭头
  document.getElementById('prevBtn').onclick = function () { show(index - 1); };
  document.getElementById('nextBtn').onclick = function () { show(index + 1); };

  // 点小圆点，跳到对应的那张
  dots.forEach(function (d) {
    d.onclick = function () { show(parseInt(d.getAttribute('data-i'), 10)); };
  });

  // 鼠标移上去暂停，移开继续
  var box = document.getElementById('banner');
  box.onmouseenter = stop;
  box.onmouseleave = play;

  play(); // 页面加载后启动自动轮播
</script>

</body>
</html>
