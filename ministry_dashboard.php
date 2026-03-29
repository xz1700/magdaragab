<?php
include 'config.php';

// التحقق من تسجيل الدخول والدور
if (!isLoggedIn() || !checkRole('Ministry')) {
    redirect('index.php');
}

$user = getCurrentUser();

// الحصول على إحصائيات عامة
$query = "SELECT COUNT(*) as total_users FROM users";
$result = $conn->query($query);
$total_users = $result->fetch_assoc()['total_users'];

$query = "SELECT COUNT(*) as total_students FROM students";
$result = $conn->query($query);
$total_students = $result->fetch_assoc()['total_students'];

$query = "SELECT COUNT(*) as total_exams FROM exams";
$result = $conn->query($query);
$total_exams = $result->fetch_assoc()['total_exams'];

$query = "SELECT COUNT(*) as total_results FROM results";
$result = $conn->query($query);
$total_results = $result->fetch_assoc()['total_results'];

// الحصول على إحصائيات الاختبارات
$query = "SELECT e.exam_id, e.exam_title, e.subject, 
          COUNT(DISTINCT r.student_id) as total_students,
          AVG(r.score) as average_score,
          AVG(r.percentage) as average_percentage,
          MAX(r.score) as highest_score,
          MIN(r.score) as lowest_score
          FROM exams e 
          LEFT JOIN results r ON e.exam_id = r.exam_id 
          GROUP BY e.exam_id, e.exam_title, e.subject
          ORDER BY e.created_at DESC";
$result = $conn->query($query);
$exam_statistics = $result->fetch_all(MYSQLI_ASSOC);

// الحصول على إحصائيات الأسئلة
$query = "SELECT q.question_id, q.question_text, q.difficulty_level, q.subject,
          COUNT(DISTINCT sa.student_id) as total_attempts,
          SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) as correct_count,
          ROUND((SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) / COUNT(DISTINCT sa.student_id)) * 100, 2) as success_rate
          FROM questions q 
          LEFT JOIN student_answers sa ON q.question_id = sa.question_id 
          GROUP BY q.question_id, q.question_text, q.difficulty_level, q.subject
          ORDER BY success_rate ASC
          LIMIT 10";
$result = $conn->query($query);
$question_analysis = $result->fetch_all(MYSQLI_ASSOC);

// الحصول على توزيع الدرجات
$query = "SELECT 
          SUM(CASE WHEN percentage >= 90 THEN 1 ELSE 0 END) as excellent,
          SUM(CASE WHEN percentage >= 80 AND percentage < 90 THEN 1 ELSE 0 END) as very_good,
          SUM(CASE WHEN percentage >= 70 AND percentage < 80 THEN 1 ELSE 0 END) as good,
          SUM(CASE WHEN percentage >= 60 AND percentage < 70 THEN 1 ELSE 0 END) as acceptable,
          SUM(CASE WHEN percentage < 60 THEN 1 ELSE 0 END) as poor
          FROM results";
$result = $conn->query($query);
$grade_distribution = $result->fetch_assoc();

// الحصول على أداء الطلاب حسب المادة
$query = "SELECT e.subject,
          COUNT(DISTINCT r.student_id) as total_students,
          AVG(r.percentage) as average_percentage,
          MAX(r.percentage) as highest_percentage,
          MIN(r.percentage) as lowest_percentage
          FROM exams e 
          LEFT JOIN results r ON e.exam_id = r.exam_id 
          GROUP BY e.subject
          ORDER BY average_percentage DESC";
