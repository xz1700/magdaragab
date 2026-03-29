<?php
include 'config.php';

// التحقق من تسجيل الدخول والدور
if (!isLoggedIn() || !checkRole('Teacher')) {
    redirect('index.php');
}

$user = getCurrentUser();

// الحصول على معلومات المعلم
$query = "SELECT * FROM teachers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$teacher = $result->fetch_assoc();
$teacher_id = $teacher['teacher_id'];

// معالجة إضافة سؤال جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_question') {
    $question_text = sanitizeInput($_POST['question_text']);
    $option_a = sanitizeInput($_POST['option_a']);
    $option_b = sanitizeInput($_POST['option_b']);
    $option_c = sanitizeInput($_POST['option_c']);
    $option_d = sanitizeInput($_POST['option_d']);
    $correct_answer = sanitizeInput($_POST['correct_answer']);
    $difficulty_level = sanitizeInput($_POST['difficulty_level']);
    $time_limit = intval($_POST['time_limit']);
    $subject = sanitizeInput($_POST['subject']);
    
    $query = "INSERT INTO questions (teacher_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty_level, time_limit, subject) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("issssssssi", $teacher_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $difficulty_level, $time_limit, $subject);
    
    if ($stmt->execute()) {
        $success_message = "تم إضافة السؤال بنجاح";
    } else {
        $error_message = "حدث خطأ في إضافة السؤال";
    }
}

// معالجة إنشاء اختبار جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_exam') {
    $exam_title = sanitizeInput($_POST['exam_title']);
    $subject = sanitizeInput($_POST['subject']);
    $duration = intval($_POST['duration']);
    
    $query = "INSERT INTO exams (teacher_id, exam_title, subject, duration) 
              VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("issi", $teacher_id, $exam_title, $subject, $duration);
    
    if ($stmt->execute()) {
        $exam_id = $conn->insert_id;
        $success_message = "تم إنشاء الاختبار بنجاح";
    } else {
        $error_message = "حدث خطأ في إنشاء الاختبار";
    }
}

// الحصول على أسئلة المعلم
$query = "SELECT * FROM questions WHERE teacher_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$questions = $result->fetch_all(MYSQLI_ASSOC);

