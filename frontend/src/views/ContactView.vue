<script setup lang="ts">
import { reactive, ref } from 'vue'
import { api, ApiError } from '../api'
import { t } from '../i18n'

const empty = () => ({ id: crypto.randomUUID() as string, name: '', email: '', subject: '', message: '', website: '' })
const form = reactive(empty())
const done = ref(false)
const busy = ref(false)
const error = ref('')

async function send() {
  busy.value = true
  error.value = ''
  try {
    // The id stays the same until success, so pressing the button again is safe.
    await api.post('/leads', form)
    done.value = true
  } catch (e) {
    error.value = e instanceof ApiError && e.status > 0 ? e.message : t('network')
  } finally {
    busy.value = false
  }
}

function again() {
  Object.assign(form, empty())
  done.value = false
}
</script>

<template>
  <main class="narrow wide">
    <h1>{{ t('contactTitle') }}</h1>
    <template v-if="done">
      <p role="status">{{ t('thanks') }}</p>
      <button @click="again">{{ t('again') }}</button>
    </template>
    <template v-else>
      <p>{{ t('contactText') }}</p>
      <form class="stack" @submit.prevent="send">
        <label>{{ t('yourName') }}<input v-model="form.name" autocomplete="name" required maxlength="120" /></label>
        <label>{{ t('email') }}<input v-model="form.email" type="email" autocomplete="email" required maxlength="200" /></label>
        <label>{{ t('subject') }}<input v-model="form.subject" maxlength="200" /></label>
        <label>{{ t('message') }}<textarea v-model="form.message" rows="6" required minlength="5" maxlength="5000" /></label>
        <div class="trap" aria-hidden="true"><input v-model="form.website" name="website" tabindex="-1" autocomplete="off" /></div>
        <p v-if="error" class="error" role="alert">{{ error }}</p>
        <button class="primary" :disabled="busy">{{ t('send') }}</button>
      </form>
    </template>
  </main>
</template>
