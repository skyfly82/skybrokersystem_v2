/**
 * Sky Broker Dashboard - Modern Interactive Components
 * Enhanced with glassmorphism design and smooth animations
 */

class DashboardManager {
    constructor() {
        this.charts = {};
        this.updateInterval = null;
        this.animationObserver = null;
        this.initialize();
    }

    initialize() {
        this.setupAnimationObserver();
        this.initializeCharts();
        this.bindEventListeners();
        this.startRealtimeUpdates();
        this.animateOnLoad();
    }

    /**
     * Setup Intersection Observer for animations
     */
    setupAnimationObserver() {
        if ('IntersectionObserver' in window) {
            this.animationObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('fade-in');
                        this.animationObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '50px'
            });

            // Observe all cards
            document.querySelectorAll('.stat-card-modern, .chart-card, .activity-table, .quick-actions')
                .forEach(card => this.animationObserver.observe(card));
        }
    }

    /**
     * Initialize all dashboard charts
     */
    initializeCharts() {
        this.initializeMonthlyActivityChart();
        this.initializeStatusDistributionChart();
        this.initializeRevenueChart();
        this.initializeMiniCharts();
    }

    /**
     * Monthly Activity Line Chart
     */
    initializeMonthlyActivityChart() {
        const ctx = document.getElementById('monthlyActivityChart');
        if (!ctx) return;

        this.charts.monthlyActivity = new Chart(ctx, {
            type: 'line',
            data: {
                labels: this.getLastMonths(6),
                datasets: [{
                    label: 'Shipments',
                    data: [65, 78, 90, 81, 95, 105],
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgb(59, 130, 246)',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: 'rgb(37, 99, 235)',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        titleColor: '#1f2937',
                        bodyColor: '#6b7280',
                        borderColor: 'rgba(59, 130, 246, 0.2)',
                        borderWidth: 1,
                        cornerRadius: 12,
                        displayColors: false,
                        titleFont: {
                            weight: 600
                        },
                        padding: 12,
                        callbacks: {
                            title: (tooltipItems) => {
                                return `${tooltipItems[0].label}`;
                            },
                            label: (context) => {
                                return `${context.parsed.y} shipments`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 12,
                                weight: 500
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(229, 231, 235, 0.5)',
                            drawBorder: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 12,
                                weight: 500
                            },
                            callback: function(value) {
                                return value + '';
                            }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                elements: {
                    point: {
                        hoverRadius: 8
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    /**
     * Status Distribution Donut Chart
     */
    initializeStatusDistributionChart() {
        const ctx = document.getElementById('statusDistributionChart');
        if (!ctx) return;

        this.charts.statusDistribution = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Delivered', 'In Transit', 'Processing', 'Cancelled'],
                datasets: [{
                    data: [45, 25, 20, 10],
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)'
                    ],
                    borderColor: [
                        'rgb(16, 185, 129)',
                        'rgb(59, 130, 246)',
                        'rgb(245, 158, 11)',
                        'rgb(239, 68, 68)'
                    ],
                    borderWidth: 2,
                    hoverBorderWidth: 3,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: {
                                size: 12,
                                weight: 500
                            },
                            color: '#6b7280'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        titleColor: '#1f2937',
                        bodyColor: '#6b7280',
                        borderColor: 'rgba(59, 130, 246, 0.2)',
                        borderWidth: 1,
                        cornerRadius: 12,
                        displayColors: true,
                        titleFont: {
                            weight: 600
                        },
                        padding: 12,
                        callbacks: {
                            label: (context) => {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                return `${context.label}: ${context.parsed} (${percentage}%)`;
                            }
                        }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    /**
     * Revenue Trends Chart
     */
    initializeRevenueChart() {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;

        this.charts.revenue = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: this.getLastMonths(12),
                datasets: [{
                    label: 'Revenue',
                    data: [15000, 18000, 22000, 19000, 25000, 28000, 24000, 30000, 27000, 32000, 35000, 38000],
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: 'rgb(59, 130, 246)',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
                    hoverBackgroundColor: 'rgba(37, 99, 235, 0.9)',
                    hoverBorderColor: 'rgb(37, 99, 235)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        titleColor: '#1f2937',
                        bodyColor: '#6b7280',
                        borderColor: 'rgba(59, 130, 246, 0.2)',
                        borderWidth: 1,
                        cornerRadius: 12,
                        displayColors: false,
                        titleFont: {
                            weight: 600
                        },
                        padding: 12,
                        callbacks: {
                            label: (context) => {
                                return `Revenue: ${this.formatCurrency(context.parsed.y)}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 12,
                                weight: 500
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(229, 231, 235, 0.5)',
                            drawBorder: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 12,
                                weight: 500
                            },
                            callback: (value) => this.formatCurrency(value, false)
                        }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    /**
     * Initialize mini charts for stat cards
     */
    initializeMiniCharts() {
        document.querySelectorAll('.stat-card-mini-chart').forEach((canvas, index) => {
            const ctx = canvas.getContext('2d');
            const data = this.generateMiniChartData();

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.values,
                        borderColor: index % 2 === 0 ? 'rgb(59, 130, 246)' : 'rgb(16, 185, 129)',
                        backgroundColor: index % 2 === 0 ? 'rgba(59, 130, 246, 0.1)' : 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 0,
                        pointHoverRadius: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    },
                    scales: {
                        x: { display: false },
                        y: { display: false }
                    },
                    elements: {
                        point: { radius: 0 }
                    },
                    animation: {
                        duration: 1500,
                        delay: index * 200
                    }
                }
            });
        });
    }

    /**
     * Bind event listeners
     */
    bindEventListeners() {
        // Chart control buttons
        document.querySelectorAll('.chart-control-btn').forEach(btn => {
            btn.addEventListener('click', this.handleChartControlClick.bind(this));
        });

        // Quick action buttons with ripple effect
        document.querySelectorAll('.quick-action-btn').forEach(btn => {
            btn.addEventListener('click', this.handleQuickActionClick.bind(this));
            btn.addEventListener('mousedown', this.createRipple.bind(this));
        });

        // Action buttons in table
        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.addEventListener('click', this.handleActionClick.bind(this));
        });

        // Refresh button
        const refreshBtn = document.querySelector('[data-action="refresh"]');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', this.refreshDashboard.bind(this));
        }

        // Window resize handler
        window.addEventListener('resize', this.debounce(() => {
            Object.values(this.charts).forEach(chart => chart.resize());
        }, 250));
    }

    /**
     * Handle chart control button clicks
     */
    handleChartControlClick(event) {
        const btn = event.target;
        const chartType = btn.dataset.chart;
        const period = btn.dataset.period;

        // Update active state
        btn.parentElement.querySelectorAll('.chart-control-btn').forEach(b =>
            b.classList.remove('active'));
        btn.classList.add('active');

        // Update chart data based on period
        this.updateChartData(chartType, period);
    }

    /**
     * Handle quick action clicks
     */
    handleQuickActionClick(event) {
        event.preventDefault();
        const action = event.currentTarget.dataset.action;

        this.showLoading(event.currentTarget);

        switch (action) {
            case 'new-order':
                this.openNewOrderModal();
                break;
            case 'calculate-price':
                this.openPriceCalculator();
                break;
            case 'track-shipment':
                this.openTrackingModal();
                break;
            case 'contact-support':
                this.openSupportModal();
                break;
            default:
                console.log('Unknown action:', action);
        }
    }

    /**
     * Handle action button clicks in table
     */
    handleActionClick(event) {
        event.preventDefault();
        const action = event.currentTarget.dataset.action;
        const itemId = event.currentTarget.dataset.id;

        switch (action) {
            case 'view':
                this.viewItem(itemId);
                break;
            case 'track':
                this.trackItem(itemId);
                break;
            case 'edit':
                this.editItem(itemId);
                break;
            case 'delete':
                this.deleteItem(itemId);
                break;
        }
    }

    /**
     * Create ripple effect
     */
    createRipple(event) {
        const btn = event.currentTarget;
        const ripple = document.createElement('span');
        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = event.clientX - rect.left - size / 2;
        const y = event.clientY - rect.top - size / 2;

        ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            transform: scale(0);
            animation: ripple 0.6s linear;
            width: ${size}px;
            height: ${size}px;
            left: ${x}px;
            top: ${y}px;
            pointer-events: none;
        `;

        btn.style.position = 'relative';
        btn.style.overflow = 'hidden';
        btn.appendChild(ripple);

        setTimeout(() => ripple.remove(), 600);
    }

    /**
     * Start realtime updates
     */
    startRealtimeUpdates() {
        this.updateInterval = setInterval(() => {
            this.fetchRealtimeData();
        }, 30000); // Update every 30 seconds
    }

    /**
     * Fetch realtime data from API
     */
    async fetchRealtimeData() {
        try {
            const response = await fetch('/dashboard/api/realtime');
            const data = await response.json();

            if (data.success && data.has_updates) {
                this.updateDashboardData(data.data);
                this.showNotification('Dashboard updated with latest data', 'info');
            }
        } catch (error) {
            console.error('Failed to fetch realtime data:', error);
        }
    }

    /**
     * Update dashboard data
     */
    updateDashboardData(data) {
        // Update stat cards
        if (data.stats) {
            Object.entries(data.stats).forEach(([key, value]) => {
                const element = document.querySelector(`[data-stat="${key}"]`);
                if (element) {
                    this.animateValueChange(element, value);
                }
            });
        }

        // Update chart data
        if (data.chartData) {
            Object.entries(data.chartData).forEach(([chartName, chartData]) => {
                if (this.charts[chartName]) {
                    this.updateChartWithAnimation(this.charts[chartName], chartData);
                }
            });
        }

        // Update recent activity
        if (data.recentActivity) {
            this.updateRecentActivity(data.recentActivity);
        }
    }

    /**
     * Update chart data with period filter
     */
    updateChartData(chartType, period) {
        // This would typically fetch new data from API
        // For demo purposes, we'll generate sample data

        const chart = this.charts[chartType];
        if (!chart) return;

        let newData;
        switch (period) {
            case '7d':
                newData = this.generateSampleData(7);
                break;
            case '30d':
                newData = this.generateSampleData(30);
                break;
            case '90d':
                newData = this.generateSampleData(90);
                break;
            case '1y':
                newData = this.generateSampleData(365);
                break;
            default:
                newData = this.generateSampleData(30);
        }

        this.updateChartWithAnimation(chart, newData);
    }

    /**
     * Update chart with smooth animation
     */
    updateChartWithAnimation(chart, newData) {
        chart.data.labels = newData.labels;
        chart.data.datasets.forEach((dataset, index) => {
            dataset.data = newData.datasets[index].data;
        });

        chart.update('active');
    }

    /**
     * Animate value changes in stat cards
     */
    animateValueChange(element, newValue) {
        const currentValue = parseInt(element.textContent.replace(/[^\d]/g, '')) || 0;
        const duration = 1000;
        const startTime = performance.now();

        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);

            const easeOutQuart = 1 - Math.pow(1 - progress, 4);
            const current = Math.floor(currentValue + (newValue - currentValue) * easeOutQuart);

            if (element.dataset.format === 'currency') {
                element.textContent = this.formatCurrency(current);
            } else {
                element.textContent = current.toLocaleString();
            }

            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };

        requestAnimationFrame(animate);
    }

    /**
     * Update recent activity table
     */
    updateRecentActivity(activities) {
        const tbody = document.querySelector('.modern-table tbody');
        if (!tbody) return;

        tbody.innerHTML = '';

        activities.forEach(activity => {
            const row = this.createActivityRow(activity);
            tbody.appendChild(row);
        });
    }

    /**
     * Create activity table row
     */
    createActivityRow(activity) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="font-medium text-gray-900">${activity.orderNumber}</td>
            <td>
                <span class="badge-modern ${activity.status}">
                    ${this.formatStatus(activity.status)}
                </span>
            </td>
            <td class="text-gray-600">${this.formatCurrency(activity.total)}</td>
            <td class="text-gray-600">${this.formatDate(activity.date)}</td>
            <td>
                <div class="flex space-x-2">
                    <a href="#" class="action-btn action-btn-primary" data-action="view" data-id="${activity.id}">
                        View
                    </a>
                    <a href="#" class="action-btn action-btn-secondary" data-action="track" data-id="${activity.id}">
                        Track
                    </a>
                </div>
            </td>
        `;

        row.classList.add('fade-in');
        return row;
    }

    /**
     * Animate dashboard elements on load
     */
    animateOnLoad() {
        const cards = document.querySelectorAll('.stat-card-modern');
        cards.forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('bounce-in');
            }, index * 100);
        });

        // Animate counters
        this.animateCounters();
    }

    /**
     * Animate counters in stat cards
     */
    animateCounters() {
        document.querySelectorAll('[data-counter]').forEach(element => {
            const target = parseInt(element.dataset.counter);
            const duration = 2000;
            const startTime = performance.now();

            const animate = (currentTime) => {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);

                const easeOutQuart = 1 - Math.pow(1 - progress, 4);
                const current = Math.floor(target * easeOutQuart);

                if (element.dataset.format === 'currency') {
                    element.textContent = this.formatCurrency(current);
                } else {
                    element.textContent = current.toLocaleString();
                }

                if (progress < 1) {
                    requestAnimationFrame(animate);
                } else {
                    // Pulse effect when animation completes
                    element.classList.add('pulse-animation');
                    setTimeout(() => element.classList.remove('pulse-animation'), 2000);
                }
            };

            requestAnimationFrame(animate);
        });
    }

    /**
     * Show loading state
     */
    showLoading(element) {
        const originalText = element.innerHTML;
        element.innerHTML = `
            <svg class="animate-spin h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Loading...
        `;

        setTimeout(() => {
            element.innerHTML = originalText;
        }, 1000);
    }

    /**
     * Show notification
     */
    showNotification(message, type = 'info', duration = 5000) {
        if (window.showToast) {
            window.showToast(message, type, duration);
        }
    }

    /**
     * Refresh entire dashboard
     */
    async refreshDashboard() {
        try {
            const response = await fetch('/dashboard/api/data');
            const data = await response.json();

            if (data.success) {
                this.updateDashboardData(data.data);
                this.showNotification('Dashboard refreshed successfully', 'success');
            } else {
                throw new Error(data.error || 'Failed to refresh dashboard');
            }
        } catch (error) {
            this.showNotification('Failed to refresh dashboard', 'error');
            console.error('Dashboard refresh error:', error);
        }
    }

    /**
     * Utility methods
     */
    getLastMonths(count) {
        const months = [];
        const now = new Date();

        for (let i = count - 1; i >= 0; i--) {
            const date = new Date(now.getFullYear(), now.getMonth() - i, 1);
            months.push(date.toLocaleDateString('en-US', { month: 'short' }));
        }

        return months;
    }

    generateMiniChartData() {
        return {
            labels: Array.from({length: 7}, (_, i) => i),
            values: Array.from({length: 7}, () => Math.floor(Math.random() * 100) + 20)
        };
    }

    generateSampleData(days) {
        // Generate sample data for different time periods
        const labels = [];
        const data = [];

        for (let i = days - 1; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
            data.push(Math.floor(Math.random() * 100) + 20);
        }

        return {
            labels,
            datasets: [{ data }]
        };
    }

    formatCurrency(value, includeSymbol = true) {
        const formatted = new Intl.NumberFormat('pl-PL', {
            style: includeSymbol ? 'currency' : 'decimal',
            currency: 'PLN',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(value);

        return includeSymbol ? formatted : formatted.replace(/[^\d\s]/g, '').trim();
    }

    formatStatus(status) {
        const statusMap = {
            'processing': 'Processing',
            'shipped': 'Shipped',
            'delivered': 'Delivered',
            'cancelled': 'Cancelled'
        };
        return statusMap[status] || status;
    }

    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('pl-PL', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    }

    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    /**
     * Modal functions (placeholder implementations)
     */
    openNewOrderModal() {
        this.showNotification('Opening new order form...', 'info');
        // Implementation would open actual modal
    }

    openPriceCalculator() {
        this.showNotification('Opening price calculator...', 'info');
        // Implementation would open actual calculator
    }

    openTrackingModal() {
        this.showNotification('Opening tracking interface...', 'info');
        // Implementation would open actual tracking
    }

    openSupportModal() {
        this.showNotification('Opening support chat...', 'info');
        // Implementation would open actual support
    }

    viewItem(id) {
        this.showNotification(`Opening item ${id}...`, 'info');
    }

    trackItem(id) {
        this.showNotification(`Tracking item ${id}...`, 'info');
    }

    editItem(id) {
        this.showNotification(`Editing item ${id}...`, 'info');
    }

    deleteItem(id) {
        if (confirm(`Are you sure you want to delete item ${id}?`)) {
            this.showNotification(`Deleting item ${id}...`, 'warning');
        }
    }

    /**
     * Cleanup
     */
    destroy() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }

        if (this.animationObserver) {
            this.animationObserver.disconnect();
        }

        Object.values(this.charts).forEach(chart => chart.destroy());

        window.removeEventListener('resize', this.handleResize);
    }
}

// CSS animations for ripple effect
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.dashboardManager = new DashboardManager();
});

// Alpine.js dashboard components
document.addEventListener('alpine:init', () => {
    Alpine.data('dashboardStats', () => ({
        stats: {
            totalShipments: 0,
            monthlyRevenue: 0,
            activeOrders: 0,
            customerSatisfaction: 0
        },
        loading: true,
        error: null,

        async init() {
            await this.fetchStats();
        },

        async fetchStats() {
            try {
                this.loading = true;
                const response = await fetch('/dashboard/api/data?type=customer');
                const data = await response.json();

                if (data.success) {
                    this.stats = data.data.stats || this.stats;
                } else {
                    this.error = data.error;
                }
            } catch (error) {
                this.error = 'Failed to load dashboard data';
                console.error('Stats fetch error:', error);
            } finally {
                this.loading = false;
            }
        },

        formatCurrency(value) {
            return new Intl.NumberFormat('pl-PL', {
                style: 'currency',
                currency: 'PLN'
            }).format(value);
        },

        formatPercentage(value) {
            return `${value.toFixed(1)}%`;
        }
    }));

    Alpine.data('recentActivity', () => ({
        activities: [],
        loading: true,
        error: null,

        async init() {
            await this.fetchActivities();
        },

        async fetchActivities() {
            try {
                this.loading = true;
                const response = await fetch('/dashboard/api/recent-orders');
                const data = await response.json();

                if (Array.isArray(data)) {
                    this.activities = data;
                } else if (data.success) {
                    this.activities = data.data || [];
                } else {
                    this.error = data.error;
                }
            } catch (error) {
                this.error = 'Failed to load recent activities';
                console.error('Activities fetch error:', error);
            } finally {
                this.loading = false;
            }
        },

        formatCurrency(value) {
            return new Intl.NumberFormat('pl-PL', {
                style: 'currency',
                currency: 'PLN'
            }).format(value);
        },

        formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('pl-PL');
        },

        getStatusClass(status) {
            const statusClasses = {
                'processing': 'processing',
                'shipped': 'shipped',
                'delivered': 'delivered',
                'cancelled': 'cancelled'
            };
            return statusClasses[status] || 'processing';
        }
    }));
});