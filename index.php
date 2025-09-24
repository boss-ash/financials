<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/currency.php';

// Require authentication
requireAuth();

// Get current user
$currentUser = getCurrentUser();

// Get dashboard data
$dashboardData = getDashboardData();
$budgetData = getBudgetData();
$recentTransactions = getRecentTransactions();
$activityLogs = getActivityLogs();
$accountsPayableData = getAccountsPayableData();
$accountsReceivableData = getAccountsReceivableData();

function getDashboardData() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get total revenue from collections
        $query = "SELECT COALESCE(SUM(amount), 0) as total_revenue FROM collections WHERE status = 'completed'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $revenue = $stmt->fetch()['total_revenue'];
        
        // Get total expenses from disbursements
        $query = "SELECT COALESCE(SUM(amount), 0) as total_expenses FROM disbursements WHERE status = 'completed'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $expenses = $stmt->fetch()['total_expenses'];
        
        // Get overdue amounts
        $query = "SELECT COALESCE(SUM(amount - paid_amount), 0) as overdue_payable FROM accounts_payable WHERE due_date < CURDATE() AND status != 'paid'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $overduePayable = $stmt->fetch()['overdue_payable'];
        
        $query = "SELECT COALESCE(SUM(amount - paid_amount), 0) as overdue_receivable FROM accounts_receivable WHERE due_date < CURDATE() AND status != 'paid'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $overdueReceivable = $stmt->fetch()['overdue_receivable'];
        
        return [
            'total_revenue' => $revenue,
            'total_expenses' => $expenses,
            'net_profit' => $revenue - $expenses,
            'overdue_payable' => $overduePayable,
            'overdue_receivable' => $overdueReceivable
        ];
    } catch (Exception $e) {
        error_log("Dashboard data error: " . $e->getMessage());
        return [
            'total_revenue' => 0,
            'total_expenses' => 0,
            'net_profit' => 0,
            'overdue_payable' => 0,
            'overdue_receivable' => 0
        ];
    }
}

function getBudgetData() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM budgets WHERE status = 'active' ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Budget data error: " . $e->getMessage());
        return [];
    }
}

function getRecentTransactions() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get recent collections
        $query = "SELECT 'collection' as type, transaction_id as id, customer_name as description, amount, created_at FROM collections ORDER BY created_at DESC LIMIT 5";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $collections = $stmt->fetchAll();
        
        // Get recent disbursements
        $query = "SELECT 'disbursement' as type, transaction_id as id, payee as description, amount, created_at FROM disbursements ORDER BY created_at DESC LIMIT 5";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $disbursements = $stmt->fetchAll();
        
        // Combine and sort by date
        $transactions = array_merge($collections, $disbursements);
        usort($transactions, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return array_slice($transactions, 0, 5);
    } catch (Exception $e) {
        error_log("Recent transactions error: " . $e->getMessage());
        return [];
    }
}

function getActivityLogs() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get recent activity logs with user information
        $query = "SELECT 
                    al.id,
                    al.action,
                    al.details,
                    al.created_at,
                    u.first_name,
                    u.last_name,
                    u.role
                  FROM activity_logs al
                  LEFT JOIN users u ON al.user_id = u.id
                  ORDER BY al.created_at DESC 
                  LIMIT 20";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Activity logs error: " . $e->getMessage());
        return [];
    }
}

function getActivityIcon($action) {
    $icons = [
        'user_login' => 'sign-in-alt',
        'user_logout' => 'sign-out-alt',
        'budget_created' => 'plus-circle',
        'budget_updated' => 'edit',
        'budget_deleted' => 'trash',
        'collection_created' => 'hand-holding-usd',
        'collection_updated' => 'edit',
        'disbursement_created' => 'money-bill-wave',
        'disbursement_updated' => 'edit',
        'disbursement_approved' => 'check-circle',
        'disbursement_rejected' => 'times-circle',
        'ledger_entry_created' => 'book',
        'account_created' => 'balance-scale',
        'account_updated' => 'edit',
        'report_generated' => 'file-alt',
        'data_exported' => 'download',
        'data_imported' => 'upload'
    ];
    
    return $icons[$action] ?? 'info-circle';
}

