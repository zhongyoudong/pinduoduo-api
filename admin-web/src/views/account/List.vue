<template>
  <div class="account-list-container">
    <div class="header-actions mb-20">
      <div class="left-panel">
        <h2>在线账号列表</h2>
      </div>
      <div class="right-panel">
        <div class="search-box">
          <el-input 
            v-model="searchValue" 
            placeholder="请输入搜索内容" 
            class="input-with-select" 
            clearable 
            @clear="refreshList" 
            @keyup.enter="refreshList"
            style="width: 400px; margin-right: 15px;"
          >
            <template #prepend>
              <el-select v-model="searchType" placeholder="类型" style="width: 100px">
                <el-option label="ID" value="id" />
                <el-option label="UID" value="pdd_uid" />
              </el-select>
            </template>
            <template #append>
              <el-button :icon="Search" @click="refreshList" />
            </template>
          </el-input>
        </div>
        <el-button type="primary" @click="handleExportDialog">导出账号</el-button>
        <el-button type="success" @click="handleEncryptedExportDialog">高级加密导出</el-button>
        <el-button @click="refreshList">刷新</el-button>
      </div>
    </div>

    <!-- Export Statistics Card -->
    <el-card class="mb-20" shadow="hover">
      <el-descriptions title="导出统计概览" :column="4" border>
        <el-descriptions-item label="可导出数量">{{ accountStore.exportStatis.export_num }}</el-descriptions-item>
        <el-descriptions-item label="使用中数量">{{ accountStore.exportStatis.use_num }}</el-descriptions-item>
        <el-descriptions-item label="平台券(未占用)">{{ accountStore.exportStatis.discount_num }}</el-descriptions-item>
        <el-descriptions-item label="平台券(占用中)">{{ accountStore.exportStatis.discount_num_not }}</el-descriptions-item>
      </el-descriptions>
    </el-card>

    <el-card shadow="never">
      <el-table 
        v-loading="accountStore.loading"
        :data="accountStore.list" 
        style="width: 100%" 
        border
        @sort-change="handleSortChange"
      >
        <el-table-column prop="id" label="ID" width="80" align="center" sortable="custom" />
        <el-table-column prop="pdd_uid" label="UID" width="180" />
        <el-table-column prop="pdd_ua_type" label="类型" width="100" align="center">
             <template #default="scope">
                <el-tag :type="scope.row.pdd_ua_type === 'APP' ? 'success' : (scope.row.pdd_ua_type === 'WX' ? 'warning' : 'info')">{{ scope.row.pdd_ua_type || '未知' }}</el-tag>
             </template>
        </el-table-column>
        <el-table-column prop="import_time" label="导入时间" width="180" sortable="custom" />
        <el-table-column prop="update_time" label="更新时间" width="180" sortable="custom" />
        <el-table-column prop="expiration_time" label="过期时间" width="180" sortable="custom" />
        <el-table-column prop="discount" label="优惠券金额" width="120" align="center" sortable="custom">
             <template #default="scope">
                <el-tag v-if="scope.row.discount > 0" type="danger">¥{{ scope.row.discount / 100 }}</el-tag>
                <span v-else>-</span>
             </template>
        </el-table-column>
        <el-table-column label="操作" width="100" align="center" fixed="right">
          <template #default="scope">
            <el-button link type="primary" size="small" @click="handleCopy(scope.row.id)">复制</el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="pagination-container">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[20, 50, 100, 200]"
          layout="total, sizes, prev, pager, next, jumper"
          :total="accountStore.total"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>

    <!-- Normal Export Dialog -->
    <el-dialog v-model="exportVisible" title="导出账号" width="500px">
      <el-form :model="exportForm" label-width="120px">
        <el-form-item label="起始ID">
          <el-input v-model="exportForm.startId" placeholder="请输入起始ID" />
        </el-form-item>
        <el-form-item label="导出数量">
          <el-input-number v-model="exportForm.number" :min="1" :max="10000" />
        </el-form-item>
        <el-form-item label="账号类型">
            <el-select v-model="exportForm.pdd_ua_type" placeholder="请选择">
                <el-option label="全部" value="" />
                <el-option label="QQ" value="QQ" />
                <el-option label="微信" value="WX" />
                <el-option label="APP" value="APP" />
            </el-select>
        </el-form-item>
        <el-form-item label="避开优惠券">
           <el-switch v-model="exportForm.isAvoidCoupon" :active-value="1" :inactive-value="0" />
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="exportVisible = false">取消</el-button>
          <el-button type="primary" @click="handleExport">确认导出</el-button>
        </span>
      </template>
    </el-dialog>

    <!-- Encrypted Export Dialog -->
    <el-dialog v-model="encryptExportVisible" title="高级加密导出" width="500px">
      <el-form :model="encryptExportForm" label-width="120px">
        <el-form-item label="导出数量">
          <el-input-number v-model="encryptExportForm.number" :min="1" :max="10000" />
        </el-form-item>
        <el-form-item label="有效天数">
          <el-input-number v-model="encryptExportForm.day" :min="1" :max="30" />
        </el-form-item>
        <el-form-item label="是否加密">
           <el-switch v-model="encryptExportForm.isEncode" active-text="是" inactive-text="否" :active-value="1" :inactive-value="0" />
        </el-form-item>
        <el-form-item label="避开优惠券">
           <el-switch v-model="encryptExportForm.isAvoidCoupon" :active-value="1" :inactive-value="0" />
        </el-form-item>
         <el-form-item label="避开非系统号">
           <el-switch v-model="encryptExportForm.isAvoidNoSystem" :active-value="1" :inactive-value="0" />
        </el-form-item>
         <el-form-item label="仅可发文本">
           <el-switch v-model="encryptExportForm.isSendText" :active-value="1" :inactive-value="0" />
        </el-form-item>
         <el-form-item label="仅可发图片">
           <el-switch v-model="encryptExportForm.isSendPic" :active-value="1" :inactive-value="0" />
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="encryptExportVisible = false">取消</el-button>
          <el-button type="primary" @click="handleEncryptedExport">确认导出</el-button>
        </span>
      </template>
    </el-dialog>

  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useAccountStore } from '@/stores/account'
