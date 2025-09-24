<nav class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-chart-line"></i> Financials</h2>
    </div>
    <ul class="nav-menu">
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'index.php') echo ' active'; ?>">
            <a href="../index.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>
        </li>
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'disbursement.php') echo ' active'; ?>">
            <a href="disbursement.php"><i class="fas fa-money-bill-wave"></i> <span>Disbursement</span></a>
        </li>
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'budget.php') echo ' active'; ?>">
            <a href="budget.php"><i class="fas fa-chart-pie"></i> <span>Budget Management</span></a>
        </li>
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'collection.php') echo ' active'; ?>">
            <a href="collection.php"><i class="fas fa-hand-holding-usd"></i> <span>Collection</span></a>
        </li>
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'ledger.php') echo ' active'; ?>">
            <a href="ledger.php"><i class="fas fa-book"></i> <span>General Ledger</span></a>
        </li>
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'accounts.php') echo ' active'; ?>">
            <a href="accounts.php"><i class="fas fa-balance-scale"></i> <span>Accounts Payable/Receivable</span></a>
        </li>
        <li class="nav-item<?php if(basename($_SERVER['PHP_SELF']) == 'reports.php') echo ' active'; ?>">
            <a href="reports.php"><i class="fas fa-file-alt"></i> <span>Reports</span></a>
        </li>
    </ul>
    <div class="sidebar-footer">
        © 2025 G1 PM (Financial), Ash
    </div>
</nav>
