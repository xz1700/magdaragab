<?php
/* ========================================
   نظام التقويم الإلكتروني - ملف الإعدادات
   ======================================== */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'exam_system');

// إعدادات الجلسة
define('SESSION_TIMEOUT', 1800); // 30 دقيقة

// إعدادات الأمان
define('HASH_ALGORITHM', 'sha256');

// إنشاء الاتصال بقاعدة البيانات
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
    
    // التحقق من الاتصال
    if ($conn->connect_error) {
        die("خطأ في الاتصال بقاعدة البيانات: " . $conn->connect_error);
    }
    
    // تعيين الترميز
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("خطأ في الاتصال: " . $e->getMessage());
}

// بدء الجلسة
session_start();

// التحقق من انتهاء الجلسة
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    session_destroy();
    header('Location: index.php');
    exit();
}

$_SESSION['last_activity'] = time();

// دالة التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// دالة الحصول على معلومات المستخدم الحالي
function getCurrentUser() {
    global $conn;
    
    if (!isLoggedIn()) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $query = "SELECT * FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// دالة التحقق من الدور
function checkRole($required_role) {
    global $conn;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    $query = "SELECT r.role_name FROM users u 
              JOIN roles r ON u.role_id = r.role_id 
              WHERE u.user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    return $user && $user['role_name'] === $required_role;
}

// دالة تشفير كلمة المرور
function hashPassword($password) {
    return hash(HASH_ALGORITHM, $password . 'exam_system_salt');
}

// دالة التحقق من كلمة المرور
function verifyPassword($password, $hash) {
    return hashPassword($password) === $hash;
}

// دالة تنظيف المدخلات
function sanitizeInput($input) {
    global $conn;
    return $conn->real_escape_string(trim($input));
}

// دالة الحصول على رسالة خطأ آمنة
function getSafeErrorMessage($error) {
    error_log($error);
    return "حدث خطأ في النظام. يرجى المحاولة لاحقاً.";
}

// دالة إعادة التوجيه
function redirect($url) {
    header("Location: $url");
    exit();
}

// دالة تسجيل الدخول
function login($username, $password) {
    global $conn;
    
    $username = sanitizeInput($username);
    $password = sanitizeInput($password);
    
    $query = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (verifyPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_id'] = $user['role_id'];
            return true;
        }
    }
    
    return false;
}

// دالة تسجيل الخروج
function logout() {
    session_destroy();
    redirect('index.php');
}

// دالة إنشاء حساب جديد
function registerUser($fullName, $username, $email, $password, $roleId) {
    global $conn;
    
    $fullName = sanitizeInput($fullName);
    $username = sanitizeInput($username);
    $email = sanitizeInput($email);
    $password = hashPassword($password);
    
    // التحقق من عدم وجود المستخدم
    $query = "SELECT * FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return false;
    }
    
    // إدراج المستخدم الجديد
    $query = "INSERT INTO users (username, password, email, role_id, full_name) 
              VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssii", $username, $password, $email, $roleId, $fullName);
    
    return $stmt->execute();
}

// دالة الحصول على جميع الأسئلة
function getAllQuestions() {
    global $conn;
    
    $query = "SELECT * FROM questions ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// دالة الحصول على جميع الاختبارات
function getAllExams() {
    global $conn;
    
    $query = "SELECT * FROM exams ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// دالة الحصول على نتائج الطالب
function getStudentResults($studentId) {
    global $conn;
    
    $query = "SELECT r.*, e.exam_title, e.subject FROM results r 
              JOIN exams e ON r.exam_id = e.exam_id 
              WHERE r.student_id = ? 
              ORDER BY r.submitted_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// دالة الحصول على إحصائيات الاختبار
function getExamStatistics($examId) {
    global $conn;
    
    $query = "SELECT 
                COUNT(DISTINCT r.student_id) as total_students,
                AVG(r.score) as average_score,
                MAX(r.score) as highest_score,
                MIN(r.score) as lowest_score,
                AVG(r.percentage) as average_percentage
              FROM results r 
              WHERE r.exam_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $examId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result ? $result->fetch_assoc() : null;
}

// دالة الحصول على تحليل جودة الأسئلة
function getQuestionAnalysis($questionId) {
    global $conn;
    
    $query = "SELECT 
                COUNT(DISTINCT sa.student_id) as total_attempts,
                SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) as correct_count,
                ROUND((SUM(CASE WHEN sa.is_correct = 1 THEN 1 ELSE 0 END) / COUNT(DISTINCT sa.student_id)) * 100, 2) as success_rate
              FROM student_answers sa 
              WHERE sa.question_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $questionId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result ? $result->fetch_assoc() : null;
}

?>
