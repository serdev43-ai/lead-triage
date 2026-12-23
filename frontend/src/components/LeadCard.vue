<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue'
import { api, ApiError } from '../api'
import { dateTime } from '../format'
import { t, type Key } from '../i18n'
import { TYPES, URGENCIES, type Lead } from '../types'
import LeadTags from './LeadTags.vue'

const props = defineProps<{ id: number }>()
const emit = defineEmits<{ changed: [] }>()

const lead = ref<Lead | null>(null)
const notice = ref('')
const busy = ref(false)
const type = ref('')
const urgency = ref('')

const canPickUp = computed(() => !!lead.value && ['open', 'snoozed', 'needs_review'].includes(lead.value.status))
const canCorrect = computed(() => canPickUp.value || lead.value?.status === 'spam')

function show(value: Lead) {
  lead.value = value
  type.value ||= value.type ?? 'sales'
  urgency.value ||= value.urgency ?? 'normal'
}

async function load() {
  try {
    show(await api.get<Lead>(`/panel/leads/${props.id}`))
  } catch (e) {
    notice.value = t(e instanceof ApiError && e.status === 0 ? 'network' : 'failed')
  }
}

async function act(action: string, body = {}) {
  busy.value = true
  notice.value = ''
  try {
    show(await api.post<Lead>(`/panel/leads/${props.id}/${action}`, body))
    emit('changed')
  } catch (e) {
    if (e instanceof ApiError && e.status === 409) {
      await load()
      emit('changed')
      notice.value = t('conflict')
    } else {
      notice.value = t(e instanceof ApiError && e.status === 0 ? 'network' : 'failed')
    }
  } finally {
    busy.value = false
  }
}

load()
// Delivery statuses change shortly after the lead arrives.
const refresh = setInterval(() => document.hidden || busy.value || load(), 5000)
onUnmounted(() => clearInterval(refresh))
</script>

<template>
  <RouterLink class="back" :to="{ name: 'leads', params: { id: '' }, query: $route.query }">← {{ t('back') }}</RouterLink>
  <p v-if="notice" class="error" role="alert">{{ notice }}</p>
  <p v-if="!lead && !notice" class="muted">{{ t('loading') }}</p>
  <article v-if="lead">
    <LeadTags :lead="lead" />
    <h1>{{ lead.summary ?? lead.subject ?? `#${lead.id}` }}</h1>
    <p class="muted">
      #{{ lead.id }}, {{ t(`source.${lead.source}`) }}, {{ dateTime(lead.received_at) }}
      <template v-if="lead.taken_by">. {{ t('takenBy', { n: lead.taken_by }) }}</template>
      <template v-if="lead.snoozed_until">. {{ t('until', { n: dateTime(lead.snoozed_until) }) }}</template>
    </p>
    <p v-if="lead.review_reason" class="note">{{ t('reason', { n: lead.review_reason }) }}</p>
    <p v-if="lead.is_automated" class="note">{{ t('automated') }}</p>

    <div v-if="canPickUp || lead.status === 'taken'" class="actions">
      <template v-if="canPickUp">
        <button class="primary" :disabled="busy" @click="act('take')">{{ t('take') }}</button>
        <button :disabled="busy" @click="act('snooze')">{{ t('snooze') }}</button>
      </template>
      <button v-else class="primary" :disabled="busy" @click="act('close')">{{ t('close') }}</button>
    </div>

    <h2>{{ t('original') }}</h2>
    <p v-if="lead.subject"><b>{{ lead.subject }}</b></p>
    <p class="body">{{ lead.body }}</p>

    <template v-if="lead.contacts">
      <h2>{{ t('contacts') }}</h2>
      <dl>
        <template v-for="field in ['name', 'email', 'phone', 'company'] as const" :key="field">
          <dt>{{ t(field) }}</dt>
          <dd :class="{ muted: !lead.contacts[field] }">{{ lead.contacts[field] ?? t('none') }}</dd>
        </template>
      </dl>
    </template>

    <h2>{{ t('messages') }}</h2>
    <p v-if="!lead.messages.length" class="muted">{{ t('noMessages') }}</p>
    <details v-for="message in lead.messages" :key="message.id" class="message">
      <summary>
        {{ t(`purpose.${message.purpose}`) }} ({{ t(`source.${message.channel}`) }})
        <span class="tag" :class="`m-${message.status}`">{{ t(`message.${message.status}`) }}</span>
      </summary>
      <p class="muted">{{ t('to', { n: message.recipient ?? t('managerChat') }) }}</p>
      <p class="body">{{ message.body }}</p>
      <p v-if="message.error" class="error">{{ message.error }}</p>
    </details>

    <template v-if="canCorrect">
      <h2>{{ t('correct') }}</h2>
      <form class="inline" @submit.prevent="act('classify', { type, urgency })">
        <label>{{ t('type') }}
          <select v-model="type"><option v-for="v in TYPES" :key="v" :value="v">{{ t(`type.${v}`) }}</option></select>
        </label>
        <label>{{ t('urgency') }}
          <select v-model="urgency"><option v-for="v in URGENCIES" :key="v" :value="v">{{ t(`urgency.${v}`) }}</option></select>
        </label>
        <button :disabled="busy">{{ t('save') }}</button>
      </form>
    </template>

    <h2>{{ t('history') }}</h2>
    <ol class="history">
      <li v-for="event in lead.events" :key="event.id">
        <time class="muted">{{ dateTime(event.created_at) }}</time>
        {{ t(`event.${event.name}` as Key) }}<template v-if="event.actor !== 'system'">, {{ event.actor }}</template>
      </li>
    </ol>
    <p v-if="lead.classified_by" class="muted">{{ t('by', { n: lead.classified_by, m: lead.classification_attempts }) }}</p>
  </article>
</template>
