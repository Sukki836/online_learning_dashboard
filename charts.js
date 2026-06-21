/**
 * charts.js
 * Configures and updates animated Chart.js dashboards for both Admin BI metrics and Student views.
 * Fetches data from PHP MySQL API dynamically.
 */

const AppCharts = {
  instances: {},

  initGlobalDefaults: () => {
    if (typeof Chart === 'undefined') return;

    // Default fonts & scale colors based on body theme attribute
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.font.size = 12;
    
    const isLight = document.body.getAttribute('data-theme') === 'light';
    Chart.defaults.scale.grid.color = isLight ? 'rgba(15, 23, 42, 0.05)' : 'rgba(255, 255, 255, 0.04)';
    Chart.defaults.scale.ticks.color = isLight ? '#94a3b8' : '#64748b';
  },

  getChartGradient: (ctx, colorStart, colorEnd, height = 300) => {
    const gradient = ctx.createLinearGradient(0, 0, 0, height);
    gradient.addColorStop(0, colorStart);
    gradient.addColorStop(1, colorEnd);
    return gradient;
  },

  // 1. Login Frequency & Engagement Trend Chart (Admin)
  createEngagementChart: (canvasId, dailyData) => {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const labels = dailyData.map(d => {
      const date = new Date(d.date);
      return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    });

    const activeUsers = dailyData.map(d => d.active_users);
    const watchHours = dailyData.map(d => d.watch_time);

    const gradUsers = AppCharts.getChartGradient(ctx, 'rgba(139, 92, 246, 0.25)', 'rgba(139, 92, 246, 0)');
    const gradWatch = AppCharts.getChartGradient(ctx, 'rgba(59, 130, 246, 0.2)', 'rgba(59, 130, 246, 0)');

    if (AppCharts.instances.engagement) {
      AppCharts.instances.engagement.destroy();
    }

    AppCharts.instances.engagement = new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          {
            label: 'Login Frequency (Active Logins)',
            data: activeUsers,
            borderColor: '#8b5cf6',
            borderWidth: 2.5,
            backgroundColor: gradUsers,
            fill: true,
            tension: 0.4,
            yAxisID: 'y'
          },
          {
            label: 'Study Duration (Hours)',
            data: watchHours,
            borderColor: '#3b82f6',
            borderWidth: 2.5,
            backgroundColor: gradWatch,
            fill: true,
            tension: 0.4,
            yAxisID: 'y1'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { labels: { color: 'inherit' } }
        },
        scales: {
          x: { grid: { display: false } },
          y: {
            type: 'linear',
            position: 'left',
            title: { display: true, text: 'Active Logins', color: '#8b5cf6' }
          },
          y1: {
            type: 'linear',
            position: 'right',
            title: { display: true, text: 'Watch Time (Hrs)', color: '#3b82f6' },
            grid: { drawOnChartArea: false }
          }
        }
      }
    });
  },

  // 2. Course Categories Share (Doughnut)
  createCategoryChart: (canvasId, categoryData) => {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const labels = categoryData.map(d => d.category);
    const counts = categoryData.map(d => parseInt(d.studentsEnrolled));

    if (AppCharts.instances.category) {
      AppCharts.instances.category.destroy();
    }

    AppCharts.instances.category = new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [{
          data: counts,
          backgroundColor: ['#8b5cf6', '#06b6d4', '#f59e0b'],
          borderColor: 'rgba(15, 23, 42, 0.3)',
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { color: 'inherit' } }
        },
        cutout: '70%'
      }
    });
  },

  // 3. Course Completion Rates (Bar Chart)
  createCompletionChart: (canvasId, completionData) => {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const labels = completionData.map(c => c.title.length > 15 ? c.title.substring(0, 13) + '...' : c.title);
    const rates = completionData.map(c => parseFloat(c.completionRate));

    const grad = AppCharts.getChartGradient(ctx, 'rgba(16, 185, 129, 0.8)', 'rgba(16, 185, 129, 0.2)');

    if (AppCharts.instances.completion) {
      AppCharts.instances.completion.destroy();
    }

    AppCharts.instances.completion = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Completion Rate (%)',
          data: rates,
          backgroundColor: grad,
          borderColor: '#10b981',
          borderWidth: 1,
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, max: 100 }
        }
      }
    });
  },

  // 4. Peak Activity Sessions (Bar Chart)
  createPeakHoursChart: (canvasId, hourlyData) => {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const grad = AppCharts.getChartGradient(ctx, 'rgba(6, 182, 212, 0.8)', 'rgba(139, 92, 246, 0.8)');

    if (AppCharts.instances.peakhours) {
      AppCharts.instances.peakhours.destroy();
    }

    AppCharts.instances.peakhours = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: hourlyData.map(p => p.hour),
        datasets: [{
          label: 'Hourly Active Sessions',
          data: hourlyData.map(p => p.sessions),
          backgroundColor: grad,
          borderRadius: 4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } },
          y: { beginAtZero: true }
        }
      }
    });
  },

  // 5. Attendance Rates summary (Pie Chart)
  createAttendanceChart: (canvasId, avgAttendance) => {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (AppCharts.instances.attendance) {
      AppCharts.instances.attendance.destroy();
    }

    AppCharts.instances.attendance = new Chart(ctx, {
      type: 'pie',
      data: {
        labels: ['Present Sessions', 'Absent Sessions'],
        datasets: [{
          data: [avgAttendance, 100 - avgAttendance],
          backgroundColor: ['#10b981', 'rgba(239, 68, 68, 0.25)'],
          borderColor: 'rgba(15, 23, 42, 0.3)',
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { color: 'inherit' } }
        }
      }
    });
  },

  // Re-draw or update all charts from API data
  updateAllCharts: (category = 'All', dateRange = 30) => {
    fetch(`api.php?action=get_charts&category=${category}&dateRange=${dateRange}`)
      .then(res => res.json())
      .then(data => {
        if (!data.success) return;

        const isLight = document.body.getAttribute('data-theme') === 'light';
        const gridColor = isLight ? 'rgba(15, 23, 42, 0.05)' : 'rgba(255, 255, 255, 0.04)';
        const ticksColor = isLight ? '#94a3b8' : '#64748b';

        // 1. Update Engagement Trend Chart
        const engagementChart = AppCharts.instances.engagement;
        if (engagementChart) {
          engagementChart.data.labels = data.dailyUsage.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
          });
          engagementChart.data.datasets[0].data = data.dailyUsage.map(d => d.active_users);
          engagementChart.data.datasets[1].data = data.dailyUsage.map(d => d.watch_time);
          engagementChart.options.scales.x.grid.color = gridColor;
          engagementChart.options.scales.x.ticks.color = ticksColor;
          engagementChart.options.scales.y.grid.color = gridColor;
          engagementChart.options.scales.y.ticks.color = ticksColor;
          engagementChart.options.scales.y1.ticks.color = ticksColor;
          engagementChart.update();
        } else {
          AppCharts.createEngagementChart('engagementChart', data.dailyUsage);
        }

        // 2. Update Category doughnut chart
        const categoryChart = AppCharts.instances.category;
        if (categoryChart) {
          categoryChart.data.labels = data.categoryShare.map(d => d.category);
          categoryChart.data.datasets[0].data = data.categoryShare.map(d => parseInt(d.studentsEnrolled));
          categoryChart.update();
        } else {
          AppCharts.createCategoryChart('categoryChart', data.categoryShare);
        }

        // 3. Update Completion rate bar chart
        const completionChart = AppCharts.instances.completion;
        if (completionChart) {
          completionChart.data.labels = data.completionRates.map(c => c.title.length > 15 ? c.title.substring(0, 13) + '...' : c.title);
          completionChart.data.datasets[0].data = data.completionRates.map(c => parseFloat(c.completionRate));
          completionChart.options.scales.x.grid.color = gridColor;
          completionChart.options.scales.x.ticks.color = ticksColor;
          completionChart.options.scales.y.grid.color = gridColor;
          completionChart.options.scales.y.ticks.color = ticksColor;
          completionChart.update();
        } else {
          AppCharts.createCompletionChart('completionChart', data.completionRates);
        }

        // 4. Update Peak hours chart
        const peakHoursChart = AppCharts.instances.peakhours;
        if (peakHoursChart) {
          peakHoursChart.data.labels = data.hourlyUsage.map(p => p.hour);
          peakHoursChart.data.datasets[0].data = data.hourlyUsage.map(p => p.sessions);
          peakHoursChart.options.scales.x.grid.color = gridColor;
          peakHoursChart.options.scales.x.ticks.color = ticksColor;
          peakHoursChart.options.scales.y.grid.color = gridColor;
          peakHoursChart.options.scales.y.ticks.color = ticksColor;
          peakHoursChart.update();
        } else {
          AppCharts.createPeakHoursChart('peakHoursChart', data.hourlyUsage);
        }

        // 5. Update Attendance chart
        const attendanceChart = AppCharts.instances.attendance;
        if (attendanceChart) {
          attendanceChart.data.datasets[0].data = [data.avgAttendance, 100 - data.avgAttendance];
          attendanceChart.update();
        } else {
          AppCharts.createAttendanceChart('attendanceChart', data.avgAttendance);
        }
      });
  }
};

window.AppCharts = AppCharts;
