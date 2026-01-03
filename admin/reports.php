<?php
// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Require admin login (will redirect if not logged in)
requireAdmin();

// Configure browser caching for authenticated session
configureSessionCaching();

// Get admin information
$adminId = $_SESSION['admin_id'];
$adminUsername = $_SESSION['admin_username'];

// Get statistics for cards at the top
// Count total books
$booksQuery = "SELECT COUNT(*) as total FROM ebooks";
$booksResult = $conn->query($booksQuery);
$totalBooks = $booksResult->fetch_assoc()['total'];

// Count total users
$usersQuery = "SELECT COUNT(*) as total FROM users";
$usersResult = $conn->query($usersQuery);
$totalUsers = $usersResult->fetch_assoc()['total'];

// Count total borrows
$borrowsQuery = "SELECT COUNT(*) as total FROM borrow_records";
$borrowsResult = $conn->query($borrowsQuery);
$totalBorrows = $borrowsResult->fetch_assoc()['total'];

// Count overdue books
$overdueQuery = "SELECT COUNT(*) as total FROM borrow_records WHERE status = 'borrowed' AND due_date < CURDATE()";
$overdueResult = $conn->query($overdueQuery);
$totalOverdue = $overdueResult->fetch_assoc()['total'];

// Handle report selection
$selectedReport = isset($_GET['report']) ? $_GET['report'] : 'most_borrowed';
$reportTitle = '';
$reportData = [];

