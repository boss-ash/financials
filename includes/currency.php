<?php
/**
 * Centralized Currency Formatting Functions
 * 
 * This file provides consistent currency formatting across the entire system.
 * Modify the currency settings here to change formatting globally.
 */

// Currency Configuration
define('CURRENCY_SYMBOL', '₱');  // Philippine Peso symbol
define('CURRENCY_CODE', 'PHP');   // Philippine Peso code
define('CURRENCY_LOCALE', 'en_PH'); // Philippine locale

/**
 * Format a number as currency
 * 
 * @param float|string $amount The amount to format
 * @param bool $showSymbol Whether to show currency symbol
 * @param int $decimals Number of decimal places
 * @return string Formatted currency string
 */
function formatCurrency($amount, $showSymbol = true, $decimals = 2) {
    // Clean the amount - remove any existing currency symbols and commas
    $cleanAmount = preg_replace('/[^\d.-]/', '', $amount);
    $cleanAmount = str_replace(',', '', $cleanAmount);
    
    // Convert to float
    $floatAmount = (float) $cleanAmount;
    
    // Format with commas and decimal places
    $formatted = number_format($floatAmount, $decimals);
    
    // Add currency symbol if requested
    if ($showSymbol) {
        return CURRENCY_SYMBOL . $formatted;
    }
    
    return $formatted;
}

/**
 * Parse currency string to float
 * 
 * @param string $currencyString Currency string to parse
 * @return float Parsed amount as float
 */
function parseCurrency($currencyString) {
    // Remove currency symbol and commas
    $cleanAmount = preg_replace('/[^\d.-]/', '', $currencyString);
    $cleanAmount = str_replace(',', '', $cleanAmount);
    
    return (float) $cleanAmount;
}

/**
 * Get currency symbol
 * 
 * @return string Currency symbol
 */
function getCurrencySymbol() {
    return CURRENCY_SYMBOL;
}

/**
 * Get currency code
 * 
 * @return string Currency code
 */
function getCurrencyCode() {
    return CURRENCY_CODE;
}

/**
 * Format currency for JavaScript (returns JSON-safe format)
 * 
 * @param float|string $amount The amount to format
 * @return string Formatted currency string for JavaScript
 */
function formatCurrencyForJS($amount) {
    return formatCurrency($amount, true, 2);
}

/**
 * Format currency for database storage (returns clean number)
 * 
 * @param float|string $amount The amount to format
 * @return float Clean number for database storage
 */
function formatCurrencyForDB($amount) {
    return parseCurrency($amount);
}
?>
