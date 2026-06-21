/**
 * app.js
 * Central Frontend Logic, UI Rendering, and MySQL AJAX Connectors
 */

// Global App State
const AppState = {
  currentUser: null,
  currentPage: 1,
  rowsPerPage: 5,
  currentSortBy: 'name',
  currentSortOrder: 'asc'
};

const AppUI = {
  // Formatting helpers
  formatNumber: (num) => num.toLocaleString(),
  formatCompact: (num) => Intl.NumberFormat(undefined, { notation: 'compact' }).format(num),
  formatCurrency: (num) => '$' + num.toLocaleString(),

  // Animate numbers count-up
  animateNumber: (elementId, start, end, duration = 800, isCurrency = false) => {
    const el = document.getElementById(elementId);
    if (!el) return;

    if (el.animationFrameId) cancelAnimationFrame(el.animationFrameId);
    const startTime = performance.now();

    const run = (currentTime) => {
      const elapsed = currentTime - startTime;
      const progress = Math.min(elapsed / duration, 1);
      const ease = progress * (2 - progress); // easeOutQuad
      const val = Math.round(start + (end - start) * ease);

      el.textContent = isCurrency ? AppUI.formatCurrency(val) : AppUI.formatNumber(val);

      if (progress < 1) {
        el.animationFrameId = requestAnimationFrame(run);
      } else {
        el.textContent = isCurrency ? AppUI.formatCurrency(end) : AppUI.formatNumber(end);
      }
    };
    el.animationFrameId = requestAnimationFrame(run);
  },

  // Toggle dynamic templates based on active role
  configureLayoutForRole: (user) => {
    const sidebarMenu = document.getElementById('sidebar-menu-list');
    const headerTitle = document.getElementById('dashboard-main-heading');
    const filterBlock = document.getElementById('dashboard-filter-panel');
    const avatarEls = document.querySelectorAll('.user-avatar');
    
    // Set avatars
    const initials = user.name.split(' ').map(n => n[0]).join('');
    avatarEls.forEach(el => el.textContent = initials);

    // Set side footer text
    const sideName = document.querySelector('.user-name');
    const sideRole = document.querySelector('.user-role');
    if (sideName) sideName.textContent = user.name;
    if (sideRole) sideRole.textContent = user.role === 'admin' ? 'Lead BI Analyst' : 'Platform Student';

    if (user.role === 'admin') {
      // Renders Admin sidebar options
      sidebarMenu.innerHTML = `
        <li class="nav-item">
          <a href="#" class="nav-link active" data-view="dashboard">
            <span class="nav-icon"><i data-lucide="layout-dashboard"></i></span>
            <span class="nav-text">Dashboard (BI)</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="#" class="nav-link" data-view="students-crud">
            <span class="nav-icon"><i data-lucide="user-cog"></i></span>
            <span class="nav-text">Manage Students</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="#" class="nav-link" data-view="courses-catalog">
            <span class="nav-icon"><i data-lucide="book-open"></i></span>
            <span class="nav-text">Online Courses</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="#" class="nav-link" data-view="bi-insights">
            <span class="nav-icon"><i data-lucide="lightbulb"></i></span>
            <span class="nav-text">Usage Insights</span>
          </a>
        </li>
        <li class="nav-item" style="margin-top: 24px;">
          <a href="#" class="nav-link" id="btn-logout" data-view="logout" style="color: var(--danger);">
            <span class="nav-icon"><i data-lucide="log-out"></i></span>
            <span class="nav-text">Sign Out</span>
          </a>
        </li>
      `;
      headerTitle.textContent = "Platform BI Analytics";
      if (filterBlock) filterBlock.style.display = 'flex';
      
      // Auto active View 1
      document.getElementById('dashboard-section').classList.add('active');
      document.getElementById('student-portal-section').classList.remove('active');
    } else {
      // Renders Student sidebar options
      sidebarMenu.innerHTML = `
        <li class="nav-item">
          <a href="#" class="nav-link active" data-view="student-portal">
            <span class="nav-icon"><i data-lucide="graduation-cap"></i></span>
            <span class="nav-text">My Dashboard</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="#" class="nav-link" data-view="student-courses">
            <span class="nav-icon"><i data-lucide="play-circle"></i></span>
            <span class="nav-text">My Courses</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="#" class="nav-link" data-view="student-assignments">
            <span class="nav-icon"><i data-lucide="file-check-2"></i></span>
            <span class="nav-text">Assignments</span>
          </a>
        </li>
        <li class="nav-item">
          <a href="#" class="nav-link" data-view="student-profile">
            <span class="nav-icon"><i data-lucide="user"></i></span>
            <span class="nav-text">My Profile</span>
          </a>
        </li>
        <li class="nav-item" style="margin-top: 24px;">
          <a href="#" class="nav-link" id="btn-logout" data-view="logout" style="color: var(--danger);">
            <span class="nav-icon"><i data-lucide="log-out"></i></span>
            <span class="nav-text">Sign Out</span>
          </a>
        </li>
      `;
      headerTitle.textContent = `Welcome, ${user.name.split(' ')[0]}!`;
      if (filterBlock) filterBlock.style.display = 'none';

      // Auto active Student portal View
      document.getElementById('dashboard-section').classList.remove('active');
      document.getElementById('student-portal-section').classList.add('active');
    }

    if (typeof lucide !== 'undefined') lucide.createIcons();
    AppUI.bindLogoutButton();
  },

  bindLogoutButton: () => {
    const logoutBtn = document.getElementById('btn-logout');
    logoutBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      fetch('api.php?action=logout')
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            AppState.currentUser = null;
            document.body.classList.remove('logged-in');
            AppUI.showToast("Signed out successfully", "success");
            // Clear inputs
            document.getElementById('login-email').value = '';
            document.getElementById('login-password').value = '';
          }
        });
    });
  },

  // 1. RENDER ADMIN DASHBOARD KPIs
  renderKPIs: (category = "All", dateRange = 30) => {
    fetch(`api.php?action=get_kpis&category=${category}&dateRange=${dateRange}`)
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;
        const kpis = data.kpis;

        const countStudentsEl = document.getElementById('kpi-total-students');
        const activeUsersEl = document.getElementById('kpi-active-users');
        const compRateEl = document.getElementById('kpi-completion-rate');
        const attendanceEl = document.getElementById('kpi-attendance');

        const prevStudents = countStudentsEl ? parseInt(countStudentsEl.dataset.prevVal || 0) : 0;
        const prevUsers = activeUsersEl ? parseInt(activeUsersEl.dataset.prevVal || 0) : 0;
        const prevComp = compRateEl ? parseFloat(compRateEl.dataset.prevVal || 0) : 0;
        const prevAttend = attendanceEl ? parseInt(attendanceEl.dataset.prevVal || 0) : 0;

        AppUI.animateNumber('kpi-total-students', prevStudents, kpis.totalStudents);
        AppUI.animateNumber('kpi-active-users', prevUsers, kpis.activeUsers);
        
        // Float completion rates count
        if (compRateEl) {
          let compStart = prevComp;
          const compEnd = kpis.completionRate;
          const startTime = performance.now();
          const runComp = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / 800, 1);
            const ease = progress * (2 - progress);
            const val = (compStart + (compEnd - compStart) * ease).toFixed(1);
            compRateEl.textContent = val + '%';
            if (progress < 1) requestAnimationFrame(runComp);
          };
          requestAnimationFrame(runComp);
          compRateEl.dataset.prevVal = kpis.completionRate;
        }

        AppUI.animateNumber('kpi-attendance', prevAttend, kpis.attendanceRate);

        if (countStudentsEl) countStudentsEl.dataset.prevVal = kpis.totalStudents;
        if (activeUsersEl) activeUsersEl.dataset.prevVal = kpis.activeUsers;
        if (attendanceEl) attendanceEl.dataset.prevVal = kpis.attendanceRate;
      });
  },

  // 2. RENDER STUDENTS CRUD LIST
  renderStudentsCrudList: (filters = {}) => {
    const crudTableBody = document.getElementById('students-crud-table-body');
    if (!crudTableBody) return;

    filters.sortBy = AppState.currentSortBy;
    filters.sortOrder = AppState.currentSortOrder;
    filters.page = AppState.currentPage;
    filters.limit = AppState.rowsPerPage;

    // Convert filters object into query params
    const queryParams = new URLSearchParams(filters).toString();

    fetch(`api.php?action=get_students&${queryParams}`)
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;

        crudTableBody.innerHTML = '';
        const paginated = data.students;
        const totalCount = data.totalCount;
        const totalPages = data.totalPages;

        if (paginated.length === 0) {
          crudTableBody.innerHTML = `
            <tr>
              <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 32px;">
                No student records found.
              </td>
            </tr>
          `;
          AppUI.renderCrudPaginationControls(1, 1);
          document.getElementById('crud-table-info-desc').textContent = "Showing 0 to 0 of 0 students";
          return;
        }

        paginated.forEach(student => {
          const tr = document.createElement('tr');
          const courseTitle = student.courseTitle || "Unknown Program";
          const badgeClass = student.completion_status === 'Completed' ? 'completed' : student.completion_status === 'Dropped' ? 'dropped' : 'in-progress';
          const lastActiveStr = student.last_active ? new Date(student.last_active).toLocaleDateString() : 'N/A';

          tr.innerHTML = `
            <td>
              <div style="display:flex; align-items:center; gap: 8px;">
                <div class="user-avatar" style="width:30px; height:30px; font-size:0.75rem;">${student.name.split(' ').map(n=>n[0]).join('')}</div>
                <div style="display:flex; flex-direction:column;">
                  <span style="font-weight:600;">${student.name}</span>
                  <span style="font-size:0.75rem; color:var(--text-muted);">${student.email}</span>
                </div>
              </div>
            </td>
            <td style="font-weight:500;">${courseTitle}</td>
            <td>
              <div style="display:flex; align-items:center; gap:6px;">
                <div class="progress-bar-bg" style="width: 80px;">
                  <div class="progress-bar-fill" style="width:${student.progress}%"></div>
                </div>
                <span style="font-size:0.75rem; font-weight:700;">${student.progress}%</span>
              </div>
            </td>
            <td style="font-weight:600;">${parseFloat(student.watch_time_hours).toFixed(1)} hrs</td>
            <td><span class="badge ${badgeClass}">${student.completion_status}</span></td>
            <td style="font-weight:700;">${student.attendance_rate}%</td>
            <td>
              <button class="btn-action btn-edit-student" data-id="${student.id}" title="Edit student records">
                <i data-lucide="edit-3" style="width:14px; height:14px;"></i>
              </button>
              <button class="btn-action delete btn-delete-student" data-id="${student.id}" title="Delete student">
                <i data-lucide="trash" style="width:14px; height:14px;"></i>
              </button>
            </td>
          `;
          crudTableBody.appendChild(tr);
        });

        const startIdx = (AppState.currentPage - 1) * AppState.rowsPerPage;
        const endIdx = startIdx + paginated.length;
        document.getElementById('crud-table-info-desc').textContent = `Showing ${totalCount > 0 ? startIdx + 1 : 0} to ${endIdx} of ${totalCount} students`;
        
        AppUI.renderCrudPaginationControls(AppState.currentPage, totalPages);

        if (typeof lucide !== 'undefined') lucide.createIcons();
        AppUI.bindCrudRowEvents();
      });
  },

  renderCrudPaginationControls: (current, total) => {
    const prev = document.getElementById('crud-prev-btn');
    const next = document.getElementById('crud-next-btn');
    const pages = document.getElementById('crud-pagination-pages');
    
    if (prev) prev.disabled = current === 1;
    if (next) next.disabled = current === total || total === 0;
    if (!pages) return;

    pages.innerHTML = '';
    for (let i = 1; i <= total; i++) {
      const btn = document.createElement('button');
      btn.className = `page-btn ${i === current ? 'active' : ''}`;
      btn.textContent = i;
      btn.addEventListener('click', () => {
        AppState.currentPage = i;
        const searchInput = document.getElementById('crud-search-input');
        const statusFilter = document.getElementById('crud-status-filter');
        AppUI.renderStudentsCrudList({
          searchQuery: searchInput ? searchInput.value : '',
          status: statusFilter ? statusFilter.value : 'All'
        });
      });
      pages.appendChild(btn);
    }
  },

  bindCrudRowEvents: () => {
    // Delete buttons
    document.querySelectorAll('.btn-delete-student').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = btn.getAttribute('data-id');
        const confirmDelete = confirm("Are you sure you want to delete this student record? This cannot be undone.");
        if (confirmDelete) {
          fetch(`api.php?action=delete_student&id=${id}`)
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                AppUI.showToast("Student deleted successfully", "success");
                
                // Re-render
                const searchInput = document.getElementById('crud-search-input');
                const statusFilter = document.getElementById('crud-status-filter');
                AppUI.renderStudentsCrudList({
                  searchQuery: searchInput ? searchInput.value : '',
                  status: statusFilter ? statusFilter.value : 'All'
                });
                
                // Sync charts and KPIs
                AppUI.renderKPIs();
                AppCharts.updateAllCharts();
              } else {
                AppUI.showToast(data.message, "warning");
              }
            });
        }
      });
    });

    // Edit buttons
    document.querySelectorAll('.btn-edit-student').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        
        // Fetch courses first
        fetch('api.php?action=get_courses')
          .then(res => res.json())
          .then(cData => {
            if (!cData.success) return;
            const coursesList = cData.courses;

            // Populate courses select
            const coursesSelect = document.getElementById('edit-student-course');
            coursesSelect.innerHTML = coursesList.map(c => `<option value="${c.id}">${c.title}</option>`).join('');

            // Fetch this student details
            fetch(`api.php?action=get_student_portal_data&studentId=${id}`)
              .then(res => res.json())
              .then(sData => {
                if (sData.success) {
                  const student = sData.student;
                  document.getElementById('edit-student-id').value = student.id;
                  document.getElementById('edit-student-name').value = student.name;
                  document.getElementById('edit-student-email').value = student.email;
                  coursesSelect.value = student.course_id;

                  document.getElementById('edit-student-modal').classList.add('active');
                }
              });
          });
      });
    });
  },

  // 3. RENDER ADMIN COURSE ENROLLMENTS PERFORMANCE
  renderCoursesCatalog: () => {
    const container = document.getElementById('admin-courses-catalog-grid');
    if (!container) return;

    fetch('api.php?action=get_courses')
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;

        container.innerHTML = '';
        data.courses.forEach(c => {
          const card = document.createElement('div');
          card.className = 'course-card';
          
          card.innerHTML = `
            <div style="display:flex; justify-content:space-between; font-size:0.75rem; font-weight:700; color:var(--accent-purple);">
              <span>${c.category.toUpperCase()}</span>
              <span style="color:var(--warning);"><i data-lucide="star" style="width:12px; height:12px; fill:currentColor; display:inline-block; vertical-align:middle; margin-right:2px;"></i>${c.rating}</span>
            </div>
            <h4 style="margin: 8px 0 4px 0;">${c.title}</h4>
            <span style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:12px; display:block;">Instructor: ${c.instructor}</span>
            <div style="height:1px; background:var(--card-border); margin-bottom:12px;"></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:0.8rem;">
              <div>
                <div style="color:var(--text-muted);">Enrolled Cohort</div>
                <div style="font-weight:700; font-size:1.05rem; margin-top:2px;">${c.students_enrolled} Students</div>
              </div>
              <div>
                <div style="color:var(--text-muted);">Completion Rate</div>
                <div style="font-weight:700; font-size:1.05rem; margin-top:2px;">${c.completion_rate}%</div>
              </div>
              <div>
                <div style="color:var(--text-muted);">Platform Revenue</div>
                <div style="font-weight:700; font-size:1.05rem; margin-top:2px; color:var(--success);">${AppUI.formatCurrency(parseFloat(c.revenue))}</div>
              </div>
              <div>
                <div style="color:var(--text-muted);">Study Content</div>
                <div style="font-weight:700; font-size:1.05rem; margin-top:2px;">${c.duration_hours} hrs</div>
              </div>
            </div>
          `;
          container.appendChild(card);
        });

        if (typeof lucide !== 'undefined') lucide.createIcons();
      });
  },

  // 4. RENDER PLATFORM INSIGHTS
  renderInsights: (category = 'All') => {
    const container = document.getElementById('insights-list-container');
    if (!container) return;

    fetch('api.php?action=get_insights')
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;

        container.innerHTML = '';
        // Filter insights based on category if relevant
        // Note: Our mock insights are global, but we filter if needed
        data.insights.forEach(ins => {
          const card = document.createElement('div');
          card.className = `insight-card ${ins.type}`;
          
          card.innerHTML = `
            <div class="insight-card-header">
              <span class="insight-title">${ins.title}</span>
              <span class="insight-tag">${ins.type}</span>
            </div>
            <p class="insight-desc">${ins.description}</p>
            <span class="insight-time">${ins.timestamp}</span>
          `;
          container.appendChild(card);
        });
      });
  },

  // 5. STUDENT PORTAL views
  renderStudentPortal: (studentId) => {
    fetch(`api.php?action=get_student_portal_data&studentId=${studentId}`)
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;
        const student = data.student;

        // KPI boxes
        const progVal = document.getElementById('student-kpi-progress');
        const watchVal = document.getElementById('student-kpi-watchtime');
        const attendVal = document.getElementById('student-kpi-attendance');
        const statusVal = document.getElementById('student-kpi-status');

        if (progVal) progVal.textContent = `${student.progress}%`;
        if (watchVal) watchVal.textContent = `${parseFloat(student.watch_time_hours).toFixed(1)} Hrs`;
        if (attendVal) attendVal.textContent = `${student.attendance_rate}%`;
        if (statusVal) statusVal.textContent = student.completion_status;

        // Student active course display
        const coursesGrid = document.getElementById('student-enrolled-courses-grid');
        if (coursesGrid) {
          coursesGrid.innerHTML = `
            <div class="course-card">
              <div style="display:flex; justify-content:space-between; align-items:center;">
                <span class="badge active" style="text-transform:uppercase;">${student.category}</span>
                <span style="color:var(--warning); font-size:0.8rem; font-weight:700;"><i data-lucide="star" style="width:12px; height:12px; fill:currentColor; display:inline-block; vertical-align:-1px;"></i> ${student.courseRating}</span>
              </div>
              <h4 style="margin-top:8px;">${student.courseTitle}</h4>
              <span style="font-size:0.8rem; color:var(--text-secondary);">Instructor: <strong>${student.courseInstructor}</strong></span>
              <div class="progress-container" style="margin-top:12px;">
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:4px;">Learning Progress</div>
                <div style="display:flex; align-items:center; gap:8px;">
                  <div class="progress-bar-bg" style="flex-grow:1;">
                    <div class="progress-bar-fill" style="width: ${student.progress}%"></div>
                  </div>
                  <span style="font-weight:700; font-size:0.8rem;">${student.progress}%</span>
                </div>
              </div>
              <div style="display:flex; justify-content:space-between; margin-top:8px; font-size:0.75rem; color:var(--text-muted);">
                <span>Grading status: <strong>${student.grade}</strong></span>
                <span>Assignment: <strong>${student.assignment_status}</strong></span>
              </div>
              <button class="btn-primary btn-study-simulator" style="height:36px; font-size:0.85rem; margin-top:16px;">
                <i data-lucide="play" style="width:14px; height:14px; display:inline-block; vertical-align:middle; margin-right:4px;"></i> Resume Study Session (+10% progress)
              </button>
            </div>
          `;

          // Study interaction listener
          coursesGrid.querySelector('.btn-study-simulator')?.addEventListener('click', () => {
            fetch('api.php?action=study_progress', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ studentId: studentId, amount: 10 })
            })
              .then(res => res.json())
              .then(sUpdate => {
                if (sUpdate.success) {
                  AppUI.showToast("Study progress updated (+40 mins watched)", "success");
                  AppUI.renderStudentPortal(studentId);
                }
              });
          });
        }

        // Student assignments dashboard
        const assignmentsList = document.getElementById('student-assignments-list');
        if (assignmentsList) {
          assignmentsList.innerHTML = `
            <div class="assignment-item">
              <div>
                <div style="font-weight:700;">Milestone 1: Project Blueprint Submission</div>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">Course: ${student.courseTitle}</div>
              </div>
              <div>
                ${student.assignment_status === 'Submitted' 
                  ? '<span class="badge completed"><i data-lucide="check" style="width:12px; height:12px; display:inline-block; vertical-align:middle;"></i> Submitted</span>' 
                  : '<button class="btn-success btn-submit-assignment" style="height:32px; font-size:0.8rem; padding:0 12px;">Submit Assignment</button>'}
              </div>
            </div>
          `;

          assignmentsList.querySelector('.btn-submit-assignment')?.addEventListener('click', () => {
            fetch('api.php?action=submit_assignment', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ studentId: studentId })
            })
              .then(res => res.json())
              .then(sUpdate => {
                if (sUpdate.success) {
                  AppUI.showToast("Assignment submitted successfully!", "success");
                  AppUI.renderStudentPortal(studentId);
                }
              });
          });
        }

        // Profile detail inputs
        const pName = document.getElementById('profile-name');
        const pEmail = document.getElementById('profile-email');
        const pDate = document.getElementById('profile-joined');
        const pCourse = document.getElementById('profile-course');

        if (pName) pName.value = student.name;
        if (pEmail) pEmail.value = student.email;
        if (pDate) pDate.textContent = new Date(student.joined_date).toLocaleDateString();
        if (pCourse) pCourse.textContent = student.courseTitle || 'N/A';

        if (typeof lucide !== 'undefined') lucide.createIcons();
      });
  },

  showToast: (message, type = 'info', duration = 3000) => {
    const container = document.getElementById('toast-container-root');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    toast.innerHTML = `<span class="toast-text">${message}</span>`;

    container.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, duration);
  }
};

