<?php
include 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'خطأ غير معروف'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'login') {
        $username = isset($_POST['username']) ? sanitizeInput($_POST['username']) : '';
        $password = isset($_POST['password']) ? sanitizeInput($_POST['password']) : '';
        
        if (empty($username) || empty($password)) {
            $response['message'] = 'يرجى ملء جميع الحقول';
            echo json_encode($response);
            exit;
        }
        
        if (login($username, $password)) {
            $response['success'] = true;
            $response['message'] = 'تم تسجيل الدخول بنجاح';
            
            // تحديد صفحة إعادة التوجيه بناءً على الدور
            $user = getCurrentUser();
            $query = "SELECT role_name FROM roles WHERE role_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user['role_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $role = $result->fetch_assoc();
            
            switch ($role['role_name']) {
                case 'Teacher':
                    $response['redirect'] = 'teacher_dashboard.php';
                    break;
                case 'Student':
                    $response['redirect'] = 'student_dashboard.php';
                    break;
                case 'Parent':
                    $response['redirect'] = 'parent_dashboard.php';
                    break;
                case 'Ministry':
                    $response['redirect'] = 'ministry_dashboard.php';
                    break;
                default:
                    $response['redirect'] = 'index.php';
            }
        } else {
            $response['message'] = 'اسم المستخدم أو كلمة المرور غير صحيحة';
        }
    } 
    elseif ($action === 'register') {
        $fullName = isset($_POST['fullName']) ? sanitizeInput($_POST['fullName']) : '';
        $username = isset($_POST['username']) ? sanitizeInput($_POST['username']) : '';
        $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
        $password = isset($_POST['password']) ? sanitizeInput($_POST['password']) : '';
        $role = isset($_POST['role']) ? intval($_POST['role']) : 0;
        
        if (empty($fullName) || empty($username) || empty($email) || empty($password) || $role === 0) {
            $response['message'] = 'يرجى ملء جميع الحقول';
            echo json_encode($response);
            exit;
        }
        
        // التحقق من صحة البيانات
        if (strlen($username) < 3) {
            $response['message'] = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل';
            echo json_encode($response);
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'البريد الإلكتروني غير صحيح';
            echo json_encode($response);
            exit;
        }
        
        if (strlen($password) < 6) {
            $response['message'] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
            echo json_encode($response);
            exit;
        }
        
        // التحقق من عدم وجود المستخدم
        $query = "SELECT * FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $response['message'] = 'اسم المستخدم أو البريد الإلكتروني موجود بالفعل';
            echo json_encode($response);
            exit;
        }
        
        // إدراج المستخدم الجديد
        $hashedPassword = hashPassword($password);
        $query = "INSERT INTO users (username, password, email, role_id, full_name) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssii", $username, $hashedPassword, $email, $role, $fullName);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            // إدراج بيانات إضافية بناءً على الدور
            if ($role == 2) { // Student
                $query = "INSERT INTO students (user_id, grade) VALUES (?, ?)";
                $stmt = $conn->prepare($query);
                $grade = "Unknown";
                $stmt->bind_param("is", $user_id, $grade);
                $stmt->execute();
            } elseif ($role == 1) { // Teacher
                $query = "INSERT INTO teachers (user_id, subject) VALUES (?, ?)";
                $stmt = $conn->prepare($query);
                $subject = "Unknown";
                $stmt->bind_param("is", $user_id, $subject);
                $stmt->execute();
            } elseif ($role == 3) { // Parent
                // يتم إدراج بيانات ولي الأمر لاحقاً عند ربطه بطالب
            }
            
            $response['success'] = true;
            $response['message'] = 'تم إنشاء الحساب بنجاح';
        } else {
            $response['message'] = 'حدث خطأ في إنشاء الحساب';
        }
    }
    elseif ($action === 'logout') {
        logout();
    }
}

echo json_encode($response);
?>
