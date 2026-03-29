<?php
include 'config.php';

// التحقق من تسجيل الدخول والدور
if (!isLoggedIn() || !checkRole('Student')) {
    redirect('index.php');
}

$user = getCurrentUser();

// الحصول على معلومات الطالب
$query = "SELECT * FROM students WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$student_id = $student['student_id'];

// الحصول على جميع الاختبارات المتاحة
$query = "SELECT * FROM exams ORDER BY created_at DESC";
$result = $conn->query($query);
$exams = $result->fetch_all(MYSQLI_ASSOC);

// الحصول على نتائج الطالب
$results = getStudentResults($student_id);

// معالجة بدء الاختبار
$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : null;
$exam_in_progress = null;

if ($exam_id) {
    $query = "SELECT * FROM exams WHERE exam_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exam_in_progress = $result->fetch_assoc();
    
    // الحصول على أسئلة الاختبار
    $query = "SELECT q.* FROM questions q 
              JOIN exam_questions eq ON q.question_id = eq.question_id 
              WHERE eq.exam_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exam_questions = $result->fetch_all(MYSQLI_ASSOC);
}

// معالجة تقديم الاختبار
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_exam') {
    $exam_id = intval($_POST['exam_id']);
    $answers = isset($_POST['answers']) ? $_POST['answers'] : [];
    
    // حساب النتيجة
    $correct_count = 0;
    $total_questions = count($answers);
    
    foreach ($answers as $question_id => $answer) {
        $question_id = intval($question_id);
        
        // الحصول على الإجابة الصحيحة
        $query = "SELECT correct_answer FROM questions WHERE question_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $question = $result->fetch_assoc();
        
        $is_correct = ($answer === $question['correct_answer']) ? 1 : 0;
        if ($is_correct) $correct_count++;
        
        // حفظ إجابة الطالب
        $query = "INSERT INTO student_answers (student_id, exam_id, question_id, submitted_answer, is_correct) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iiisi", $student_id, $exam_id, $question_id, $answer, $is_correct);
        $stmt->execute();
    }
    
    // حساب النسبة المئوية
    $percentage = ($total_questions > 0) ? ($correct_count / $total_questions) * 100 : 0;
    
    // حفظ النتيجة
    $query = "INSERT INTO results (student_id, exam_id, score, total_questions, percentage) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiiii", $student_id, $exam_id, $correct_count, $total_questions, $percentage);
    
    if ($stmt->execute()) {
        $success_message = "تم تقديم الاختبار بنجاح";
        $exam_in_progress = null;
        $results = getStudentResults($student_id);
    }
}

// الحصول على نتيجة محددة
$view_result_id = isset($_GET['result_id']) ? intval($_GET['result_id']) : null;
$view_result = null;
$view_result_answers = null;

