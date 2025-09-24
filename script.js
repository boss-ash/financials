// Financial Management System JavaScript

// Global variables
let currentModule = 'dashboard';
let budgets = [];
let collections = [];
let ledgerEntries = [];

// Enhanced Disbursement Data Management
let disbursements = [];

// Detailed logging function
function debugLog(message, data = null) {
    const timestamp = new Date().toISOString();
    const logMessage = `[${timestamp}] ${message}`;
    
    console.log(logMessage);
    
    if (data !== null) {
        console.log(JSON.stringify(data, null, 2));
    }

    // Optional: Store logs in localStorage for later review
    try {
        const logs = JSON.parse(localStorage.getItem('debug_logs') || '[]');
        logs.push({ timestamp, message, data });
        
        // Keep only last 50 logs
        if (logs.length > 50) {
            logs.shift();
        }
        
        localStorage.setItem('debug_logs', JSON.stringify(logs));
    } catch (error) {
        console.error('Error logging to localStorage:', error);
    }
}

// Simple API helper (removed duplicate - using enhanced version below)

// Advanced localStorage management
const LocalStorageManager = {
    // Save data with comprehensive error handling
    save: function(key, data) {
        try {
            // Validate data
            if (!data) {
                debugLog(`Attempted to save empty data for key: ${key}`);
                return false;
            }

            // Prepare storage object with metadata
            const storageObject = {
                data: data,
                timestamp: Date.now(),
                version: '1.0'  // For future compatibility
            };

            // Attempt to save
            localStorage.setItem(key, JSON.stringify(storageObject));
            
            debugLog(`Successfully saved data for key: ${key}`, {
                dataLength: data.length,
                timestamp: storageObject.timestamp
            });
            
            return true;
        } catch (error) {
            // Comprehensive error handling
            if (error instanceof DOMException && error.name === 'QuotaExceededError') {
                debugLog('localStorage quota exceeded. Attempting to clear old data.');
                this.clearOldData();
                return this.save(key, data);  // Retry save
            }
            
            debugLog(`Error saving to localStorage for key ${key}`, {
                errorName: error.name,
                errorMessage: error.message
            });
            
            return false;
        }
    },

    // Load data with comprehensive validation
    load: function(key, maxAgeMinutes = 60) {
        try {
            const storedItem = localStorage.getItem(key);
            
            if (!storedItem) {
                debugLog(`No data found for key: ${key}`);
                return null;
            }

            const parsedItem = JSON.parse(storedItem);
            
            // Validate storage object structure
            if (!parsedItem || !parsedItem.data) {
                debugLog(`Invalid storage object for key: ${key}`);
                return null;
            }

            // Check data age
            const currentTime = Date.now();
            const itemAge = (currentTime - parsedItem.timestamp) / (1000 * 60);  // Convert to minutes
            
            if (itemAge > maxAgeMinutes) {
                debugLog(`Stored data for ${key} is too old (${itemAge.toFixed(2)} minutes)`, {
                    currentTime,
                    storedTimestamp: parsedItem.timestamp
                });
                return null;
            }

            debugLog(`Successfully loaded data for key: ${key}`, {
                dataLength: parsedItem.data.length,
                age: itemAge.toFixed(2)
            });

            return parsedItem.data;
        } catch (error) {
            debugLog(`Error loading from localStorage for key ${key}`, {
                errorName: error.name,
                errorMessage: error.message
            });
            return null;
        }
    },

    // Clear old or unnecessary data
    clearOldData: function() {
        const keysToCheck = ['disbursements', 'budgets', 'collections'];
        
        keysToCheck.forEach(key => {
            try {
                const item = localStorage.getItem(key);
                if (item) {
                    const parsedItem = JSON.parse(item);
                    const itemAge = (Date.now() - parsedItem.timestamp) / (1000 * 60);
                    
                    if (itemAge > 120) {  // Clear items older than 2 hours
                        localStorage.removeItem(key);
                        debugLog(`Cleared old data for key: ${key}`);
                    }
                }
            } catch (error) {
                debugLog(`Error clearing old data for key ${key}`, {
                    errorName: error.name,
                    errorMessage: error.message
                });
            }
        });
    }
};

// Enhanced loadDisbursements function
async function loadDisbursements() {
    debugLog('Starting loadDisbursements');

    try {
        const apiPath = getApiPath('disbursements.php');
        
        // First, try to load from localStorage
        const cachedDisbursements = LocalStorageManager.load('disbursements');
        
        if (cachedDisbursements) {
            disbursements = cachedDisbursements;
            renderDisbursements();
            debugLog('Loaded disbursements from cache', { count: disbursements.length });
        }
        
        // Fetch fresh data from API
        const response = await fetch(apiPath, {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json'
            }
        });

        // Check if response is successful
        if (!response.ok) {
            const errorText = await response.text();
            debugLog('API Error Response', { 
                status: response.status, 
                errorText 
            });
            
            // If cached data exists, keep using it
            if (cachedDisbursements) {
                showNotification('Failed to refresh data. Showing cached information.', 'warning');
                return;
            }
            
            throw new Error(`HTTP error! status: ${response.status}, message: ${errorText}`);
        }

        // Parse JSON response
        const result = await response.json();
        
        // Validate response structure
        if (!result.success || !Array.isArray(result.data)) {
            debugLog('Invalid disbursements data', result);
            
            // If cached data exists, keep using it
            if (cachedDisbursements) {
                showNotification('Failed to load new data. Showing cached information.', 'warning');
                return;
            }
            
            showNotification('Failed to load disbursements: Invalid data', 'error');
            return;
        }
        
        // Update global disbursements
        disbursements = result.data;
        
        // Save to localStorage for persistence
        LocalStorageManager.save('disbursements', disbursements);
        
        // Render disbursements
        renderDisbursements();
        
        // Show notification if no data
        if (disbursements.length === 0) {
            showNotification('No disbursements found', 'info');
        }

        debugLog('Disbursements loaded successfully', { count: disbursements.length });
    } catch (error) {
        debugLog('Error loading disbursements', {
            errorName: error.name,
            errorMessage: error.message
        });
        
        // If cached data exists, keep using it
        const cachedDisbursements = LocalStorageManager.load('disbursements');
        if (cachedDisbursements) {
            disbursements = cachedDisbursements;
            renderDisbursements();
            showNotification('Failed to load new data. Showing cached information.', 'warning');
            return;
        }
        
        showNotification(`Failed to load disbursements: ${error.message}`, 'error');
    }
}

async function loadBudgets() {
    try {
        const result = await apiCall('budgets.php');
        allBudgets = result.data; // Store all budgets for filtering
        budgets = result.data; // Current display
        renderBudgets();
        // Also load statistics when budgets are loaded
        await loadBudgetStats();
        
        // Log successful load
        logActivity('budgets_loaded', `Loaded ${result.data.length} budgets`);
        
    } catch (error) {
        console.error('Error loading budgets:', error);
        logError('budgets_load_error', error);
        showNotification('Error loading budgets!', 'error');
    }
}

// Auto-refresh functionality
let autoRefreshInterval = null;

