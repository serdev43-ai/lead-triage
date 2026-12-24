<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, ApiError } from '../api'
import { t } from '../i18n'
import { user } from '../session'
import type { User } from '../types'

const route = useRoute()
const router = useRouter()
// Default credentials from .env.example, useful only on a local demo installation.
const isLocal = import.meta.env.MODE === 'demo' || ['localhost', '127.0.0.1'].includes(location.hostname)
const email = ref(isLocal ? 'manager@example.test' : '')
const password = ref(isLocal ? 'demo-password' : '')
const error = ref('')
const busy = ref(false)

async function submit() {
  busy.value = true
  error.value = ''
  try {
    user.value = await api.post<User>('/panel/login', { email: email.value, password: password.value })
    const next = String(route.query.next ?? '/leads')
    await router.push(next.startsWith('/') && !next.startsWith('//') ? next : '/leads')
  } catch (e) {
    error.value = e instanceof ApiError && e.status > 0 ? e.fields.email || e.message : t('network')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <main class="narrow">
    <h1>{{ t('loginTitle') }}</h1>
    <form class="stack" @submit.prevent="submit">
      <label>{{ t('email') }}<input v-model="email" type="email" autocomplete="username" required /></label>
      <label>{{ t('password') }}<input v-model="password" type="password" autocomplete="current-password" required /></label>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <button class="primary" :disabled="busy">{{ t('login') }}</button>
      <p v-if="isLocal" class="muted">{{ t('loginHint') }}</p>
    </form>
  </main>
</template>
