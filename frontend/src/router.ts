import { createRouter, createWebHistory } from 'vue-router'
import { restoreSession, user } from './session'
import ContactView from './views/ContactView.vue'
import DemoView from './views/DemoView.vue'
import LeadsView from './views/LeadsView.vue'
import LoginView from './views/LoginView.vue'
import StatsView from './views/StatsView.vue'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/leads' },
    { path: '/contact', component: ContactView, meta: { public: true } },
    { path: '/login', component: LoginView, meta: { public: true } },
    { path: '/leads/:id(\\d+)?', name: 'leads', component: LeadsView },
    { path: '/stats', component: StatsView },
    { path: '/demo', component: DemoView },
    { path: '/:rest(.*)', redirect: '/leads' },
  ],
})

router.beforeEach(async (to) => {
  if (to.meta.public) return true
  await restoreSession().catch(() => undefined)
  return user.value ? true : { path: '/login', query: { next: to.fullPath } }
})
