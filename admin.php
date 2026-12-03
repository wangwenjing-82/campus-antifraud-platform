<?php
// 后台首页 - 校园反诈科普平台
// 作用：管理员/教师的后台入口，卡片列出各管理功能
// 学生登录也会被拦住（require_role 限制角色）

include 'auth.php';              // 先检查登录
require_role('admin', 'teacher'); // 只允许管理员和教师进入
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>后台管理 - 校园反诈科普平台</title>
<style>
* { box-sizing:border-box; }
body { font-family:"微软雅黑", sans-serif; background:#eef3f9; margin:0; color:#33445a; line-height:1.6; }
.topbar { background:#0c447c; color:#fff; display:flex; align-items:center; padding:0 28px; height:60px; }
.topbar .brand { font-size:17px; font-weight:bold; }
.topbar .nav { margin-left:auto; display:flex; align-items:center; gap:4px; }
.topbar .nav a { color:#cfe3f7; text-decoration:none; font-size:14px; padding:8px 14px; border-radius:6px; }
.topbar .nav a:hover { background:#185fa5; color:#fff; }
.topbar .nav .user { color:#fff; font-size:14px; padding:8px 12px; }
.banner { background:#185fa5; color:#fff; padding:30px 44px; }
.banner .inner { max-width:1080px; margin:0 auto; }
.banner h1 { margin:0 0 6px; font-size:26px; }
.banner p { margin:0; font-size:14px; color:#dceaf8; }
.wrap { max-width:1080px; margin:0 auto; padding:32px 24px 48px; }
.sec-title { font-size:19px; color:#0c447c; margin:0 0 18px; padding-left:12px; border-left:4px solid #185fa5; }
.cards { display:flex; gap:20px; flex-wrap:wrap; }
.card { flex:1; min-width:230px; background:#fff; border:1px solid #e3ebf4; border-radius:12px; padding:24px; text-decoration:none; display:block; transition:transform .2s, box-shadow .2s; }
.card:hover { transform:translateY(-4px); box-shadow:0 10px 26px rgba(12,68,124,.12); }
.icon { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:20px; font-weight:bold; margin-bottom:14px; }
.card h2 { font-size:17px; margin:0 0 8px; color:#0c447c; }
.card p { font-size:13px; color:#7a8ca0; margin:0 0 16px; }
.card .go { font-size:14px; font-weight:bold; color:#185fa5; }
.c1 .icon { background:#378add; } .c2 .icon { background:#1d9e75; }
.c3 .icon { background:#ba7517; } .c4 .icon { background:#534ab7; }
.footer { text-align:center; color:#8b9bb0; font-size:13px; padding:22px 0; border-top:1px solid #e3ebf4; background:#fff; }
.footer b { color:#55697d; }
</style>
</head>
<body>

<?php include 'nav.php'; ?>

<div class="banner">
<div class="inner">
<h1>后台管理首页</h1>
<p>用户、题库、学习记录与统计的统一管理入口</p>
</div>
</div>

<div class="wrap">
<h2 class="sec-title">管理功能</h2>
<div class="cards">
<?php if ($_SESSION['role'] === 'admin'): ?>
<a class="card c1" href="admin_users.php">
<div class="icon">用</div>
<h2>用户管理</h2>
<p>查看所有学生、教师和管理员账号信息</p>
<span class="go">进入管理 →</span>
</a>
<?php endif; ?>
<a class="card c2" href="admin_questions.php">
<div class="icon">题</div>
<h2>题库管理</h2>
<p>查看试题、题型、选项与正确答案</p>
<span class="go">进入管理 →</span>
</a>
<a class="card c3" href="admin_records.php">
<div class="icon">记</div>
<h2>学习记录管理</h2>
<p>查看学生视频观看与学习进度记录</p>
<span class="go">进入管理 →</span>
</a>
<a class="card c4" href="stats.php">
<div class="icon">统</div>
<h2>学习统计</h2>
<p>按班级、个人维度查看完成情况与正确率</p>
<span class="go">进入统计 →</span>
</a>
</div>
</div>

<?php include 'footer.php'; ?>

</body>
</html>
