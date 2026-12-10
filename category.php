<?php
// 分类资源列表页 - 校园反诈科普平台
// 作用：接收首页传来的分类 id，查出该分类下的资源并展示

// 1. 接收 id：isset 判断有没有传，intval 强制转成整数（挡掉非数字输入）
$category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
// 接收搜索关键词，trim 去掉前后空格
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// 2. 连接数据库（和 home.php 一样）
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 3. 查分类名：用 ? 占位，bind_param 把 id 填进去，防止 SQL 注入
$category_name = '未知分类';
$stmt = $conn->prepare("SELECT category_name FROM category WHERE id = ?");
$stmt->bind_param('i', $category_id);   // 'i' 表示这个参数是整数
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $category_name = $row['category_name'];
}
$stmt->close();
// 4. 查资源：有关键词就模糊搜索，没有就查全部
$resources = [];
if ($keyword !== '') {
    // 有搜索词：用 LIKE '%关键词%' 模糊匹配标题
    $like = '%' . $keyword . '%';
    $stmt = $conn->prepare("SELECT id, title, type, content, file_path, duration FROM resource WHERE category_id = ? AND status = 1 AND title LIKE ? ORDER BY id");
    $stmt->bind_param('is', $category_id, $like);   // i=整数, s=字符串
} else {
    // 没搜索词：查该分类全部资源
    $stmt = $conn->prepare("SELECT id, title, type, content, file_path, duration FROM resource WHERE category_id = ? AND status = 1 ORDER BY id");
    $stmt->bind_param('i', $category_id);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $resources[] = $row;
}
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($category_name, ENT_QUOTES, 'UTF-8'); ?> - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:linear-gradient(180deg,#e7f0fa 0%,#f4f8fd 35%,#eef3f9 100%); margin:0; padding:24px; line-height:1.6; color:#33445a; }
.wrap { max-width:1000px; margin:0 auto; }
h1 { color:#0c447c; font-size:26px; margin:14px 0 6px; }
.back { color:#66788a; text-decoration:none; font-size:14px; }
.cnt-line { color:#7a8ca0; font-size:14px; margin:0 0 18px; }
.search { display:flex; gap:8px; margin:0 0 24px; }
.search input { flex:1; padding:11px 14px; border:1px solid #d0e3f5; border-radius:8px; font-size:15px; }
.search button { padding:11px 24px; background:#185fa5; color:#fff; border:none; border-radius:8px; cursor:pointer; font-size:15px; }
.search a { padding:8px 12px; color:#666; text-decoration:none; }
.sec { font-size:17px; color:#0c447c; margin:0 0 14px; padding-left:12px; border-left:4px solid #185fa5; }
.list { display:flex; flex-direction:column; gap:16px; }
.item { display:flex; gap:18px; background:#fff; border:1px solid #e3ebf4; border-radius:14px; overflow:hidden; text-decoration:none; color:#33445a; box-shadow:0 4px 18px rgba(28,80,140,.08); transition:transform .2s, box-shadow .2s; position:relative; }
.item:hover { transform:translateY(-4px); box-shadow:0 12px 28px rgba(12,68,124,.16); }
.item .thumb { width:220px; min-height:150px; flex-shrink:0; position:relative; }
.item .thumb img { width:100%; height:100%; object-fit:cover; display:block; }
.item .badge { position:absolute; top:10px; left:10px; font-size:12px; color:#fff; padding:3px 11px; border-radius:10px; }
.item .badge.article { background:#185fa5; }
.item .badge.video { background:#1d9e75; }
.item .body { padding:16px 18px; flex:1; }
.item h2 { color:#0c447c; font-size:18px; margin:0 0 8px; }
.item .desc { font-size:13px; color:#7a8ca0; margin:0 0 12px; }
.item .go { font-size:14px; font-weight:bold; color:#185fa5; }
.item.new::after { content:"新"; position:absolute; top:10px; right:10px; background:#e8590c; color:#fff; font-size:11px; padding:2px 8px; border-radius:8px; }
.empty { color:#888; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<a class="back" href="home.php">← 返回首页</a>
<h1><?php echo htmlspecialchars($category_name, ENT_QUOTES, 'UTF-8'); ?></h1>
<!-- 搜索表单：GET 方式提交到本页 -->
<form class="search" method="get" action="">
<input type="hidden" name="id" value="<?php echo $category_id; ?>">
<input type="text" name="keyword" value="<?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>" placeholder="输入标题关键词，如：刷单">
<button type="submit">搜索</button>
<?php if ($keyword !== ''): ?>
<a href="category.php?id=<?php echo $category_id; ?>">清除搜索</a>
<?php endif; ?>
</form>

<?php if (empty($resources)): ?>
<p class="empty">该分类暂无资源，敬请期待。</p>
<?php else: ?>
<?php
// 缩略图数组：按序号循环取图，图是反诈主题装饰配图
$listPics = ['images/hot-shua.jpg', 'images/hot-service.jpg', 'images/hot-loan.jpg',
             'images/banner4.jpg', 'images/banner5.jpg', 'images/cat-fraud.jpg'];
$idx = 0;
?>
<?php foreach ($resources as $r): ?>
<?php
// 从正文截取前 60 个字做简介，去掉换行和空白
$summary = mb_substr(preg_replace('/\s+/', ' ', $r['content'] ?? '反诈科普视频，点击观看完整内容。'), 0, 60, 'UTF-8');
// id 大于等于 7 的是这次新增的图文，加"新"标记
$newClass = $r['id'] >= 7 ? ' new' : '';
$typeName = $r['type'] === 'video' ? 'video' : 'article';
$typeText = $r['type'] === 'video' ? '视频' : '图文';
?>
<a class="item<?php echo $newClass; ?>" href="resource.php?id=<?php echo $r['id']; ?>">
<div class="thumb">
<img src="<?php echo $listPics[$idx % count($listPics)]; ?>" alt="">
<span class="badge <?php echo $typeName; ?>"><?php echo $typeText; ?></span>
</div>
<div class="body">
<h2><?php echo htmlspecialchars($r['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
<p class="desc"><?php echo htmlspecialchars($summary, ENT_QUOTES, 'UTF-8'); ?>…</p>
<span class="go">查看内容 →</span>
</div>
</a>
<?php $idx++; ?>
<?php endforeach; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
