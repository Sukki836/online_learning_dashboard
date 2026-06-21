<?php
/**
 * api.php
 * MySQL Backend API Router for Learning BI Dashboard
 */

require_once 'config.php';

header('Content-Type: application/json');

// Get action
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Helper to send json error
function sendError($message) {
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Helper to send json success
function sendSuccess($data = []) {
    echo json_encode(array_merge(['success' => true], $data));
    exit;
}

try {
    $pdo = getDBConnection(true);
} catch (PDOException $e) {
    sendError("Database connection failed. Make sure to run db_setup.php first. Error: " . $e->getMessage());
}

switch ($action) {
    
    case 'login':
        // Read JSON payload
        $input = json_decode(file_get_contents('php://input'), true);
        $email = isset($input['email']) ? trim($input['email']) : '';
        $password = isset($input['password']) ? $input['password'] : '';
        
        if (empty($email) || empty($password)) {
            sendError('Please enter both email and password.');
        }
        
        // 1. Check Admin Account
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password_hash'])) {
            $user = [
                'role' => 'admin',
                'email' => $admin['email'],
                'name' => $admin['name'],
                'id' => 'admin-' . $admin['id']
            ];
            $_SESSION['user'] = $user;
            sendSuccess(['user' => $user]);
        }
        
        // 2. Check Student Account
        $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ?");
        $stmt->execute([$email]);
        $student = $stmt->fetch();
        
        if ($student && password_verify($password, $student['password_hash'])) {
            $user = [
                'role' => 'student',
                'email' => $student['email'],
                'name' => $student['name'],
                'id' => $student['id']
            ];
            $_SESSION['user'] = $user;
            sendSuccess(['user' => $user]);
        }
        
        sendError('Invalid email or password credentials.');
        break;
        
    case 'logout':
        unset($_SESSION['user']);
        session_destroy();
        sendSuccess();
        break;
        
    case 'get_session':
        if (isset($_SESSION['user'])) {
            sendSuccess(['user' => $_SESSION['user']]);
        } else {
            sendSuccess(['user' => null]);
        }
        break;
        
    case 'get_kpis':
        $category = isset($_GET['category']) ? $_GET['category'] : 'All';
        $dateRange = isset($_GET['dateRange']) ? intval($_GET['dateRange']) : 30;
        
        // Count total students
        if ($category === 'All') {
            $stmt = $pdo->query("SELECT COUNT(*) FROM students");
            $totalStudents = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'");
            $activeUsers = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT AVG(completion_rate) FROM courses");
            $avgCompletion = floatval($stmt->fetchColumn());
            
            $stmt = $pdo->query("SELECT AVG(attendance_rate) FROM students");
            $avgAttendance = intval($stmt->fetchColumn());
            
            $stmt = $pdo->query("SELECT SUM(revenue) FROM courses");
            $totalRevenue = floatval($stmt->fetchColumn());
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE category = ?");
            $stmt->execute([$category]);
            $totalStudents = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE category = ? AND status = 'Active'");
            $stmt->execute([$category]);
            $activeUsers = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT AVG(completion_rate) FROM courses WHERE category = ?");
            $stmt->execute([$category]);
            $avgCompletion = floatval($stmt->fetchColumn());
            
            $stmt = $pdo->prepare("SELECT AVG(attendance_rate) FROM students WHERE category = ?");
            $stmt->execute([$category]);
            $avgAttendance = intval($stmt->fetchColumn());
            
            $stmt = $pdo->prepare("SELECT SUM(revenue) FROM courses WHERE category = ?");
            $stmt->execute([$category]);
            $totalRevenue = floatval($stmt->fetchColumn());
        }
        
        // Get watchTime from daily usage
        $stmt = $pdo->prepare("SELECT SUM(watch_time) FROM (SELECT watch_time FROM daily_usage ORDER BY date DESC LIMIT ?) as recent");
        $stmt->execute([$dateRange]);
        $totalWatchTime = intval($stmt->fetchColumn());
        
        sendSuccess([
            'kpis' => [
                'totalStudents' => intval($totalStudents),
                'activeUsers' => intval($activeUsers),
                'completionRate' => round($avgCompletion, 1),
                'revenue' => $totalRevenue,
                'attendanceRate' => $avgAttendance,
                'watchTime' => $totalWatchTime
            ]
        ]);
        break;
        
    case 'get_charts':
        $category = isset($_GET['category']) ? $_GET['category'] : 'All';
        $dateRange = isset($_GET['dateRange']) ? intval($_GET['dateRange']) : 30;
        
        // 1. Daily usage trend
        $stmt = $pdo->prepare("SELECT date, active_users, watch_time FROM daily_usage ORDER BY date ASC LIMIT ?");
        // Get last $dateRange days
        $stmt = $pdo->prepare("SELECT * FROM (SELECT date, active_users, watch_time FROM daily_usage ORDER BY date DESC LIMIT ?) as sub ORDER BY date ASC");
        $stmt->execute([$dateRange]);
        $dailyData = $stmt->fetchAll();
        
        // 2. Category doughnut data
        if ($category === 'All') {
            $stmt = $pdo->query("SELECT category, SUM(students_enrolled) as studentsEnrolled FROM courses GROUP BY category");
            $categoryData = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare("SELECT category, SUM(students_enrolled) as studentsEnrolled FROM courses WHERE category = ? GROUP BY category");
            $stmt->execute([$category]);
            $categoryData = $stmt->fetchAll();
        }
        
        // 3. Program completions bar chart
        if ($category === 'All') {
            $stmt = $pdo->query("SELECT title, completion_rate as completionRate FROM courses ORDER BY completion_rate DESC LIMIT 5");
            $completionData = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare("SELECT title, completion_rate as completionRate FROM courses WHERE category = ? ORDER BY completion_rate DESC LIMIT 5");
            $stmt->execute([$category]);
            $completionData = $stmt->fetchAll();
        }
        
        // 4. Peak Usage Hours
        $stmt = $pdo->query("SELECT hour, sessions FROM hourly_usage ORDER BY id ASC");
        $hourlyData = $stmt->fetchAll();
        
        // 5. Avg Attendance (Pie chart helper)
        if ($category === 'All') {
            $stmt = $pdo->query("SELECT AVG(attendance_rate) FROM students");
            $avgAttendance = intval($stmt->fetchColumn());
        } else {
            $stmt = $pdo->prepare("SELECT AVG(attendance_rate) FROM students WHERE category = ?");
            $stmt->execute([$category]);
            $avgAttendance = intval($stmt->fetchColumn());
        }
        
        sendSuccess([
            'dailyUsage' => $dailyData,
            'categoryShare' => $categoryData,
            'completionRates' => $completionData,
            'hourlyUsage' => $hourlyData,
            'avgAttendance' => $avgAttendance
        ]);
        break;
        
    case 'get_students':
        $search = isset($_GET['searchQuery']) ? trim($_GET['searchQuery']) : '';
        $status = isset($_GET['status']) ? $_GET['status'] : 'All';
        $category = isset($_GET['category']) ? $_GET['category'] : 'All';
        
        $sortBy = isset($_GET['sortBy']) ? $_GET['sortBy'] : 'name';
        $sortOrder = isset($_GET['sortOrder']) && strtolower($_GET['sortOrder']) === 'desc' ? 'desc' : 'asc';
        
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
        $offset = ($page - 1) * $limit;
        
        // Build query
        $whereClauses = [];
        $params = [];
        
        if (!empty($search)) {
            // Join courses table to support searching by course name too
            $whereClauses[] = "(students.name LIKE ? OR students.email LIKE ? OR courses.title LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        if ($status !== 'All') {
            $whereClauses[] = "students.completion_status = ?";
            $params[] = $status;
        }
        
        if ($category !== 'All') {
            $whereClauses[] = "students.category = ?";
            $params[] = $category;
        }
        
        $whereSql = '';
        if (count($whereClauses) > 0) {
            $whereSql = "WHERE " . implode(" AND ", $whereClauses);
        }
        
        // Validate sort column
        $allowedSort = ['name', 'progress', 'watch_time_hours', 'attendance_rate', 'joined_date', 'course_title'];
        if ($sortBy === 'course') {
            $sortByColumn = 'courses.title';
        } else {
            $sortByColumn = in_array($sortBy, $allowedSort) ? 'students.' . $sortBy : 'students.name';
        }
        
        // Count query
        $countQuery = "SELECT COUNT(*) FROM students 
                       LEFT JOIN courses ON students.course_id = courses.id 
                       $whereSql";
        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute($params);
        $totalCount = intval($stmtCount->fetchColumn());
        
        // Select query
        $selectQuery = "SELECT students.*, courses.title as courseTitle 
                        FROM students 
                        LEFT JOIN courses ON students.course_id = courses.id 
                        $whereSql 
                        ORDER BY $sortByColumn $sortOrder 
                        LIMIT $limit OFFSET $offset";
        
        $stmtSelect = $pdo->prepare($selectQuery);
        $stmtSelect->execute($params);
        $studentsList = $stmtSelect->fetchAll();
        
        sendSuccess([
            'students' => $studentsList,
            'totalCount' => $totalCount,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => ceil($totalCount / $limit)
        ]);
        break;
        
    case 'add_student':
        $input = json_decode(file_get_contents('php://input'), true);
        $name = isset($input['name']) ? trim($input['name']) : '';
        $email = isset($input['email']) ? trim($input['email']) : '';
        $courseId = isset($input['courseId']) ? $input['courseId'] : '';
        
        if (empty($name) || empty($email) || empty($courseId)) {
            sendError('All student details are required.');
        }
        
        // Validate email uniqueness
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            sendError('A student with this email address already exists.');
        }
        
        // Get course details for category
        $stmt = $pdo->prepare("SELECT category FROM courses WHERE id = ?");
        $stmt->execute([$courseId]);
        $courseCategory = $stmt->fetchColumn();
        if (!$courseCategory) {
            sendError('Invalid course selected.');
        }
        
        $newId = 's-' . time();
        $defaultPass = password_hash('student123', PASSWORD_BCRYPT);
        $today = date('Y-m-d');
        
        // Insert student
        $stmt = $pdo->prepare("INSERT INTO students (id, name, email, password_hash, joined_date, status, progress, watch_time_hours, last_active, course_id, category, completion_status, grade, assignment_status, attendance_rate) VALUES (?, ?, ?, ?, ?, 'Active', 0, 0, ?, ?, ?, 'In Progress', 'N/A', 'Pending', 100)");
        $stmt->execute([$newId, $name, $email, $defaultPass, $today, $today, $courseId, $courseCategory]);
        
        // Increment enrollment
        $pdo->prepare("UPDATE courses SET students_enrolled = students_enrolled + 1 WHERE id = ?")->execute([$courseId]);
        
        sendSuccess(['studentId' => $newId]);
        break;
        
    case 'update_student':
        $input = json_decode(file_get_contents('php://input'), true);
        $id = isset($_GET['id']) ? $_GET['id'] : '';
        $name = isset($input['name']) ? trim($input['name']) : '';
        $email = isset($input['email']) ? trim($input['email']) : '';
        $courseId = isset($input['courseId']) ? $input['courseId'] : '';
        
        if (empty($id) || empty($name) || empty($email) || empty($courseId)) {
            sendError('All student profile details are required.');
        }
        
        // Validate email uniqueness excluding current student
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetchColumn() > 0) {
            sendError('Email address is already in use by another student.');
        }
        
        // Fetch current student course to see if course changed
        $stmt = $pdo->prepare("SELECT course_id FROM students WHERE id = ?");
        $stmt->execute([$id]);
        $oldCourseId = $stmt->fetchColumn();
        
        if ($oldCourseId === false) {
            sendError('Student not found.');
        }
        
        // Get course details for category
        $stmt = $pdo->prepare("SELECT category FROM courses WHERE id = ?");
        $stmt->execute([$courseId]);
        $courseCategory = $stmt->fetchColumn();
        if (!$courseCategory) {
            sendError('Invalid course selected.');
        }
        
        $pdo->beginTransaction();
        
        if ($oldCourseId !== $courseId) {
            // Course changed: decrement old, increment new, reset progress
            $pdo->prepare("UPDATE courses SET students_enrolled = GREATEST(0, students_enrolled - 1) WHERE id = ?")->execute([$oldCourseId]);
            $pdo->prepare("UPDATE courses SET students_enrolled = students_enrolled + 1 WHERE id = ?")->execute([$courseId]);
            
            $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ?, course_id = ?, category = ?, progress = 0, watch_time_hours = 0, completion_status = 'In Progress', grade = 'N/A', assignment_status = 'Pending' WHERE id = ?");
            $stmt->execute([$name, $email, $courseId, $courseCategory, $id]);
        } else {
            // Just update basic profile
            $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$name, $email, $id]);
        }
        
        $pdo->commit();
        sendSuccess();
        break;
        
    case 'delete_student':
        $id = isset($_GET['id']) ? $_GET['id'] : '';
        if (empty($id)) {
            sendError('Student ID is missing.');
        }
        
        // Get student's course_id before delete
        $stmt = $pdo->prepare("SELECT course_id FROM students WHERE id = ?");
        $stmt->execute([$id]);
        $courseId = $stmt->fetchColumn();
        
        if ($courseId !== false) {
            $pdo->beginTransaction();
            
            // Delete student
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$id]);
            
            // Decrement enrolled
            $pdo->prepare("UPDATE courses SET students_enrolled = GREATEST(0, students_enrolled - 1) WHERE id = ?")->execute([$courseId]);
            
            $pdo->commit();
            sendSuccess();
        } else {
            sendError('Student record not found.');
        }
        break;
        
    case 'get_courses':
        $stmt = $pdo->query("SELECT * FROM courses ORDER BY title ASC");
        $courses = $stmt->fetchAll();
        sendSuccess(['courses' => $courses]);
        break;
        
    case 'study_progress':
        // Simulates progress increments
        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = isset($input['studentId']) ? $input['studentId'] : '';
        $amount = isset($input['amount']) ? intval($input['amount']) : 10;
        
        if (empty($studentId)) {
            sendError('Student ID is missing.');
        }
        
        // Get current progress
        $stmt = $pdo->prepare("SELECT progress, watch_time_hours, course_id FROM students WHERE id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            sendError('Student not found.');
        }
        
        $newProgress = min(100, $student['progress'] + $amount);
        $newWatchHours = round($student['watch_time_hours'] + ($amount * 0.4), 1);
        $today = date('Y-m-d');
        
        $completionStatus = "In Progress";
        $grade = "N/A";
        if ($newProgress === 100) {
            $completionStatus = "Completed";
            $grade = "A";
        }
        
        $stmt = $pdo->prepare("UPDATE students SET progress = ?, watch_time_hours = ?, last_active = ?, completion_status = ?, grade = ? WHERE id = ?");
        $stmt->execute([$newProgress, $newWatchHours, $today, $completionStatus, $grade, $studentId]);
        
        // Fetch updated student data
        $stmt = $pdo->prepare("SELECT students.*, courses.title as courseTitle FROM students LEFT JOIN courses ON students.course_id = courses.id WHERE students.id = ?");
        $stmt->execute([$studentId]);
        $updatedStudent = $stmt->fetch();
        
        sendSuccess(['student' => $updatedStudent]);
        break;
        
    case 'submit_assignment':
        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = isset($input['studentId']) ? $input['studentId'] : '';
        
        if (empty($studentId)) {
            sendError('Student ID is missing.');
        }
        
        $stmt = $pdo->prepare("UPDATE students SET assignment_status = 'Submitted' WHERE id = ?");
        $stmt->execute([$studentId]);
        
        // Fetch updated student data
        $stmt = $pdo->prepare("SELECT students.*, courses.title as courseTitle FROM students LEFT JOIN courses ON students.course_id = courses.id WHERE students.id = ?");
        $stmt->execute([$studentId]);
        $updatedStudent = $stmt->fetch();
        
        sendSuccess(['student' => $updatedStudent]);
        break;
        
    case 'save_profile':
        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = isset($input['studentId']) ? $input['studentId'] : '';
        $name = isset($input['name']) ? trim($input['name']) : '';
        $email = isset($input['email']) ? trim($input['email']) : '';
        
        if (empty($studentId) || empty($name) || empty($email)) {
            sendError('Name and email parameters are required.');
        }
        
        // Validate email uniqueness
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE email = ? AND id != ?");
        $stmt->execute([$email, $studentId]);
        if ($stmt->fetchColumn() > 0) {
            sendError('Email address is already in use by another student.');
        }
        
        $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $email, $studentId]);
        
        // Sync session user
        if (isset($_SESSION['user']) && $_SESSION['user']['id'] === $studentId) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
        }
        
        sendSuccess(['user' => $_SESSION['user']]);
        break;
        
    case 'get_insights':
        $stmt = $pdo->query("SELECT * FROM insights ORDER BY id ASC");
        $insights = $stmt->fetchAll();
        sendSuccess(['insights' => $insights]);
        break;
        
    case 'get_student_portal_data':
        $studentId = isset($_GET['studentId']) ? $_GET['studentId'] : '';
        if (empty($studentId)) {
            sendError('Student ID is missing.');
        }
        
        // Fetch student profile and courses details
        $stmt = $pdo->prepare("SELECT students.*, courses.title as courseTitle, courses.instructor as courseInstructor, courses.rating as courseRating FROM students LEFT JOIN courses ON students.course_id = courses.id WHERE students.id = ?");
        $stmt->execute([$studentId]);
        $studentData = $stmt->fetch();
        
        if (!$studentData) {
            sendError('Student record not found.');
        }
        
        sendSuccess(['student' => $studentData]);
        break;
        
    default:
        sendError('Invalid API action endpoint.');
        break;
}
?>