function startAutoRefresh(intervalMs = 30000) { // 30 seconds default
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
    
    autoRefreshInterval = setInterval(async () => {
        try {
            await Promise.all([
                loadBudgets(),
                loadBudgetStats()
            ]);
            console.log('Auto-refresh completed');
        } catch (error) {
            console.error('Auto-refresh failed:', error);
            logError('auto_refresh_error', error);
        }
    }, intervalMs);
}

function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
        autoRefreshInterval = null;
    }
}

// Start auto-refresh when page loads
document.addEventListener('DOMContentLoaded', function() {
    startAutoRefresh();
    // Populate ledger account dropdowns if present
    if (document.getElementById('ledger-debit-account') || document.getElementById('ledger-credit-account')) {
        populateLedgerAccountDropdowns();
    }
});

// Stop auto-refresh when page unloads
window.addEventListener('beforeunload', function() {
    stopAutoRefresh();
});

async function loadBudgetStats() {
    try {
        const result = await apiCall('budget-stats.php');
        if (result.success) {
            updateStatsDisplay(result.data.stats);
        }
    } catch (error) {
        console.error('Error loading budget statistics:', error);
    }
}

function updateStatsDisplay(stats) {
    // Find all stat cards and update them based on their content
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach((card, index) => {
        const h3Element = card.querySelector('.stat-content h3');
        const pElement = card.querySelector('.stat-content p');
        
        if (h3Element && pElement) {
            const label = pElement.textContent.toLowerCase();
            
            if (label.includes('active budget')) {
                h3Element.textContent = stats.total_count || 0;
            } else if (label.includes('total allocated')) {
                const allocated = Number(stats.total_allocated || 0);
                const spent = Number(stats.total_spent || 0);
                const pct = allocated > 0 ? Math.min((spent/allocated)*100, 999) : 0;
                h3Element.innerHTML = `${formatCurrencyDisplay(allocated)} <span class="stat-percent ${pct<50?'positive':pct<80?'warning':'danger'}">${pct.toFixed(2)}%</span>`;
            } else if (label.includes('total spent')) {
                const spent = Number(stats.total_spent || 0);
                const allocated = Number(stats.total_allocated || 0);
                const pct = allocated > 0 ? Math.min((spent/allocated)*100, 999) : 0;
                h3Element.innerHTML = `${formatCurrencyDisplay(spent)} <span class="stat-percent ${pct<50?'positive':pct<80?'warning':'danger'}">${pct.toFixed(2)}%</span>`;
            } else if (label.includes('total remaining')) {
                const remaining = Number(stats.total_remaining || 0);
                const allocated = Number(stats.total_allocated || 0);
                const pct = allocated > 0 ? Math.max(0, Math.min((remaining/allocated)*100, 999)) : 0;
                h3Element.innerHTML = `${formatCurrencyDisplay(remaining)} <span class="stat-percent ${pct>50?'positive':pct>20?'warning':'danger'}">${pct.toFixed(2)}%</span>`;
            }
        }
    });

    // Update budget overview cards if they exist
    updateBudgetOverviewCards(stats);
}

function updateBudgetOverviewCards(stats) {
    // This function can be expanded to update individual budget cards
    // For now, we'll just ensure the stats are updated
    console.log('Budget statistics updated:', stats);
}

// Currency Configuration
const CURRENCY_CONFIG = {
    symbol: '₱',           // Philippine Peso symbol
    code: 'PHP',           // Philippine Peso code
    locale: 'en-PH',       // Philippine locale
    decimals: 2,           // Number of decimal places
    thousandsSeparator: ',',
    decimalSeparator: '.'
};

/**
 * Format a number as currency
 * 
 * @param {number|string} amount - The amount to format
 * @param {boolean} showSymbol - Whether to show currency symbol (default: true)
 * @param {number} decimals - Number of decimal places (default: 2)
 * @returns {string} Formatted currency string
 */
function formatCurrency(amount, showSymbol = true, decimals = CURRENCY_CONFIG.decimals) {
    // Convert to number
    const numAmount = parseFloat(amount) || 0;
    
    // Format with commas and decimal places
    const formatted = numAmount.toLocaleString(CURRENCY_CONFIG.locale, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
    
    // Add currency symbol if requested
    if (showSymbol) {
        return CURRENCY_CONFIG.symbol + formatted;
    }
    
    return formatted;
}

/**
 * Format currency for display in tables (with symbol)
 * 
 * @param {number|string} amount - The amount to format
 * @returns {string} Formatted currency string with symbol
 */
function formatCurrencyDisplay(amount) {
    return formatCurrency(amount, true);
}

/**
 * Format currency for input fields (without symbol)
 * 
 * @param {number|string} amount - The amount to format
 * @returns {string} Formatted currency string without symbol
 */
function formatCurrencyInput(amount) {
    return formatCurrency(amount, false);
}

/**
 * Parse currency string to number
 * 
 * @param {string} currencyString - Currency string to parse
 * @returns {number} Parsed amount as number
 */
function parseCurrency(currencyString) {
    if (!currencyString) return 0;
    
    // Remove currency symbol and commas
    const cleanAmount = currencyString.toString()
        .replace(new RegExp('\\' + CURRENCY_CONFIG.symbol, 'g'), '')
        .replace(/,/g, '');
    
    return parseFloat(cleanAmount) || 0;
}

// Legacy formatNumber function - now uses centralized currency formatting
function formatNumber(num) {
    return formatCurrencyInput(num);
}

// Utility functions for logging and error handling
function logActivity(action, details) {
    const logData = {
        action: action,
        details: details,
        timestamp: new Date().toISOString(),
        userAgent: navigator.userAgent,
        url: window.location.href
    };
    
    // Send to server for logging (silently fail if not authenticated)
    fetch(getApiPath('log-activity.php'), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(logData)
    }).catch(error => {
        // Silently ignore logging errors to prevent console spam
        // console.warn('Failed to log activity:', error);
    });
    
    // Also log to console for debugging
    console.log('Activity logged:', logData);
}

function logError(errorType, error) {
    const errorData = {
        type: errorType,
        message: error.message || 'Unknown error',
        stack: error.stack || '',
        timestamp: new Date().toISOString(),
        userAgent: navigator.userAgent,
        url: window.location.href
    };
    
    // Send to server for error logging (silently fail if not authenticated)
    fetch(getApiPath('log-error.php'), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(errorData)
    }).catch(logError => {
        // Silently ignore logging errors to prevent console spam
        // console.warn('Failed to log error:', logError);
    });
    
    // Also log to console for debugging
    console.error('Error logged:', errorData);
}

// Helper function to get correct API path
function getApiPath(endpoint) {
    if (window.location.pathname.includes('/modules/') || window.location.pathname.includes('/src/modules/')) {
        return `../api/${endpoint}`;
    } else {
        return `api/${endpoint}`;
    }
}

