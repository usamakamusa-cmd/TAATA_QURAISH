/**
 * Chart.js Utilities
 * For creating various charts
 */

// Sales Trend Chart
function createSalesTrendChart(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Monthly Sales',
                data: data,
                borderColor: '#9370DB',
                backgroundColor: 'rgba(147, 112, 219, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#90EE90',
                pointBorderColor: '#9370DB',
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'UGX ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

// Profit Loss Chart
function createProfitLossChart(canvasId, labels, netProfit, grossProfit) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Gross Profit',
                    data: grossProfit,
                    backgroundColor: 'rgba(144, 238, 144, 0.7)',
                    borderColor: '#90EE90',
                    borderWidth: 2
                },
                {
                    label: 'Net Profit',
                    data: netProfit,
                    backgroundColor: 'rgba(147, 112, 219, 0.7)',
                    borderColor: '#9370DB',
                    borderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(value) {
                            return 'UGX ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

// Expense Breakdown Pie Chart
function createExpenseChart(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: [
                    '#FF6B6B',
                    '#FFA500',
                    '#FFD700',
                    '#90EE90',
                    '#9370DB',
                    '#4A90E2',
                    '#E24A90',
                    '#90E2A9'
                ],
                borderColor: '#fff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Category Performance Chart
function createCategoryChart(canvasId, labels, revenueData, profitData) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Revenue',
                    data: revenueData,
                    backgroundColor: 'rgba(144, 238, 144, 0.7)',
                    borderColor: '#90EE90',
                    borderWidth: 2
                },
                {
                    label: 'Profit',
                    data: profitData,
                    backgroundColor: 'rgba(147, 112, 219, 0.7)',
                    borderColor: '#9370DB',
                    borderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(value) {
                            return 'UGX ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}