/* ========================================
   نظام التقويم الإلكتروني - ملف JavaScript
   ======================================== */

// ========================================
// دوال التحقق من الصحة (Validation Functions)
// ========================================

function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

function validateUsername(username) {
    return username.length >= 3 && /^[a-zA-Z0-9_]+$/.test(username);
}

// ========================================
// دوال النماذج (Form Functions)
// ========================================

function validateLoginForm() {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();

    if (!username || !password) {
        showAlert('يرجى ملء جميع الحقول', 'danger');
        return false;
    }

    if (username.length < 3) {
        showAlert('اسم المستخدم يجب أن يكون 3 أحرف على الأقل', 'danger');
        return false;
    }

    if (password.length < 6) {
        showAlert('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'danger');
        return false;
    }

    return true;
}

function validateRegisterForm() {
    const fullName = document.getElementById('fullName').value.trim();
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value.trim();
    const confirmPassword = document.getElementById('confirmPassword').value.trim();
    const role = document.getElementById('role').value;

    if (!fullName || !username || !email || !password || !confirmPassword || !role) {
        showAlert('يرجى ملء جميع الحقول', 'danger');
        return false;
    }

    if (!validateUsername(username)) {
        showAlert('اسم المستخدم يجب أن يكون 3 أحرف على الأقل ويحتوي على أحرف وأرقام فقط', 'danger');
        return false;
    }

    if (!validateEmail(email)) {
        showAlert('البريد الإلكتروني غير صحيح', 'danger');
        return false;
    }

    if (!validatePassword(password)) {
        showAlert('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'danger');
        return false;
    }

    if (password !== confirmPassword) {
        showAlert('كلمات المرور غير متطابقة', 'danger');
        return false;
    }

    return true;
}

function validateQuestionForm() {
    const questionText = document.getElementById('questionText').value.trim();
    const optionA = document.getElementById('optionA').value.trim();
    const optionB = document.getElementById('optionB').value.trim();
    const optionC = document.getElementById('optionC').value.trim();
    const optionD = document.getElementById('optionD').value.trim();
    const correctAnswer = document.getElementById('correctAnswer').value;
    const difficulty = document.getElementById('difficulty').value;
    const timeLimit = document.getElementById('timeLimit').value;

    if (!questionText || !optionA || !optionB || !optionC || !optionD || !correctAnswer || !difficulty || !timeLimit) {
        showAlert('يرجى ملء جميع الحقول', 'danger');
        return false;
    }

    if (isNaN(timeLimit) || timeLimit <= 0) {
        showAlert('الوقت المخصص يجب أن يكون رقماً موجباً', 'danger');
        return false;
    }

    return true;
}

function validateExamForm() {
    const examTitle = document.getElementById('examTitle').value.trim();
    const subject = document.getElementById('subject').value.trim();
    const duration = document.getElementById('duration').value;

    if (!examTitle || !subject || !duration) {
        showAlert('يرجى ملء جميع الحقول', 'danger');
        return false;
    }

    if (isNaN(duration) || duration <= 0) {
        showAlert('مدة الاختبار يجب أن تكون رقماً موجباً', 'danger');
        return false;
    }

    return true;
}

// ========================================
// دوال التنبيهات (Alert Functions)
// ========================================

function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;

    const container = document.querySelector('.main-content') || document.body;
    container.insertBefore(alertDiv, container.firstChild);

    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// ========================================
// دوال الاختبار (Exam Functions)
// ========================================

let examTimer = null;
let remainingTime = 0;

function startExamTimer(duration) {
    remainingTime = duration * 60; // تحويل الدقائق إلى ثوان
    updateTimerDisplay();

    examTimer = setInterval(() => {
        remainingTime--;
        updateTimerDisplay();

        if (remainingTime <= 0) {
            clearInterval(examTimer);
            submitExam();
        }
    }, 1000);
}

function updateTimerDisplay() {
    const minutes = Math.floor(remainingTime / 60);
    const seconds = remainingTime % 60;
    const timerElement = document.getElementById('examTimer');

    if (timerElement) {
        timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

        if (remainingTime <= 300) { // آخر 5 دقائق
            timerElement.style.color = '#e74c3c';
        }
    }
}

function submitExam() {
    clearInterval(examTimer);
    showAlert('انتهت مدة الاختبار!', 'warning');
    document.getElementById('examForm').submit();
}

// ========================================
// دوال الجداول (Table Functions)
// ========================================

function deleteRow(button) {
    if (confirm('هل أنت متأكد من حذف هذا العنصر؟')) {
        button.closest('tr').remove();
        showAlert('تم حذف العنصر بنجاح', 'success');
    }
}

function editRow(button) {
    const row = button.closest('tr');
    const cells = row.querySelectorAll('td');

    cells.forEach((cell, index) => {
        if (index < cells.length - 1) {
            cell.contentEditable = true;
            cell.style.backgroundColor = '#fff3cd';
        }
    });

    button.textContent = 'حفظ';
    button.onclick = () => saveRow(button);
}

function saveRow(button) {
    const row = button.closest('tr');
    const cells = row.querySelectorAll('td');

    cells.forEach((cell, index) => {
        if (index < cells.length - 1) {
            cell.contentEditable = false;
            cell.style.backgroundColor = '';
        }
    });

    button.textContent = 'تعديل';
    button.onclick = () => editRow(button);
    showAlert('تم حفظ التغييرات بنجاح', 'success');
}

// ========================================
// دوال البحث والتصفية (Search & Filter Functions)
// ========================================

function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    const filter = input.value.toUpperCase();
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            if (cells[j].textContent.toUpperCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }

        row.style.display = found ? '' : 'none';
    }
}