// DOM ready bootstrapping
document.addEventListener('DOMContentLoaded', () => {
  
  // 1. Check Active Session on startup
  const checkActiveSession = () => {
    fetch('api.php?action=get_session')
      .then(res => res.json())
      .then(data => {
        if (data.success && data.user) {
          AppState.currentUser = data.user;
          document.body.classList.add('logged-in');
          AppUI.configureLayoutForRole(data.user);
          
          if (data.user.role === 'admin') {
            bootstrapAdminDashboard();
          } else {
            bootstrapStudentDashboard(data.user.id);
          }
        } else {
          AppState.currentUser = null;
          document.body.classList.remove('logged-in');
          bootstrapAuthLayout();
        }
      });
  };

  // 2. Authentication Login Handling
  const loginForm = document.getElementById('login-form');
  const emailInput = document.getElementById('login-email');
  const passwordInput = document.getElementById('login-password');
  const loginTabs = document.querySelectorAll('.login-tab-btn');
  let activeLoginTab = 'admin'; // 'admin' or 'student'

  // Tab switching
  loginTabs.forEach(tab => {
    tab.addEventListener('click', () => {
      loginTabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      activeLoginTab = tab.getAttribute('data-tab');

      // Update credentials helper text
      const demoBox = document.getElementById('demo-credentials-hint');
      if (demoBox) {
        if (activeLoginTab === 'admin') {
          demoBox.innerHTML = `<strong>Admin Credentials (Click to Autofill):</strong><br>Email: admin@platform.com | Password: admin123`;
        } else {
          demoBox.innerHTML = `<strong>Student Credentials (Click to Autofill):</strong><br>Email: alex.mercer@gmail.com | Password: student123`;
        }
      }
    });
  });

  // Autofill helper click
  const demoBox = document.getElementById('demo-credentials-hint');
  demoBox?.addEventListener('click', () => {
    if (activeLoginTab === 'admin') {
      emailInput.value = 'admin@platform.com';
      passwordInput.value = 'admin123';
    } else {
      emailInput.value = 'alex.mercer@gmail.com';
      passwordInput.value = 'student123';
    }
    AppUI.showToast("Credentials autofilled!", "info");
  });

  // Form submit handler
  loginForm?.addEventListener('submit', (e) => {
    e.preventDefault();
    const email = emailInput.value.trim();
    const password = passwordInput.value;

    fetch('api.php?action=login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          AppState.currentUser = data.user;
          document.body.classList.add('logged-in');
          AppUI.configureLayoutForRole(data.user);
          
          if (data.user.role === 'admin') {
            bootstrapAdminDashboard();
            AppUI.showToast("Welcome back, Administrator!", "success");
          } else {
            bootstrapStudentDashboard(data.user.id);
            AppUI.showToast(`Welcome back, ${data.user.name}!`, "success");
          }
        } else {
          AppUI.showToast(data.message, "warning");
        }
      });
  });

  // 3. Navigation View Routing Events
  document.addEventListener('click', (e) => {
    const link = e.target.closest('.nav-link');
    if (!link) return;
    
    const targetView = link.getAttribute('data-view');
    if (!targetView || targetView === 'logout') return;

    e.preventDefault();
    
    // Toggle active link highlights
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
    link.classList.add('active');

    // Toggle viewport sections
    document.querySelectorAll('.view-section').forEach(sec => {
      if (sec.id === `${targetView}-section`) {
        sec.classList.add('active');
      } else {
        sec.classList.remove('active');
      }
    });

    // Handle view renders specifically
    const user = AppState.currentUser;
    if (user.role === 'admin') {
      if (targetView === 'dashboard') {
        const categoryFilter = document.getElementById('category-filter');
        const dateFilter = document.getElementById('date-filter');
        const cat = categoryFilter ? categoryFilter.value : 'All';
        const range = dateFilter ? parseInt(dateFilter.value) : 30;
        
        AppUI.renderKPIs(cat, range);
        setTimeout(() => {
          Object.values(AppCharts.instances).forEach(c => c.resize());
        }, 50);
      } else if (targetView === 'students-crud') {
        AppState.currentPage = 1;
        const searchInput = document.getElementById('crud-search-input');
        const statusFilter = document.getElementById('crud-status-filter');
        AppUI.renderStudentsCrudList({
          searchQuery: searchInput ? searchInput.value : '',
          status: statusFilter ? statusFilter.value : 'All'
        });
      } else if (targetView === 'courses-catalog') {
        AppUI.renderCoursesCatalog();
      } else if (targetView === 'bi-insights') {
        AppUI.renderInsights();
      }
    } else { // student
      if (targetView === 'student-portal' || targetView === 'student-courses' || targetView === 'student-assignments' || targetView === 'student-profile') {
        AppUI.renderStudentPortal(user.id);
      }
    }
  });

  // 4. CRUD Modals Actions (Add & Edit student panels)
  const addStudentModal = document.getElementById('add-student-modal');
  const editStudentModal = document.getElementById('edit-student-modal');
  
  // Open add student
  document.getElementById('btn-open-add-student')?.addEventListener('click', () => {
    // Fetch courses list to populate dropdown
    fetch('api.php?action=get_courses')
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;
        const select = document.getElementById('add-student-course');
        select.innerHTML = data.courses.map(c => `<option value="${c.id}">${c.title}</option>`).join('');
        
        document.getElementById('add-student-name').value = '';
        document.getElementById('add-student-email').value = '';
        addStudentModal.classList.add('active');
      });
  });

  // Close modals
  document.querySelectorAll('.modal-close, .btn-close-modal').forEach(btn => {
    btn.addEventListener('click', () => {
      addStudentModal.classList.remove('active');
      editStudentModal.classList.remove('active');
    });
  });

  // Submit Add Student form
  document.getElementById('add-student-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const name = document.getElementById('add-student-name').value.trim();
    const email = document.getElementById('add-student-email').value.trim();
    const courseId = document.getElementById('add-student-course').value;

    if (!name || !email) {
      AppUI.showToast("Please enter name and email details", "warning");
      return;
    }

    fetch('api.php?action=add_student', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name, email, courseId })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          AppUI.showToast(`Student ${name} enrolled successfully`, "success");
          addStudentModal.classList.remove('active');
          
          // Re-render CRUD
          AppState.currentPage = 1;
          const searchInput = document.getElementById('crud-search-input');
          const statusFilter = document.getElementById('crud-status-filter');
          AppUI.renderStudentsCrudList({
            searchQuery: searchInput ? searchInput.value : '',
            status: statusFilter ? statusFilter.value : 'All'
          });

          // Sync database numbers
          AppUI.renderKPIs();
          AppCharts.updateAllCharts();
        } else {
          AppUI.showToast(data.message, "warning");
        }
      });
  });

  // Submit Edit Student form
  document.getElementById('edit-student-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const id = document.getElementById('edit-student-id').value;
    const name = document.getElementById('edit-student-name').value.trim();
    const email = document.getElementById('edit-student-email').value.trim();
    const courseId = document.getElementById('edit-student-course').value;

    if (!name || !email) {
      AppUI.showToast("Details cannot be left blank", "warning");
      return;
    }

    fetch(`api.php?action=update_student&id=${id}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name, email, courseId })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          AppUI.showToast("Student profile updated", "success");
          editStudentModal.classList.remove('active');
          
          // Re-render
          const searchInput = document.getElementById('crud-search-input');
          const statusFilter = document.getElementById('crud-status-filter');
          AppUI.renderStudentsCrudList({
            searchQuery: searchInput ? searchInput.value : '',
            status: statusFilter ? statusFilter.value : 'All'
          });

          // Sync database KPIs and charts
          AppUI.renderKPIs();
          AppCharts.updateAllCharts();
        } else {
          AppUI.showToast(data.message, "warning");
        }
      });
  });

  // 5. Student Profile form submit triggers
  document.getElementById('student-profile-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const name = document.getElementById('profile-name').value.trim();
    const email = document.getElementById('profile-email').value.trim();
    const user = AppState.currentUser;

    if (!name || !email) {
      AppUI.showToast("Profile inputs cannot be blank", "warning");
      return;
    }

    fetch('api.php?action=save_profile', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ studentId: user.id, name, email })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          AppState.currentUser = data.user;
          AppUI.configureLayoutForRole(data.user);
          AppUI.showToast("Personal profile saved", "success");
          AppUI.renderStudentPortal(user.id);
        } else {
          AppUI.showToast(data.message, "warning");
        }
      });
  });

  // 6. Global category filters binding
  const categoryFilter = document.getElementById('category-filter');
  const dateFilter = document.getElementById('date-filter');
  
  const handleFiltersChange = () => {
    const cat = categoryFilter?.value || 'All';
    const range = parseInt(dateFilter?.value || 30);

    AppUI.renderKPIs(cat, range);
    AppCharts.updateAllCharts(cat, range);
    AppUI.renderInsights(cat);
  };

  categoryFilter?.addEventListener('change', handleFiltersChange);
  dateFilter?.addEventListener('change', handleFiltersChange);

  // Table status and search filters (Manage page table)
  const crudSearch = document.getElementById('crud-search-input');
  const crudStatus = document.getElementById('crud-status-filter');

  const getCrudFilterState = () => {
    return {
      searchQuery: crudSearch?.value || '',
      status: crudStatus?.value || 'All'
    };
  };

  let searchTimer;
  crudSearch?.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      AppState.currentPage = 1;
      AppUI.renderStudentsCrudList(getCrudFilterState());
    }, 250);
  });

  crudStatus?.addEventListener('change', () => {
    AppState.currentPage = 1;
    AppUI.renderStudentsCrudList(getCrudFilterState());
  });

  // Prev/Next crud buttons
  document.getElementById('crud-prev-btn')?.addEventListener('click', () => {
    if (AppState.currentPage > 1) {
      AppState.currentPage--;
      AppUI.renderStudentsCrudList(getCrudFilterState());
    }
  });
  document.getElementById('crud-next-btn')?.addEventListener('click', () => {
    AppState.currentPage++;
    AppUI.renderStudentsCrudList(getCrudFilterState());
  });

  // Theme Toggler
  const themeToggle = document.getElementById('theme-toggle-btn');
  themeToggle?.addEventListener('click', () => {
    const current = document.body.getAttribute('data-theme');
    const target = current === 'light' ? 'dark' : 'light';
    document.body.setAttribute('data-theme', target);
    localStorage.setItem('bi-dashboard-theme', target);

    // Update toggler icons
    themeToggle.innerHTML = target === 'light' 
      ? '<i data-lucide="moon" style="width:20px; height:20px;"></i>' 
      : '<i data-lucide="sun" style="width:20px; height:20px;"></i>';

    if (typeof lucide !== 'undefined') lucide.createIcons();

    // Re-grid charts defaults
    AppCharts.initGlobalDefaults();
    const user = AppState.currentUser;
    if (user && user.role === 'admin') {
      const cat = categoryFilter ? categoryFilter.value : 'All';
      const range = dateFilter ? parseInt(dateFilter.value) : 30;
      AppCharts.updateAllCharts(cat, range);
    }
  });

  // Set system startup theme
  const startupTheme = localStorage.getItem('bi-dashboard-theme') || 'dark';
  document.body.setAttribute('data-theme', startupTheme);
  if (themeToggle) {
    themeToggle.innerHTML = startupTheme === 'light' 
      ? '<i data-lucide="moon" style="width:20px; height:20px;"></i>' 
      : '<i data-lucide="sun" style="width:20px; height:20px;"></i>';
  }

  // 7. View Bootstrappers
  const bootstrapAuthLayout = () => {
    activeLoginTab = 'admin';
    const adminBtn = document.querySelector('.login-tab-btn[data-tab="admin"]');
    if (adminBtn) adminBtn.click();
  };

  const bootstrapAdminDashboard = () => {
    AppUI.renderKPIs('All', 30);
    AppCharts.initGlobalDefaults();
    
    // Initial charts drawing with placeholder values first
    AppCharts.updateAllCharts('All', 30);

    if (typeof lucide !== 'undefined') lucide.createIcons();
  };

  const bootstrapStudentDashboard = (studentId) => {
    AppUI.renderStudentPortal(studentId);
  };

  // Run Session Check on Load
  checkActiveSession();
});
