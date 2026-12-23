<script setup lang="ts">
import { t } from '../i18n'
import type { LeadRow } from '../types'

defineProps<{ lead: LeadRow }>()
</script>

<template>
  <span class="tags">
    <span v-if="lead.urgency === 'high'" class="tag urgent">▲ {{ t('urgency.high') }}</span>
    <span class="tag" :class="`s-${lead.status}`">{{ t(`status.${lead.status}`) }}</span>
    <span v-if="lead.type && lead.type !== 'spam'" class="tag">{{ t(`type.${lead.type}`) }}</span>
  </span>
</template>
