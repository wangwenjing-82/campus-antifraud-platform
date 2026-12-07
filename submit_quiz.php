<?php
// 判分页 - 校园反诈科普平台
// 作用：接收学生答案，自动判分，写入答题记录表

// 1. 接收数据
$paper_id = isset($_POST['paper_id']) ? intval($_POST['paper_id']) : 0;
$answers = isset($_POST['ans']) ? $_POST['ans'] : [];   // 学生答案数组

// 2. 连接数据库
$conn = @new mysqli('localhost', 'root', '', 'campus_antifraud');
if ($conn->connect_error) {
    die('数据库连接失败：' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// 权限校验：未登录禁止提交（AJAX 接口返回 JSON，不能跳登录页）
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'msg' => '未登录']);
    exit;
}
$student_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;   // 成绩归属当前登录用户



// 3. 查出这张卷每题的正确答案和分值
$sql = "SELECT q.id, q.answer, pq.score
        FROM paper_question pq
        JOIN question q ON pq.question_id = q.id
        WHERE pq.paper_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $paper_id);
$stmt->execute();
$result = $stmt->get_result();

// 存成"题号 => [正确答案, 分值]"的字典
$correctMap = [];
while ($row = $result->fetch_assoc()) {
    $correctMap[$row['id']] = ['answer' => $row['answer'], 'score' => intval($row['score'])];
}
$stmt->close();

// 4. 逐题判分
$totalScore = 0;      // 学生得分
$fullScore = 0;       // 满分
$results = [];        // 每题的对错详情，显示成绩时用

foreach ($correctMap as $qid => $info) {
    $fullScore += $info['score'];           // 累加满分
    $studentAns = isset($answers[$qid]) ? $answers[$qid] : '';

    // 关键：统一答案格式——学生答案可能是数组（多选），转成排序后的字符串
    if (is_array($studentAns)) {
        sort($studentAns);                  // 排序：['C','A'] → ['A','C']
        $studentStr = implode('', $studentAns);   // 拼接：'AC'
    } else {
        $studentStr = strtoupper(trim($studentAns));   // 单选：转成大写去空格
    }

    // 对比：学生答案 == 正确答案 就得分
    $isCorrect = ($studentStr === strtoupper($info['answer']));
    if ($isCorrect) {
        $totalScore += $info['score'];
    }
    $results[] = ['qid' => $qid, 'correct' => $isCorrect, 'student' => $studentStr, 'right' => $info['answer']];
}

// 5. 算正确率（保留2位小数）
$correctRate = $fullScore > 0 ? round($totalScore / $fullScore * 100, 2) : 0;

// 6. 写入答题记录表（先不写库，等下一块验证判分对了再加）
//    这里先用 session 暂存结果，下一块展示成绩时会用到
$_SESSION['quiz_result'] = [
    'score' => $totalScore,
    'full' => $fullScore,
    'rate' => $correctRate,
    'results' => $results
];
?>
<?php
// 7. 写入答题记录表
$answersJson = json_encode($answers, JSON_UNESCAPED_UNICODE);   // 学生答案转 JSON 存档
$stmt = $conn->prepare("INSERT INTO answer_record (student_id, paper_id, answers, score, correct_rate)
                        VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param('iisdd', $student_id, $paper_id, $answersJson, $totalScore, $correctRate);
$stmt->execute();
$stmt->close();
$conn->close();

// 取出 session 里的判分结果
$result = $_SESSION['quiz_result'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>测试结果 - 校园反诈科普平台</title>
<style>
body { font-family:"微软雅黑", sans-serif; background:#f5f7fa; margin:0; padding:24px; color:#333; }
.wrap { max-width:820px; margin:0 auto; }
.score-box { background:linear-gradient(135deg,#185fa5,#0f6e56); color:#fff; border-radius:16px; padding:32px; text-align:center; margin-bottom:24px; }
.score-box h1 { margin:0 0 12px; font-size:26px; }
.big-score { font-size:56px; font-weight:bold; }
.score-meta { color:#cfe3f7; font-size:15px; margin-top:8px; }
.q { background:#fff; border:1px solid #e3ebf4; border-radius:10px; padding:14px 18px; margin-bottom:10px; }
.right { border-left:4px solid #0f6e56; }
.wrong { border-left:4px solid #a32d2d; }
.q-status { font-weight:bold; margin-right:8px; }
.q-status.ok { color:#0f6e56; }
.q-status.no { color:#a32d2d; }
.q-detail { color:#66788a; font-size:13px; margin-top:6px; }
.back { display:inline-block; margin-top:16px; padding:10px 24px; background:#1a5fb4; color:#fff; border-radius:6px; text-decoration:none; }
</style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="wrap">
<div class="score-box">
<h1>测试完成！</h1>
<div class="big-score"><?php echo $result['score']; ?> 分</div>
<p class="score-meta">满分 <?php echo $result['full']; ?> 分　|　正确率 <?php echo $result['rate']; ?>%</p>
</div>

<?php foreach ($result['results'] as $r): ?>
<div class="q <?php echo $r['correct'] ? 'right' : 'wrong'; ?>">
<span class="q-status <?php echo $r['correct'] ? 'ok' : 'no'; ?>">
<?php echo $r['correct'] ? '✓ 正确' : '✗ 错误'; ?>
</span>
第 <?php echo $r['qid']; ?> 题
<div class="q-detail">你的答案：<?php echo htmlspecialchars($r['student'], ENT_QUOTES, 'UTF-8'); ?>
　|　正确答案：<?php echo htmlspecialchars($r['right'], ENT_QUOTES, 'UTF-8'); ?></div>
</div>
<?php endforeach; ?>

<a class="back" href="quiz.php?category_id=<?php echo $paper_id; ?>">再做一次</a>
<a class="back" href="home.php" style="background:#0c447c;">返回首页</a>
</div>

<?php include 'footer.php'; ?>
</body>
</html>