// Process based on selected report
switch ($selectedReport) {
    case 'most_borrowed':
        $reportTitle = 'Most Borrowed Books';
        $query = "SELECT e.book_id, e.title, e.author, COUNT(br.borrow_id) as borrow_count 
                  FROM ebooks e 
                  LEFT JOIN borrow_records br ON e.book_id = br.book_id 
                  GROUP BY e.book_id 
                  ORDER BY borrow_count DESC 
                  LIMIT 10";
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
        break;
        
    case 'overdue':
        $reportTitle = 'Overdue Books';
        $query = "SELECT e.title, e.author, u.username, u.full_name, br.borrow_date, br.due_date,
                  DATEDIFF(CURDATE(), br.due_date) as days_overdue
                  FROM borrow_records br
                  JOIN ebooks e ON br.book_id = e.book_id
                  JOIN users u ON br.user_id = u.user_id
                  WHERE br.status = 'borrowed' AND br.due_date < CURDATE()
                  ORDER BY days_overdue DESC";
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
        break;
        
    case 'active_users':
        $reportTitle = 'Most Active Users';
        $query = "SELECT u.user_id, u.username, u.full_name, u.email, COUNT(br.borrow_id) as borrow_count
                  FROM users u
                  LEFT JOIN borrow_records br ON u.user_id = br.user_id
                  GROUP BY u.user_id
                  ORDER BY borrow_count DESC
                  LIMIT 10";
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
        break;
        
    case 'category_stats':
        $reportTitle = 'Category Statistics';
        $query = "SELECT c.name, COUNT(e.book_id) as book_count, 
                  (SELECT COUNT(br.borrow_id) FROM borrow_records br JOIN ebooks e2 ON br.book_id = e2.book_id WHERE e2.category_id = c.category_id) as borrow_count
                  FROM categories c
                  LEFT JOIN ebooks e ON c.category_id = e.category_id
                  GROUP BY c.category_id
                  ORDER BY borrow_count DESC";
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
        break;
        
    case 'borrow_by_date':
        $reportTitle = 'Borrowing by Date Range';
        
        // Default to last 30 days if not specified
        $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
        $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
        
        $query = "SELECT DATE(br.borrow_date) as date, COUNT(br.borrow_id) as count
                  FROM borrow_records br
                  WHERE br.borrow_date BETWEEN ? AND ?
                  GROUP BY DATE(br.borrow_date)
                  ORDER BY date ASC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $from_date, $to_date);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
        break;
        
    case 'books_inventory':
        $reportTitle = 'Books Inventory Status';
        $query = "SELECT e.title, e.author, e.status, c.name as category,
                  CASE 
                    WHEN e.status = 'available' THEN 'Available'
                    WHEN e.status = 'borrowed' THEN 'Borrowed'
                    ELSE e.status
                  END as status_text
                  FROM ebooks e
                  LEFT JOIN categories c ON e.category_id = c.category_id
                  ORDER BY e.status, e.title";
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
        break;
    
    default:
        $reportTitle = 'Most Borrowed Books';
        $query = "SELECT e.title, e.author, COUNT(br.borrow_id) as borrow_count 
                  FROM ebooks e 
                  LEFT JOIN borrow_records br ON e.book_id = br.book_id 
                  GROUP BY e.book_id 
                  ORDER BY borrow_count DESC 
                  LIMIT 10";
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $reportData[] = $row;
        }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Digital Library Admin</title>    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <link href="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/Chart.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --light-bg: #f8f9fa;
            --border-radius: 0.375rem;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #212529;
        }
        
        .navbar {
            background-color: var(--primary-color) !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-size: 1.25rem;
            font-weight: 600;
            padding: 0.5rem 0;
        }
        
        .nav-link {
            font-weight: 500;
            padding: 0.5rem 1rem;
        }
        
        .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            border-radius: var(--border-radius);
        }
        
        .main-content {
            padding: 2rem 0;
        }
        
        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stats-card {
            border: 1px solid rgba(0,0,0,0.125);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .stats-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .books-icon {
            color: #0d6efd;
        }
        
        .users-icon {
            color: #198754;
        }
        
        .borrows-icon {
            color: #0dcaf0;
        }
        
        .overdue-icon {
            color: #dc3545;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            line-height: 1;
        }
        
        .stats-label {
            margin: 0.5rem 0 0;
            font-size: 1rem;
            font-weight: 500;
            color: #6c757d;
        }
        
        .report-card {
            cursor: pointer;
            padding: 1.25rem;
        }
        
        .report-card:hover {
            background-color: rgba(13, 110, 253, 0.05);
        }
        
        .report-card.active {
            border-left: 3px solid #0d6efd;
            background-color: rgba(13, 110, 253, 0.05);
        }
        
        .report-card h5 {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #212529;
        }
        
        .report-card p {
            color: #6c757d;
            font-size: 0.875rem;
            margin-bottom: 0;
        }
        
        .select-report-heading {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: #495057;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }
        
        .page-header p {
            color: #6c757d;
            margin-bottom: 0;
        }
          .table th {
            font-weight: 600;
            color: #495057;
            background-color: #f8f9fa;
        }
          .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 2rem;
            transition: height 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .chart-container {
                height: 300px;
            }
        }
        
        @media (max-width: 576px) {
            .chart-container {
                height: 250px;
            }
        }
        
        .view-toggle-btn {
            margin-left: 10px;
        }
        
        /* Improve chart legend readability */
        canvas {
            max-width: 100%;
        }
        
        /* Hide the chart container by default */
        #chartContainer {
            display: block;
        }
        
        #tableContainer {
            display: none;
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Digital Library Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_books.php">
                            <i class="fas fa-book me-1"></i> Manage Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">
                            <i class="fas fa-users me-1"></i> Manage Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_categories.php">
                            <i class="fas fa-tag me-1"></i> Manage Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_borrows.php">
                            <i class="fas fa-exchange-alt me-1"></i> Manage Borrows
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reports.php">
                            <i class="fas fa-chart-bar me-1"></i> Reports
                        </a>
                    </li>
                </ul>
                <div class="ms-auto">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i> <?php echo htmlspecialchars($adminUsername); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-1"></i> Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container main-content">
        <div class="page-header">
            <h1>Reports</h1>
            <p>Generate and export reports for library analysis and decision making.</p>
        </div>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon books-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h2 class="stats-number"><?php echo $totalBooks; ?></h2>
                    <p class="stats-label">Total Books</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon users-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h2 class="stats-number"><?php echo $totalUsers; ?></h2>
                    <p class="stats-label">Total Users</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon borrows-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h2 class="stats-number"><?php echo $totalBorrows; ?></h2>
                    <p class="stats-label">Total Borrows</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon overdue-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h2 class="stats-number"><?php echo $totalOverdue; ?></h2>
                    <p class="stats-label">Overdue Books</p>
                </div>
            </div>
        </div>
        
        <!-- Select Report Section -->
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="select-report-heading">Select Report</h3>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <a href="reports.php?report=most_borrowed" class="text-decoration-none">
                            <div class="card report-card <?php echo ($selectedReport == 'most_borrowed') ? 'active' : ''; ?>">
                                <h5><i class="fas fa-star me-2"></i> Most Borrowed Books</h5>
                                <p>Books sorted by popularity</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="reports.php?report=overdue" class="text-decoration-none">
                            <div class="card report-card <?php echo ($selectedReport == 'overdue') ? 'active' : ''; ?>">
                                <h5><i class="fas fa-exclamation-circle me-2"></i> Overdue Books</h5>
                                <p>Currently overdue books</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="reports.php?report=active_users" class="text-decoration-none">
                            <div class="card report-card <?php echo ($selectedReport == 'active_users') ? 'active' : ''; ?>">
                                <h5><i class="fas fa-user-clock me-2"></i> Most Active Users</h5>
                                <p>Users with most activity</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="reports.php?report=category_stats" class="text-decoration-none">
                            <div class="card report-card <?php echo ($selectedReport == 'category_stats') ? 'active' : ''; ?>">
                                <h5><i class="fas fa-chart-pie me-2"></i> Category Statistics</h5>
                                <p>Popularity by category</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="reports.php?report=borrow_by_date" class="text-decoration-none">
                            <div class="card report-card <?php echo ($selectedReport == 'borrow_by_date') ? 'active' : ''; ?>">
                                <h5><i class="fas fa-calendar-alt me-2"></i> Borrowing by Date Range</h5>
                                <p>Borrowing patterns over time</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="reports.php?report=books_inventory" class="text-decoration-none">
                            <div class="card report-card <?php echo ($selectedReport == 'books_inventory') ? 'active' : ''; ?>">
                                <h5><i class="fas fa-clipboard-list me-2"></i> Books Inventory Status</h5>
                                <p>Current inventory status</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
          <!-- Report Results Section -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><?php echo $reportTitle; ?></h4>
                <div>
                    <div class="btn-group" role="group" aria-label="View Toggle">
                        <button type="button" class="btn btn-sm btn-outline-secondary view-toggle-btn" id="chartViewBtn" onclick="toggleView('chart')">
                            <i class="fas fa-chart-bar me-1"></i> Chart View
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary view-toggle-btn" id="tableViewBtn" onclick="toggleView('table')">
                            <i class="fas fa-table me-1"></i> Table View
                        </button>
                    </div>                    <button class="btn btn-sm btn-outline-primary ms-2" onclick="exportReport()" id="exportBtn">
                        <i class="fas fa-file-export me-1"></i> Export Table
                    </button>
                    <button class="btn btn-sm btn-outline-success ms-2" onclick="downloadChart()" id="downloadChartBtn">
                        <i class="fas fa-download me-1"></i> Download Chart
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-chart-area fa-4x text-muted mb-3"></i>
                        <p class="text-muted mb-0">No data available for this report.</p>
                        <p class="text-muted">Try selecting a different report or check your database.</p>
                    </div>
                <?php else: ?>
                    <!-- Chart Container -->
                    <div id="chartContainer">
                        <div class="chart-container">
                            <canvas id="reportChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Table Container -->
                    <div id="tableContainer" class="table-responsive">
                        <table class="table table-hover" id="reportTable">
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($reportData[0]) as $header): ?>
                                        <th><?php echo ucwords(str_replace('_', ' ', $header)); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <?php foreach ($row as $value): ?>
                                            <td><?php echo htmlspecialchars($value); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($selectedReport == 'borrow_by_date'): ?>
        <!-- Date Range Selector for Borrow by Date Report -->
        <div class="card mt-3">
            <div class="card-body">
                <h5 class="card-title">Select Date Range</h5>
                <form method="get" action="reports.php" class="row g-3">
                    <input type="hidden" name="report" value="borrow_by_date">
                    <div class="col-md-5">
                        <label for="fromDate" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="fromDate" name="from_date" 
                               value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days')); ?>">
                    </div>
                    <div class="col-md-5">
                        <label for="toDate" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="toDate" name="to_date" 
                               value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Apply</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="py-3 mt-4 border-top">
        <div class="container text-center">
            <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Digital Library Admin Panel</p>
        </div>
    </footer>    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variable to store chart instance
        let reportChart = null;
        
        // Current view mode
        let currentView = 'chart';
        
        // PHP data to JavaScript
        const reportType = '<?php echo $selectedReport; ?>';
        const reportData = <?php echo !empty($reportData) ? json_encode($reportData) : '[]'; ?>;
        
        // Initialize on document ready
        document.addEventListener('DOMContentLoaded', function() {
            if (reportData.length > 0) {
                // Create initial chart
                createChart(reportType, reportData);
                
                // Set active button
                document.getElementById('chartViewBtn').classList.add('btn-primary');
                document.getElementById('chartViewBtn').classList.remove('btn-outline-secondary');
            }
        });
        
        // Toggle between chart and table view
        function toggleView(view) {
            if (view === currentView) return;
            
            const chartContainer = document.getElementById('chartContainer');
            const tableContainer = document.getElementById('tableContainer');
            const chartBtn = document.getElementById('chartViewBtn');
            const tableBtn = document.getElementById('tableViewBtn');
            
            if (view === 'chart') {
                chartContainer.style.display = 'block';
                tableContainer.style.display = 'none';
                chartBtn.classList.add('btn-primary');
                chartBtn.classList.remove('btn-outline-secondary');
                tableBtn.classList.add('btn-outline-secondary');
                tableBtn.classList.remove('btn-primary');
            } else {
                chartContainer.style.display = 'none';
                tableContainer.style.display = 'block';
                tableBtn.classList.add('btn-primary');
                tableBtn.classList.remove('btn-outline-secondary');
                chartBtn.classList.add('btn-outline-secondary');
                chartBtn.classList.remove('btn-primary');
            }
            
            currentView = view;
            updateButtonVisibility();
        }
          // Create chart based on report type
        function createChart(reportType, data) {
            if (!data || data.length === 0) return;
            
            // Clear previous chart if exists
            if (reportChart) {
                reportChart.destroy();
            }
            
            const ctx = document.getElementById('reportChart').getContext('2d');
            
            // Common animation options for better visualization
            Chart.defaults.animation.duration = 1200;
            Chart.defaults.animation.easing = 'easeOutQuart';
            
            // Configure chart based on report type
            switch(reportType) {
                case 'most_borrowed':
                    createMostBorrowedChart(ctx, data);
                    break;
                case 'overdue':
                    createOverdueChart(ctx, data);
                    break;
                case 'active_users':
                    createActiveUsersChart(ctx, data);
                    break;
                case 'category_stats':
                    createCategoryStatsChart(ctx, data);
                    break;
                case 'borrow_by_date':
                    createBorrowByDateChart(ctx, data);
                    break;
                case 'books_inventory':
                    createBooksInventoryChart(ctx, data);
                    break;
                default:
                    // Default chart
                    createMostBorrowedChart(ctx, data);
            }
        }
        
        // Chart for Most Borrowed Books
        function createMostBorrowedChart(ctx, data) {
            // Prepare data
            const labels = data.map(item => truncateText(item.title, 20));
            const values = data.map(item => item.borrow_count);
            
            reportChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,                    datasets: [{
                        label: 'Borrow Count',
                        data: values,
                        backgroundColor: 'rgba(13, 110, 253, 0.7)',
                        borderColor: 'rgba(13, 110, 253, 1)',
                        borderWidth: 1,
                        hoverBackgroundColor: 'rgba(13, 110, 253, 0.9)',
                        hoverBorderColor: 'rgba(13, 110, 253, 1)',
                        hoverBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        title: {
                            display: true,
                            text: 'Most Borrowed Books'
                        },                        tooltip: {
                            usePointStyle: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { weight: 'bold', size: 13 },
                            bodyFont: { size: 12 },
                            padding: 12,
                            callbacks: {
                                title: function(tooltipItems) {
                                    const index = tooltipItems[0].dataIndex;
                                    return data[index].title;
                                },
                                label: function(context) {
                                    return [
                                        'Author: ' + data[context.dataIndex].author,
                                        'Borrowed: ' + context.raw + ' times'
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Borrows'
                            },
                            ticks: {
                                precision: 0
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Book Title'
                            }
                        }
                    }
                }
            });
        }
        
        // Chart for Overdue Books
        function createOverdueChart(ctx, data) {
            // Group by days overdue
            const daysGroups = {};
            
            data.forEach(item => {
                const days = parseInt(item.days_overdue);
                if (!daysGroups[days]) {
                    daysGroups[days] = 1;
                } else {
                    daysGroups[days]++;
                }
            });
            
            const labels = Object.keys(daysGroups).sort((a, b) => parseInt(a) - parseInt(b));
            const values = labels.map(key => daysGroups[key]);
            
            reportChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels.map(days => days + ' days'),
                    datasets: [{
                        label: 'Number of Books',
                        data: values,
                        backgroundColor: 'rgba(220, 53, 69, 0.7)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        title: {
                            display: true,
                            text: 'Overdue Books by Days'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Books'
                            },
                            ticks: {
                                precision: 0
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Days Overdue'
                            }
                        }
                    }
                }
            });
        }
        
        // Chart for Most Active Users
        function createActiveUsersChart(ctx, data) {
            // Prepare data
            const labels = data.map(item => truncateText(item.username, 15));
            const values = data.map(item => item.borrow_count);
            
            reportChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{                        label: 'Borrow Count',
                        data: values,
                        backgroundColor: 'rgba(25, 135, 84, 0.7)',
                        borderColor: 'rgba(25, 135, 84, 1)',
                        borderWidth: 1,
                        hoverBackgroundColor: 'rgba(25, 135, 84, 0.9)',
                        hoverBorderColor: 'rgba(25, 135, 84, 1)',
                        hoverBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        title: {
                            display: true,
                            text: 'Most Active Users'
                        },                        tooltip: {
                            usePointStyle: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { weight: 'bold', size: 13 },
                            bodyFont: { size: 12 },
                            padding: 12,
                            callbacks: {
                                title: function(tooltipItems) {
                                    const index = tooltipItems[0].dataIndex;
                                    return data[index].username;
                                },
                                label: function(context) {
                                    return [
                                        'Name: ' + data[context.dataIndex].full_name,
                                        'Email: ' + data[context.dataIndex].email,
                                        'Borrowed: ' + context.raw + ' books'
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Borrows'
                            },
                            ticks: {
                                precision: 0
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Username'
                            }
                        }
                    }
                }
            });
        }
        
        // Chart for Category Statistics
        function createCategoryStatsChart(ctx, data) {
            // Prepare data for doughnut chart
            const labels = data.map(item => item.name);
            const bookValues = data.map(item => item.book_count);
            const borrowValues = data.map(item => item.borrow_count);
              reportChart = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Book Count',
                            data: bookValues,
                            backgroundColor: [
                                'rgba(13, 110, 253, 0.7)',
                                'rgba(25, 135, 84, 0.7)',
                                'rgba(13, 202, 240, 0.7)',
                                'rgba(255, 193, 7, 0.7)',
                                'rgba(220, 53, 69, 0.7)',
                                'rgba(108, 117, 125, 0.7)',
                                'rgba(111, 66, 193, 0.7)',
                                'rgba(32, 201, 151, 0.7)',
                                'rgba(253, 126, 20, 0.7)',
                                'rgba(214, 51, 132, 0.7)'
                            ],
                            borderWidth: 1,
                            borderColor: 'white',
                            hoverBackgroundColor: [
                                'rgba(13, 110, 253, 0.9)',
                                'rgba(25, 135, 84, 0.9)',
                                'rgba(13, 202, 240, 0.9)',
                                'rgba(255, 193, 7, 0.9)',
                                'rgba(220, 53, 69, 0.9)',
                                'rgba(108, 117, 125, 0.9)',
                                'rgba(111, 66, 193, 0.9)',
                                'rgba(32, 201, 151, 0.9)',
                                'rgba(253, 126, 20, 0.9)',
                                'rgba(214, 51, 132, 0.9)'
                            ],
                            hoverOffset: 10
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'right'
                        },
                        title: {
                            display: true,
                            text: 'Books by Category'
                        },                        tooltip: {
                            usePointStyle: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { weight: 'bold', size: 13 },
                            bodyFont: { size: 12 },
                            padding: 12,
                            callbacks: {
                                title: function(tooltipItems) {
                                    const index = tooltipItems[0].dataIndex;
                                    return data[index].name;
                                },
                                label: function(context) {
                                    const bookCount = data[context.dataIndex].book_count;
                                    const borrowCount = data[context.dataIndex].borrow_count;
                                    return [
                                        'Books: ' + bookCount,
                                        'Borrows: ' + borrowCount,
                                        'Popularity: ' + (borrowCount > 0 ? (borrowCount / bookCount).toFixed(2) : '0') + ' borrows per book'
                                    ];
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Chart for Borrowing by Date Range
        function createBorrowByDateChart(ctx, data) {
            // Prepare data
            const labels = data.map(item => formatDate(item.date));
            const values = data.map(item => item.count);
            
            reportChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Borrows',
                        data: values,
                        fill: false,
                        backgroundColor: 'rgba(13, 202, 240, 0.7)',
                        borderColor: 'rgba(13, 202, 240, 1)',
                        borderWidth: 2,
                        tension: 0.1,
                        pointRadius: 3,
                        pointHoverRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        title: {
                            display: true,
                            text: 'Borrowing by Date Range'
                        },
                        tooltip: {
                            usePointStyle: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { weight: 'bold', size: 13 },
                            bodyFont: { size: 12 },
                            padding: 12,
                            callbacks: {
                                title: function(tooltipItems) {
                                    return 'Date: ' + tooltipItems[0].label;
                                },
                                label: function(context) {
                                    return 'Borrows: ' + context.raw;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Borrows'
                            },
                            ticks: {
                                precision: 0
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            }
                        }
                    }
                }
            });
        }
        
        // Chart for Books Inventory Status
        function createBooksInventoryChart(ctx, data) {
            // Count books by status
            const statusCount = {};
            
            data.forEach(item => {
                if (!statusCount[item.status_text]) {
                    statusCount[item.status_text] = 1;
                } else {
                    statusCount[item.status_text]++;
                }
            });
            
            // Prepare data for doughnut chart
            const labels = Object.keys(statusCount);
            const values = Object.values(statusCount);
            
            // Define colors for different statuses
            const backgroundColors = {
                'Available': 'rgba(25, 135, 84, 0.7)',
                'Borrowed': 'rgba(13, 110, 253, 0.7)',
                'Reserved': 'rgba(255, 193, 7, 0.7)',
                'Maintenance': 'rgba(220, 53, 69, 0.7)'
            };
            
            const colors = labels.map(label => backgroundColors[label] || 'rgba(108, 117, 125, 0.7)');
              reportChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: colors,
                        borderWidth: 1,
                        borderColor: '#ffffff',
                        hoverBorderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,                    plugins: {
                        legend: {
                            display: true,
                            position: 'right'
                        },
                        title: {
                            display: true,
                            text: 'Books by Status'
                        },
                        tooltip: {
                            usePointStyle: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { weight: 'bold', size: 13 },
                            bodyFont: { size: 12 },
                            padding: 12,
                            callbacks: {
                                label: function(context) {
                                    const status = context.label;
                                    const count = context.raw;
                                    const percentage = ((count / values.reduce((a, b) => a + b, 0)) * 100).toFixed(1);
                                    return `${status}: ${count} books (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Helper function to truncate text
        function truncateText(text, maxLength) {
            return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
        }
        
        // Helper function to format date
        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleDateString();
        }
        
        // Export report function
        function exportReport() {
            const table = document.getElementById('reportTable');
            if (!table) return;
            
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = [], cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length; j++) {
                    // Get the text content and escape double quotes
                    let data = cols[j].innerText.replace(/"/g, '""');
                    row.push('"' + data + '"');
                }
                csv.push(row.join(','));
            }
            
            // Create a CSV file for download
            const csvString = csv.join('\n');
            const filename = '<?php echo $reportTitle; ?>_<?php echo date("Y-m-d"); ?>.csv';
            
            const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
            
            // Create download link and click it
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();            document.body.removeChild(link);
        }
        
        // Download chart as image
        function downloadChart() {
            if (!reportChart) return;
            
            // Get the canvas element
            const canvas = document.getElementById('reportChart');
            
            // Set the filename
            const filename = '<?php echo $reportTitle; ?>_chart_<?php echo date("Y-m-d"); ?>.png';
            
            // Convert canvas to data URL and download
            const link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Update button visibility based on current view
        function updateButtonVisibility() {
            const exportBtn = document.getElementById('exportBtn');
            const downloadChartBtn = document.getElementById('downloadChartBtn');
            
            if (currentView === 'chart') {
                downloadChartBtn.style.display = 'inline-block';
                exportBtn.style.display = 'none';
            } else {
                downloadChartBtn.style.display = 'none';
                exportBtn.style.display = 'inline-block';
            }
        }
        
        // Initialize button visibility
        document.addEventListener('DOMContentLoaded', function() {
            updateButtonVisibility();
        });
    </script>
</body>
</html>