if ($view_result_id) {
    $query = "SELECT * FROM results WHERE result_id = ? AND student_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $view_result_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $view_result = $result->fetch_assoc();
    
    if ($view_result) {
        // الحصول على الإجابات
        $query = "SELECT sa.*, q.question_text, q.correct_answer FROM student_answers sa 
                  JOIN questions q ON sa.question_id = q.question_id 
                  WHERE sa.exam_id = ? AND sa.student_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $view_result['exam_id'], $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $view_result_answers = $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الطالب - نظام التقويم الإلكتروني</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-nav">
            <h1>لوحة تحكم الطالب</h1>
            <div>
                <span>مرحباً، <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="auth.php?action=logout" class="btn btn-danger" style="margin-right: 1rem;">تسجيل الخروج</a>
            </div>
        </div>
    </header>
    
    <div class="sidebar">
        <ul>
            <li><a href="#" class="active">الرئيسية</a></li>
            <li><a href="#exams">الاختبارات المتاحة</a></li>
            <li><a href="#results">النتائج</a></li>
        </ul>
    </div>
    
    <div class="container">
        <div class="main-content">
            <h2>مرحباً بك في لوحة التحكم</h2>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <div class="grid">
                <div class="card">
                    <div class="card-title">إجمالي الاختبارات</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo count($exams); ?></div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-title">الاختبارات المكتملة</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo count($results); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- قسم الاختبار الجاري -->
        <?php if ($exam_in_progress && isset($exam_questions)): ?>
            <div class="main-content">
                <h2>الاختبار: <?php echo htmlspecialchars($exam_in_progress['exam_title']); ?></h2>
                
                <div style="background-color: #fff3cd; padding: 1rem; border-radius: 4px; margin-bottom: 1rem;">
                    <strong>الوقت المتبقي:</strong> <span id="examTimer" style="color: #e74c3c; font-weight: bold;">--:--</span>
                </div>
                
                <form method="POST" id="examForm" class="exam-container">
                    <input type="hidden" name="action" value="submit_exam">
                    <input type="hidden" name="exam_id" value="<?php echo $exam_in_progress['exam_id']; ?>">
                    
                    <?php foreach ($exam_questions as $index => $question): ?>
                        <div class="question-box">
                            <div class="question-number">السؤال <?php echo $index + 1; ?> من <?php echo count($exam_questions); ?></div>
                            <div class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></div>
                            
                            <div class="options">
                                <label class="option">
                                    <input type="radio" name="answers[<?php echo $question['question_id']; ?>]" value="A" required>
                                    <span>أ) <?php echo htmlspecialchars($question['option_a']); ?></span>
                                </label>
                                
                                <label class="option">
                                    <input type="radio" name="answers[<?php echo $question['question_id']; ?>]" value="B" required>
                                    <span>ب) <?php echo htmlspecialchars($question['option_b']); ?></span>
                                </label>
                                
                                <label class="option">
                                    <input type="radio" name="answers[<?php echo $question['question_id']; ?>]" value="C" required>
                                    <span>ج) <?php echo htmlspecialchars($question['option_c']); ?></span>
                                </label>
                                
                                <label class="option">
                                    <input type="radio" name="answers[<?php echo $question['question_id']; ?>]" value="D" required>
                                    <span>د) <?php echo htmlspecialchars($question['option_d']); ?></span>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" class="btn btn-success btn-block" style="margin-top: 2rem;">تقديم الاختبار</button>
                </form>
            </div>
            
            <script>
                startExamTimer(<?php echo $exam_in_progress['duration']; ?>);
            </script>
        <?php endif; ?>
        
        <!-- قسم الاختبارات المتاحة -->
        <div class="main-content" id="exams">
            <h2>الاختبارات المتاحة</h2>
            
            <?php if (count($exams) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>عنوان الاختبار</th>
                            <th>المادة</th>
                            <th>المدة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exams as $exam): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($exam['exam_title']); ?></td>
                                <td><?php echo htmlspecialchars($exam['subject']); ?></td>
                                <td><?php echo $exam['duration']; ?> دقيقة</td>
                                <td>
                                    <a href="?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-primary">بدء الاختبار</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <div class="empty-state-text">لا توجد اختبارات متاحة حالياً</div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- قسم النتائج -->
        <div class="main-content" id="results">
            <h2>نتائجي</h2>
            
            <?php if ($view_result && $view_result_answers): ?>
                <div class="card">
                    <div class="card-title">تفاصيل النتيجة</div>
                    <div class="card-body">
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
                                    <p><strong>إجابتك:</strong> <?php echo $answer['submitted_answer']; ?></p>
                                    <p><strong>الإجابة الصحيحة:</strong> <?php echo $answer['correct_answer']; ?></p>
                                    
                                    <?php if ($answer['is_correct']): ?>
                                        <p style="color: #27ae60;"><strong>✓ صحيح</strong></p>
                                    <?php else: ?>
                                        <p style="color: #e74c3c;"><strong>✗ خطأ</strong></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <a href="student_dashboard.php" class="btn btn-secondary btn-block" style="margin-top: 1rem;">العودة</a>
                    </div>
                </div>
            <?php else: ?>
                <?php if (count($results) > 0): ?>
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
                            <?php foreach ($results as $result): ?>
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
                    <div class="empty-state">
                        <div class="empty-state-icon">📊</div>
                        <div class="empty-state-text">لم تقم بأي اختبارات بعد</div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>
