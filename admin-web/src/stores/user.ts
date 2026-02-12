import { defineStore } from 'pinia'
import request from '@/utils/request'

export const useUserStore = defineStore('user', {
  state: () => ({
    userInfo: null as any,
    isLoggedIn: false
  }),
  actions: {
    async login(loginForm: any) {
      // Using params to ensure $_REQUEST picks it up easily without body parsing issues
      // $_REQUEST in PHP populates from $_GET, $_POST, $_COOKIE.
      const res = await request.post('/admin/login', null, {
        params: {
          user: loginForm.username,
          pass: loginForm.password
        }
      })
      
      this.userInfo = res.data
      this.isLoggedIn = true
      return res
    },
    logout() {
        this.userInfo = null
        this.isLoggedIn = false
        // Ideally call backend logout API if exists
    }
  }
})