// Populate Debit/Credit account selects in ledger modal if present
async function populateLedgerAccountDropdowns() {
    const debitSelect = document.getElementById('ledger-debit-account');
    const creditSelect = document.getElementById('ledger-credit-account');
    if (!debitSelect && !creditSelect) return;

    try {
        const accountsApi = getApiPath('accounts.php');
        const [assetsRes, expensesRes] = await Promise.all([
            fetch(accountsApi + '?type=asset').then(r => r.json()),
            fetch(accountsApi + '?type=expense').then(r => r.json())
        ]);

        if (expensesRes?.success && debitSelect) {
            debitSelect.innerHTML = '<option value="">Select Debit Account</option>' +
                expensesRes.data.map(a => `<option value="${a.id}">${a.account_code} - ${a.account_name}</option>`).join('');
        }
        if (assetsRes?.success && creditSelect) {
            creditSelect.innerHTML = '<option value="">Select Credit Account</option>' +
                assetsRes.data.map(a => `<option value="${a.id}">${a.account_code} - ${a.account_name}</option>`).join('');
        }
    } catch (e) {
        console.error('Failed to load accounts', e);
        showNotification('Failed to load accounts for ledger entry', 'error');
    }
}

// Enhanced API call with better error handling
async function apiCall(endpoint, method = 'GET', data = null) {
    try {
        const apiPath = getApiPath(endpoint);
        
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
            }
        };
        
        if (data) {
            options.body = JSON.stringify(data);
        }
        
        const response = await fetch(apiPath, options);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || 'API request failed');
        }
        
        return result;
        
    } catch (error) {
        console.error(`API call failed (${method} ${endpoint}):`, error);
        logError('api_call_error', error);
        throw error;
    }
}

// Budget filtering and search functions
let allBudgets = []; // Store all budgets for filtering

async function filterBudgets() {
    const statusFilter = document.getElementById('status-filter')?.value || '';
    const searchTerm = document.getElementById('search-payees')?.value.toLowerCase() || '';
    
    let filteredBudgets = allBudgets;
    
    // Filter by status
    if (statusFilter) {
        filteredBudgets = filteredBudgets.filter(budget => budget.status === statusFilter);
    }
    
    // Filter by search term (search in budget name and category)
    if (searchTerm) {
        filteredBudgets = filteredBudgets.filter(budget => 
            budget.budget_name.toLowerCase().includes(searchTerm) ||
            budget.category.toLowerCase().includes(searchTerm)
        );
    }
    
    // Update the budgets array and re-render
    budgets = filteredBudgets;
    renderBudgets();
}

function searchBudgets() {
    // Add a small delay to prevent too many API calls
    clearTimeout(window.searchTimeout);
    window.searchTimeout = setTimeout(() => {
        filterBudgets();
    }, 300);
}