function getActivityIconClass($action) {
    $classes = [
        'user_login' => 'success',
        'user_logout' => 'info',
        'budget_created' => 'success',
        'budget_updated' => 'warning',
        'budget_deleted' => 'danger',
        'collection_created' => 'success',
        'collection_updated' => 'warning',
        'disbursement_created' => 'info',
        'disbursement_updated' => 'warning',
        'disbursement_approved' => 'success',
        'disbursement_rejected' => 'danger',
        'ledger_entry_created' => 'info',
        'account_created' => 'success',
        'account_updated' => 'warning',
        'report_generated' => 'info',
        'data_exported' => 'info',
        'data_imported' => 'info'
    ];
    
    return $classes[$action] ?? 'info';
}

function formatActivityAction($action) {
    $formatted = [
        'user_login' => 'User Login',
        'user_logout' => 'User Logout',
        'budget_created' => 'Budget Created',
        'budget_updated' => 'Budget Updated',
        'budget_deleted' => 'Budget Deleted',
        'collection_created' => 'Collection Created',
        'collection_updated' => 'Collection Updated',
        'disbursement_created' => 'Disbursement Created',
        'disbursement_updated' => 'Disbursement Updated',
        'disbursement_approved' => 'Disbursement Approved',
        'disbursement_rejected' => 'Disbursement Rejected',
        'ledger_entry_created' => 'Ledger Entry Created',
        'account_created' => 'Account Created',
        'account_updated' => 'Account Updated',
        'report_generated' => 'Report Generated',
        'data_exported' => 'Data Exported',
        'data_imported' => 'Data Imported'
    ];
    
    return $formatted[$action] ?? ucwords(str_replace('_', ' ', $action));
}

function getAccountsPayableData() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM accounts_payable ORDER BY due_date ASC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Accounts payable error: " . $e->getMessage());
        return [];
    }
}

function getAccountsReceivableData() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM accounts_receivable ORDER BY due_date ASC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Accounts receivable error: " . $e->getMessage());
        return [];
    }
}

