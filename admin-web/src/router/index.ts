import { createRouter, createWebHistory } from 'vue-router'
import Login from '@/views/Login.vue'
import Layout from '@/views/Layout.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'Login',
      component: Login,
      meta: { title: '登录' }
    },
    {
      path: '/',
      component: Layout,
      redirect: '/dashboard',
      children: [
        {
          path: 'dashboard',
          name: 'Dashboard',
          component: () => import('@/views/Dashboard.vue'),
          meta: { title: '控制台', requiresAuth: true }
        },
        {
          path: 'account/list',
          name: 'AccountList',
          component: () => import('@/views/account/List.vue'),
          meta: { title: '账号列表', requiresAuth: true }
        },
        {
          path: 'account/coupon',
          name: 'CouponList',
          component: () => import('@/views/account/CouponList.vue'),
          meta: { title: '优惠券排行榜', requiresAuth: true }
        },
        {
          path: 'account/coupon/stats',
          name: 'CouponStats',
          component: () => import('@/views/account/CouponStats.vue'),
          meta: { title: '优惠券统计', requiresAuth: true }
        }
      ]
    }
  ]
})

router.beforeEach((to, _from, next) => {
  const isAuthenticated = localStorage.getItem('isLoggedIn') === 'true'
  
  if (to.meta.requiresAuth && !isAuthenticated) {
    next('/login')
  } else {
    next()
  }
})

export default router
