<script setup lang="ts">
import { computed, ref } from 'vue'
import { api } from '../api'
import { duration, weekday } from '../format'
import { t } from '../i18n'
import { SOURCES, TYPES, type Stats } from '../types'

const stats = ref<Stats | null>(null)
const error = ref('')
api.get<Stats>('/panel/stats').then(
  (value) => (stats.value = value),
  () => (error.value = t('failed')),
)

const peak = computed(() => Math.max(1, ...(stats.value?.per_day.map((day) => day.leads + day.spam) ?? [])))
const minutes = (value: number | null) => (value === null ? t('noData') : duration(value))

const breakdowns = computed(() => {
  if (!stats.value) return []
  const { by_type, by_source } = stats.value
  const groups = [
    { title: t('byType'), rows: TYPES.map((v) => ({ label: t(`type.${v}`), value: by_type[v] ?? 0 })) },
    { title: t('bySource'), rows: SOURCES.map((v) => ({ label: t(`source.${v}`), value: by_source[v] ?? 0 })) },
  ]
  // One scale for both groups, so bars of equal length mean equal numbers.
  const max = Math.max(1, ...groups.flatMap((group) => group.rows.map((row) => row.value)))
  return groups.map((group) => ({ ...group, max }))
})
</script>

<template>
  <main class="stats">
    <h1>{{ t('weekTitle') }}</h1>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-else-if="!stats" class="muted">{{ t('loading') }}</p>
    <template v-else>
      <dl class="figures">
        <div>
          <dt>{{ t('reaction') }}</dt>
          <dd>{{ minutes(stats.reaction_minutes) }}</dd>
          <dd class="muted">{{ t('before', { n: minutes(stats.previous_reaction_minutes) }) }}</dd>
        </div>
        <div>
          <dt>{{ t('total') }}</dt>
          <dd>{{ stats.total }}</dd>
          <dd class="muted">{{ t('before', { n: stats.previous_total }) }}</dd>
        </div>
        <div>
          <dt>{{ t('waiting') }}</dt>
          <dd>{{ stats.waiting }}</dd>
        </div>
        <div>
          <dt>{{ t('spamShare') }}</dt>
          <dd>{{ stats.spam }}</dd>
        </div>
      </dl>

      <section>
        <h2>{{ t('perDay') }}</h2>
        <p class="legend"><span class="key leads-fill" />{{ t('useful') }}<span class="key spam-fill" />{{ t('spam') }}</p>
        <div class="columns">
          <div v-for="day in stats.per_day" :key="day.date" class="column" tabindex="0">
            <span class="cap">{{ day.leads + day.spam }}</span>
            <span class="stack-bar" :style="{ height: `${((day.leads + day.spam) / peak) * 180}px` }">
              <i v-if="day.spam" class="spam-fill" :style="{ flexGrow: day.spam }" />
              <i v-if="day.leads" class="leads-fill" :style="{ flexGrow: day.leads }" />
            </span>
            <span class="muted">{{ weekday(day.date) }}</span>
            <span class="tip" role="tooltip">{{ t('useful') }}: {{ day.leads }}<br />{{ t('spam') }}: {{ day.spam }}</span>
          </div>
        </div>
        <details>
          <summary>{{ t('asTable') }}</summary>
          <table>
            <thead><tr><th>{{ t('day') }}</th><th>{{ t('useful') }}</th><th>{{ t('spam') }}</th></tr></thead>
            <tbody>
              <tr v-for="day in stats.per_day" :key="day.date"><td>{{ weekday(day.date) }}</td><td>{{ day.leads }}</td><td>{{ day.spam }}</td></tr>
            </tbody>
          </table>
        </details>
      </section>

      <div class="pair">
        <section v-for="group in breakdowns" :key="group.title">
          <h2>{{ group.title }}</h2>
          <div v-for="row in group.rows" :key="row.label" class="bar">
            <span>{{ row.label }}</span>
            <span class="track"><i class="leads-fill" :style="{ width: `${(row.value / group.max) * 100}%` }" /><b>{{ row.value }}</b></span>
          </div>
        </section>
      </div>
    </template>
  </main>
</template>
