import axios from 'axios'
import { ElMessage } from 'element-plus'

const service = axios.create({
  baseURL: '/api',
  timeout: 10000,
  withCredentials: true // Critical for PHP Session
})

service.interceptors.request.use(
  (config) => {
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

service.interceptors.response.use(
  (response) => {
    const res = response.data
    // Handle both 200 and 0 as success codes based on PHP code analysis
    if (res.code !== 200 && res.code !== 0) {
      const msg = res.msg || (typeof res.data === 'string' ? res.data : 'Unknown Error')
      ElMessage({
        message: msg,
        type: 'error',
        duration: 5 * 1000
      })
      return Promise.reject(new Error(msg))
    } else {
      return res
    }
  },
  (error) => {
    console.error('err' + error)
    ElMessage({
      message: error.message,
      type: 'error',
      duration: 5 * 1000
    })
    return Promise.reject(error)
  }
)

export default service
