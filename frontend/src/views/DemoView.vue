<script setup lang="ts">
import { ref } from 'vue'
import { api, ApiError } from '../api'
import { t } from '../i18n'
import { SOURCES, type Source } from '../types'

const SAMPLES = [
  { name: 'Олена Коваль', text: 'Терміново! На сайті не працює оплата, ми втрачаємо замовлення. Мій телефон +380 50 000 00 02' },
  { name: 'Jonas Weber', text: 'Guten Tag, wir möchten eine neue Webseite für unsere Praxis. Können Sie uns ein Angebot schicken?' },
  { name: 'Emma Clarke', text: 'Hi, we are a branding agency looking for a development partner for joint projects. No rush.' },
  { name: 'SEO Expert', text: 'Buy 10,000 backlinks and get rank #1 on Google! Click here.' },
]

const channel = ref<Source>('telegram')
const name = ref(SAMPLES[0]!.name)
const message = ref(SAMPLES[0]!.text)
const result = ref('')
const error = ref('')
const busy = ref(false)

async function send() {
  busy.value = true
  result.value = error.value = ''
  try {
    if (channel.value === 'web') {
      await api.post('/leads', { id: crypto.randomUUID(), name: name.value, email: 'visitor@example.test', message: message.value })
    } else {
      await api.post(`/panel/demo/${channel.value}`, { name: name.value, message: message.value })
    }
    result.value = t(channel.value === 'email' ? 'sentEmail' : 'sent')
  } catch (e) {
    error.value = e instanceof ApiError && e.status > 0 ? e.message : t('network')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <main class="narrow wide">
    <h1>{{ t('demoTitle') }}</h1>
    <p>{{ t('demoText') }}</p>
    <form class="stack" @submit.prevent="send">
      <fieldset>
        <legend>{{ t('channel') }}</legend>
        <label v-for="value in SOURCES" :key="value" class="choice"><input v-model="channel" type="radio" :value="value" />{{ t(`source.${value}`) }}</label>
      </fieldset>
      <fieldset>
        <legend>{{ t('sample') }}</legend>
        <button v-for="sample in SAMPLES" :key="sample.name" type="button" @click="((name = sample.name), (message = sample.text))">{{ sample.name }}</button>
      </fieldset>
      <label>{{ t('yourName') }}<input v-model="name" required maxlength="60" /></label>
      <label>{{ t('message') }}<textarea v-model="message" rows="5" required minlength="5" maxlength="2000" /></label>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <p v-if="result" class="note" role="status">{{ result }} <RouterLink to="/leads">{{ t('openList') }}</RouterLink></p>
      <button class="primary" :disabled="busy">{{ t('send') }}</button>
    </form>
  </main>
</template>
