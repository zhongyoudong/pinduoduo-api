<template>
  <div class="coupon-list-container">
    <div class="header-actions mb-20">
      <div class="left-panel">
        <h2>优惠券排行榜</h2>
      </div>
      <div class="right-panel">
        <el-button type="primary" @click="$router.push('/account/coupon/stats')">查看统计图表</el-button>
        <el-button @click="refreshList">刷新</el-button>
      </div>
    </div>

    <!-- Statistics Card -->
    <el-card class="mb-20" shadow="hover">
      <div class="stat-wrapper">
        <div class="stat-item">
          <div class="label">当前总优惠券数量</div>
          <div class="value">{{ couponStore.total }}</div>
        </div>
        <div class="stat-item">
          <div class="label">累计总面额</div>
          <div class="value danger">¥{{ couponStore.totalCost.toFixed(2) }}</div>
        </div>
      </div>
      
      <!-- Face Value Distribution -->
      <div class="face-value-stats mt-20" v-if="couponStore.faceValueStats.length > 0">
        <div class="section-title">热门面额分布 (Top 5)</div>
        <div class="stats-grid">
          <div v-for="item in couponStore.faceValueStats" :key="item.cost" class="fv-item">
            <div class="fv-cost">¥{{ item.cost }}</div>
            <div class="fv-count">{{ item.count }} 张</div>
          </div>
        </div>
      </div>
    </el-card>

    <el-card shadow="never">
      <el-table 
        v-loading="couponStore.loading"
        :data="couponStore.list" 
        style="width: 100%" 
        border
        stripe
      >
        <el-table-column type="index" label="排名" width="80" align="center">
          <template #default="scope">
            <div class="rank-badge" :class="'rank-' + (scope.$index + 1 + (currentPage - 1) * pageSize)">
              {{ scope.$index + 1 + (currentPage - 1) * pageSize }}
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="id" label="ID" width="100" align="center" />
        <el-table-column prop="pdd_uid" label="UID" />
        <el-table-column prop="cost" label="面额" width="150" align="center">
             <template #default="scope">
                <span class="cost-value">¥{{ scope.row.cost }}</span>
             </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="120" align="center">
             <template #default="scope">
                <el-tag v-if="scope.row.status == '0'" type="success">未使用</el-tag>
                <el-tag v-else-if="scope.row.status == '1'" type="warning">使用中</el-tag>
                <el-tag v-else type="info">已使用</el-tag>
             </template>
        </el-table-column>
      </el-table>

      <div class="pagination-container">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[20, 50, 100]"
          layout="total, sizes, prev, pager, next, jumper"
          :total="couponStore.total"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useCouponStore } from '@/stores/coupon'

const couponStore = useCouponStore()

const currentPage = ref(1)
const pageSize = ref(20)

const refreshList = () => {
  couponStore.fetchList({ page: currentPage.value, limit: pageSize.value })
}

const handleSizeChange = (val: number) => {
  pageSize.value = val
  refreshList()
}

const handleCurrentChange = (val: number) => {
  currentPage.value = val
  refreshList()
}

onMounted(() => {
  refreshList()
})
</script>

<style scoped>
.coupon-list-container {
  padding: 10px;
}

.header-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.mb-20 {
  margin-bottom: 20px;
}

.mt-20 {
  margin-top: 20px;
  padding-top: 20px;
  border-top: 1px solid #ebeef5;
}

.stat-wrapper {
  display: flex;
  gap: 60px;
}

.section-title {
  font-size: 14px;
  font-weight: 600;
  color: #606266;
  margin-bottom: 12px;
}

.stats-grid {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.fv-item {
  background: #fdf6ec;
  border: 1px solid #faecd8;
  border-radius: 4px;
  padding: 8px 16px;
  text-align: center;
  min-width: 100px;
}

.fv-cost {
  color: #e6a23c;
  font-weight: bold;
  font-size: 16px;
}

.fv-count {
  color: #909399;
  font-size: 12px;
  margin-top: 4px;
}

.stat-item .label {
  font-size: 14px;
  color: #909399;
  margin-bottom: 8px;
}

.stat-item .value {
  font-size: 24px;
  font-weight: bold;
  color: #303133;
}

.stat-item .value.danger {
  color: #f56c6c;
}

.cost-value {
  color: #f56c6c;
  font-weight: bold;
  font-size: 16px;
}

.pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}

.rank-badge {
  display: inline-block;
  width: 24px;
  height: 24px;
  line-height: 24px;
  text-align: center;
  border-radius: 50%;
  background-color: #f0f2f5;
  color: #909399;
  font-weight: bold;
  font-size: 12px;
}

.rank-1 {
  background-color: #f56c6c;
  color: white;
}

.rank-2 {
  background-color: #e6a23c;
  color: white;
}

.rank-3 {
  background-color: #409eff;
  color: white;
}
</style>
