<?php
include 'config.php';

// التحقق من تسجيل الدخول والدور
if (!isLoggedIn() || !checkRole('Parent')) {
    redirect('index.php');
}

$user = getCurrentUser();

// الحصول على معلومات ولي الأمر
$query = "SELECT * FROM parents WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$parent = $result->fetch_assoc();

// الحصول على الطلاب المرتبطين بولي الأمر
$query = "SELECT s.*, u.full_name FROM students s 
          JOIN users u ON s.user_id = u.user_id 
          JOIN parents p ON p.student_id = s.student_id 
          WHERE p.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$students = $result->fetch_all(MYSQLI_ASSOC);

// الحصول على نتائج الطلاب
$all_results = [];
foreach ($students as $student) {
    $student_results = getStudentResults($student['student_id']);
    $all_results[$student['student_id']] = $student_results;
}

// الحصول على نتيجة محددة
$view_result_id = isset($_GET['result_id']) ? intval($_GET['result_id']) : null;
$view_result = null;
$view_result_answers = null;
$selected_student_id = null;

if ($view_result_id) {
    foreach ($students as $student) {
        $query = "SELECT * FROM results WHERE result_id = ? AND student_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $view_result_id, $student['student_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $view_result = $result->fetch_assoc();
        
        if ($view_result) {
            $selected_student_id = $student['student_id'];
            
            // الحصول على الإجابات
            $query = "SELECT sa.*, q.question_text, q.correct_answer FROM student_answers sa 
                      JOIN questions q ON sa.question_id = q.question_id 
                      WHERE sa.exam_id = ? AND sa.student_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $view_result['exam_id'], $student['student_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $view_result_answers = $result->fetch_all(MYSQLI_ASSOC);
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم ولي الأمر - نظام التقويم الإلكتروني</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-nav">
            <h1>لوحة تحكم ولي الأمر</h1>
            <div>
                <span>مرحباً، <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="auth.php?action=logout" class="btn btn-danger" style="margin-right: 1rem;">تسجيل الخروج</a>
            </div>
        </div>
    </header>
    
    <div class="sidebar">
        <ul>
            <li><a href="#" class="active">الرئيسية</a></li>
            <li><a href="#students">الطلاب</a></li>
            <li><a href="#results">النتائج</a></li>
        </ul>
    </div>
    
    <div class="container">
        <div class="main-content">
            <h2>مرحباً بك في لوحة التحكم</h2>
            
            <div class="grid">
                <div class="card">
                    <div class="card-title">عدد الطلاب</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo count($students); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- قسم الطلاب -->
        <div class="main-content" id="students">
            <h2>الطلاب المرتبطون</h2>
            
            <?php if (count($students) > 0): ?>
                <div class="grid">
                    <?php foreach ($students as $student): ?>
                        <div class="card">
                            <div class="card-title"><?php echo htmlspecialchars($student['full_name']); ?></div>
                            <div class="card-body">
                                <p><strong>الصف:</strong> <?php echo htmlspecialchars($student['grade']); ?></p>
                                <p><strong>عدد الاختبارات المكتملة:</strong> <?php echo count($all_results[$student['student_id']]); ?></p>
                                
                                <?php if (count($all_results[$student['student_id']]) > 0): ?>
                                    <?php 
                                    $scores = array_map(function($r) { return $r['percentage']; }, $all_results[$student['student_id']]);
                                    $avg_percentage = calculateAverage($scores);
                                    ?>
                                    <p><strong>متوسط النسبة المئوية:</strong> <?php echo round($avg_percentage, 2); ?>%</p>
                                    <p><strong>التقدير العام:</strong> <?php echo calculateGrade($avg_percentage); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👨‍👩‍👧</div>
                    <div class="empty-state-text">لم يتم ربط أي طلاب بحسابك بعد</div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- قسم النتائج -->
        <div class="main-content" id="results">
            <h2>نتائج الطلاب</h2>
            
            <?php if ($view_result && $view_result_answers): ?>
                <div class="card">
                    <div class="card-title">تفاصيل النتيجة</div>
                    <div class="card-body">
                        <?php 
                        $student_name = '';
                        foreach ($students as $student) {
                            if ($student['student_id'] == $selected_student_id) {
                                $student_name = $student['full_name'];
                                break;
                            }
                        }
                        ?>
                        
                        <p style="margin-bottom: 1rem;"><strong>الطالب:</strong> <?php echo htmlspecialchars($student_name); ?></p>
                        
                        <div class="result-card">
                            <div class="result-score"><?php echo $view_result['score']; ?> / <?php echo $view_result['total_questions']; ?></div>
                            <div class="result-percentage"><?php echo round($view_result['percentage'], 2); ?>%</div>
                            <div class="result-details">
                                <div class="result-detail">
                                    <div class="result-detail-value"><?php echo calculateGrade($view_result['percentage']); ?></div>
                                    <div class="result-detail-label">التقدير</div>
                                </div>
                                <div class="result-detail">
                                    <div class="result-detail-value"><?php echo formatDate($view_result['submitted_at']); ?></div>
                                    <div class="result-detail-label">تاريخ التقديم</div>
                                </div>
                            </div>
                        </div>
                        
                        <h3 style="margin-top: 2rem; margin-bottom: 1rem;">تفاصيل الإجابات</h3>
                        
                        <?php foreach ($view_result_answers as $index => $answer): ?>
                            <div class="question-box" style="margin-bottom: 1rem;">
                                <div class="question-number">السؤال <?php echo $index + 1; ?></div>
                                <div class="question-text"><?php echo htmlspecialchars($answer['question_text']); ?></div>
                                
                                <div style="margin-top: 1rem;">
                                    <p><strong>إجابة الطالب:</strong> <?php echo $answer['submitted_answer']; ?></p>
                                    <p><strong>الإجابة الصحيحة:</strong> <?php echo $answer['correct_answer']; ?></p>
                                    
                                    <?php if ($answer['is_correct']): ?>
                                        <p style="color: #27ae60;"><strong>✓ صحيح</strong></p>
                                    <?php else: ?>
                                        <p style="color: #e74c3c;"><strong>✗ خطأ</strong></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <a href="parent_dashboard.php" class="btn btn-secondary btn-block" style="margin-top: 1rem;">العودة</a>
                    </div>
                </div>
            <?php else: ?>
                <?php if (count($students) > 0): ?>
                    <div class="card">
                        <div class="card-title">نتائج الطلاب</div>
                        <div class="card-body">
                            <?php foreach ($students as $student): ?>
                                <div style="margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid #bdc3c7;">
                                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">
                                        <?php echo htmlspecialchars($student['full_name']); ?>
                                    </h3>
                                    
                                    <?php if (count($all_results[$student['student_id']]) > 0): ?>
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>الاختبار</th>
                                                    <th>النتيجة</th>
                                                    <th>النسبة المئوية</th>
                                                    <th>التقدير</th>
                                                    <th>التاريخ</th>
                                                    <th>الإجراءات</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($all_results[$student['student_id']] as $result): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($result['exam_title']); ?></td>
                                                        <td><?php echo $result['score']; ?> / <?php echo $result['total_questions']; ?></td>
                                                        <td><?php echo round($result['percentage'], 2); ?>%</td>
                                                        <td><?php echo calculateGrade($result['percentage']); ?></td>
                                                        <td><?php echo formatDate($result['submitted_at']); ?></td>
                                                        <td>
                                                            <a href="?result_id=<?php echo $result['result_id']; ?>" class="btn btn-primary">عرض التفاصيل</a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p style="color: #7f8c8d;">لم يقم الطالب بأي اختبارات بعد</p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📊</div>
                        <div class="empty-state-text">لا توجد نتائج للعرض</div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>