// الحصول على اختبارات المعلم
$query = "SELECT * FROM exams WHERE teacher_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$exams = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المعلم - نظام التقويم الإلكتروني</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-nav">
            <h1>لوحة تحكم المعلم</h1>
            <div>
                <span>مرحباً، <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="auth.php?action=logout" class="btn btn-danger" style="margin-right: 1rem;">تسجيل الخروج</a>
            </div>
        </div>
    </header>
    
    <div class="sidebar">
        <ul>
            <li><a href="#" class="active">الرئيسية</a></li>
            <li><a href="#questions">إدارة الأسئلة</a></li>
            <li><a href="#exams">إدارة الاختبارات</a></li>
            <li><a href="#specifications">جدول المواصفات</a></li>
            <li><a href="#reports">التقارير</a></li>
        </ul>
    </div>
    
    <div class="container">
        <div class="main-content">
            <h2>مرحباً بك في لوحة التحكم</h2>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="grid">
                <div class="card">
                    <div class="card-title">إجمالي الأسئلة</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo count($questions); ?></div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-title">إجمالي الاختبارات</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo count($exams); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- قسم إضافة أسئلة -->
        <div class="main-content" id="questions">
            <h2>إدارة الأسئلة</h2>
            
            <div class="card">
                <div class="card-title">إضافة سؤال جديد</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_question">
                        
                        <div class="form-group">
                            <label for="question_text">نص السؤال</label>
                            <textarea id="question_text" name="question_text" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_a">الخيار أ</label>
                            <input type="text" id="option_a" name="option_a" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_b">الخيار ب</label>
                            <input type="text" id="option_b" name="option_b" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_c">الخيار ج</label>
                            <input type="text" id="option_c" name="option_c" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="option_d">الخيار د</label>
                            <input type="text" id="option_d" name="option_d" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="correct_answer">الإجابة الصحيحة</label>
                            <select id="correct_answer" name="correct_answer" required>
                                <option value="">اختر الإجابة الصحيحة</option>
                                <option value="A">أ</option>
                                <option value="B">ب</option>
                                <option value="C">ج</option>
                                <option value="D">د</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="difficulty_level">مستوى الصعوبة</label>
                            <select id="difficulty_level" name="difficulty_level" required>
                                <option value="">اختر مستوى الصعوبة</option>
                                <option value="Easy">سهل</option>
                                <option value="Medium">متوسط</option>
                                <option value="Hard">صعب</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="time_limit">الوقت المخصص للإجابة (بالثواني)</label>
                            <input type="number" id="time_limit" name="time_limit" min="1" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">المادة</label>
                            <input type="text" id="subject" name="subject" required>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-block">إضافة السؤال</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-title">قائمة الأسئلة</div>
                <div class="card-body">
                    <?php if (count($questions) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>السؤال</th>
                                    <th>المادة</th>
                                    <th>مستوى الصعوبة</th>
                                    <th>الوقت المخصص</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($questions as $question): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(substr($question['question_text'], 0, 50)); ?>...</td>
                                        <td><?php echo htmlspecialchars($question['subject']); ?></td>
                                        <td><?php echo htmlspecialchars($question['difficulty_level']); ?></td>
                                        <td><?php echo $question['time_limit']; ?> ثانية</td>
                                        <td>
                                            <button class="btn btn-warning" onclick="editQuestion(<?php echo $question['question_id']; ?>)">تعديل</button>
                                            <button class="btn btn-danger" onclick="deleteQuestion(<?php echo $question['question_id']; ?>)">حذف</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📝</div>
                            <div class="empty-state-text">لم تقم بإضافة أي أسئلة بعد</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- قسم إدارة الاختبارات -->
        <div class="main-content" id="exams">
            <h2>إدارة الاختبارات</h2>
            
            <div class="card">
                <div class="card-title">إنشاء اختبار جديد</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_exam">
                        
                        <div class="form-group">
                            <label for="exam_title">عنوان الاختبار</label>
                            <input type="text" id="exam_title" name="exam_title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">المادة</label>
                            <input type="text" id="subject" name="subject" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">مدة الاختبار (بالدقائق)</label>
                            <input type="number" id="duration" name="duration" min="1" required>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-block">إنشاء الاختبار</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-title">قائمة الاختبارات</div>
                <div class="card-body">
                    <?php if (count($exams) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>عنوان الاختبار</th>
                                    <th>المادة</th>
                                    <th>المدة</th>
                                    <th>تاريخ الإنشاء</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exams as $exam): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($exam['exam_title']); ?></td>
                                        <td><?php echo htmlspecialchars($exam['subject']); ?></td>
                                        <td><?php echo $exam['duration']; ?> دقيقة</td>
                                        <td><?php echo formatDate($exam['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-primary" onclick="editExam(<?php echo $exam['exam_id']; ?>)">تحرير</button>
                                            <button class="btn btn-danger" onclick="deleteExam(<?php echo $exam['exam_id']; ?>)">حذف</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📋</div>
                            <div class="empty-state-text">لم تقم بإنشاء أي اختبارات بعد</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- قسم جدول المواصفات -->
        <div class="main-content" id="specifications">
            <h2>جدول المواصفات</h2>
            
            <div class="card">
                <div class="card-title">إنشاء جدول مواصفات</div>
                <div class="card-body">
                    <p>جدول المواصفات يوضح توزيع الأسئلة حسب المحتوى ومستويات الصعوبة</p>
                    
                    <?php if (count($exams) > 0): ?>
                        <form method="POST">
                            <div class="form-group">
                                <label for="exam_select">اختر الاختبار</label>
                                <select id="exam_select" name="exam_id">
                                    <option value="">اختر اختباراً</option>
                                    <?php foreach ($exams as $exam): ?>
                                        <option value="<?php echo $exam['exam_id']; ?>">
                                            <?php echo htmlspecialchars($exam['exam_title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <button type="button" class="btn btn-primary" onclick="showSpecificationTable()">عرض الجدول</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning">يجب إنشاء اختبار أولاً</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- قسم التقارير -->
        <div class="main-content" id="reports">
            <h2>التقارير</h2>
            
            <div class="card">
                <div class="card-title">تقارير الاختبارات</div>
                <div class="card-body">
                    <p>يمكنك عرض تقارير أداء الطلاب وتحليل نتائج الاختبارات</p>
                    
                    <?php if (count($exams) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>الاختبار</th>
                                    <th>عدد الطلاب</th>
                                    <th>متوسط الدرجات</th>
                                    <th>أعلى درجة</th>
                                    <th>أقل درجة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exams as $exam): ?>
                                    <?php 
                                    $stats = getExamStatistics($exam['exam_id']);
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($exam['exam_title']); ?></td>
                                        <td><?php echo $stats['total_students'] ?? 0; ?></td>
                                        <td><?php echo round($stats['average_score'] ?? 0, 2); ?></td>
                                        <td><?php echo $stats['highest_score'] ?? 0; ?></td>
                                        <td><?php echo $stats['lowest_score'] ?? 0; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📊</div>
                            <div class="empty-state-text">لا توجد اختبارات للعرض</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
    <script>
        function editQuestion(questionId) {
            alert('سيتم تحرير السؤال: ' + questionId);
        }
        
        function deleteQuestion(questionId) {
            if (confirm('هل أنت متأكد من حذف هذا السؤال؟')) {
                alert('تم حذف السؤال');
            }
        }
        
        function editExam(examId) {
            alert('سيتم تحرير الاختبار: ' + examId);
        }
        
        function deleteExam(examId) {
            if (confirm('هل أنت متأكد من حذف هذا الاختبار؟')) {
                alert('تم حذف الاختبار');
            }
        }
        
        function showSpecificationTable() {
            alert('سيتم عرض جدول المواصفات');
        }
    </script>
</body>
</html>
