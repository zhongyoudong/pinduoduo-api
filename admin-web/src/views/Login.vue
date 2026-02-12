<template>
  <div class="login-container">
    <div class="login-wrapper">
      <!-- Left Side: Brand & Visual -->
      <div class="login-left">
        <div class="login-left-content">
          <div class="brand-logo">
            <el-icon><Monitor /></el-icon>
          </div>
          <h2 class="brand-title">Admin Pro</h2>
          <p class="brand-desc">Enterprise Management System</p>
          <div class="brand-decoration">
            <div class="circle c1"></div>
            <div class="circle c2"></div>
          </div>
        </div>
      </div>
      
      <!-- Right Side: Login Form -->
      <div class="login-right">
        <div class="form-header">
          <h3>Welcome Back</h3>
          <p>Please sign in to continue</p>
        </div>
        
        <el-form ref="loginFormRef" :model="loginForm" :rules="loginRules" class="login-form" size="large">
          <el-form-item prop="username">
            <el-input 
              v-model="loginForm.username" 
              placeholder="Username" 
              :prefix-icon="User" 
              class="custom-input"
            />
          </el-form-item>
          
          <el-form-item prop="password">
            <el-input 
              v-model="loginForm.password" 
              type="password" 
              placeholder="Password" 
              :prefix-icon="Lock" 
              show-password 
              @keyup.enter="handleLogin" 
              class="custom-input"
            />
          </el-form-item>
          
          <div class="form-footer">
            <el-checkbox v-model="rememberMe">Remember me</el-checkbox>
            <!-- <a href="#" class="forgot-link">Forgot password?</a> -->
          </div>
          
          <el-button type="primary" :loading="loading" class="submit-btn" @click="handleLogin">
            Sign In
          </el-button>
        </el-form>
      </div>
    </div>
    
    <!-- Background overlay for nicer feel -->
    <div class="page-bg"></div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/stores/user'
import { User, Lock, Monitor } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import type { FormInstance } from 'element-plus'

const router = useRouter()
const userStore = useUserStore()

const loginForm = reactive({
  username: '',
  password: ''
})

const rememberMe = ref(false)

const loginRules = {
  username: [{ required: true, message: 'Required', trigger: 'blur' }],
  password: [{ required: true, message: 'Required', trigger: 'blur' }]
}

const loginFormRef = ref<FormInstance>()
const loading = ref(false)

const handleLogin = async () => {
  if (!loginFormRef.value) return
  await loginFormRef.value.validate(async (valid: boolean) => {
    if (valid) {
      loading.value = true
      try {
        await userStore.login(loginForm)
        localStorage.setItem('isLoggedIn', 'true')
        ElMessage.success('Login successful')
        router.push('/dashboard')
      } catch (error) {
        // Error handled in interceptor
      } finally {
        loading.value = false
      }
    }
  })
}
</script>

<style scoped>
/* Ensure body and html take full height in global styles if not already set, 
   but for this component, we use vh units to force full viewport coverage */
.login-container {
  height: 100vh;
  width: 100vw;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #f0f2f5;
  background-image: 
    radial-gradient(at 0% 0%, rgba(200, 220, 255, 0.3) 0px, transparent 50%),
    radial-gradient(at 100% 100%, rgba(220, 230, 255, 0.3) 0px, transparent 50%);
  background-size: cover;
  position: fixed; /* Use fixed to ensure it covers everything even if parent has padding */
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  overflow: hidden;
}

.page-bg {
  display: none;
}

.login-wrapper {
  display: flex;
  width: 900px;
  height: 520px;
  background: #ffffff;
  border-radius: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0, 0, 0, 0.02);
  z-index: 1;
  overflow: hidden;
  transition: transform 0.3s ease;
}

/* Left Side */
.login-left {
  width: 400px;
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  color: white;
  position: relative;
  padding: 40px;
  text-align: center;
}

.brand-logo {
  font-size: 56px;
  margin-bottom: 24px;
  background: rgba(255, 255, 255, 0.15);
  width: 100px;
  height: 100px;
  border-radius: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(10px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}

.brand-title {
  font-size: 32px;
  font-weight: 800;
  margin: 0 0 12px;
  letter-spacing: -0.5px;
}

.brand-desc {
  font-size: 16px;
  opacity: 0.9;
  margin: 0;
  line-height: 1.6;
  max-width: 260px;
}

.brand-decoration .circle {
  position: absolute;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
  filter: blur(40px);
}

.c1 { width: 300px; height: 300px; top: -100px; left: -100px; opacity: 0.5; }
.c2 { width: 200px; height: 200px; bottom: -50px; right: -50px; opacity: 0.4; }

/* Right Side */
.login-right {
  flex: 1;
  padding: 60px;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.form-header {
  margin-bottom: 40px;
}

.form-header h3 {
  font-size: 28px;
  color: #111827;
  margin: 0 0 12px;
  font-weight: 700;
  letter-spacing: -0.5px;
}

.form-header p {
  color: #6b7280;
  font-size: 15px;
  margin: 0;
}

.custom-input :deep(.el-input__wrapper) {
  background-color: #f9fafb;
  box-shadow: none !important;
  border: 1px solid #e5e7eb;
  padding: 8px 12px;
  border-radius: 8px;
  transition: all 0.2s ease;
}

.custom-input :deep(.el-input__wrapper:hover) {
  border-color: #d1d5db;
  background-color: #fff;
}

.custom-input :deep(.el-input__wrapper.is-focus) {
  border-color: #3b82f6;
  background-color: #fff;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1) !important;
}

.custom-input :deep(.el-input__inner) {
  height: 28px;
  color: #1f2937;
  font-weight: 500;
}

.form-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
  margin-top: 8px;
}

.submit-btn {
  width: 100%;
  height: 48px;
  font-size: 16px;
  font-weight: 600;
  border-radius: 10px;
  background-color: #2563eb;
  border-color: #2563eb;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
  transition: all 0.2s ease;
}

.submit-btn:hover {
  background-color: #1d4ed8;
  border-color: #1d4ed8;
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
}

.submit-btn:active {
  transform: translateY(0);
}

@media (max-width: 960px) {
  .login-wrapper {
    width: 480px;
    height: auto;
    flex-direction: column;
  }
  .login-left {
    display: none;
  }
  .login-right {
    padding: 50px 40px;
  }
}
</style>
