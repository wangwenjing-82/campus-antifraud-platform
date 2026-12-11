<?php
// 公共导航栏 - 校园反诈科普平台
// 作用：全站统一导航，各页面用 include 'nav.php'; 引入
// 当前页高亮：用 $_SERVER['PHP_SELF'] 取当前文件名判断

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current = basename($_SERVER['PHP_SELF']);   // 当前页面文件名
$isLoginNav = isset($_SESSION['user_id']);
$navRole = $isLoginNav ? $_SESSION['role'] : '';
$navName = $isLoginNav ? $_SESSION['real_name'] : '';

// 前台导航项：[显示文字 => 链接地址]
// 分类学习必须带 id，默认进第一个分类，否则会显示"未知分类"
$navItems = [
    '首页' => 'home.php',
    '分类学习' => 'category.php?id=1',
    '在线答题' => 'quiz.php?category_id=1',
];
?>
<style>
.topbar { background:linear-gradient(120deg,#0c447c,#185fa5 60%,#1d9e75); color:#fff; display:flex; align-items:center; padding:0 32px; min-height:72px; flex-wrap:wrap; box-shadow:0 4px 18px rgba(12,68,124,.18); }
.topbar .brand { font-size:26px; font-weight:bold; letter-spacing:2px; display:flex; flex-direction:column; line-height:1.2; }
.topbar .brand .theme-line { font-size:12px; font-weight:normal; color:#ffe6a8; letter-spacing:0; margin-top:4px; }
.topbar .nav { margin-left:auto; display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
.topbar .nav a { color:#e4f0fb; text-decoration:none; font-size:14px; padding:9px 20px; border-radius:22px; border:1px solid rgba(255,255,255,.28); transition:background .2s,color .2s; }
.topbar .nav a:hover { background:rgba(255,255,255,.16); color:#fff; }
.topbar .nav a.on { color:#0c447c; background:#fff; border-color:#fff; font-weight:bold; }
.topbar .nav a.btn { background:#fff; color:#0c447c; border-color:#fff; font-weight:bold; }
.topbar .nav .user { color:#fff; font-size:14px; padding:8px 12px; }
</style>
<div class="topbar">
<div class="brand">
<span>校园反诈科普平台</span>
<span class="theme-line">以"五心"苏式工匠为统一主题 · 为学校设计数字形象 · 用数字技术讲好校园反诈故事</span>
</div>
<div class="nav">
<?php foreach ($navItems as $label => $link): ?>
<?php $linkFile = strtok($link, '?'); // 取 ? 前面的文件名用于高亮判断 ?>
<a href="<?php echo $link; ?>" class="<?php echo $current === $linkFile ? 'on' : ''; ?>"><?php echo $label; ?></a>
<?php endforeach; ?>
<?php if ($isLoginNav): ?>
<?php if ($navRole === 'student'): ?>
<a href="my_learning.php" class="<?php echo $current === 'my_learning.php' ? 'on' : ''; ?>">我的学习</a>
<?php endif; ?>
<?php if ($navRole === 'admin' || $navRole === 'teacher'): ?>
<a href="stats.php" class="<?php echo $current === 'stats.php' ? 'on' : ''; ?>">学习统计</a>
<a href="admin.php" class="<?php echo $current === 'admin.php' ? 'on' : ''; ?>">后台管理</a>
<?php endif; ?>
<span class="user">欢迎，<?php echo htmlspecialchars($navName, ENT_QUOTES, 'UTF-8'); ?></span>
<a class="btn" href="logout.php">退出</a>
<?php else: ?>
<a class="btn" href="login.php">登录</a>
<?php endif; ?>
</div>
</div>
