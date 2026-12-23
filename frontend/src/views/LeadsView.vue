<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, ApiError } from '../api'
import LeadCard from '../components/LeadCard.vue'
import LeadTags from '../components/LeadTags.vue'
import { age } from '../format'
import { t } from '../i18n'
import { user } from '../session'
import { SOURCES, STATUSES, TYPES, URGENCIES, type LeadPage } from '../types'

const route = useRoute()
const router = useRouter()
const page = ref<LeadPage | null>(null)
const error = ref('')
const search = ref(String(route.query.q ?? ''))

const FILTERS = { status: STATUSES, type: TYPES, urgency: URGENCIES, source: SOURCES } as const
type Filter = keyof typeof FILTERS
const names = Object.keys(FILTERS) as Filter[]

// Filters live in the address bar: a filtered list can be bookmarked and survives a reload.
const query = computed(() => {
  const params = new URLSearchParams()
  for (const name of [...names, 'q', 'page']) {
    const value = route.query[name]
    if (typeof value === 'string' && value !== '') params.set(name, value)
  }
  return params.toString()
})
const selected = computed(() => (route.params.id ? Number(route.params.id) : null))
const current = computed(() => Number(route.query.page ?? 1))

function setFilter(name: string, value: string) {
  const next = { ...route.query, [name]: value || undefined }
  if (name !== 'page') delete next.page
  router.replace({ query: next })
}

let latest = 0
async function load() {
  const request = ++latest
  try {
    const result = await api.get<LeadPage>(`/panel/leads?${query.value}`)
    // A slow answer to an old filter must not replace a newer one.
    if (request !== latest) return
    page.value = result
    error.value = ''
  } catch (e) {
    if (request !== latest) return
    if (e instanceof ApiError && e.status === 401) {
      user.value = null
      await router.push('/login')
      return
    }
    error.value = t(e instanceof ApiError && e.status === 0 ? 'network' : 'failed')
  }
}

watch(query, load, { immediate: true })
const refresh = setInterval(() => document.hidden || load(), 5000)

let typing: ReturnType<typeof setTimeout> | undefined
watch(search, (text) => {
  clearTimeout(typing)
  typing = setTimeout(() => setFilter('q', text.trim()), 300)
})

onUnmounted(() => {
  clearInterval(refresh)
  clearTimeout(typing)
})

function reset() {
  search.value = ''
  router.replace({ query: {} })
}
</script>

<template>
  <main class="leads" :class="{ 'has-card': selected }">
    <section class="list" :aria-label="t('leads')">
      <div class="filters">
        <input v-model="search" type="search" :placeholder="t('search')" :aria-label="t('search')" />
        <label v-for="name in names" :key="name">
          <span>{{ t(name) }}</span>
          <select :value="route.query[name] ?? ''" @change="setFilter(name, ($event.target as HTMLSelectElement).value)">
            <option value="">{{ t('all') }}</option>
            <option v-for="value in FILTERS[name]" :key="value" :value="value">
              {{ t(`${name}.${value}` as Parameters<typeof t>[0]) }}
            </option>
          </select>
        </label>
      </div>

      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <p v-if="!page" class="muted pad">{{ t('loading') }}</p>
      <template v-else>
        <p class="count muted">
          {{ t('found', { n: page.total }) }}
          <button v-if="query" class="link" @click="reset">{{ t('reset') }}</button>
        </p>
        <p v-if="!page.data.length" class="pad">{{ t('empty') }}</p>
        <ul class="rows">
          <li v-for="lead in page.data" :key="lead.id">
            <RouterLink
              :to="{ name: 'leads', params: { id: lead.id }, query: route.query }"
              :class="{ active: lead.id === selected }"
            >
              <span class="row-head">
                <b>{{ lead.sender_name ?? lead.sender_email ?? `#${lead.id}` }}</b>
                <span class="muted">{{ t(`source.${lead.source}`) }}, {{ age(lead.received_at) }}</span>
              </span>
              <span class="summary">{{ lead.summary }}</span>
              <LeadTags :lead="lead" />
            </RouterLink>
          </li>
        </ul>
        <div v-if="page.pages > 1" class="pager">
          <button :disabled="current <= 1" @click="setFilter('page', String(current - 1))">{{ t('prev') }}</button>
          <span class="muted">{{ t('page', { n: current, m: page.pages }) }}</span>
          <button :disabled="current >= page.pages" @click="setFilter('page', String(current + 1))">{{ t('next') }}</button>
        </div>
      </template>
    </section>

    <section class="card">
      <LeadCard v-if="selected" :id="selected" :key="selected" @changed="load" />
      <p v-else class="muted pad">{{ t('choose') }}</p>
    </section>
  </main>
</template>