// Get CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Financial Management System</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .clock-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.45rem 0.9rem;
            background: #1e40af;
            color: #ffffff;
            border-radius: 9999px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(30,64,175,0.25);
        }
        .clock-badge i {
            color: #1e3a8a;
            background: #bfdbfe;
            border-radius: 9999px;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .clock-badge .dot { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar Navigation -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-chart-line"></i> Financials</h2>
            </div>
            <ul class="nav-menu">
                <li class="nav-item active">
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="modules/disbursement.php">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Disbursement</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="modules/budget.php">
                        <i class="fas fa-chart-pie"></i>
                        <span>Budget Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="modules/collection.php">
                        <i class="fas fa-hand-holding-usd"></i>
                        <span>Collection</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="modules/ledger.php">
                        <i class="fas fa-book"></i>
                        <span>General Ledger</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="modules/accounts.php">
                        <i class="fas fa-balance-scale"></i>
                        <span>Accounts Payable/Receivable</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="modules/reports.php">
                        <i class="fas fa-file-alt"></i>
                        <span>Reports</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content Area -->
        <main class="main-content">
            <header class="top-bar">
                <div class="breadcrumb">
                    <span id="current-module">Dashboard</span>
                </div>
                <div class="user-info">
                    <span class="clock-badge"><i class="fas fa-clock"></i><span id="current-date"></span><span class="dot">•</span><span id="current-time"></span></span>
                    <div class="user-avatar" onclick="logout()">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-dropdown" style="display: none;">
                        <div class="dropdown-content">
                            <div class="user-details">
                                <strong><?php echo htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']); ?></strong>
                                <small><?php echo htmlspecialchars($currentUser['role']); ?></small>
                            </div>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Module -->
            <div id="dashboard" class="module-content active">
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <h1>Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>!</h1>
                    <p>Here's your financial overview for today</p>
                    </div>

                <!-- Financial Overview Cards -->
                <div class="financial-overview">
                    <div class="metric-card revenue">
                        <div class="metric-icon">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                        <div class="metric-content">
                            <h3>Total Revenue</h3>
                            <span class="metric-value"><?php echo formatCurrency($dashboardData['total_revenue']); ?></span>
                        </div>
                    </div>

                    <div class="metric-card expenses">
                        <div class="metric-icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <div class="metric-content">
                            <h3>Total Expenses</h3>
                            <span class="metric-value"><?php echo formatCurrency($dashboardData['total_expenses']); ?></span>
                        </div>
                    </div>

                    <div class="metric-card profit">
                        <div class="metric-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="metric-content">
                            <h3>Net Profit</h3>
                            <span class="metric-value"><?php echo formatCurrency($dashboardData['net_profit']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h2>Quick Actions</h2>
                    <div class="action-buttons">
                        <a href="modules/collection.php" class="action-btn">
                            <i class="fas fa-hand-holding-usd"></i>
                            <span>New Collection</span>
                        </a>
                        <a href="modules/disbursement.php" class="action-btn">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>New Payment</span>
                        </a>
                        <a href="modules/budget.php" class="action-btn">
                            <i class="fas fa-chart-pie"></i>
                            <span>Manage Budget</span>
                        </a>
                        <a href="modules/reports.php" class="action-btn">
                            <i class="fas fa-file-alt"></i>
                            <span>View Reports</span>
                        </a>
                        <a href="modules/ledger.php" class="action-btn">
                            <i class="fas fa-book"></i>
                            <span>View Ledger</span>
                        </a>
                        <a href="modules/accounts.php" class="action-btn">
                            <i class="fas fa-balance-scale"></i>
                            <span>Manage Accounts</span>
                        </a>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="recent-activity">
                    <h2>Recent Activity Logs</h2>
                    <div class="activity-list">
                        <?php if (empty($activityLogs)): ?>
                        <div class="no-activity">
                            <i class="fas fa-inbox"></i>
                            <p>No recent activity</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($activityLogs as $log): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo getActivityIconClass($log['action']); ?>">
                                <i class="fas fa-<?php echo getActivityIcon($log['action']); ?>"></i>
                            </div>
                            <div class="activity-content">
                                <h4><?php echo htmlspecialchars(formatActivityAction($log['action'])); ?></h4>
                                <p><?php echo htmlspecialchars($log['details'] ?: 'No additional details available'); ?></p>
                                <div class="activity-meta">
                                    <span class="user-info">
                                        <?php echo htmlspecialchars(($log['first_name'] ?? 'Unknown') . ' ' . ($log['last_name'] ?? 'User')); ?>
                                        <?php if ($log['role']): ?>
                                            <span style="color: #6b7280; font-weight: 400;">(<?php echo htmlspecialchars($log['role']); ?>)</span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="timestamp">
                                        <?php echo date('M j, Y', strtotime($log['created_at'])); ?> at <?php echo date('g:i A', strtotime($log['created_at'])); ?>
                                    </span>
                                    <span class="action-type">
                                        <?php echo htmlspecialchars(str_replace('_', ' ', $log['action'])); ?>
                                    </span>
                            </div>
                            </div>
                        </div>
                                <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <footer style="width:100vw;background:transparent;color:#2563eb;text-align:center;padding:12px 0;font-size:15px;position:fixed;left:0;bottom:0;z-index:9999;letter-spacing:0.5px;">
    © 2025 G1 PM (Financial), Ash
</footer>
        </main>
    </div>


    <script>
        // Initialize date and time
        document.addEventListener('DOMContentLoaded', function() {
            updateCurrentDate();
            updateCurrentTime();
        });
        
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'logout.php';
            }
        }
        
        function updateCurrentDate() {
            const el = document.getElementById('current-date');
            if (!el) return;
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            el.textContent = now.toLocaleDateString('en-US', options);
        }
        
        function updateCurrentTime() {
            const el = document.getElementById('current-time');
            if (!el) return;
            const now = new Date();
            el.textContent = now.toLocaleTimeString([], { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit', 
                hour12: true 
            });
        }
        
        // Update time every second
        setInterval(updateCurrentTime, 1000);
    </script>
</body>
</html>
