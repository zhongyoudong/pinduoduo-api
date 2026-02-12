import { defineStore } from 'pinia'
import request from '@/utils/request'

export const useCouponStore = defineStore('coupon', {
  state: () => ({
    list: [] as any[],
    total: 0,
    totalCost: 0,
    faceValueStats: [] as any[],
    loading: false
  }),
  actions: {
    async fetchList(params: { page: number; limit: number }) {
      this.loading = true
      try {
        const res: any = await request.get('/token/coupon/list', { params })
        if (res) {
          this.list = res.data
          this.total = Number(res.count)
          this.totalCost = Number(res.total_cost)
          this.faceValueStats = res.face_value_stats || []
        }
      } finally {
        this.loading = false
      }
    }
  }
})
