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
    $stmt = $conn->prepare("SELECT id, title, type, file_path, duration FROM resource WHERE category_id = ? AND status = 1 AND title LIKE ? ORDER BY id");
    $stmt->bind_param('is', $category_id, $like);   // i=整数, s=字符串
} else {
    // 没搜索词：查该分类全部资源
    $stmt = $conn->prepare("SELECT id, title, type, file_path, duration FROM resource WHERE category_id = ? AND status = 1 ORDER BY id");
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
body { font-family:"微软雅黑", sans-serif; background:#eef3f9; margin:0; padding:24px; line-height:1.6; }
.wrap { max-width:960px; margin:0 auto; }
h1 { color:#185fa5; }
.back { color:#666; text-decoration:none; }
.item { background:#fff; border:1px solid #d0e3f5; border-radius:10px; padding:16px; margin-bottom:12px; }
.item h2 { color:#0f6e56; font-size:18px; margin:0 0 8px; }
.tag { font-size:12px; color:#fff; background:#185fa5; padding:2px 8px; border-radius:10px; }
.empty { color:#888; }
.search { display:flex; gap:8px; margin:16px 0; }
.search input { flex:1; padding:8px 12px; border:1px solid #d0e3f5; border-radius:6px; font-size:14px; }
.search button { padding:8px 20px; background:#185fa5; color:#fff; border:none; border-radius:6px; cursor:pointer; }
.search a { padding:8px 12px; color:#666; text-decoration:none; }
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
<?php foreach ($resources as $r): ?>
<div class="item">
<h2><?php echo htmlspecialchars($r['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
<p><span class="tag"><?php echo $r['type'] === 'video' ? '视频' : '图文'; ?></span></p>
<p><a href="resource.php?id=<?php echo $r['id']; ?>">查看内容 →</a></p>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>

</div>
</body>
</html>
