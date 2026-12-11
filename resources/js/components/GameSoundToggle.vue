<script setup>
import {Volume2,VolumeX} from 'lucide-vue-next';
import {soundEnabled,toggleSound} from '../gameFeedback';
</script>
<template><button type="button" class="icon-btn game-sound-toggle" :aria-pressed="soundEnabled" :aria-label="soundEnabled?'قطع صدای رویدادها':'فعال کردن صدای رویدادها'" :title="soundEnabled?'قطع صدای رویدادها':'فعال کردن صدای رویدادها'" @click="toggleSound"><component :is="soundEnabled?Volume2:VolumeX" :size="20"/></button></template>
