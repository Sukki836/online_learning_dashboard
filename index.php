<?php
/**
 * index.php
 * Main Dashboard Entry Point for Learning BI Dashboard Portal
 */

require_once 'config.php';

// Verify database connection and tables. Redirect to db_setup.php if not initialized
$db_setup_needed = false;
try {
    $pdo = getDBConnection(true);
    // Check if courses table has rows
    $stmt = $pdo->query("SHOW TABLES LIKE 'courses'");
    if ($stmt->rowCount() == 0) {
        $db_setup_needed = true;
    }
} catch (Exception $e) {
    $db_setup_needed = true;
}

if ($db_setup_needed) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Initialization Required - BI Learning Portal</title>
        <style>
            body {
                font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
                background: #08090e;
                color: #f8fafc;
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
                margin: 0;
            }
            .card {
                background: #0f121d;
                border: 1px solid rgba(255, 255, 255, 0.08);
                border-radius: 16px;
                padding: 40px;
                width: 460px;
                text-align: center;
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.5);
            }
            h2 {
                margin-top: 0;
                font-weight: 700;
                background: linear-gradient(135deg, #8b5cf6 0%, #3b82f6 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                margin-bottom: 12px;
            }
            p {
                color: #94a3b8;
                font-size: 0.95rem;
                line-height: 1.6;
                margin-bottom: 24px;
            }
            .btn {
                display: block;
                background: linear-gradient(135deg, #8b5cf6 0%, #3b82f6 100%);
                color: white;
                text-decoration: none;
                padding: 12px;
                border-radius: 8px;
                font-weight: 600;
                box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
                transition: all 0.2s;
            }
            .btn:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 20px rgba(139, 92, 246, 0.5);
            }
        </style>
    </head>
    <body>
        <div class="card">
            <h2>Database Setup Required</h2>
            <p>Welcome to the Business Intelligence Usage Analytics Portal! The MySQL database tables have not been created or seeded yet. Click below to automatically build and seed the database with realistic analytics telemetry.</p>
            <a href="db_setup.php" class="btn">Initialize & Seed MySQL Database</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// User active session checking
$isLoggedIn = isset($_SESSION['user']);
$userJSON = $isLoggedIn ? json_encode($_SESSION['user']) : 'null';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BI Learning Analytics & Management Dashboard</title>
  <meta name="description" content="Business Intelligence usage analytics portal for administrators and online learning interface for students.">
  
  <!-- CSS Stylesheet -->
  <link rel="stylesheet" href="styles.css">
  
  <!-- Chart.js & Lucide CDN Icons -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="<?php echo $isLoggedIn ? 'logged-in' : ''; ?>" data-theme="dark">

  <!-- Inject session variables directly to front-end AppState -->
  <script>
    window.initialSessionUser = <?php echo $userJSON; ?>;
  </script>

  <!-- 1. AUTHENTICATION / LOGIN WRAPPER -->
  <div id="auth-layout">
    <div class="login-card">
      <div class="login-header">
        <h2>LearnAnalytics BI</h2>
        <p>Enter details to access your learning dashboard portal</p>
      </div>

      <!-- Role Selection Tabs -->
      <div class="login-tabs">
        <button class="login-tab-btn active" data-tab="admin" id="tab-login-admin">Admin Portal</button>
        <button class="login-tab-btn" data-tab="student" id="tab-login-student">Student Portal</button>
      </div>

      <!-- Login Form inputs -->
      <form id="login-form">
        <div class="form-group">
          <label for="login-email">Email Address</label>
          <input type="email" id="login-email" class="form-control" placeholder="name@platform.com" required>
        </div>
        <div class="form-group">
          <label for="login-password">Password</label>
          <input type="password" id="login-password" class="form-control" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-primary" style="margin-top: 8px;">Sign In to Platform</button>
      </form>

      <!-- Autofill credentials helper click -->
      <div class="demo-credentials" id="demo-credentials-hint">
        <strong>Admin Credentials (Click to Autofill):</strong><br>
        Email: admin@platform.com | Password: admin123
      </div>
    </div>
  </div>

  <!-- 2. MAIN APPLICATION CONTENT WRAPPER -->
  <div id="app-layout">
    
    <!-- Sidebar Navigation -->
    <aside id="sidebar-panel">
      <div class="brand">
        <div class="brand-icon">L</div>
        <span class="brand-name">LearnAnalytics</span>
      </div>
      
      <!-- Loaded dynamically based on roles -->
      <ul class="nav-menu" id="sidebar-menu-list"></ul>

      <div class="sidebar-footer">
        <div class="user-avatar">AD</div>
        <div class="user-info">
          <span class="user-name">Alex Danvers</span>
          <span class="user-role">Lead BI Analyst</span>
        </div>
      </div>
    </aside>

    <!-- Main Workspace -->
    <main>
      <header>
        <div class="header-left">
          <button class="sidebar-toggle" id="sidebar-toggle-btn" aria-label="Toggle Sidebar Menu">
            <i data-lucide="menu" style="width: 20px; height: 20px;"></i>
          </button>
          <h2 id="dashboard-main-heading" style="font-weight:800; font-size:1.35rem; letter-spacing:-0.5px;">Platform BI Analytics</h2>
        </div>
        
        <div class="header-right">
          <button class="action-btn" id="theme-toggle-btn" aria-label="Toggle Color Theme">
            <i data-lucide="sun" style="width: 20px; height: 20px;"></i>
          </button>
        </div>
      </header>

      <div class="content-wrapper">
        
        <!-- Global Admin filters block (hidden in student view) -->
        <section class="dashboard-filter-bar" id="dashboard-filter-panel">
          <div style="display:flex; flex-direction:column;">
            <span style="font-size:0.8rem; color:var(--text-muted); font-weight:600;">PLATFORM DATA FILTER</span>
          </div>
          <div class="filters-group">
            <select class="select-filter" id="category-filter" aria-label="Filter category dropdown">
              <option value="All" selected>All Categories</option>
              <option value="Tech">Tech</option>
              <option value="Design">Design</option>
              <option value="Business">Business</option>
            </select>
            <select class="select-filter" id="date-filter" aria-label="Filter days dropdown">
              <option value="7">Last 7 Days</option>
              <option value="30" selected>Last 30 Days</option>
            </select>
          </div>
        </section>

        <!-- ============================================== -->
        <!-- VIEW 1: ADMIN BI DASHBOARD -->
        <div id="dashboard-section" class="view-section active">
          
          <!-- KPI stats row -->
          <div class="metrics-grid">
            <div class="metric-card purple">
              <div class="metric-header">
                <span class="metric-title">Total Student Cohorts</span>
                <div class="metric-icon-box"><i data-lucide="users" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="kpi-total-students">0</span>
            </div>
            
            <div class="metric-card blue">
              <div class="metric-header">
                <span class="metric-title">Active Daily Users</span>
                <div class="metric-icon-box"><i data-lucide="activity" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="kpi-active-users">0</span>
            </div>

            <div class="metric-card success">
              <div class="metric-header">
                <span class="metric-title">Course Completion Rate</span>
                <div class="metric-icon-box"><i data-lucide="award" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="kpi-completion-rate">0%</span>
            </div>

            <div class="metric-card cyan">
              <div class="metric-header">
                <span class="metric-title">Avg Platform Attendance</span>
                <div class="metric-icon-box"><i data-lucide="calendar-days" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="kpi-attendance">0%</span>
            </div>
          </div>

          <!-- Charts visual section 1 -->
          <div class="visualizations-grid">
            <div class="chart-card">
              <div class="chart-header">
                <h3>Login Frequency & Engagement</h3>
                <p>Platform logins timeline and course watch hours comparison</p>
              </div>
              <div class="chart-container">
                <canvas id="engagementChart"></canvas>
              </div>
            </div>
            
            <div class="chart-card">
              <div class="chart-header">
                <h3>Enrollments by Category</h3>
                <p>Courses enrollment allocation ratio</p>
              </div>
              <div class="chart-container">
                <canvas id="categoryChart"></canvas>
              </div>
            </div>
          </div>

          <!-- Charts visual section 2 -->
          <div class="secondary-charts-grid">
            <div class="chart-card">
              <div class="chart-header">
                <h3>Program Completion Rates</h3>
                <p>Completion ratios across top-performing modules</p>
              </div>
              <div class="chart-container">
                <canvas id="completionChart"></canvas>
              </div>
            </div>

            <div class="chart-card">
              <div class="chart-header">
                <h3>Cohort Attendance Breakdown</h3>
                <p>Present sessions vs absent ratios in percentages</p>
              </div>
              <div class="chart-container">
                <canvas id="attendanceChart"></canvas>
              </div>
            </div>

            <div class="chart-card" style="grid-column: span 2;">
              <div class="chart-header">
                <h3>Hourly Usage Peaks</h3>
                <p>Student server session distributions throughout 24 hours</p>
              </div>
              <div class="chart-container" style="min-height: 240px;">
                <canvas id="peakHoursChart"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 2: ADMIN STUDENT CRUD MANAGEMENT -->
        <div id="students-crud-section" class="view-section">
          <div class="table-panel">
            <div class="table-header">
              <div>
                <h3 style="font-size:1.15rem; font-weight:700;">Student Roster Database</h3>
                <span style="font-size:0.8rem; color:var(--text-muted);">Perform student record creation, view lists, and modify details.</span>
              </div>
              
              <div class="table-controls">
                <select class="select-filter" id="crud-status-filter" style="height:36px;" aria-label="Filter status selector">
                  <option value="All">All statuses</option>
                  <option value="In Progress">In Progress</option>
                  <option value="Completed">Completed</option>
                  <option value="Dropped">Dropped</option>
                </select>
                
                <div class="table-search">
                  <i data-lucide="search" style="width:14px; height:14px; color:var(--text-muted);"></i>
                  <input type="text" id="crud-search-input" class="table-search-input" placeholder="Search name or email...">
                </div>

                <button class="btn-success" id="btn-open-add-student" style="height:36px; display:flex; align-items:center; gap:6px; font-size:0.85rem;">
                  <i data-lucide="user-plus" style="width:16px; height:16px;"></i> Add Student
                </button>
              </div>
            </div>

            <div class="table-wrapper">
              <table>
                <thead>
                  <tr>
                    <th>Student Info</th>
                    <th>Enrolled Program</th>
                    <th>Course Progress</th>
                    <th>Watch Duration</th>
                    <th>Status</th>
                    <th>Attendance</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="students-crud-table-body">
                  <!-- AJAX dynamically populated -->
                </tbody>
              </table>
            </div>

            <div class="pagination-controls">
              <span id="crud-table-info-desc">Showing 0 to 0 of 0 students</span>
              <div class="pagination-buttons">
                <button class="page-btn" id="crud-prev-btn">Prev</button>
                <div id="crud-pagination-pages" style="display:flex; gap:8px;"></div>
                <button class="page-btn" id="crud-next-btn">Next</button>
              </div>
            </div>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 3: ADMIN ONLINE COURSES PERFORMANCE -->
        <div id="courses-catalog-section" class="view-section">
          <div class="table-panel">
            <h3 style="font-size:1.15rem; font-weight:700; margin-bottom:4px;">Platform Program Performances</h3>
            <p style="font-size:0.8rem; color:var(--text-muted); margin-bottom:20px;">Enrolled students, ratings, and course achievements</p>
            
            <div class="courses-enroll-grid" id="admin-courses-catalog-grid">
              <!-- AJAX dynamically populated -->
            </div>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 4: ADMIN USAGE INSIGHTS -->
        <div id="bi-insights-section" class="view-section">
          <div class="table-panel">
            <h3 style="font-size:1.15rem; font-weight:700; margin-bottom:20px;">Automated Platform Insights</h3>
            <div class="insights-list" id="insights-list-container">
              <!-- AJAX populated insights -->
            </div>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 5: STUDENT PORTAL DASHBOARD -->
        <div id="student-portal-section" class="view-section">
          <div class="metrics-grid">
            <div class="metric-card purple">
              <div class="metric-header">
                <span class="metric-title">My Course Progress</span>
                <div class="metric-icon-box"><i data-lucide="graduation-cap" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="student-kpi-progress">0%</span>
            </div>

            <div class="metric-card blue">
              <div class="metric-header">
                <span class="metric-title">Study Sessions watched</span>
                <div class="metric-icon-box"><i data-lucide="play-circle" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="student-kpi-watchtime">0 Hrs</span>
            </div>

            <div class="metric-card success">
              <div class="metric-header">
                <span class="metric-title">My Attendance Score</span>
                <div class="metric-icon-box"><i data-lucide="calendar-check" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="student-kpi-attendance">0%</span>
            </div>

            <div class="metric-card cyan">
              <div class="metric-header">
                <span class="metric-title">Completion Status</span>
                <div class="metric-icon-box"><i data-lucide="award" style="width:18px; height:18px;"></i></div>
              </div>
              <span class="metric-value" id="student-kpi-status">In Progress</span>
            </div>
          </div>

          <div class="student-grid">
            <div class="chart-card">
              <div class="chart-header">
                <h3>My Active Enrolled Programs</h3>
                <p>Resume class studies and review course updates</p>
              </div>
              <div id="student-enrolled-courses-grid">
                <!-- AJAX Populated active course card -->
              </div>
            </div>

            <div class="chart-card">
              <div class="chart-header">
                <h3>Course Homework Submissions</h3>
                <p>Submit and review grading assignments</p>
              </div>
              <div id="student-assignments-list">
                <!-- AJAX populated assignment -->
              </div>
            </div>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 6: STUDENT PROFILE SETTINGS -->
        <div id="student-profile-section" class="view-section">
          <div class="table-panel" style="max-width: 600px;">
            <h3 style="font-size:1.15rem; font-weight:700; margin-bottom:20px;">Personal Profile Settings</h3>
            
            <form id="student-profile-form">
              <div class="form-group">
                <label>Student Full Name</label>
                <input type="text" id="profile-name" class="form-control" required>
              </div>
              <div class="form-group">
                <label>Student Email Address</label>
                <input type="email" id="profile-email" class="form-control" required>
              </div>
              <div style="margin-bottom:20px; font-size:0.85rem;">
                <div style="color:var(--text-secondary); font-weight:600; margin-bottom:6px;">Enrolled Program:</div>
                <div id="profile-course" style="font-weight:700;">-</div>
              </div>
              <div style="margin-bottom:24px; font-size:0.85rem;">
                <div style="color:var(--text-secondary); font-weight:600; margin-bottom:6px;">Profile Joined:</div>
                <div id="profile-joined" style="font-weight:700;">-</div>
              </div>
              <button type="submit" class="btn-primary" style="height:40px;">Save Profile Details</button>
            </form>
          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- ============================================== -->
  <!-- MODAL: ADD STUDENT (ADMIN CRUD) -->
  <div class="modal-overlay" id="add-student-modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Enroll New Student</h3>
        <button class="modal-close"><i data-lucide="x" style="width:20px; height:20px;"></i></button>
      </div>
      
      <form id="add-student-form">
        <div class="form-group">
          <label for="add-student-name">Student Full Name</label>
          <input type="text" id="add-student-name" class="form-control" placeholder="John Doe" required>
        </div>
        <div class="form-group">
          <label for="add-student-email">Email Address</label>
          <input type="email" id="add-student-email" class="form-control" placeholder="john.doe@email.com" required>
        </div>
        <div class="form-group">
          <label for="add-student-course">Assign Online Course Program</label>
          <select id="add-student-course" class="form-control"></select>
        </div>
        
        <div class="modal-footer">
          <button type="button" class="btn-secondary btn-close-modal">Cancel</button>
          <button type="submit" class="btn-success">Enroll Student</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ============================================== -->
  <!-- MODAL: EDIT STUDENT (ADMIN CRUD) -->
  <div class="modal-overlay" id="edit-student-modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Edit Student Records</h3>
        <button class="modal-close"><i data-lucide="x" style="width:20px; height:20px;"></i></button>
      </div>
      
      <form id="edit-student-form">
        <input type="hidden" id="edit-student-id">
        <div class="form-group">
          <label for="edit-student-name">Student Full Name</label>
          <input type="text" id="edit-student-name" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="edit-student-email">Email Address</label>
          <input type="email" id="edit-student-email" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="edit-student-course">Assigned Course Program</label>
          <select id="edit-student-course" class="form-control"></select>
        </div>
        
        <div class="modal-footer">
          <button type="button" class="btn-secondary btn-close-modal">Cancel</button>
          <button type="submit" class="btn-success">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Notification Toast Area -->
  <div class="toast-container" id="toast-container-root"></div>

  <!-- Script references -->
  <script src="charts.js"></script>
  <script src="app.js"></script>
</body>
</html>