$result = $conn->query($query);
$subject_performance = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الوزارة - نظام التقويم الإلكتروني</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header>
        <div class="header-nav">
            <h1>لوحة تحكم الوزارة</h1>
            <div>
                <span>مرحباً، <?php echo htmlspecialchars($user['full_name']); ?></span>
                <a href="auth.php?action=logout" class="btn btn-danger" style="margin-right: 1rem;">تسجيل الخروج</a>
            </div>
        </div>
    </header>
    
    <div class="sidebar">
        <ul>
            <li><a href="#" class="active">الرئيسية</a></li>
            <li><a href="#statistics">الإحصائيات</a></li>
            <li><a href="#exams">الاختبارات</a></li>
            <li><a href="#questions">تحليل الأسئلة</a></li>
            <li><a href="#reports">التقارير</a></li>
        </ul>
    </div>
    
    <div class="container">
        <div class="main-content">
            <h2>مرحباً بك في لوحة التحكم</h2>
            
            <div class="grid">
                <div class="card">
                    <div class="card-title">إجمالي المستخدمين</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo $total_users; ?></div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-title">إجمالي الطلاب</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo $total_students; ?></div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-title">إجمالي الاختبارات</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo $total_exams; ?></div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-title">إجمالي النتائج</div>
                    <div class="card-body">
                        <div class="stat-number"><?php echo $total_results; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- قسم الإحصائيات -->
        <div class="main-content" id="statistics">
            <h2>الإحصائيات العامة</h2>
            
            <div class="report-section">
                <h3>توزيع الدرجات</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>التقدير</th>
                            <th>النطاق</th>
                            <th>عدد النتائج</th>
                            <th>النسبة المئوية</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>ممتاز</td>
                            <td>90% - 100%</td>
                            <td><?php echo $grade_distribution['excellent'] ?? 0; ?></td>
                            <td><?php echo $total_results > 0 ? round(($grade_distribution['excellent'] / $total_results) * 100, 2) : 0; ?>%</td>
                        </tr>
                        <tr>
                            <td>جيد جداً</td>
                            <td>80% - 89%</td>
                            <td><?php echo $grade_distribution['very_good'] ?? 0; ?></td>
                            <td><?php echo $total_results > 0 ? round(($grade_distribution['very_good'] / $total_results) * 100, 2) : 0; ?>%</td>
                        </tr>
                        <tr>
                            <td>جيد</td>
                            <td>70% - 79%</td>
                            <td><?php echo $grade_distribution['good'] ?? 0; ?></td>
                            <td><?php echo $total_results > 0 ? round(($grade_distribution['good'] / $total_results) * 100, 2) : 0; ?>%</td>
                        </tr>
                        <tr>
                            <td>مقبول</td>
                            <td>60% - 69%</td>
                            <td><?php echo $grade_distribution['acceptable'] ?? 0; ?></td>
                            <td><?php echo $total_results > 0 ? round(($grade_distribution['acceptable'] / $total_results) * 100, 2) : 0; ?>%</td>
                        </tr>
                        <tr>
                            <td>ضعيف</td>
                            <td>أقل من 60%</td>
                            <td><?php echo $grade_distribution['poor'] ?? 0; ?></td>
                            <td><?php echo $total_results > 0 ? round(($grade_distribution['poor'] / $total_results) * 100, 2) : 0; ?>%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="report-section">
                <h3>أداء الطلاب حسب المادة</h3>
                <?php if (count($subject_performance) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>المادة</th>
                                <th>عدد الطلاب</th>
                                <th>متوسط النسبة المئوية</th>
                                <th>أعلى نسبة</th>
                                <th>أقل نسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subject_performance as $subject): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($subject['subject']); ?></td>
                                    <td><?php echo $subject['total_students'] ?? 0; ?></td>
                                    <td><?php echo round($subject['average_percentage'] ?? 0, 2); ?>%</td>
                                    <td><?php echo round($subject['highest_percentage'] ?? 0, 2); ?>%</td>
                                    <td><?php echo round($subject['lowest_percentage'] ?? 0, 2); ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-text">لا توجد بيانات للعرض</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- قسم الاختبارات -->
        <div class="main-content" id="exams">
            <h2>إحصائيات الاختبارات</h2>
            
            <?php if (count($exam_statistics) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>الاختبار</th>
                            <th>المادة</th>
                            <th>عدد الطلاب</th>
                            <th>متوسط الدرجات</th>
                            <th>متوسط النسبة</th>
                            <th>أعلى درجة</th>
                            <th>أقل درجة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exam_statistics as $exam): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($exam['exam_title']); ?></td>
                                <td><?php echo htmlspecialchars($exam['subject']); ?></td>
                                <td><?php echo $exam['total_students'] ?? 0; ?></td>
                                <td><?php echo round($exam['average_score'] ?? 0, 2); ?></td>
                                <td><?php echo round($exam['average_percentage'] ?? 0, 2); ?>%</td>
                                <td><?php echo $exam['highest_score'] ?? 0; ?></td>
                                <td><?php echo $exam['lowest_score'] ?? 0; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <div class="empty-state-text">لا توجد اختبارات للعرض</div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- قسم تحليل الأسئلة -->
        <div class="main-content" id="questions">
            <h2>تحليل جودة الأسئلة</h2>
            
            <div class="report-section">
                <h3>الأسئلة ذات أقل معدل نجاح</h3>
                
                <?php if (count($question_analysis) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>السؤال</th>
                                <th>المادة</th>
                                <th>مستوى الصعوبة</th>
                                <th>عدد المحاولات</th>
                                <th>عدد الإجابات الصحيحة</th>
                                <th>معدل النجاح</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($question_analysis as $question): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($question['question_text'], 0, 50)); ?>...</td>
                                    <td><?php echo htmlspecialchars($question['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($question['difficulty_level']); ?></td>
                                    <td><?php echo $question['total_attempts'] ?? 0; ?></td>
                                    <td><?php echo $question['correct_count'] ?? 0; ?></td>
                                    <td>
                                        <span style="color: <?php echo ($question['success_rate'] ?? 0) < 50 ? '#e74c3c' : '#27ae60'; ?>;">
                                            <?php echo round($question['success_rate'] ?? 0, 2); ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-text">لا توجد بيانات للعرض</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- قسم التقارير -->
        <div class="main-content" id="reports">
            <h2>التقارير الشاملة</h2>
            
            <div class="card">
                <div class="card-title">خيارات التصدير</div>
                <div class="card-body">
                    <button class="btn btn-primary" onclick="exportExamStatistics()">تصدير إحصائيات الاختبارات</button>
                    <button class="btn btn-primary" onclick="exportQuestionAnalysis()">تصدير تحليل الأسئلة</button>
                    <button class="btn btn-primary" onclick="printReport()">طباعة التقرير</button>
                </div>
            </div>
            
            <div class="card">
                <div class="card-title">ملخص التقرير</div>
                <div class="card-body">
                    <div class="report-section">
                        <h3>معلومات عامة</h3>
                        <ul style="list-style: none; padding: 0;">
                            <li style="padding: 0.5rem 0;"><strong>إجمالي المستخدمين:</strong> <?php echo $total_users; ?></li>
                            <li style="padding: 0.5rem 0;"><strong>إجمالي الطلاب:</strong> <?php echo $total_students; ?></li>
                            <li style="padding: 0.5rem 0;"><strong>إجمالي الاختبارات:</strong> <?php echo $total_exams; ?></li>
                            <li style="padding: 0.5rem 0;"><strong>إجمالي النتائج المسجلة:</strong> <?php echo $total_results; ?></li>
                        </ul>
                    </div>
                    
                    <?php if ($total_results > 0): ?>
                        <div class="report-section">
                            <h3>إحصائيات الأداء</h3>
                            <ul style="list-style: none; padding: 0;">
                                <li style="padding: 0.5rem 0;"><strong>نسبة الطلاب الممتازين:</strong> 
                                    <?php echo round(($grade_distribution['excellent'] / $total_results) * 100, 2); ?>%
                                </li>
                                <li style="padding: 0.5rem 0;"><strong>نسبة الطلاب الضعفاء:</strong> 
                                    <?php echo round(($grade_distribution['poor'] / $total_results) * 100, 2); ?>%
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
    <script>
        function exportExamStatistics() {
            const table = document.querySelector('table');
            if (table) {
                exportTableToCSV('exam-stats', 'احصائيات_الاختبارات');
            }
        }
        
        function exportQuestionAnalysis() {
            alert('سيتم تصدير تحليل الأسئلة');
        }
        
        function printReport() {
            window.print();
        }
    </script>
</body>
</html>