// ========================================
// دوال الرسوم البيانية (Chart Functions)
// ========================================

function createChart(canvasId, chartType, labels, datasets) {
    const ctx = document.getElementById(canvasId).getContext('2d');

    new Chart(ctx, {
        type: chartType,
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'تحليل النتائج'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// ========================================
// دوال التصدير (Export Functions)
// ========================================

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    let csv = [];

    const rows = table.querySelectorAll('tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        let csvRow = [];

        cols.forEach(col => {
            csvRow.push('"' + col.textContent.trim() + '"');
        });

        csv.push(csvRow.join(','));
    });

    const csvContent = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv.join('\n'));
    const link = document.createElement('a');
    link.setAttribute('href', csvContent);
    link.setAttribute('download', filename + '.csv');
    link.click();
}

function printTable(tableId) {
    const table = document.getElementById(tableId);
    const printWindow = window.open('', '', 'height=400,width=800');

    printWindow.document.write('<html><head><title>طباعة</title>');
    printWindow.document.write('<link rel="stylesheet" href="style.css">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(table.outerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}

// ========================================
// دوال الحسابات (Calculation Functions)
// ========================================

function calculatePercentage(score, total) {
    return ((score / total) * 100).toFixed(2);
}

function calculateGrade(percentage) {
    if (percentage >= 90) return 'ممتاز';
    if (percentage >= 80) return 'جيد جداً';
    if (percentage >= 70) return 'جيد';
    if (percentage >= 60) return 'مقبول';
    return 'ضعيف';
}

function calculateAverage(scores) {
    const sum = scores.reduce((a, b) => a + b, 0);
    return (sum / scores.length).toFixed(2);
}

// ========================================
// دوال التخزين المحلي (Local Storage Functions)
// ========================================

function saveToLocalStorage(key, value) {
    localStorage.setItem(key, JSON.stringify(value));
}

function getFromLocalStorage(key) {
    const value = localStorage.getItem(key);
    return value ? JSON.parse(value) : null;
}

function removeFromLocalStorage(key) {
    localStorage.removeItem(key);
}

// ========================================
// دوال التوافقية (Utility Functions)
// ========================================

function formatDate(date) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(date).toLocaleDateString('ar-SA', options);
}

function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${minutes}:${secs.toString().padStart(2, '0')}`;
}

// ========================================
// تهيئة الصفحة (Page Initialization)
// ========================================

document.addEventListener('DOMContentLoaded', () => {
    // إضافة أي تهيئة عامة هنا
    console.log('تم تحميل نظام التقويم الإلكتروني');
});
