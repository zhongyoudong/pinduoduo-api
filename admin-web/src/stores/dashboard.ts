import { defineStore } from 'pinia'
import request from '@/utils/request'

export const useDashboardStore = defineStore('dashboard', {
  state: () => ({
    stats: {
      pdd_online: 0,
      pdd_unline: 0,
      pdd_newtoken: 0,
      pdd_discount: 0,
      pdd_invoke: 0,
      pdd_notdead: 0,
      pdd_sendr_text: 0,
      pdd_sendr_pic: 0
    },
    dailyScanStats: {
      scan_count: 0,
      scan_unline: 0,
      scan_update: 0,
      wait_scan_count: 0
    }
  }),
  actions: {
    async fetchStats() {
      // API call to /api/admin/token/statis
      const res: any = await request.get('/admin/token/statis')
      // Based on API response: { code: 200, data: { ... } }
      if (res && res.data) {
        this.stats = res.data
      }
      return res
    },
    async fetchDailyScanStats() {
      // Request to /api/auto/scan/statis which is now standardized
      const res: any = await request.get('/auto/scan/statis')
      if (res) {
        // The API returns fields directly in the object (after our fix, it also has code=0)
        // Axios interceptor returns res.data or res depending on structure.
        // Let's assume request.ts returns response.data
        // The PHP returns { scan_count: ..., code: 0 }
        // So we can map it directly.
        this.dailyScanStats = {
            scan_count: Number(res.scan_count) || 0,
            scan_unline: Number(res.scan_unline) || 0,
            scan_update: Number(res.scan_update) || 0,
            wait_scan_count: Number(res.wait_scan_count) || 0
        }
      }
      return res
    }
  }
})
