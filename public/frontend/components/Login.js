window.LoginComponent = {
    template: `
        <div class="auth-container">
            <div class="container-fluid h-100">
                <div class="row h-100">
                    <div class="col-md-6 d-none d-md-flex align-items-center justify-content-center bg-primary">
                        <div class="text-center text-white">
                            <h1 class="display-4 fw-bold">HRMS</h1>
                            <p class="lead">Complete Human Resource Management System</p>
                            <div class="features mt-4">
                                <div class="feature-item mb-3">
                                    <i class="bi bi-people-fill fs-3"></i>
                                    <p class="mt-2">Employee Management</p>
                                </div>
                                <div class="feature-item mb-3">
                                    <i class="bi bi-clock-fill fs-3"></i>
                                    <p class="mt-2">Time & Attendance</p>
                                </div>
                                <div class="feature-item mb-3">
                                    <i class="bi bi-calendar-check-fill fs-3"></i>
                                    <p class="mt-2">Leave Management</p>
                                </div>
                                <div class="feature-item mb-3">
                                    <i class="bi bi-cash-stack fs-3"></i>
                                    <p class="mt-2">Payroll Processing</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 d-flex align-items-center justify-content-center">
                        <div class="login-form w-100" style="max-width: 400px;">
                            <div class="text-center mb-4">
                                <h2 class="fw-bold">Welcome Back</h2>
                                <p class="text-muted">Sign in to your account</p>
                            </div>
                            
                            <form @submit.prevent="login">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input 
                                        type="email" 
                                        class="form-control" 
                                        id="email" 
                                        v-model="loginForm.email"
                                        :class="{ 'is-invalid': loginErrors.email }"
                                        required
                                    >
                                    <div v-if="loginErrors.email" class="invalid-feedback">
                                        {{ loginErrors.email[0] }}
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input 
                                        type="password" 
                                        class="form-control" 
                                        id="password" 
                                        v-model="loginForm.password"
                                        :class="{ 'is-invalid': loginErrors.password }"
                                        required
                                    >
                                    <div v-if="loginErrors.password" class="invalid-feedback">
                                        {{ loginErrors.password[0] }}
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" v-model="loginForm.remember">
                                    <label class="form-check-label" for="remember">
                                        Remember me
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100" :disabled="loginLoading">
                                    <span v-if="loginLoading" class="spinner-border spinner-border-sm me-2"></span>
                                    Sign In
                                </button>
                            </form>
                            
                            <div class="text-center mt-3">
                                <a href="#" class="text-decoration-none" @click="showForgotPassword = true">
                                    Forgot your password?
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `,
    data() {
        return {
            loginForm: {
                email: "admin@hrms.com",
                password: "password",
                remember: false
            },
            loginErrors: {},
            loginLoading: false,
            showForgotPassword: false
        };
    },
    methods: {
        login() {
            this.$emit("login", this.loginForm);
        }
    }
};
console.log('LoginComponent defined and assigned to window.LoginComponent');

