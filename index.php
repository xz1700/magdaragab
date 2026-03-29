<?php
include 'config.php';

// إذا كان المستخدم مسجل دخول، إعادة التوجيه إلى لوحة التحكم
if (isLoggedIn()) {
    $user = getCurrentUser();
    
    // الحصول على اسم الدور
    $query = "SELECT role_name FROM roles WHERE role_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user['role_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $role = $result->fetch_assoc();
    
    // إعادة التوجيه بناءً على الدور
    switch ($role['role_name']) {
        case 'Teacher':
            redirect('teacher_dashboard.php');
            break;
        case 'Student':
            redirect('student_dashboard.php');
            break;
        case 'Parent':
            redirect('parent_dashboard.php');
            break;
        case 'Ministry':
            redirect('ministry_dashboard.php');
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام التقويم الإلكتروني - الصفحة الرئيسية</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>نظام التقويم الإلكتروني</h2>
            <p style="text-align: center; color: #7f8c8d; margin-bottom: 2rem;">منصة تقييم الطلاب الشاملة</p>
            
            <div id="loginForm">
                <form onsubmit="return handleLogin(event)">
                    <div class="form-group">
                        <label for="username">اسم المستخدم</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">دخول</button>
                </form>
            </div>
            
            <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid #bdc3c7;">
            
            <p style="text-align: center; margin-bottom: 1rem;">ليس لديك حساب؟</p>
            <button type="button" class="btn btn-secondary btn-block" onclick="showRegisterForm()">إنشاء حساب جديد</button>
            
            <div id="registerForm" style="display: none;">
                <form onsubmit="return handleRegister(event)" style="margin-top: 1rem;">
                    <div class="form-group">
                        <label for="fullName">الاسم الكامل</label>
                        <input type="text" id="fullName" name="fullName" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="regUsername">اسم المستخدم</label>
                        <input type="text" id="regUsername" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="regPassword">كلمة المرور</label>
                        <input type="password" id="regPassword" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmPassword">تأكيد كلمة المرور</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">نوع الحساب</label>
                        <select id="role" name="role" required>
                            <option value="">اختر نوع الحساب</option>
                            <option value="2">طالب</option>
                            <option value="3">ولي أمر</option>
                            <option value="1">معلم</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-block">إنشاء الحساب</button>
                    <button type="button" class="btn btn-secondary btn-block" onclick="showLoginForm()" style="margin-top: 0.5rem;">العودة للدخول</button>
                </form>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
    <script>
        function showRegisterForm() {
            document.getElementById('loginForm').style.display = 'none';
            document.getElementById('registerForm').style.display = 'block';
        }
        
        function showLoginForm() {
            document.getElementById('loginForm').style.display = 'block';
            document.getElementById('registerForm').style.display = 'none';
        }
        
        function handleLogin(event) {
            event.preventDefault();
            
            if (!validateLoginForm()) {
                return false;
            }
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            // إرسال البيانات إلى ملف معالجة تسجيل الدخول
            const formData = new FormData();
            formData.append('action', 'login');
            formData.append('username', username);
            formData.append('password', password);
            
            fetch('auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('حدث خطأ في الاتصال', 'danger');
            });
            
            return false;
        }
        
        function handleRegister(event) {
            event.preventDefault();
            
            const fullName = document.getElementById('fullName').value;
            const username = document.getElementById('regUsername').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('regPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const role = document.getElementById('role').value;
            
            // التحقق من الصحة
            if (!fullName || !username || !email || !password || !confirmPassword || !role) {
                showAlert('يرجى ملء جميع الحقول', 'danger');
                return false;
            }
            
            if (!validateEmail(email)) {
                showAlert('البريد الإلكتروني غير صحيح', 'danger');
                return false;
            }
            
            if (password !== confirmPassword) {
                showAlert('كلمات المرور غير متطابقة', 'danger');
                return false;
            }
            
            if (password.length < 6) {
                showAlert('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'danger');
                return false;
            }
            
            // إرسال البيانات إلى ملف معالجة التسجيل
            const formData = new FormData();
            formData.append('action', 'register');
            formData.append('fullName', fullName);
            formData.append('username', username);
            formData.append('email', email);
            formData.append('password', password);
            formData.append('role', role);
            
            fetch('auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('تم إنشاء الحساب بنجاح. يرجى تسجيل الدخول', 'success');
                    setTimeout(() => {
                        showLoginForm();
                        document.getElementById('username').value = username;
                        document.getElementById('password').value = '';
                    }, 2000);
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('حدث خطأ في الاتصال', 'danger');
            });
            
            return false;
        }
    </script>
</body>
</html>
