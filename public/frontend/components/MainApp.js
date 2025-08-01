window.MainAppComponent = {
    template: `
        <div>
            <!-- Navigation -->
            <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
                <div class="container-fluid">
                    <a class="navbar-brand fw-bold" href="#">
                        <i class="bi bi-building me-2"></i>HRMS
                    </a>
                    
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav me-auto">
                            <li class="nav-item">
                                <a class="nav-link" :class="{ active: currentPage === 'dashboard' }" 
                                   href="#" @click="navigateTo('dashboard')">
                                    <i class="bi bi-speedometer2 me-1"></i>Dashboard
                                </a>
                            </li>
                            <li class="nav-item" v-if="hasPermission('view_employees')">
                                <a class="nav-link" :class="{ active: currentPage === 'employees' }" 
                                   href="#" @click="navigateTo('employees')">
                                    <i class="bi bi-people me-1"></i>Employees
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" :class="{ active: currentPage === 'attendance' }" 
                                   href="#" @click="navigateTo('attendance')">
                                    <i class="bi bi-clock me-1"></i>Attendance
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" :class="{ active: currentPage === 'leaves' }" 
                                   href="#" @click="navigateTo('leaves')">
                                    <i class="bi bi-calendar-check me-1"></i>Leaves
                                </a>
                            </li>
                            <li class="nav-item" v-if="hasPermission('view_payroll')">
                                <a class="nav-link" :class="{ active: currentPage === 'payroll' }" 
                                   href="#" @click="navigateTo('payroll')">
                                    <i class="bi bi-cash-stack me-1"></i>Payroll
                                </a>
                            </li>
                            <li class="nav-item" v-if="hasPermission('view_assets')">
                                <a class="nav-link" :class="{ active: currentPage === 'assets' }" 
                                   href="#" @click="navigateTo('assets')">
                                    <i class="bi bi-laptop me-1"></i>Assets
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" :class="{ active: currentPage === 'announcements' }" 
                                   href="#" @click="navigateTo('announcements')">
                                    <i class="bi bi-megaphone me-1"></i>Announcements
                                </a>
                            </li>
                        </ul>
                        
                        <ul class="navbar-nav">
                            <!-- Notifications -->
                            <li class="nav-item dropdown">
                                <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown">
                                    <i class="bi bi-bell fs-5"></i>
                                    <span v-if="unreadNotifications > 0" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        {{ unreadNotifications }}
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end notification-dropdown">
                                    <li><h6 class="dropdown-header">Notifications</h6></li>
                                    <li v-if="notifications.length === 0">
                                        <span class="dropdown-item-text text-muted">No notifications</span>
                                    </li>
                                    <li v-for="notification in notifications.slice(0, 5)" :key="notification.id">
                                        <a class="dropdown-item" href="#" @click="markNotificationAsRead(notification.id)">
                                            <div class="d-flex">
                                                <div class="flex-shrink-0">
                                                    <i :class="'bi bi-' + notification.data.icon + ' text-' + notification.data.color"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-1">{{ notification.data.title }}</h6>
                                                    <p class="mb-1 small">{{ notification.data.message }}</p>
                                                    <small class="text-muted">{{ formatDate(notification.created_at) }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-center" href="#" @click="navigateTo('notifications')">View all notifications</a></li>
                                </ul>
                            </li>
                            
                            <!-- User Menu -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>{{ user.name }}
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#" @click="navigateTo('profile')">
                                        <i class="bi bi-person me-2"></i>Profile
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" @click="navigateTo('settings')">
                                        <i class="bi bi-gear me-2"></i>Settings
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="#" @click="logout">
                                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                                    </a></li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="main-content">
                <div class="container-fluid py-4">
                    <!-- Page Content will be loaded here -->
                    <div id="page-content">
                        <!-- Dashboard -->
                        <div v-if="currentPage === 'dashboard'" class="dashboard-page">
                            <div class="row">
                                <div class="col-12">
                                    <h1 class="h3 mb-4">Dashboard</h1>
                                </div>
                            </div>
                            
                            <!-- Stats Cards -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h5 class="card-title">Total Employees</h5>
                                                    <h2 class="mb-0">{{ dashboardStats.total_employees || 0 }}</h2>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="bi bi-people fs-1"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <div class="card bg-success text-white">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h5 class="card-title">Present Today</h5>
                                                    <h2 class="mb-0">{{ dashboardStats.present_today || 0 }}</h2>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="bi bi-check-circle fs-1"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <div class="card bg-warning text-white">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h5 class="card-title">Pending Leaves</h5>
                                                    <h2 class="mb-0">{{ dashboardStats.pending_leaves || 0 }}</h2>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="bi bi-calendar-x fs-1"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <div class="card bg-info text-white">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h5 class="card-title">This Month Payroll</h5>
                                                    <h2 class="mb-0">\${{ formatCurrency(dashboardStats.monthly_payroll || 0) }}</h2>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="bi bi-cash-stack fs-1"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Recent Activities and Announcements -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header">
                                            <h5 class="card-title mb-0">Recent Activities</h5>
                                        </div>
                                        <div class="card-body">
                                            <div v-if="recentActivities.length === 0" class="text-muted text-center py-3">
                                                No recent activities
                                            </div>
                                            <div v-for="activity in recentActivities" :key="activity.id" class="d-flex mb-3">
                                                <div class="flex-shrink-0">
                                                    <i :class="'bi bi-' + activity.icon + ' text-' + activity.color"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-1">{{ activity.title }}</h6>
                                                    <p class="mb-1 small">{{ activity.description }}</p>
                                                    <small class="text-muted">{{ formatDate(activity.created_at) }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header">
                                            <h5 class="card-title mb-0">Recent Announcements</h5>
                                        </div>
                                        <div class="card-body">
                                            <div v-if="recentAnnouncements.length === 0" class="text-muted text-center py-3">
                                                No recent announcements
                                            </div>
                                            <div v-for="announcement in recentAnnouncements" :key="announcement.id" class="mb-3">
                                                <h6 class="mb-1">{{ announcement.title }}</h6>
                                                <p class="mb-1 small">{{ announcement.content }}</p>
                                                <small class="text-muted">{{ formatDate(announcement.created_at) }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Other pages will be loaded here based on currentPage -->
                        <div v-if="currentPage !== 'dashboard'" class="page-content">
                            <div class="text-center py-5">
                                <h3>{{ currentPage.charAt(0).toUpperCase() + currentPage.slice(1) }} Page</h3>
                                <p class="text-muted">This page is under development</p>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    `,
    props: ['user', 'isAuthenticated', 'currentPage', 'dashboardStats', 'recentActivities', 'recentAnnouncements', 'notifications', 'unreadNotifications', 'userPermissions', 'userRoles'],
    methods: {
        navigateTo(page) {
            this.$emit('navigate', page);
        },
        logout() {
            this.$emit('logout');
        },
        markNotificationAsRead(notificationId) {
            this.$emit('mark-notification-read', notificationId);
        },
        hasPermission(permission) {
            return this.userPermissions.includes(permission) || this.userRoles.includes('admin');
        },
        hasRole(role) {
            return this.userRoles.includes(role);
        },
        formatDate(date) {
            return moment(date).fromNow();
        },
        formatCurrency(amount) {
            return new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
        }
    }
};
console.log('MainAppComponent defined and assigned to window.MainAppComponent');

