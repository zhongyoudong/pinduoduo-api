import { defineStore } from 'pinia'
import request from '@/utils/request'

export const useAccountStore = defineStore('account', {
  state: () => ({
    list: [] as any[],
    total: 0,
    loading: false,
    exportStatis: {
      export_num: 0,
      discount_num_not: 0,
      use_num: 0,
      discount_num: 0
    }
  }),
  actions: {
    async fetchList(params: { page: number; limit: number; sort_field?: string; sort_order?: string; search_type?: string; search_value?: string }) {
      this.loading = true
      try {
        const res: any = await request.get('/token/online/list', { params })
        if (res && res.data) {
          this.list = res.data
          this.total = Number(res.count)
        }
      } finally {
        this.loading = false
      }
    },
    async fetchExportStatis() {
      const res: any = await request.get('/token/export/statis')
      if (res) {
        this.exportStatis = res
      }
    },
    // Export functions - returning URL for window.open or handling download
    getExportUrl(params: any) {
      const query = new URLSearchParams(params).toString()
      return `/api/token/export?${query}`
    },
    getEncryptedExportUrl(params: any) {
        const query = new URLSearchParams(params).toString()
        return `/api/token/export/encryption?${query}`
    },
    async fetchTokenDetail(id: number) {
      const res: any = await request.get('/admin/token/detail', { params: { id } })
      return res.data
    }
  }
})
