<?php
// 登录页 - 校园反诈科普平台
// 作用：验证账号密码，成功后把用户身份存入 session

session_start();   // 启动会话，必须用在使用 $_SESSION 之前

$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$error = '';   // 存错误提示，初始为空

// 只有点了"登录"按钮（表单提交）才执行验证
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // 1. 按账号查用户（预处理防注入）
    $stmt = $conn->prepare("SELECT id, password, real_name, role, status FROM user WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // 2. 比对密码：数据库存的是 MD5 值，所以把输入密码也 MD5 后比对
        if (md5($password) === $row['password'] && $row['status'] == 1) {
            // 3. 登录成功：把身份写进 session
            $_SESSION['user_id']   = $row['id'];
            $_SESSION['real_name'] = $row['real_name'];
            $_SESSION['role']      = $row['role'];

            // 4. 按角色跳转：管理员去后台首页，学生去前台首页
            if ($row['role'] === 'admin' || $row['role'] === 'teacher') {
                header('Location: admin.php');
            } else {
                header('Location: home.php');
            }
            exit;   // 跳转后停止执行后面的代码
        } else {
            $error = '密码错误或账号已被禁用';
        }
    } else {
        $error = '账号不存在';
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>用户登录 - 校园反诈科普平台</title>
<style>
* { box-sizing:border-box; }
body { font-family:"微软雅黑","PingFang SC",sans-serif; margin:0; min-height:100vh; background:linear-gradient(120deg,#0c447c,#185fa5 60%,#1d9e75); display:flex; align-items:center; justify-content:center; padding:40px; color:#33445a; }
.login-shell { display:flex; max-width:960px; width:100%; background:#fff; border-radius:20px; overflow:hidden; box-shadow:0 20px 60px rgba(0,0,0,.28); }
.visual { width:46%; position:relative; min-height:540px; }
.visual img { width:100%; height:100%; object-fit:cover; display:block; }
.visual::after { content:""; position:absolute; inset:0; background:linear-gradient(180deg,rgba(12,68,124,.05),rgba(12,68,124,.82)); }
.visual .txt { position:absolute; bottom:32px; left:30px; right:30px; color:#fff; z-index:2; }
.visual .txt h2 { margin:0 0 10px; font-size:27px; line-height:1.35; text-shadow:0 2px 8px rgba(0,0,0,.4); }
.visual .txt p { margin:0; font-size:14px; color:#e4f0fb; }
.form { flex:1; padding:50px 48px; display:flex; flex-direction:column; justify-content:center; }
.form h1 { color:#0c447c; font-size:26px; margin:0 0 4px; }
.form .sub { color:#8899aa; font-size:13px; margin:0 0 28px; }
label { display:block; color:#44576a; font-size:14px; margin-bottom:6px; }
input { width:100%; padding:12px 14px; border:1px solid #d0e3f5; border-radius:10px; font-size:14px; margin-bottom:18px; background:#f8fbff; }
input:focus { outline:none; border-color:#185fa5; }
button { padding:13px; background:linear-gradient(90deg,#185fa5,#1d9e75); color:#fff; border:none; border-radius:24px; font-size:16px; font-weight:bold; cursor:pointer; margin-top:6px; }
.error { color:#a32d2d; background:#fdecea; padding:9px 12px; border-radius:6px; font-size:13px; margin-bottom:14px; text-align:center; }
.tip { color:#95a5b6; font-size:12px; text-align:center; margin-top:24px; line-height:1.9; }
.back { color:#185fa5; text-decoration:none; }
</style>
</head>
<body>
<div class="login-shell">
<div class="visual">
<img src="images/banner4.jpg" alt="反诈宣传图">
<div class="txt">
<h2>守护网络安全<br>从识破骗局开始</h2>
<p>校园反诈科普平台 · 学知识 · 识陷阱 · 做测试</p>
</div>
</div>
<div class="form">
<h1>校园反诈科普平台</h1>
<p class="sub">用户登录</p>
<?php if ($error !== ''): ?>
<div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<form method="post" action="">
<label>账号</label>
<input type="text" name="username" placeholder="请输入账号" required>
<label>密码</label>
<input type="password" name="password" placeholder="请输入密码" required>
<button type="submit">登 录</button>
</form>
<p class="tip">
演示学生账号（密码均为 123456）：<br>
stu003 张伟 / stu004 李娜 / stu005 王强 / stu006 刘洋 / stu007 陈静<br>
教师：tea001 李老师　|　管理员：admin 王文静<br>
请用不同账号登录测试，统计页才会按人区分数据<br>
<a class="back" href="home.php">← 返回首页</a>
</p>
</div>
</div>
</body>
</html>