function printBudgets() {
    // Create a new window for printing
    const printWindow = window.open('', '_blank');
    const currentDate = new Date().toLocaleDateString();
    
    // Get the current filtered budgets
    const filteredBudgets = budgets || allBudgets;
    
    let printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Budget Report - ${currentDate}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .header h1 { color: #333; margin-bottom: 10px; }
                .header p { color: #666; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
                th { background-color: #f5f5f5; font-weight: bold; }
                .status-active { color: #059669; }
                .status-archived { color: #d97706; }
                .status-closed { color: #dc2626; }
                .amount { text-align: right; }
                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Budget Management Report</h1>
                <p>Generated on: ${currentDate}</p>
                <p>Total Records: ${filteredBudgets.length}</p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Budget Name</th>
                        <th>Category</th>
                        <th>Allocated Amount</th>
                        <th>Spent Amount</th>
                        <th>Remaining</th>
                        <th>Status</th>
                        <th>Period Start</th>
                        <th>Period End</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    filteredBudgets.forEach(budget => {
        const remaining = budget.allocated_amount - budget.spent_amount;
        const statusClass = `status-${budget.status}`;
        
        printContent += `
            <tr class="${statusClass}">
                <td>${budget.budget_name}</td>
                <td>${budget.category}</td>
                <td class="amount">${formatCurrencyDisplay(budget.allocated_amount)}</td>
                <td class="amount">${formatCurrencyDisplay(budget.spent_amount)}</td>
                <td class="amount">${formatCurrencyDisplay(remaining)}</td>
                <td class="${statusClass}">${budget.status.charAt(0).toUpperCase() + budget.status.slice(1)}</td>
                <td>${budget.period_start}</td>
                <td>${budget.period_end}</td>
            </tr>
        `;
    });
    
    printContent += `
                </tbody>
            </table>
        </body>
        </html>
    `;
    
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.print();
}

// --- COLLECTION FILTERING & EXPORT ---
let allCollections = [];

async function loadCollections() {
    try {
        const result = await apiCall('collections.php');
        allCollections = result.data;
        collections = result.data;
        renderCollections();
        // Update stats if available
        if (result.stats) updateCollectionStats(result.stats);
    } catch (error) {
        console.error('Error loading collections:', error);
        showNotification('Error loading collections!', 'error');
    }
}

async function filterCollections() {
    const statusFilter = document.getElementById('collection-status-filter')?.value || '';
    const searchTerm = document.getElementById('customer-search')?.value.toLowerCase() || '';
    let filteredCollections = allCollections;
    if (statusFilter) {
        filteredCollections = filteredCollections.filter(col => col.status === statusFilter);
    }
    if (searchTerm) {
        filteredCollections = filteredCollections.filter(col =>
            col.customer_name && col.customer_name.toLowerCase().includes(searchTerm)
        );
    }
    collections = filteredCollections;
    renderCollections();
    // Optionally update stats for filtered data
    // updateCollectionStats(...)
}

function exportCollections() {
    // Print/export filtered collections (like printBudgets)
    const printWindow = window.open('', '_blank');
    const currentDate = new Date().toLocaleDateString();
    const filteredCollections = collections || allCollections;
    let printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Collection Report - ${currentDate}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .header h1 { color: #333; margin-bottom: 10px; }
                .header p { color: #666; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
                th { background-color: #f5f5f5; font-weight: bold; }
                .status-pending { color: #d97706; }
                .status-verified { color: #2563eb; }
                .status-completed { color: #059669; }
                .amount { text-align: right; }
                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Collection Management Report</h1>
                <p>Generated on: ${currentDate}</p>
                <p>Total Records: ${filteredCollections.length}</p>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Customer Name</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Reference Number</th>
                        <th>Status</th>
                        <th>Collected By</th>
                        <th>Collected Date</th>
                    </tr>
                </thead>
                <tbody>
    `;
    filteredCollections.forEach(col => {
        printContent += `
            <tr>
                <td>${col.transaction_id}</td>
                <td>${col.customer_name}</td>
                <td class="amount">${formatCurrencyDisplay(col.amount)}</td>
                <td>${col.payment_method.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}</td>
                <td>${col.reference_number || ''}</td>
                <td class="status-${col.status}">${col.status.charAt(0).toUpperCase() + col.status.slice(1)}</td>
                <td>${(col.first_name || '') + ' ' + (col.last_name || '')}</td>
                <td>${col.collected_at ? (new Date(col.collected_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })) : ''}</td>
            </tr>
        `;
    });
    printContent += `
                </tbody>
            </table>
        </body>
        </html>
    `;
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.print();
}

async function loadLedgerEntries() {
    try {
        const result = await apiCall('ledger.php');
        ledgerEntries = result.data;
        renderLedger();
    } catch (error) {
        console.error('Error loading ledger entries:', error);
    }
}

// Render functions
function renderDisbursements() {
    const tbody = document.getElementById('disbursement-table-body');
    if (!tbody) {
        console.error('Disbursement table body not found');
        return;
    }
    
    console.log('Rendering disbursements:', disbursements);
    
    tbody.innerHTML = '';
    
    if (disbursements.length === 0) {
        console.warn('No disbursements to render');
    }
    
    disbursements.forEach(disbursement => {
        console.log('Rendering disbursement:', disbursement);
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${disbursement.transaction_id || 'N/A'}</td>
            <td>${disbursement.payee || 'N/A'}</td>
            <td>${formatCurrencyDisplay(disbursement.amount || 0)}</td>
            <td>${disbursement.category || 'N/A'}</td>
            <td>
                <span class="status-badge status-${disbursement.status || 'unknown'}">
                    ${capitalizeFirst(disbursement.status || 'Unknown')}
                </span>
            </td>
            <td>${disbursement.payment_method || 'N/A'}</td>
            <td>${disbursement.created_by || 'N/A'}</td>
            <td>${disbursement.created_at || 'N/A'}</td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="editDisbursement(${disbursement.id || 0})">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-danger btn-sm" onclick="deleteDisbursement(${disbursement.id || 0})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderBudgets() {
    const tbody = document.getElementById('budget-table-body');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    budgets.forEach(budget => {
        const remaining = parseFloat(budget.allocated_amount) - parseFloat(budget.spent_amount);
        const utilization = budget.allocated_amount > 0 ? (budget.spent_amount / budget.allocated_amount) * 100 : 0;
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${budget.budget_name}</td>
            <td>${budget.category}</td>
            <td>${formatCurrencyDisplay(budget.allocated_amount)}</td>
            <td>${formatCurrencyDisplay(budget.spent_amount)}</td>
            <td>${formatCurrencyDisplay(remaining)}</td>
            <td>
                <div class="budget-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${Math.min(utilization, 100)}%"></div>
                    </div>
                    <span class="budget-text">${utilization.toFixed(1)}%</span>
                </div>
            </td>
            <td>${formatDate(new Date(budget.period_start))} - ${formatDate(new Date(budget.period_end))}</td>
            <td><span class="status-badge status-${budget.status}">${capitalizeFirst(budget.status)}</span></td>
            <td>${(budget.first_name || '')} ${(budget.last_name || '')}</td>
            <td>
                <button class="icon-btn edit" title="Edit" onclick="editBudget(${budget.id})">
                    <i class="fas fa-pen-to-square"></i>
                </button>
                <button class="icon-btn delete" title="Delete" onclick="deleteBudget(${budget.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderCollections() {
    const tbody = document.getElementById('collection-table-body');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    collections.forEach(collection => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${collection.transaction_id}</td>
            <td>${collection.customer_name}</td>
            <td>${formatCurrencyDisplay(collection.amount)}</td>
            <td>${capitalizeFirst(collection.payment_method.replace('_', ' '))}</td>
            <td><span class="status-badge status-${collection.status}">${capitalizeFirst(collection.status)}</span></td>
            <td>${formatDate(new Date(collection.collected_at))}</td>
            <td>
                <button class="icon-btn edit" title="Edit" onclick="editCollection(${collection.id})">
                    <i class="fas fa-pen-to-square"></i>
                </button>
                <button class="icon-btn delete" title="Delete" onclick="deleteCollection(${collection.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderLedger() {
    const tbody = document.getElementById('ledger-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    ledgerEntries.forEach(entry => {
        const accountType = entry.account_type ? entry.account_type.charAt(0).toUpperCase() + entry.account_type.slice(1) : '';
        const createdBy = (entry.first_name && entry.last_name) ? `${entry.first_name} ${entry.last_name}` : '';

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${formatDate(new Date(entry.entry_date))}</td>
            <td>${entry.entry_number || ''}</td>
            <td>${entry.description || ''}</td>
            <td>${entry.account_name || entry.account_code || ''}</td>
            <td>${accountType}</td>
            <td>${parseFloat(entry.debit_amount) > 0 ? formatCurrencyDisplay(entry.debit_amount) : '-'}</td>
            <td>${parseFloat(entry.credit_amount) > 0 ? formatCurrencyDisplay(entry.credit_amount) : '-'}</td>
            <td>${createdBy}</td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="editLedgerEntry(${entry.id}, ${entry.account_id || 'null'}, '${entry.entry_date}', '${(entry.description || '').replace(/'/g, "&#39;")}', ${entry.debit_amount || 0}, ${entry.credit_amount || 0})">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-danger btn-sm" onclick="deleteLedgerEntry(${entry.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderAccounts() {
    // This will be implemented to show accounts payable/receivable data
}

function renderDashboard() {
    updateDashboardMetrics();
}

function updateDashboardMetrics() {
    const totalRevenue = collections.reduce((sum, col) => sum + col.amount, 0);
    const totalExpenses = disbursements.reduce((sum, dis) => sum + dis.amount, 0);
    const netProfit = totalRevenue - totalExpenses;
    
    document.getElementById('total-revenue').textContent = formatCurrencyDisplay(totalRevenue);
    document.getElementById('total-expenses').textContent = formatCurrencyDisplay(totalExpenses);
    document.getElementById('net-profit').textContent = formatCurrencyDisplay(netProfit);
}

// Filter functions
async function filterDisbursements() {
    const statusFilter = document.getElementById('payment-status-filter').value;
    const vendorSearch = document.getElementById('vendor-search').value;
    
    try {
        let url = '../api/disbursements.php?';
        const params = new URLSearchParams();
        
        if (statusFilter) {
            params.append('status', statusFilter);
        }
        
        if (vendorSearch) {
            params.append('search', vendorSearch);
        }
        
        url += params.toString();
        
        const response = await fetch(url);
        
        // Check if response is successful
        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`HTTP error! status: ${response.status}, message: ${errorText}`);
        }
        
        const result = await response.json();
        
        if (result.success) {
            disbursements = result.data;
            renderDisbursements();
        } else {
            throw new Error(result.message || 'Failed to filter disbursements');
        }
    } catch (error) {
        console.error('Error filtering disbursements:', error);
        showNotification(error.message || 'Failed to filter disbursements', 'error');
    }
}

async function filterLedger() {
    const startDate = document.getElementById('ledger-start-date').value;
    const endDate = document.getElementById('ledger-end-date').value;
    const accountFilter = document.getElementById('ledger-account-filter').value;
    
    try {
        let url = '../api/ledger.php?';
        const params = new URLSearchParams();
        
        if (startDate) {
            params.append('start_date', startDate);
        }
        
        if (endDate) {
            params.append('end_date', endDate);
        }
        
        if (accountFilter) {
            params.append('account_id', accountFilter);
        }
        
        url += params.toString();
        
        const response = await fetch(url);
        const result = await response.json();
        
        if (result.success) {
            ledgerEntries = result.data;
            renderLedger();
        }
    } catch (error) {
        console.error('Error filtering ledger:', error);
    }
}

// Modal functions
function openModal(modalId) {
    const modal = window.ModalManager?.get(modalId);
    if (modal) {
        modal.open();
        // Only reset budget modal if it's for creating a new budget, not editing
        if (modalId === 'budget-modal' && !document.getElementById('budget-id')) {
            resetBudgetModal();
        }
    } else {
        // Fallback for modals not managed by ModalManager
        const modalElement = document.getElementById(modalId);
        if (modalElement) {
            modalElement.style.display = 'block';
            // Only reset budget modal if it's for creating a new budget, not editing
            if (modalId === 'budget-modal' && !document.getElementById('budget-id')) {
                resetBudgetModal();
            }
        }
    }
}

function closeModal(modalId) {
    const modal = window.ModalManager?.get(modalId);
    if (modal) {
        modal.close();
        if (modalId === 'budget-modal') {
            resetBudgetModal();
        }
    } else {
        // Fallback for modals not managed by ModalManager
        const modalElement = document.getElementById(modalId);
        if (modalElement) {
            modalElement.style.display = 'none';
            if (modalId === 'budget-modal') {
                resetBudgetModal();
            }
        }
    }
}

// Submit functions
async function submitPayment() {
    // Get form values
    const payee = document.getElementById('payment-payee').value;
    const amount = parseFloat(document.getElementById('payment-amount').value);
    const category = document.getElementById('payment-category').value;
    const paymentMethod = document.getElementById('payment-method').value;
    const description = document.getElementById('payment-description').value;
    
    // Validate inputs
    if (!payee || isNaN(amount) || amount <= 0 || !category || !paymentMethod) {
        showNotification('Please fill in all required fields correctly', 'error');
        return;
    }
    
    try {
        // Prepare payment data
        const paymentData = {
            payee: payee,
            amount: amount,
            category: category,
            payment_method: paymentMethod,
            description: description || ''
        };
        
        // Send POST request to API
        const response = await fetch(getApiPath('disbursements.php'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(paymentData)
        });
        
        // Parse response
        const result = await response.json();
        
        // Check response
        if (!response.ok) {
            throw new Error(result.message || 'Failed to submit payment');
        }
        
        // Reload disbursements to get updated list
        await loadDisbursements();
        
        // Success handling
        showNotification('Payment submitted successfully!', 'success');
        
        // Close modal
        closeModal('payment-modal');
        
        // Reset form
        document.getElementById('payment-form').reset();

    } catch (error) {
        debugLog('Error submitting payment', {
            errorName: error.name,
            errorMessage: error.message
        });
        showNotification(error.message || 'Failed to submit payment', 'error');
    }
}

async function submitBudget() {
    try {
        // Get form data with validation
        const formData = getBudgetFormData();
        if (!formData) return; // Validation failed
        
        // Show loading state
        const submitBtn = document.querySelector('#budget-modal .btn-primary');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating...';
        
        // Get CSRF token from the form or global variable
        const csrfTokenValue = document.querySelector('input[name="csrf_token"]')?.value || 
                              (typeof csrfToken !== 'undefined' ? csrfToken : '');
        
        // Submit to API
        const response = await apiCall('budgets.php', 'POST', {
            ...formData,
            csrf_token: csrfTokenValue
        });
        
        if (response.success) {
            // Close modal and reset
            closeModal('budget-modal');
            resetBudgetModal();
            
            // Refresh data
            await Promise.all([
                loadBudgets(),
                loadBudgetStats()
            ]);
            
            showNotification('Budget created successfully!', 'success');
            logActivity('budget_created', `Created budget: ${formData.budget_name}`);
        } else {
            throw new Error(response.message || 'Failed to create budget');
        }
        
    } catch (error) {
        console.error('Error creating budget:', error);
        showNotification(error.message || 'Error creating budget!', 'error');
        logError('budget_creation_error', error);
    } finally {
        // Reset button state
        const submitBtn = document.querySelector('#budget-modal .btn-primary');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Budget';
        }
    }
}

function getBudgetFormData() {
    const form = document.getElementById('budget-form');
    if (!form) {
        showNotification('Form not found!', 'error');
        return null;
    }
    
    // Get form elements
    const budgetName = document.getElementById('budget-name')?.value?.trim();
    const category = document.getElementById('budget-category')?.value;
    const amount = parseFloat(document.getElementById('budget-amount')?.value);
    const spentAmount = parseFloat(document.getElementById('budget-spent')?.value);
    const periodStart = document.getElementById('budget-period-start')?.value;
    const periodEnd = document.getElementById('budget-period-end')?.value;
    const status = document.getElementById('budget-status')?.value;
    
    // Validation
    const errors = [];
    
    if (!budgetName) errors.push('Budget name is required');
    if (!category) errors.push('Category is required');
    if (!amount || amount <= 0) errors.push('Valid allocated amount is required');
    if (spentAmount === null || spentAmount < 0) errors.push('Valid spent amount is required');
    if (!periodStart) errors.push('Period start date is required');
    if (!periodEnd) errors.push('Period end date is required');
    if (!status) errors.push('Status is required');
    
    // Additional validation
    if (spentAmount > amount) {
        errors.push('Spent amount cannot exceed allocated amount');
    }
    
    // Date validation
    if (periodStart && periodEnd) {
        const startDate = new Date(periodStart);
        const endDate = new Date(periodEnd);
        if (startDate >= endDate) {
            errors.push('End date must be after start date');
        }
    }
    
    if (errors.length > 0) {
        showNotification(errors.join(', '), 'error');
        return null;
    }
    
    return {
        budget_name: budgetName,
        category: category,
        allocated_amount: amount,
        spent_amount: spentAmount,
        period_start: periodStart,
        period_end: periodEnd,
        status: status
    };
}

function resetBudgetModal() {
    // Reset form
    document.getElementById('budget-form').reset();
    
    // Reset modal title
    document.querySelector('#budget-modal .modal-header h3').textContent = 'New Budget';
    
    // Remove hidden ID field if it exists
    const hiddenIdField = document.getElementById('budget-id');
    if (hiddenIdField) {
        hiddenIdField.remove();
    }
    
    // Reset submit button
    let submitBtn = document.querySelector('#budget-modal .btn-primary');
    if (submitBtn) {
        submitBtn.textContent = 'Create Budget';
        submitBtn.onclick = submitBudget;
        submitBtn.disabled = false; // Ensure button is not disabled
    }
    
    // Set default dates
    const today = new Date();
    const nextMonth = new Date(today.getTime() + 30 * 24 * 60 * 60 * 1000);
    
    const periodStartField = document.getElementById('budget-period-start');
    const periodEndField = document.getElementById('budget-period-end');
    const statusField = document.getElementById('budget-status');
    const spentField = document.getElementById('budget-spent');
    if (periodStartField && periodEndField) {
        periodStartField.value = formatDate(today);
        periodEndField.value = formatDate(nextMonth);
    }
    if (statusField) {
        statusField.value = 'active'; // Default status for new budgets
    }
    if (spentField) {
        spentField.value = '0'; // Default spent amount for new budgets
    }
}

async function submitCollection() {
    const customerName = document.getElementById('collection-customer').value;
    const amount = parseFloat(document.getElementById('collection-amount').value);
    const paymentMethod = document.getElementById('collection-payment-method').value;
    const referenceNumber = document.getElementById('collection-reference').value;
    const description = document.getElementById('collection-description').value;
    
    if (!customerName || !amount || !paymentMethod) {
        alert('Please fill in all required fields');
        return;
    }
    
    // Get CSRF token from the form or global variable
    const csrfTokenValue = document.querySelector('input[name="csrf_token"]')?.value || 
                          (typeof csrfToken !== 'undefined' ? csrfToken : '');
    
    try {
        await apiCall('collections.php', 'POST', {
            customer_name: customerName,
            amount: amount,
            payment_method: paymentMethod,
            reference_number: referenceNumber,
            description: description,
            csrf_token: csrfTokenValue
        });
        
        closeModal('collection-modal');
        document.getElementById('collection-form').reset();
        await loadCollections();
        showNotification('Collection created successfully!', 'success');
    } catch (error) {
        console.error('Error creating collection:', error);
    }
}

async function submitLedgerEntry() {
    // Read fields with safe fallbacks and null checks
    const dateEl = document.getElementById('ledger-date');
    const descEl = document.getElementById('ledger-description');
    const debitSel = document.getElementById('ledger-debit-account');
    const creditSel = document.getElementById('ledger-credit-account');
    const debitAmtEl = document.getElementById('ledger-debit');
    const creditAmtEl = document.getElementById('ledger-credit');

    const entryDate = dateEl ? dateEl.value : '';
    const description = descEl ? descEl.value : '';
    // Support older single-account modal as fallback
    const legacyAccountEl = document.getElementById('ledger-account');
    const debitAccountId = debitSel ? parseInt(debitSel.value) : (legacyAccountEl ? parseInt(legacyAccountEl.value) : NaN);
    const creditAccountId = creditSel ? parseInt(creditSel.value) : (legacyAccountEl ? parseInt(legacyAccountEl.value) : NaN);
    const debitAmount = debitAmtEl ? (parseFloat(debitAmtEl.value) || 0) : 0;
    const creditAmount = creditAmtEl ? (parseFloat(creditAmtEl.value) || 0) : 0;

    if (!entryDate || !description || !debitAccountId || !creditAccountId) {
        alert('Please fill in description, date, and both accounts');
        return;
    }
    if (Math.abs(debitAmount - creditAmount) > 0.0001) {
        alert('Debit and Credit must be equal');
        return;
    }
    if (debitAmount === 0) {
        alert('Amount must be greater than zero');
        return;
    }

    try {
        const csrfTokenValue = document.querySelector('input[name="csrf_token"]')?.value || (typeof csrfToken !== 'undefined' ? csrfToken : '');
        await apiCall('ledger.php', 'POST', {
            entry_date: entryDate,
            description: description,
            debit_account_id: debitAccountId,
            credit_account_id: creditAccountId,
            debit_amount: debitAmount,
            credit_amount: creditAmount,
            csrf_token: csrfTokenValue
        });

        closeModal('ledger-modal');
        document.getElementById('ledger-form').reset();
        await loadLedgerEntries();
        showNotification('Ledger entry added successfully!', 'success');
    } catch (error) {
        console.error('Error creating ledger entry:', error);
        showNotification('Failed to create ledger entry', 'error');
    }
}

// Utility functions
function formatDate(date) {
    if (typeof date === 'string') {
        date = new Date(date);
    }
    return date.toISOString().split('T')[0];
}

function capitalizeFirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function updateCurrentDate() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    };
    document.getElementById('current-date').textContent = now.toLocaleDateString('en-US', options);
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#d1fae5' : '#dbeafe'};
        color: ${type === 'success' ? '#059669' : '#3b82f6'};
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 500;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// CRUD functions
// Edit Disbursement Function
async function editDisbursement(id) {
    // Find the specific disbursement
    const disbursement = disbursements.find(d => d.id == id);
    
    if (!disbursement) {
        showNotification('Disbursement not found', 'error');
        return;
    }

    // Create edit modal dynamically
    const modalHtml = `
        <div id="edit-disbursement-modal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Edit Disbursement</h3>
                    <span class="close" onclick="closeModal('edit-disbursement-modal')">&times;</span>
                </div>
                <div class="modal-body">
                    <form id="edit-disbursement-form">
                        <input type="hidden" id="edit-disbursement-id" value="${disbursement.id}">
                        <div class="form-group">
                            <label>Payee</label>
                            <input type="text" id="edit-payee" name="payee" value="${disbursement.payee}" required>
                        </div>
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" id="edit-amount" name="amount" step="0.01" value="${parseCurrency(disbursement.amount)}" required>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select id="edit-category" name="category" required>
                                <option value="Operations" ${disbursement.category === 'Operations' ? 'selected' : ''}>Operations</option>
                                <option value="Marketing" ${disbursement.category === 'Marketing' ? 'selected' : ''}>Marketing</option>
                                <option value="Capital" ${disbursement.category === 'Capital' ? 'selected' : ''}>Capital</option>
                                <option value="Maintenance" ${disbursement.category === 'Maintenance' ? 'selected' : ''}>Maintenance</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Payment Method</label>
                            <select id="edit-payment-method" name="payment_method" required>
                                <option value="cash" ${disbursement.payment_method === 'Cash' ? 'selected' : ''}>Cash</option>
                                <option value="check" ${disbursement.payment_method === 'Check' ? 'selected' : ''}>Check</option>
                                <option value="bank_transfer" ${disbursement.payment_method === 'Bank Transfer' ? 'selected' : ''}>Bank Transfer</option>
                                <option value="credit_card" ${disbursement.payment_method === 'Credit Card' ? 'selected' : ''}>Credit Card</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select id="edit-status" name="status" required>
                                <option value="pending" ${disbursement.status === 'pending' ? 'selected' : ''}>Pending</option>
                                <option value="approved" ${disbursement.status === 'approved' ? 'selected' : ''}>Approved</option>
                                <option value="completed" ${disbursement.status === 'completed' ? 'selected' : ''}>Completed</option>
                                <option value="rejected" ${disbursement.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="edit-description" name="description" rows="3">${disbursement.description || ''}</textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeModal('edit-disbursement-modal')">Cancel</button>
                    <button class="btn btn-primary" onclick="submitEditDisbursement()">Save Changes</button>
                </div>
            </div>
        </div>
    `;

    // Add modal to body
    const modalContainer = document.createElement('div');
    modalContainer.innerHTML = modalHtml;
    document.body.appendChild(modalContainer);

    // Open modal
    openModal('edit-disbursement-modal');
}

// Submit Edit Disbursement Function
async function submitEditDisbursement() {
    // Get form values
    const id = document.getElementById('edit-disbursement-id').value;
    const payee = document.getElementById('edit-payee').value;
    const amount = parseFloat(document.getElementById('edit-amount').value);
    const category = document.getElementById('edit-category').value;
    const paymentMethod = document.getElementById('edit-payment-method').value;
    const status = document.getElementById('edit-status').value;
    const description = document.getElementById('edit-description').value;
    
    // Validate inputs
    if (!payee || isNaN(amount) || amount <= 0 || !category || !paymentMethod || !status) {
        showNotification('Please fill in all required fields correctly', 'error');
        return;
    }
    
    try {
        // Prepare update data
        const updateData = {
            id: id,
            payee: payee,
            amount: amount,
            category: category,
            payment_method: paymentMethod,
            status: status,
            description: description || ''
        };
        
        // Send PUT request to API
        const response = await fetch(getApiPath('disbursements.php'), {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(updateData)
        });
        
        // Parse response
        const result = await response.json();
        
        // Check response
        if (!response.ok) {
            throw new Error(result.message || 'Failed to update disbursement');
        }
        
        // Reload disbursements to get updated list
        await loadDisbursements();
        
        // Success handling
        showNotification('Disbursement updated successfully!', 'success');
        
        // Close modal
        closeModal('edit-disbursement-modal');

    } catch (error) {
        debugLog('Error updating disbursement', {
            errorName: error.name,
            errorMessage: error.message
        });
        showNotification(error.message || 'Failed to update disbursement', 'error');
    }
}

// Delete Disbursement Function
async function deleteDisbursement(id) {
    // Confirm deletion
    if (!confirm('Are you sure you want to delete this disbursement?')) {
        return;
    }
    
    try {
        // Send DELETE request to API
        const response = await fetch(getApiPath('disbursements.php'), {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: id })
        });
        
        // Parse response
        const result = await response.json();
        
        // Check response
        if (!response.ok) {
            throw new Error(result.message || 'Failed to delete disbursement');
        }
        
        // Reload disbursements to get updated list
            await loadDisbursements();
        
        // Success handling
            showNotification('Disbursement deleted successfully!', 'success');

            // Auto refresh page to reflect all UI changes (including stats)
            setTimeout(() => { window.location.reload(); }, 500);
        } catch (error) {
        debugLog('Error deleting disbursement', {
            errorName: error.name,
            errorMessage: error.message
        });
        showNotification(error.message || 'Failed to delete disbursement', 'error');
    }
}

// Add click debouncing to prevent double-click issues
let isProcessingClick = false;

async function editBudget(id) {
    // Prevent double-click
    if (isProcessingClick) {
        return;
    }
    isProcessingClick = true;
    
    try {
        // Get budget data
        const response = await apiCall('budgets.php', 'GET');
        if (response.success) {
            const budget = response.data.find(b => b.id == id);
            if (budget) {
                // Populate the modal with existing data
                document.getElementById('budget-name').value = budget.budget_name;
                document.getElementById('budget-category').value = budget.category;
                document.getElementById('budget-amount').value = budget.allocated_amount;
                document.getElementById('budget-spent').value = budget.spent_amount;
                document.getElementById('budget-period-start').value = budget.period_start;
                document.getElementById('budget-period-end').value = budget.period_end;
                document.getElementById('budget-status').value = budget.status;
                
                // Update modal title and add hidden ID field
                document.querySelector('#budget-modal .modal-header h3').textContent = 'Edit Budget';
                let hiddenIdField = document.getElementById('budget-id');
                if (!hiddenIdField) {
                    hiddenIdField = document.createElement('input');
                    hiddenIdField.type = 'hidden';
                    hiddenIdField.id = 'budget-id';
                    hiddenIdField.name = 'id';
                    document.getElementById('budget-form').appendChild(hiddenIdField);
                }
                hiddenIdField.value = id;
                
                // Update submit button
                let submitBtn = document.querySelector('#budget-modal .btn-primary');
                if (submitBtn) {
                    submitBtn.textContent = 'Update Budget';
                    submitBtn.onclick = updateBudget;
                    submitBtn.disabled = false; // Ensure button is enabled
                }
                
                // Show modal using the proper modal manager
                openModal('budget-modal');
            } else {
                showNotification('Budget not found!', 'error');
            }
        }
    } catch (error) {
        console.error('Error loading budget:', error);
        showNotification('Error loading budget data!', 'error');
    } finally {
        // Reset the flag after a short delay
        setTimeout(() => {
            isProcessingClick = false;
        }, 500);
    }
}

async function updateBudget() {
    console.log('=== STARTING BUDGET UPDATE ===');
    
    // Get all form values
    const budgetId = document.getElementById('budget-id')?.value;
    const budgetName = document.getElementById('budget-name')?.value;
    const category = document.getElementById('budget-category')?.value;
    const allocatedAmount = document.getElementById('budget-amount')?.value;
    const spentAmount = document.getElementById('budget-spent')?.value;
    const periodStart = document.getElementById('budget-period-start')?.value;
    const periodEnd = document.getElementById('budget-period-end')?.value;
    const status = document.getElementById('budget-status')?.value;

    console.log('Form values:', {
        budgetId, budgetName, category, allocatedAmount, spentAmount, periodStart, periodEnd, status
    });
    
    console.log('Status value:', status);
    console.log('Status type:', typeof status);
    console.log('Status toUpperCase():', status ? status.toUpperCase() : 'UNDEFINED');

    // Check if we have all required fields
    if (!budgetId || !budgetName || !category || !allocatedAmount || !periodStart || !periodEnd || !status) {
        alert('Missing required fields. Please check all inputs.');
        return;
    }

    // Get CSRF token
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    const csrfToken = csrfInput ? csrfInput.value : '';
    
    console.log('CSRF Token:', csrfToken);

    // Prepare the data exactly as the API expects
    const updateData = {
        id: parseInt(budgetId),
        budget_name: budgetName.trim(),
        category: category,
        allocated_amount: parseFloat(allocatedAmount),
        spent_amount: parseFloat(spentAmount) || 0,
        period_start: periodStart,
        period_end: periodEnd,
        status: status ? status.toLowerCase() : 'active',
        csrf_token: csrfToken
    };

    console.log('Final update data:', updateData);

    // Show loading state
    const updateBtn = document.querySelector('#budget-modal .btn-primary');
    if (updateBtn) {
        updateBtn.disabled = true;
        updateBtn.textContent = 'Updating...';
    }

    try {
        // Make the API call
        const response = await fetch('../api/budgets.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(updateData)
        });

        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);

        // Get response text first
        const responseText = await response.text();
        console.log('Raw response:', responseText);

        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Failed to parse JSON response:', parseError);
            throw new Error('Invalid response from server: ' + responseText);
        }

        console.log('Parsed response:', result);

        if (response.ok && result.success) {
            console.log('✅ Budget updated successfully!');
            
            // Close modal
            closeModal('budget-modal');
            resetBudgetModal();
            
            // Refresh data
            await loadBudgets();
            await loadBudgetStats();
            
            // Show success message
            showNotification('Budget updated successfully!', 'success');
            
        } else {
            console.error('❌ Update failed:', result);
            const errorMsg = result.message || `Server error: ${response.status}`;
            alert('Update failed: ' + errorMsg);
        }

    } catch (error) {
        console.error('❌ Error during update:', error);
        alert('Error updating budget: ' + error.message);
    } finally {
        // Reset button
        if (updateBtn) {
            updateBtn.disabled = false;
            updateBtn.textContent = 'Update Budget';
        }
    }
    
    console.log('=== BUDGET UPDATE COMPLETE ===');
}

async function editCollection(id) {
    try {
        // Get collection data
        const response = await apiCall('collections.php', 'GET');
        if (response.success) {
            const collection = response.data.find(c => c.id == id);
            if (collection) {
                // Populate the modal with existing data
                document.getElementById('collection-customer').value = collection.customer_name;
                document.getElementById('collection-amount').value = collection.amount;
                document.getElementById('collection-payment-method').value = collection.payment_method;
                document.getElementById('collection-status').value = collection.status;
                document.getElementById('collection-reference').value = collection.reference_number || '';
                document.getElementById('collection-description').value = collection.description || '';
                
                // Update modal title and add hidden ID field
                document.querySelector('#collection-modal .modal-header h3').textContent = 'Edit Collection';
                let hiddenIdField = document.getElementById('collection-id');
                if (!hiddenIdField) {
                    hiddenIdField = document.createElement('input');
                    hiddenIdField.type = 'hidden';
                    hiddenIdField.id = 'collection-id';
                    hiddenIdField.name = 'id';
                    document.getElementById('collection-form').appendChild(hiddenIdField);
                }
                hiddenIdField.value = id;
                
                // Update submit button
                let submitBtn = document.querySelector('#collection-modal .btn-primary');
                if (submitBtn) {
                    submitBtn.textContent = 'Update Collection';
                    submitBtn.onclick = updateCollection;
                }
                
                // Show modal
                openModal('collection-modal');
            } else {
                showNotification('Collection not found!', 'error');
            }
        }
    } catch (error) {
        console.error('Error loading collection:', error);
        showNotification('Error loading collection data!', 'error');
    }
}

async function updateCollection() {
    try {
        // Get form data with validation
        const formData = getCollectionFormData();
        if (!formData) return; // Validation failed
        
        // Get collection ID
        const collectionId = document.getElementById('collection-id')?.value;
        if (!collectionId) {
            showNotification('Collection ID not found!', 'error');
            return;
        }
        
        // Show loading state
        const submitBtn = document.querySelector('#collection-modal .btn-primary');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Updating...';
        
        // Get CSRF token from the form or global variable
        const csrfTokenValue = document.querySelector('input[name="csrf_token"]')?.value || 
                              (typeof csrfToken !== 'undefined' ? csrfToken : '');
        
        // Submit to API
        const response = await apiCall('collections.php', 'PUT', {
            ...formData,
            id: parseInt(collectionId),
            csrf_token: csrfTokenValue
        });
        
        if (response.success) {
            // Close modal and reset
            closeModal('collection-modal');
            resetCollectionModal();
            
            // Refresh data
            await loadCollections();
            
            showNotification('Collection updated successfully!', 'success');
        } else {
            throw new Error(response.message || 'Failed to update collection');
        }
        
    } catch (error) {
        console.error('Error updating collection:', error);
        showNotification(error.message || 'Error updating collection!', 'error');
    } finally {
        // Reset button state
        const submitBtn = document.querySelector('#collection-modal .btn-primary');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Update Collection';
        }
    }
}

function getCollectionFormData() {
    const form = document.getElementById('collection-form');
    if (!form) {
        showNotification('Form not found!', 'error');
        return null;
    }
    
    // Get form elements
    const customerName = document.getElementById('collection-customer')?.value?.trim();
    const amount = parseFloat(document.getElementById('collection-amount')?.value);
    const paymentMethod = document.getElementById('collection-payment-method')?.value;
    const status = document.getElementById('collection-status')?.value;
    const referenceNumber = document.getElementById('collection-reference')?.value?.trim();
    const description = document.getElementById('collection-description')?.value?.trim();
    
    // Validation
    const errors = [];
    
    if (!customerName) errors.push('Customer name is required');
    if (!amount || amount <= 0) errors.push('Valid amount is required');
    if (!paymentMethod) errors.push('Payment method is required');
    if (!status) errors.push('Status is required');
    
    if (errors.length > 0) {
        showNotification(errors.join(', '), 'error');
        return null;
    }
    
    return {
        customer_name: customerName,
        amount: amount,
        payment_method: paymentMethod,
        status: status,
        reference_number: referenceNumber || '',
        description: description || ''
    };
}

function resetCollectionModal() {
    // Reset form
    document.getElementById('collection-form').reset();
    
    // Reset modal title
    document.querySelector('#collection-modal .modal-header h3').textContent = 'New Collection';
    
    // Remove hidden ID field if it exists
    const hiddenIdField = document.getElementById('collection-id');
    if (hiddenIdField) {
        hiddenIdField.remove();
    }
    
    // Reset submit button
    let submitBtn = document.querySelector('#collection-modal .btn-primary');
    if (submitBtn) {
        submitBtn.textContent = 'Create Collection';
        submitBtn.onclick = submitCollection;
    }
}

async function deleteCollection(id) {
    if (confirm('Are you sure you want to delete this collection?')) {
        try {
            // Get CSRF token from the form or global variable
            const csrfTokenValue = document.querySelector('input[name="csrf_token"]')?.value || 
                                  (typeof csrfToken !== 'undefined' ? csrfToken : '');
            
            await apiCall('collections.php', 'DELETE', {
                id: id,
                csrf_token: csrfTokenValue
            });
            
            await loadCollections();
            showNotification('Collection deleted successfully!', 'success');
        } catch (error) {
            console.error('Error deleting collection:', error);
        }
    }
}

function exportLedger() {
    showNotification('Export functionality coming soon!', 'info');
}

function generateReport(reportType) {
    showNotification(`${reportType} report generation coming soon!`, 'info');
}

// Additional functions
function editPayable(id) {
    showNotification('Edit payable functionality coming soon!', 'info');
}

function editReceivable(id) {
    showNotification('Edit receivable functionality coming soon!', 'info');
}

// Add small button styles
document.head.insertAdjacentHTML('beforeend', `
    <style>
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
        }
        
        .notification {
            font-family: 'Inter', sans-serif;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
`);

// Add debug log viewer function
function viewDebugLogs() {
    try {
        const logs = JSON.parse(localStorage.getItem('debug_logs') || '[]');
        console.log('Debug Logs:', logs);
        alert('Debug logs have been printed to the console. Open browser developer tools to view.');
    } catch (error) {
        console.error('Error viewing debug logs:', error);
    }
}

// Call loadDisbursements when the page loads
document.addEventListener('DOMContentLoaded', function() {
    // Only load disbursements on pages that contain the table
    if (document.getElementById('disbursement-table-body')) {
        loadDisbursements();
    }
    
    // Optional: Add a button to view debug logs
    const debugButton = document.createElement('button');
    debugButton.textContent = 'View Debug Logs';
    debugButton.style.position = 'fixed';
    debugButton.style.bottom = '10px';
    debugButton.style.right = '10px';
    debugButton.style.zIndex = '9999';
    debugButton.onclick = viewDebugLogs;
    document.body.appendChild(debugButton);
});
