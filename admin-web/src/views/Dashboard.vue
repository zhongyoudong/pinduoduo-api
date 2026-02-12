<template>
  <div class="dashboard-container">
    <div class="header-section">
      <h2>控制台</h2>
      <p class="subtitle">欢迎回来，查看系统概况</p>
    </div>

    <!-- 当日扫描统计 -->
    <el-card class="scan-status-card mb-20" shadow="hover">
      <template #header>
        <div class="card-header">
          <span>当日扫描统计</span>
          <el-tag type="primary" effect="plain">{{ new Date().toLocaleDateString() }}</el-tag>
        </div>
      </template>
      <div class="daily-scan-grid">
        <div class="daily-item">
          <div class="label">今日扫描总量</div>
          <div class="value primary">{{ dashboardStore.dailyScanStats.scan_count }}</div>
        </div>
        <div class="daily-item">
          <div class="label">发现掉线</div>
          <div class="value danger">{{ dashboardStore.dailyScanStats.scan_unline }}</div>
        </div>
        <div class="daily-item">
          <div class="label">更新成功</div>
          <div class="value success">{{ dashboardStore.dailyScanStats.scan_update }}</div>
        </div>
        <div class="daily-item">
          <div class="label">待扫描堆积</div>
          <div class="value warning">{{ dashboardStore.dailyScanStats.wait_scan_count }}</div>
        </div>
      </div>
    </el-card>

    <el-row :gutter="20" class="stat-cards">
      <!-- 正常在线 -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card online">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><SuccessFilled /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">正常在线</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_online }}</div>
            </div>
          </div>
        </el-card>
      </el-col>

      <!-- 离线/失效 -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card offline">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><CircleCloseFilled /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">离线/失效</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_unline }}</div>
            </div>
          </div>
        </el-card>
      </el-col>

      <!-- 存活小号 -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card notdead">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><UserFilled /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">存活小号</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_notdead }}</div>
            </div>
          </div>
        </el-card>
      </el-col>

      <!-- 新增小号 (3天内) -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card newtoken">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><Plus /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">新增小号(3日)</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_newtoken }}</div>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="stat-cards mt-20">
      <!-- 总优惠额度 -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card discount">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><Money /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">总优惠额度</div>
              <div class="stat-value">¥{{ dashboardStore.stats.pdd_discount }}</div>
            </div>
          </div>
        </el-card>
      </el-col>

      <!-- 调用次数 -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card invoke">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><DataAnalysis /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">调用次数</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_invoke }}</div>
            </div>
          </div>
        </el-card>
      </el-col>

      <!-- 发送文本 -->
      <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card sendr">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><ChatDotSquare /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">发送文本</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_sendr_text }}</div>
            </div>
          </div>
        </el-card>
      </el-col>

       <!-- 发送图片 -->
       <el-col :xs="24" :sm="12" :md="6" :lg="6">
        <el-card shadow="hover" class="stat-card picture">
          <div class="card-content">
            <div class="stat-icon-wrapper">
              <el-icon><Picture /></el-icon>
            </div>
            <div class="stat-info">
              <div class="stat-label">发送图片</div>
              <div class="stat-value">{{ dashboardStore.stats.pdd_sendr_pic }}</div>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useDashboardStore } from '@/stores/dashboard'
import { 
  SuccessFilled, 
  CircleCloseFilled, 
  UserFilled, 
  Plus, 
  Money, 
  DataAnalysis,
  ChatDotSquare,
  Picture
} from '@element-plus/icons-vue'

const dashboardStore = useDashboardStore()
let timer: any = null

onMounted(() => {
    dashboardStore.fetchStats()
    dashboardStore.fetchDailyScanStats()
    
    // Refresh scan status every 5 seconds
    timer = setInterval(() => {
      dashboardStore.fetchDailyScanStats()
    }, 5000)
  })

import { onUnmounted } from 'vue'
onUnmounted(() => {
  if (timer) clearInterval(timer)
})
</script>

<style scoped>
.dashboard-container {
  padding: 10px;
}

.mb-20 {
  margin-bottom: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.scan-content {
  display: flex;
  gap: 20px;
}

.scan-metric {
  min-width: 200px;
  background: #f8fafc;
  padding: 20px;
  border-radius: 8px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
}

.scan-metric .label {
  color: #64748b;
  font-size: 14px;
  margin-bottom: 8px;
}

.scan-metric .value {
  font-size: 32px;
  font-weight: bold;
  color: #0ea5e9;
}

.scan-metric .unit {
  font-size: 14px;
  color: #64748b;
  font-weight: normal;
}

.scan-list {
  flex: 1;
}

.list-title {
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 10px;
  color: #334155;
}

.daily-scan-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
  text-align: center;
}

.daily-item {
  background: #f8fafc;
  padding: 20px;
  border-radius: 8px;
}

.daily-item .label {
  color: #64748b;
  font-size: 14px;
  margin-bottom: 8px;
}

.daily-item .value {
  font-size: 24px;
  font-weight: bold;
}

.daily-item .value.primary { color: #0ea5e9; }
.daily-item .value.danger { color: #ef4444; }
.daily-item .value.success { color: #22c55e; }
.daily-item .value.warning { color: #f59e0b; }

.header-section {
  margin-bottom: 24px;
}

.header-section h2 {
  font-size: 24px;
  font-weight: 700;
  color: #1f2937;
  margin: 0 0 8px 0;
}

.subtitle {
  color: #6b7280;
  font-size: 14px;
}

.mt-20 {
  margin-top: 20px;
}

.stat-card {
  border: none;
  border-radius: 12px;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  overflow: hidden;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

.card-content {
  display: flex;
  align-items: center;
  padding: 10px;
}

.stat-icon-wrapper {
  width: 56px;
  height: 56px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 16px;
  font-size: 28px;
}

.stat-info {
  flex: 1;
}

.stat-label {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 4px;
}

.stat-value {
  font-size: 24px;
  font-weight: 700;
  color: #111827;
}

/* Card Specific Styles */
.online .stat-icon-wrapper {
  background-color: #ecfdf5;
  color: #10b981;
}

.offline .stat-icon-wrapper {
  background-color: #fef2f2;
  color: #ef4444;
}

.notdead .stat-icon-wrapper {
  background-color: #eff6ff;
  color: #3b82f6;
}

.newtoken .stat-icon-wrapper {
  background-color: #f5f3ff;
  color: #8b5cf6;
}

.discount .stat-icon-wrapper {
  background-color: #fffbeb;
  color: #f59e0b;
}

.invoke .stat-icon-wrapper {
  background-color: #ecfeff;
  color: #06b6d4;
}

.sendr .stat-icon-wrapper {
  background-color: #f0fdf4;
  color: #22c55e;
}

.picture .stat-icon-wrapper {
  background-color: #fff1f2;
  color: #f43f5e;
}
</style>
