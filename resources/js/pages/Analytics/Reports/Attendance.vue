<script setup lang="ts">
import ReportPage from './ReportPage.vue';
import type { AnalyticsReportProps } from '@/types/analytics';

defineProps<AnalyticsReportProps>();
</script>

<template>
    <ReportPage v-bind="$props" />
</template>