import { ElMessage } from 'element-plus'
import useClipboard from 'vue-clipboard3'
import { Search } from '@element-plus/icons-vue'

const { toClipboard } = useClipboard()
const accountStore = useAccountStore()

const currentPage = ref(1)
const pageSize = ref(20)
const sortField = ref('id')
const sortOrder = ref('desc')

// Search State
const searchType = ref('id')
const searchValue = ref('')

// Export State
const exportVisible = ref(false)
const exportForm = reactive({
    startId: '',
    number: 100,
    pdd_ua_type: '',
    isAvoidCoupon: 0
})

// Encrypted Export State
const encryptExportVisible = ref(false)
const encryptExportForm = reactive({
    number: 100,
    day: 1,
    isEncode: 0,
    isAvoidCoupon: 0,
    isAvoidNoSystem: 0,
    isSendText: 0,
    isSendPic: 0
})

const refreshList = () => {
  accountStore.fetchList({ 
    page: currentPage.value, 
    limit: pageSize.value,
    sort_field: sortField.value,
    sort_order: sortOrder.value,
    search_type: searchType.value,
    search_value: searchValue.value
  })
  accountStore.fetchExportStatis()
}

const handleSizeChange = (val: number) => {
  pageSize.value = val
  refreshList()
}

const handleCurrentChange = (val: number) => {
  currentPage.value = val
  refreshList()
}

const handleSortChange = ({ prop, order }: { prop: string, order: string }) => {
  sortField.value = prop
  sortOrder.value = order === 'ascending' ? 'asc' : 'desc'
  refreshList()
}

// Export Handlers
const handleExportDialog = () => {
    exportVisible.value = true
}

const handleExport = () => {
    const url = accountStore.getExportUrl(exportForm)
    window.open(url, '_blank')
    exportVisible.value = false
}

// Encrypted Export Handlers
const handleEncryptedExportDialog = () => {
    encryptExportVisible.value = true
}

const handleEncryptedExport = () => {
    const url = accountStore.getEncryptedExportUrl(encryptExportForm)
    window.open(url, '_blank')
    encryptExportVisible.value = false
}

const handleCopy = async (id: number) => {
  try {
    const detail = await accountStore.fetchTokenDetail(id)
    if (detail) {
      const text = `${detail.pdd_token}----${detail.pdd_uid}----${detail.pdd_ua}`
      await toClipboard(text)
      ElMessage.success('复制成功')
    }
  } catch (e) {
    ElMessage.error('复制失败')
  }
}

onMounted(() => {
  refreshList()
})
</script>

<style scoped>
.account-list-container {
  padding: 10px;
}

.header-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.right-panel {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mb-20 {
  margin-bottom: 20px;
}

.pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}
</style>
