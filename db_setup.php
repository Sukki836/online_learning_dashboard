<?php
/**
 * db_setup.php
 * Script to create the database tables and seed them with initial data.
 */

require_once 'config.php';

$output = "";
$error = false;

try {
    // 1. Connect to MySQL without choosing a database
    $pdo = getDBConnection(false);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $output .= "✔ Database '" . DB_NAME . "' verified/created successfully.<br>";
    
    // Reconnect selecting the newly created database
    $pdo = getDBConnection(true);
    
    // 2. Drop existing tables to ensure a clean slate
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("DROP TABLE IF EXISTS insights;");
    $pdo->exec("DROP TABLE IF EXISTS hourly_usage;");
    $pdo->exec("DROP TABLE IF EXISTS daily_usage;");
    $pdo->exec("DROP TABLE IF EXISTS students;");
    $pdo->exec("DROP TABLE IF EXISTS admins;");
    $pdo->exec("DROP TABLE IF EXISTS courses;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    $output .= "✔ Dropped existing database tables (clean slate).<br>";
    
    // 3. Create Tables
    $sql_courses = "CREATE TABLE courses (
        id VARCHAR(50) PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        category VARCHAR(100) NOT NULL,
        instructor VARCHAR(255) NOT NULL,
        difficulty VARCHAR(50) NOT NULL,
        students_enrolled INT DEFAULT 0,
        completion_rate DECIMAL(5,2) DEFAULT 0.00,
        rating DECIMAL(3,2) DEFAULT 0.00,
        watch_time INT DEFAULT 0,
        revenue DECIMAL(10,2) DEFAULT 0.00,
        duration_hours INT DEFAULT 0
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_courses);
    $output .= "✔ Table 'courses' created.<br>";

    $sql_admins = "CREATE TABLE admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        name VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_admins);
    $output .= "✔ Table 'admins' created.<br>";

    $sql_students = "CREATE TABLE students (
        id VARCHAR(50) PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        joined_date DATE NOT NULL,
        status VARCHAR(50) DEFAULT 'Active',
        progress INT DEFAULT 0,
        watch_time_hours DECIMAL(6,2) DEFAULT 0.00,
        last_active DATE NOT NULL,
        course_id VARCHAR(50),
        category VARCHAR(100) NOT NULL,
        completion_status VARCHAR(50) DEFAULT 'In Progress',
        grade VARCHAR(5) DEFAULT 'N/A',
        assignment_status VARCHAR(50) DEFAULT 'Pending',
        attendance_rate INT DEFAULT 100,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_students);
    $output .= "✔ Table 'students' created.<br>";

    $sql_daily = "CREATE TABLE daily_usage (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date DATE UNIQUE NOT NULL,
        active_users INT DEFAULT 0,
        watch_time INT DEFAULT 0
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_daily);
    $output .= "✔ Table 'daily_usage' created.<br>";

    $sql_hourly = "CREATE TABLE hourly_usage (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hour VARCHAR(10) UNIQUE NOT NULL,
        sessions INT DEFAULT 0
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_hourly);
    $output .= "✔ Table 'hourly_usage' created.<br>";

    $sql_insights = "CREATE TABLE insights (
        id VARCHAR(50) PRIMARY KEY,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        timestamp VARCHAR(50) NOT NULL
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_insights);
    $output .= "✔ Table 'insights' created.<br>";

    // 4. Seed Courses
    $courses = [
        ['course-1', 'Intro to Machine Learning & AI', 'Tech', 'Dr. Sarah Jenkins', 'Intermediate', 6, 64.5, 4.8, 38400, 122500, 42],
        ['course-2', 'Advanced UX/UI Design Systems', 'Design', 'Michael Chang', 'Advanced', 6, 72.1, 4.9, 29120, 91000, 35],
        ['course-3', 'Full-Stack Web Dev Bootcamp', 'Tech', 'Elena Rostova', 'Beginner', 7, 51.8, 4.6, 82400, 206000, 60],
        ['course-4', 'Financial Modeling & Valuation', 'Business', 'David Miller, CFA', 'Advanced', 4, 78.4, 4.7, 16200, 67500, 24],
        ['course-5', 'Product Management Essentials', 'Business', 'Sophia Rodriguez', 'Beginner', 5, 69.8, 4.5, 25200, 84000, 28],
        ['course-6', 'Motion Design & 3D Web Graphics', 'Design', 'Marcus Aureli', 'Intermediate', 5, 59.2, 4.4, 11760, 49000, 30]
    ];
    $stmt = $pdo->prepare("INSERT INTO courses (id, title, category, instructor, difficulty, students_enrolled, completion_rate, rating, watch_time, revenue, duration_hours) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($courses as $c) {
        $stmt->execute($c);
    }
    $output .= "✔ Seeded 6 Courses.<br>";

    // 5. Seed Admin
    $admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt_admin = $pdo->prepare("INSERT INTO admins (email, password_hash, name) VALUES (?, ?, ?)");
    $stmt_admin->execute(['admin@platform.com', $admin_pass, 'Alex Danvers']);
    $output .= "✔ Seeded Admin: admin@platform.com / admin123.<br>";

    // 6. Seed Students (30 records)
    $student_pass = password_hash('student123', PASSWORD_BCRYPT);
    
    // Helper function to get dates relative to today
    function getPastDateString($daysAgo) {
        return date('Y-m-d', strtotime("-$daysAgo days"));
    }

    $students = [
        ['s-101', 'Alex Mercer', 'alex.mercer@gmail.com', $student_pass, getPastDateString(120), 'Active', 85, 32.5, getPastDateString(0), 'course-1', 'Tech', 'In Progress', 'A-', 'Pending', 94],
        ['s-102', 'Brie Larson', 'brie.l@yahoo.com', $student_pass, getPastDateString(95), 'Active', 100, 35.0, getPastDateString(2), 'course-2', 'Design', 'Completed', 'A+', 'Submitted', 98],
        ['s-103', 'Charles Xavier', 'professorx@mutant.edu', $student_pass, getPastDateString(60), 'Active', 42, 25.2, getPastDateString(1), 'course-3', 'Tech', 'In Progress', 'B', 'Pending', 85],
        ['s-104', 'Diana Prince', 'diana.prince@themsc.org', $student_pass, getPastDateString(45), 'Active', 100, 24.0, getPastDateString(5), 'course-4', 'Business', 'Completed', 'A', 'Submitted', 100],
        ['s-105', 'Ethan Hunt', 'e.hunt@imf.gov', $student_pass, getPastDateString(15), 'Active', 15, 4.2, getPastDateString(0), 'course-5', 'Business', 'In Progress', 'C+', 'Pending', 92],
        ['s-106', 'Fiona Gallagher', 'fiona.g@southside.com', $student_pass, getPastDateString(80), 'Inactive', 28, 10.0, getPastDateString(22), 'course-3', 'Tech', 'Dropped', 'F', 'Pending', 40],
        ['s-107', 'George Clark', 'g.clark@outlook.com', $student_pass, getPastDateString(110), 'Active', 92, 38.6, getPastDateString(1), 'course-1', 'Tech', 'In Progress', 'A', 'Submitted', 96],
        ['s-108', 'Hannah Abbott', 'hannah.a@hogwarts.uk', $student_pass, getPastDateString(40), 'Active', 100, 35.0, getPastDateString(3), 'course-2', 'Design', 'Completed', 'A-', 'Submitted', 95],
        ['s-109', 'Ian Malcolm', 'chaos.theory@jurassic.com', $student_pass, getPastDateString(55), 'Active', 61, 17.1, getPastDateString(0), 'course-5', 'Business', 'In Progress', 'B+', 'Pending', 88],
        ['s-110', 'Julia Roberts', 'j.roberts@cinema.com', $student_pass, getPastDateString(72), 'Active', 75, 22.5, getPastDateString(4), 'course-6', 'Design', 'In Progress', 'B-', 'Pending', 91],
        ['s-111', 'Kevin Bacon', 'sixdegrees@bacon.net', $student_pass, getPastDateString(30), 'Active', 48, 28.8, getPastDateString(0), 'course-3', 'Tech', 'In Progress', 'C', 'Pending', 82],
        ['s-112', 'Lara Croft', 'tomb.raider@croftmanor.co.uk', $student_pass, getPastDateString(150), 'Active', 100, 42.0, getPastDateString(1), 'course-1', 'Tech', 'Completed', 'A+', 'Submitted', 99],
        ['s-113', 'Miles Morales', 'brooklyn.spidey@web.net', $student_pass, getPastDateString(25), 'Active', 80, 28.0, getPastDateString(0), 'course-2', 'Design', 'In Progress', 'A', 'Submitted', 94],
        ['s-114', 'Nina Simone', 'jazz.queen@music.org', $student_pass, getPastDateString(90), 'Inactive', 95, 22.8, getPastDateString(15), 'course-4', 'Business', 'Dropped', 'A-', 'Submitted', 70],
        ['s-115', 'Oscar Isaac', 'o.isaac@acting.com', $student_pass, getPastDateString(65), 'Active', 50, 15.0, getPastDateString(3), 'course-6', 'Design', 'In Progress', 'B+', 'Pending', 89],
        ['s-116', 'Penelope Cruz', 'penelope.c@madrid.es', $student_pass, getPastDateString(35), 'Active', 90, 25.2, getPastDateString(1), 'course-5', 'Business', 'In Progress', 'A-', 'Submitted', 93],
        ['s-117', 'Quentin Tarantino', 'pulp.fiction@cinema.com', $student_pass, getPastDateString(105), 'Active', 100, 30.0, getPastDateString(8), 'course-6', 'Design', 'Completed', 'B+', 'Submitted', 90],
        ['s-118', 'Rachel Green', 'rachel.g@ralphlauren.com', $student_pass, getPastDateString(50), 'Active', 35, 9.8, getPastDateString(2), 'course-5', 'Business', 'In Progress', 'C+', 'Pending', 86],
        ['s-119', 'Steve Rogers', 'cap@avengers.org', $student_pass, getPastDateString(200), 'Active', 100, 60.0, getPastDateString(4), 'course-3', 'Tech', 'Completed', 'A+', 'Submitted', 100],
        ['s-120', 'Tony Stark', 'iamironman@stark.com', $student_pass, getPastDateString(180), 'Active', 100, 42.0, getPastDateString(0), 'course-1', 'Tech', 'Completed', 'A+', 'Submitted', 98],
        ['s-121', 'Ursula Buffay', 'ursula.b@twin.com', $student_pass, getPastDateString(45), 'Inactive', 10, 2.4, getPastDateString(32), 'course-2', 'Design', 'Dropped', 'D-', 'Pending', 30],
        ['s-122', 'Victor Stone', 'cyborg@star-labs.com', $student_pass, getPastDateString(85), 'Active', 88, 52.8, getPastDateString(0), 'course-3', 'Tech', 'In Progress', 'A-', 'Submitted', 97],
        ['s-123', 'Wanda Maximoff', 'scarletwitch@westview.gov', $student_pass, getPastDateString(70), 'Active', 95, 33.2, getPastDateString(1), 'course-2', 'Design', 'In Progress', 'A', 'Submitted', 95],
        ['s-124', 'Xavier Hernandez', 'xavi@barca.cat', $student_pass, getPastDateString(130), 'Active', 100, 24.0, getPastDateString(6), 'course-4', 'Business', 'Completed', 'A', 'Submitted', 96],
        ['s-125', 'Youssef En-Nesyri', 'youssef@sevilla.es', $student_pass, getPastDateString(20), 'Active', 30, 8.4, getPastDateString(2), 'course-5', 'Business', 'In Progress', 'B', 'Pending', 88],
        ['s-126', 'Zendaya Coleman', 'zendaya@euphoria.net', $student_pass, getPastDateString(40), 'Active', 78, 23.4, getPastDateString(0), 'course-6', 'Design', 'In Progress', 'A', 'Submitted', 94],
        ['s-127', 'Bruce Wayne', 'batman@waynecorp.com', $student_pass, getPastDateString(160), 'Active', 100, 24.0, getPastDateString(3), 'course-4', 'Business', 'Completed', 'A+', 'Submitted', 100],
        ['s-128', 'Clark Kent', 'superman@dailyplanet.com', $student_pass, getPastDateString(140), 'Active', 100, 42.0, getPastDateString(1), 'course-1', 'Tech', 'Completed', 'A+', 'Submitted', 99],
        ['s-129', 'Selina Kyle', 'catwoman@gotham.org', $student_pass, getPastDateString(50), 'Active', 70, 21.0, getPastDateString(1), 'course-6', 'Design', 'In Progress', 'B+', 'Pending', 90],
        ['s-130', 'Barry Allen', 'theflash@ccpd.gov', $student_pass, getPastDateString(30), 'Active', 50, 30.0, getPastDateString(2), 'course-3', 'Tech', 'In Progress', 'B', 'Pending', 92]
    ];

    $stmt_student = $pdo->prepare("INSERT INTO students (id, name, email, password_hash, joined_date, status, progress, watch_time_hours, last_active, course_id, category, completion_status, grade, assignment_status, attendance_rate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($students as $s) {
        $stmt_student->execute($s);
    }
    $output .= "✔ Seeded 30 Students. default password: student123.<br>";

    // 7. Seed Daily Usage (last 30 days)
    $stmt_daily = $pdo->prepare("INSERT INTO daily_usage (date, active_users, watch_time) VALUES (?, ?, ?)");
    for ($i = 30; $i >= 0; $i--) {
        $date = getPastDateString($i);
        // Add some random variation
        $active_users = rand(15, 35);
        $watch_time = rand(30, 80);
        $stmt_daily->execute([$date, $active_users, $watch_time]);
    }
    $output .= "✔ Seeded 30 days of daily usage telemetry.<br>";

    // 8. Seed Hourly Usage (24 hours peaks)
    $peakUsageHours = [
        ['12 AM', 45], ['1 AM', 25], ['2 AM', 15],
        ['3 AM', 8], ['4 AM', 5], ['5 AM', 12],
        ['6 AM', 35], ['7 AM', 80], ['8 AM', 150],
        ['9 AM', 240], ['10 AM', 280], ['11 AM', 260],
        ['12 PM', 210], ['1 PM', 190], ['2 PM', 230],
        ['3 PM', 310], ['4 PM', 380], ['5 PM', 420],
        ['6 PM', 490], ['7 PM', 610], ['8 PM', 680],
        ['9 PM', 620], ['10 PM', 450], ['11 PM', 180]
    ];
    $stmt_hourly = $pdo->prepare("INSERT INTO hourly_usage (hour, sessions) VALUES (?, ?)");
    foreach ($peakUsageHours as $h) {
        $stmt_hourly->execute($h);
    }
    $output .= "✔ Seeded 24-hour server load usage records.<br>";

    // 9. Seed Insights
    $insights = [
        ['ins-1', 'anomaly', 'UX/UI Dropout Spark', 'Advanced UX/UI drop-off rate rose by 12% in the last 7 days. Most drop-offs occur at Module 4 (\'Framer Prototyping\').', '2 hours ago'],
        ['ins-2', 'success', 'Finance Class Velocity', 'Financial Modeling students exhibit the highest engagement velocity, completing tutorials 4 days ahead of average schedules.', '5 hours ago'],
        ['ins-3', 'trend', 'Nighttime Study Shift', 'Peak server sessions moved from 7:00 PM to 9:30 PM on weekdays. Heavy mobile-web login spikes observed.', '1 day ago']
    ];
    $stmt_insights = $pdo->prepare("INSERT INTO insights (id, type, title, description, timestamp) VALUES (?, ?, ?, ?, ?)");
    foreach ($insights as $in) {
        $stmt_insights->execute($in);
    }
    $output .= "✔ Seeded platform insights logs.<br>";

} catch (PDOException $e) {
    $error = true;
    $output .= "<span style='color: #ef4444; font-weight: bold;'>❌ Setup Error: " . $e->getMessage() . "</span><br>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BI Dashboard Database Installer</title>
    <style>
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            background: #08090e;
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: #0f121d;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 40px;
            width: 500px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.5);
        }
        h2 {
            margin-top: 0;
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #8b5cf6 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding-bottom: 15px;
        }
        .log-area {
            background: #151926;
            border: 1px solid rgba(255, 255, 255, 0.04);
            border-radius: 8px;
            padding: 15px;
            font-family: monospace;
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 25px;
            max-height: 300px;
            overflow-y: auto;
            color: #94a3b8;
        }
        .btn {
            display: block;
            text-align: center;
            background: linear-gradient(135deg, #8b5cf6 0%, #3b82f6 100%);
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.4);
        }
        .success-banner {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid #10b981;
            color: #10b981;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>BI Learning Dashboard Database Installer</h2>
        
        <?php if (!$error): ?>
            <div class="success-banner">
                🎉 Database seeded successfully!
            </div>
        <?php endif; ?>
        
        <div class="log-area">
            <?php echo $output; ?>
        </div>
        
        <a href="index.php" class="btn">Proceed to Login Portal</a>
    </div>
</body>
</html>
