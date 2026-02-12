<template>
  <div class="coupon-stats-container">
    <div class="header-actions mb-20">
      <div class="left-panel">
        <h2>优惠券统计报表</h2>
      </div>
      <div class="right-panel">
        <el-radio-group v-model="timeRange" @change="fetchData">
          <el-radio-button label="7">近7天</el-radio-button>
          <el-radio-button label="30">近30天</el-radio-button>
          <el-radio-button label="90">近90天</el-radio-button>
        </el-radio-group>
        <el-button class="ml-10" @click="$router.back()">返回列表</el-button>
      </div>
    </div>

    <el-row :gutter="20" class="mb-20">
      <el-col :span="24">
        <el-card shadow="hover">
          <template #header>
            <div class="card-header">
              <span>新增/使用 数量统计</span>
            </div>
          </template>
          <div ref="countChartRef" class="chart-container"></div>
        </el-card>
      </el-col>
    </el-row>

    <el-row :gutter="20">
      <el-col :span="24">
        <el-card shadow="hover">
          <template #header>
            <div class="card-header">
              <span>新增/使用 金额统计</span>
            </div>
          </template>
          <div ref="amountChartRef" class="chart-container"></div>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, nextTick, onUnmounted } from 'vue'
import * as echarts from 'echarts'
import request from '@/utils/request'

const timeRange = ref('7')
const countChartRef = ref<HTMLElement | null>(null)
const amountChartRef = ref<HTMLElement | null>(null)
let countChart: echarts.ECharts | null = null
let amountChart: echarts.ECharts | null = null

const fetchData = async () => {
  try {
    const res = await request.get('/token/coupon/statis', {
      params: { days: timeRange.value }
    })
    
    if (res.data) {
      updateCharts(res.data)
    }
  } catch (error) {
    console.error('Failed to fetch stats:', error)
  }
}

const updateCharts = (data: any[]) => {
  const dates = data.map(item => item.date)
  const addedCounts = data.map(item => item.added_count)
  const usedCounts = data.map(item => item.used_count)
  const addedAmounts = data.map(item => item.added_amount)
  const usedAmounts = data.map(item => item.used_amount)

  if (countChart) {
    countChart.setOption({
      tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'shadow' }
      },
      legend: {
        data: ['新增数量', '使用数量']
      },
      grid: {
        left: '3%',
        right: '4%',
        bottom: '3%',
        containLabel: true
      },
      xAxis: {
        type: 'category',
        data: dates
      },
      yAxis: {
        type: 'value'
      },
      series: [
        {
          name: '新增数量',
          type: 'bar',
          data: addedCounts,
          itemStyle: { color: '#67C23A' }
        },
        {
          name: '使用数量',
          type: 'bar',
          data: usedCounts,
          itemStyle: { color: '#F56C6C' }
        }
      ]
    })
  }

  if (amountChart) {
    amountChart.setOption({
      tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'shadow' }
      },
      legend: {
        data: ['新增金额', '使用金额']
      },
      grid: {
        left: '3%',
        right: '4%',
        bottom: '3%',
        containLabel: true
      },
      xAxis: {
        type: 'category',
        data: dates
      },
      yAxis: {
        type: 'value',
        axisLabel: {
            formatter: '¥{value}'
        }
      },
      series: [
        {
          name: '新增金额',
          type: 'line',
          data: addedAmounts,
          smooth: true,
          itemStyle: { color: '#67C23A' },
          areaStyle: { opacity: 0.1 }
        },
        {
          name: '使用金额',
          type: 'line',
          data: usedAmounts,
          smooth: true,
          itemStyle: { color: '#F56C6C' },
          areaStyle: { opacity: 0.1 }
        }
      ]
    })
  }
}

const initCharts = () => {
  if (countChartRef.value) {
    countChart = echarts.init(countChartRef.value)
  }
  if (amountChartRef.value) {
    amountChart = echarts.init(amountChartRef.value)
  }
}

const handleResize = () => {
  countChart?.resize()
  amountChart?.resize()
}

onMounted(() => {
  nextTick(() => {
    initCharts()
    fetchData()
    window.addEventListener('resize', handleResize)
  })
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
  countChart?.dispose()
  amountChart?.dispose()
})
</script>

<style scoped>
.coupon-stats-container {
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

.ml-10 {
  margin-left: 10px;
}

.chart-container {
  height: 350px;
  width: 100%;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: bold;
}
</style>