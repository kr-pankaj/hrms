// HRMS Vue.js Application
const { createApp } = Vue;

// API Configuration
const API_BASE_URL = window.location.origin + '/api/v1';

// Axios configuration
axios.defaults.baseURL = API_BASE_URL;
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['Content-Type'] = 'application/json';

// Request interceptor to add auth token
axios.interceptors.request.use(
    config => {
        const token = localStorage.getItem('auth_token');
        if (token) {
            config.headers.Authorization = `Bearer ${token}`;
        }
        return config;
    },
    error => Promise.reject(error)
);

// Response interceptor to handle auth errors
axios.interceptors.response.use(
    response => response,
    error => {
        if (error.response && error.response.status === 401) {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user_data');
            // Only reload if not already on the login page to prevent infinite loops
            if (window.location.pathname !== '/frontend') {
                window.location.reload();
            }
        }
        return Promise.reject(error);
    }
);

// Vue Application - Wrapped in DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    const app = createApp({
        components: {
            'login-component': window.LoginComponent,
            'main-app-component': window.MainAppComponent
        },
        data() {
            return {
                // App State
                loading: true,
                isAuthenticated: false,
                user: {},
                currentPage: 'dashboard',
                
                // Notifications
                notifications: [],
                unreadNotifications: 0,
                
                // Dashboard Data
                dashboardStats: {},
                recentActivities: [],
                recentAnnouncements: [],
                
                // Page Data
                pageData: {},
                pageLoading: false,
                
                // Permissions
                userPermissions: [],
                userRoles: []
            };
        },
        
        template: `
            <!-- Loading Screen -->
            <div v-if="loading" class="loading-screen d-flex flex-column justify-content-center align-items-center vh-100">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Loading HRMS...</p>
            </div>

            <!-- Conditional rendering based on isAuthenticated -->
            <template v-else>
                <!-- Login Component -->
                <login-component 
                    v-if="!isAuthenticated" 
                    @login="handleLogin"
                ></login-component>

                <!-- Main Application Component -->
                <main-app-component 
                    v-else
                    :user="user"
                    :is-authenticated="isAuthenticated"
                    :current-page="currentPage"
                    :dashboard-stats="dashboardStats"
                    :recent-activities="recentActivities"
                    :recent-announcements="recentAnnouncements"
                    :notifications="notifications"
                    :unread-notifications="unreadNotifications"
                    :user-permissions="userPermissions"
                    :user-roles="userRoles"
                    @navigate="handleNavigation"
                    @logout="handleLogout"
                    @mark-notification-read="handleMarkNotificationAsRead"
                ></main-app-component>
            </template>
        `,
        
        async mounted() {
            console.log('App mounted. Initial isAuthenticated:', this.isAuthenticated);
            await this.initializeApp();
            console.log('App initialized. Final isAuthenticated:', this.isAuthenticated);
        },
        
        methods: {
            // App Initialization
            async initializeApp() {
                try {
                    const token = localStorage.getItem('auth_token');
                    const userData = localStorage.getItem('user_data');
                    
                    if (token && userData) {
                        console.log('Token and user data found. Attempting verification...');
                        // Verify token with backend to ensure it's still valid
                        try {
                            const response = await axios.get('/auth/user');
                            if (response.data.success) {
                                this.user = response.data.data;
                                this.isAuthenticated = true;
                                this.userPermissions = response.data.data.permissions || [];
                                this.userRoles = response.data.data.roles || [];
                                localStorage.setItem('user_data', JSON.stringify(this.user));
                                console.log('Token verified. isAuthenticated set to true.');
                                
                                await this.loadNotifications();
                                await this.loadDashboardData();
                            } else {
                                console.log('Token invalid or user data not found. Logging out.');
                                this.handleLogout(); // Token invalid or user data not found
                            }
                        } catch (error) {
                            console.error('Token verification failed:', error);
                            this.handleLogout(); // Force logout if token verification fails
                        }
                    } else {
                        this.isAuthenticated = false;
                        console.log('No token or user data found. isAuthenticated set to false.');
                    }
                } catch (error) {
                    console.error('App initialization error:', error);
                    this.handleLogout();
                } finally {
                    this.loading = false;
                    console.log('Initialization complete. Loading set to false.');
                }
            },
            
            // Authentication Handlers
            async handleLogin(loginForm) {
                console.log('Attempting login...');
                
                try {
                    const response = await axios.post('/auth/login', loginForm);
                    
                    if (response.data.success) {
                        const { token, user } = response.data.data;
                        
                        localStorage.setItem('auth_token', token);
                        localStorage.setItem('user_data', JSON.stringify(user));
                        
                        this.user = user;
                        this.isAuthenticated = true;
                        this.userPermissions = user.permissions || [];
                        this.userRoles = user.roles || [];
                        console.log('Login successful. isAuthenticated set to true.');
                        
                        await this.loadNotifications();
                        await this.loadDashboardData();
                        
                        this.showSuccess('Welcome back!');
                    }
                } catch (error) {
                    console.error('Login error:', error);
                    if (error.response && error.response.data.errors) {
                        this.showError('Login failed: ' + Object.values(error.response.data.errors).flat().join(', '));
                    } else {
                        this.showError('Login failed. Please try again.');
                    }
                }
            },
            
            async handleLogout() {
                console.log('Attempting logout...');
                try {
                    await axios.post('/auth/logout');
                } catch (error) {
                    console.error('Logout error:', error);
                } finally {
                    localStorage.removeItem('auth_token');
                    localStorage.removeItem('user_data');
                    this.isAuthenticated = false;
                    this.user = {};
                    this.currentPage = 'dashboard'; // Reset current page
                    this.showSuccess('Logged out successfully');
                    console.log('Logout complete. isAuthenticated set to false.');
                }
            },
            
            // Navigation Handler
            async handleNavigation(page) {
                if (this.currentPage === page) return;
                
                this.currentPage = page;
                this.pageLoading = true;
                
                try {
                    await this.loadPageData(page);
                } catch (error) {
                    console.error(`Failed to load ${page} page:`, error);
                    this.showError(`Failed to load ${page} page`);
                } finally {
                    this.pageLoading = false;
                }
            },
            
            async loadPageData(page) {
                switch (page) {
                    case 'dashboard':
                        await this.loadDashboardData();
                        break;
                    case 'employees':
                        await this.loadEmployeesData();
                        break;
                    case 'attendance':
                        await this.loadAttendanceData();
                        break;
                    case 'leaves':
                        await this.loadLeavesData();
                        break;
                    case 'payroll':
                        await this.loadPayrollData();
                        break;
                    case 'assets':
                        await this.loadAssetsData();
                        break;
                    case 'announcements':
                        await this.loadAnnouncementsData();
                        break;
                    default:
                        console.log(`Loading ${page} page...`);
                }
            },
            
            // Notification Handler
            async handleMarkNotificationAsRead(notificationId) {
                try {
                    await axios.post(`/notifications/${notificationId}/mark-read`);
                    
                    // Update local state
                    const notification = this.notifications.find(n => n.id === notificationId);
                    if (notification && !notification.read_at) {
                        notification.read_at = new Date().toISOString();
                        this.unreadNotifications = Math.max(0, this.unreadNotifications - 1);
                    }
                } catch (error) {
                    console.error('Failed to mark notification as read:', error);
                }
            },
            
            // Data Loaders
            async loadNotifications() {
                try {
                    const response = await axios.get('/notifications', {
                        params: { per_page: 10 }
                    });
                    
                    if (response.data.success) {
                        this.notifications = response.data.data.data;
                    }
                    
                    const countResponse = await axios.get('/notifications/unread-count');
                    if (countResponse.data.success) {
                        this.unreadNotifications = countResponse.data.data.count;
                    }
                } catch (error) {
                    console.error('Failed to load notifications:', error);
                }
            },
            
            async loadDashboardData() {
                try {
                    // Load dashboard stats
                    const statsResponse = await axios.get('/dashboard/stats');
                    if (statsResponse.data.success) {
                        this.dashboardStats = statsResponse.data.data;
                    }
                    
                    // Load recent activities
                    const activitiesResponse = await axios.get('/dashboard/activities');
                    if (activitiesResponse.data.success) {
                        this.recentActivities = activitiesResponse.data.data;
                    }
                    
                    // Load recent announcements
                    const announcementsResponse = await axios.get('/announcements/recent');
                    if (announcementsResponse.data.success) {
                        this.recentAnnouncements = announcementsResponse.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load dashboard data:', error);
                }
            },
            
            // Page Data Loaders
            async loadEmployeesData() {
                try {
                    const response = await axios.get('/employees');
                    if (response.data.success) {
                        this.pageData.employees = response.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load employees:', error);
                }
            },
            
            async loadAttendanceData() {
                try {
                    const response = await axios.get('/attendance');
                    if (response.data.success) {
                        this.pageData.attendance = response.data.data;
                    }
                    
                    const statusResponse = await axios.get('/attendance/status');
                    if (statusResponse.data.success) {
                        this.pageData.attendanceStatus = statusResponse.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load attendance:', error);
                }
            },
            
            async loadLeavesData() {
                try {
                    const response = await axios.get('/leaves');
                    if (response.data.success) {
                        this.pageData.leaves = response.data.data;
                    }
                    
                    const balanceResponse = await axios.get('/leaves/balance');
                    if (balanceResponse.data.success) {
                        this.pageData.leaveBalance = balanceResponse.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load leaves:', error);
                }
            },
            
            async loadPayrollData() {
                try {
                    const response = await axios.get('/payroll');
                    if (response.data.success) {
                        this.pageData.payroll = response.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load payroll:', error);
                }
            },
            
            async loadAssetsData() {
                try {
                    const response = await axios.get('/assets');
                    if (response.data.success) {
                        this.pageData.assets = response.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load assets:', error);
                }
            },
            
            async loadAnnouncementsData() {
                try {
                    const response = await axios.get('/announcements');
                    if (response.data.success) {
                        this.pageData.announcements = response.data.data;
                    }
                } catch (error) {
                    console.error('Failed to load announcements:', error);
                }
            },
            
            // Utility Functions
            formatDate(date) {
                return moment(date).fromNow();
            },
            
            formatCurrency(amount) {
                return new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                }).format(amount);
            },
            
            // Notifications
            showSuccess(message) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: message,
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            },
            
            showError(message) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: message,
                    timer: 5000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            },
            
            showWarning(message) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Warning!',
                    text: message,
                    timer: 4000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            },
            
            showInfo(message) {
                Swal.fire({
                    icon: 'info',
                    title: 'Info',
                    text: message,
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            },
            
            async confirmAction(title, text, confirmButtonText = 'Yes, do it!') {
                const result = await Swal.fire({
                    title: title,
                    text: text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: confirmButtonText
                });
                
                return result.isConfirmed;
            }
        }
    });

    app.mount('#app');
});


