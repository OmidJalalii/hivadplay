<script setup>
import {ArrowDown,ArrowUp,ArrowUpDown} from 'lucide-vue-next';

defineProps({label:{type:String,required:true},direction:String});
</script>

<template>
 <button type="button" :aria-label="'مرتب‌سازی بر اساس '+label">
  {{label}}
  <component :is="direction==='ascending'?ArrowUp:direction==='descending'?ArrowDown:ArrowUpDown" :size="14" aria-hidden="true"/>
 </button>
</template>

<style scoped>
button{display:inline-flex;align-items:center;gap:.3rem;min-height:32px;color:inherit;font:inherit;white-space:nowrap}
</style>
