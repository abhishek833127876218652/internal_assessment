/**
 * Main JavaScript - IA Management System
 */

// Initialize tooltips and popovers
document.addEventListener('DOMContentLoaded', function() {
    initializeBootstrapComponents();
    attachEventListeners();
});

/**
 * Initialize Bootstrap components
 */
function initializeBootstrapComponents() {
    // Custom Modal Logic
    document.querySelectorAll('[data-bs-toggle="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const target = document.querySelector(this.getAttribute('data-bs-target'));
            if (target) target.classList.add('show');
        });
    });

    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) modal.classList.remove('show');
        });
    });

    // Close modal on outside click
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('show');
        }
    });
}

/**
 * Attach event listeners
 */
function attachEventListeners() {
    // Auto-hide alerts after 5 seconds
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.style.display = 'none', 300);
        }, 5000);
    });

    document.querySelectorAll('.btn-close').forEach(btn => {
        btn.addEventListener('click', function() {
            const alert = this.closest('.alert');
            if (alert) alert.style.display = 'none';
        });
    });
    
    // Confirm delete actions
    document.querySelectorAll('[data-confirm-delete]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // Password visibility toggle
    document.querySelectorAll('.password-toggle').forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    });
}

/**
 * Show loading spinner
 */
function showLoader(element = null) {
    if (element) {
        element.innerHTML += '<span class="spinner ms-2"></span>';
    }
}

/**
 * Hide loading spinner
 */
function hideLoader(element = null) {
    if (element) {
        const spinner = element.querySelector('.spinner');
        if (spinner) spinner.remove();
    }
}

/**
 * Show notification toast
 */
function showNotification(message, type = 'info') {
    const alertClass = {
        'success': 'alert-success',
        'error': 'alert-danger',
        'warning': 'alert-warning',
        'info': 'alert-info'
    };
    
    const icon = {
        'success': 'fa-check-circle',
        'error': 'fa-exclamation-circle',
        'warning': 'fa-exclamation-triangle',
        'info': 'fa-info-circle'
    };
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert ${alertClass[type]} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        <i class="fas ${icon[type]}"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('main') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    setTimeout(() => {
        alertDiv.style.display = 'none';
    }, 5000);
}

/**
 * Format number to currency
 */
function formatCurrency(value) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(value);
}

/**
 * Format number to percentage
 */
function formatPercentage(value) {
    return (value * 100).toFixed(2) + '%';
}

/**
 * Calculate and display IA marks
 */
function calculateAndDisplayIA(test1, test2, houseTest, attendance, assignment1, assignment2) {
    // Class test calculation (best of two)
    const test1IA = (test1 / 30) * 4;
    const test2IA = (test2 / 30) * 4;
    const classTestIA = Math.max(test1IA, test2IA);
    
    // House test calculation
    const houseTestIA = (houseTest / 60) * 16;
    
    // Attendance calculation
    const attendanceIA = (attendance > 0) ? (attendance / 100) * 8 : 0;
    
    // Assignment calculation
    const assignment1IA = assignment1; // Assuming pre-calculated component
    const assignment2IA = assignment2;
    const totalAssignmentIA = assignment1IA + assignment2IA;
    
    // Total IA
    const totalIA = classTestIA + houseTestIA + attendanceIA + totalAssignmentIA;
    
    return {
        classTestIA: parseFloat(classTestIA.toFixed(2)),
        houseTestIA: parseFloat(houseTestIA.toFixed(2)),
        attendanceIA: parseFloat(attendanceIA.toFixed(2)),
        assignmentIA: parseFloat(totalAssignmentIA.toFixed(2)),
        totalIA: parseFloat(Math.min(totalIA, 40).toFixed(2))
    };
}

/**
 * Validate marks input
 */
function validateMarksInput(value, maxMarks) {
    const numValue = parseFloat(value);
    
    if (isNaN(numValue)) {
        return { valid: false, message: 'Please enter a valid number' };
    }
    
    if (numValue < 0) {
        return { valid: false, message: 'Marks cannot be negative' };
    }
    
    if (numValue > maxMarks) {
        return { valid: false, message: `Marks cannot exceed ${maxMarks}` };
    }
    
    return { valid: true };
}

/**
 * Get grade based on marks
 */
function getGrade(marks, maxMarks = 40) {
    const percentage = (marks / maxMarks) * 100;
    
    if (percentage >= 90) return 'A+';
    if (percentage >= 80) return 'A';
    if (percentage >= 70) return 'B+';
    if (percentage >= 60) return 'B';
    if (percentage >= 50) return 'C+';
    if (percentage >= 40) return 'C';
    if (percentage >= 33) return 'D';
    return 'F';
}

/**
 * Create chart for marks visualization
 */
function createMarksChart(containerId, labels, data, type = 'bar') {
    const ctx = document.getElementById(containerId);
    
    if (!ctx) return;
    
    new Chart(ctx, {
        type: type,
        data: {
            labels: labels,
            datasets: [{
                label: 'Marks',
                data: data,
                backgroundColor: [
                    'rgba(102, 126, 234, 0.8)',
                    'rgba(118, 75, 162, 0.8)',
                    'rgba(231, 76, 60, 0.8)',
                    'rgba(39, 174, 96, 0.8)',
                    'rgba(243, 156, 18, 0.8)'
                ],
                borderColor: [
                    'rgba(102, 126, 234, 1)',
                    'rgba(118, 75, 162, 1)',
                    'rgba(231, 76, 60, 1)',
                    'rgba(39, 174, 96, 1)',
                    'rgba(243, 156, 18, 1)'
                ],
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                },
                title: {
                    display: false,
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 40,
                    ticks: {
                        stepSize: 10
                    }
                }
            }
        }
    });
}

/**
 * AJAX request helper
 */
function makeAjaxRequest(url, method = 'GET', data = null) {
    return fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: method !== 'GET' ? JSON.stringify(data) : null
    })
    .then(response => response.json())
    .catch(error => {
        console.error('AJAX Error:', error);
        showNotification('An error occurred. Please try again.', 'error');
        return null;
    });
}

/**
 * Export table to CSV
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        let csvRow = [];
        row.querySelectorAll('td, th').forEach(cell => {
            csvRow.push('"' + cell.textContent.trim() + '"');
        });
        csv.push(csvRow.join(','));
    });
    
    downloadCSV(csv.join('\n'), filename);
}

/**
 * Download CSV file
 */
function downloadCSV(content, filename) {
    const blob = new Blob([content], { type: 'text/csv' });
    const url = window.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.revokeObjectURL(url);
}

/**
 * Print page
 */
function printPage() {
    window.print();
}
