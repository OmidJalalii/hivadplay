<script setup>
import {ref,onMounted} from 'vue';
import {X} from 'lucide-vue-next';

defineProps({title:{type:String,required:true}});
const emit=defineEmits(['close']);
const dialog=ref(null);
onMounted(()=>dialog.value.showModal());
</script>

<template>
 <dialog ref="dialog" class="chat-dialog" :aria-label="title" @close="emit('close')" @keydown.esc.stop @click.self="dialog.close()">
  <div class="chat-dialog-content">
   <header>
    <h3>{{title}}</h3>
    <button type="button" class="icon-btn" aria-label="بستن پنجره" @click="dialog.close()"><X :size="20"/></button>
   </header>
   <slot/>
  </div>
 </dialog>
</template>

<style scoped>
.chat-dialog{padding:0;width:min(540px,calc(100vw - 24px));max-height:85dvh;margin:auto;overflow:auto;overscroll-behavior:contain;background:#20232d;color:#f5f1e7;border:1px solid #d4b15b60;border-radius:16px}
.chat-dialog::backdrop{background:#0a0b10b8}
.chat-dialog-content{display:grid;gap:12px;padding:16px;min-width:0}
header{display:flex;align-items:center;justify-content:space-between;gap:10px}
h3{margin:0;color:#eed08a;font-size:16px}
</style>
