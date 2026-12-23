<script setup lang="ts">
import { useRouter } from 'vue-router'
import { api } from './api'
import { locale, t } from './i18n'
import { user } from './session'

const router = useRouter()

async function logout() {
  await api.post('/panel/logout').catch(() => undefined)
  user.value = null
  await router.push('/login')
}
</script>

<template>
  <header class="top">
    <strong class="brand">Lead Triage</strong>
    <nav v-if="user && !$route.meta.public">
      <RouterLink to="/leads">{{ t('leads') }}</RouterLink>
      <RouterLink to="/stats">{{ t('stats') }}</RouterLink>
      <RouterLink v-if="user.demo_mode" to="/demo">{{ t('demo') }}</RouterLink>
    </nav>
    <div class="top-end">
      <button class="quiet" :lang="locale === 'en' ? 'uk' : 'en'" @click="locale = locale === 'en' ? 'uk' : 'en'">
        {{ locale === 'en' ? 'Українська' : 'English' }}
      </button>
      <button v-if="user && !$route.meta.public" class="quiet" @click="logout">{{ t('logout') }}</button>
    </div>
  </header>
  <RouterView />
</template>
