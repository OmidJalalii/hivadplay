<script setup>
import {computed,ref,watch} from 'vue';
import {Gamepad2,CarFront,Type,Dices,Compass,Lightbulb} from 'lucide-vue-next';
const props=defineProps({game:{type:Object,required:true}});
const failed=ref(false);watch(()=>props.game.cover_url,()=>failed.value=false);
const icon=computed(()=>({puzzle:Lightbulb,racing:CarFront,word:Type,board:Dices,adventure:Compass})[props.game.art]||Gamepad2);
</script>
<template><div class="game-cover" :class="'art-'+(game.art||'puzzle')"><img v-if="game.cover_url&&!failed" :src="game.cover_url" :alt="game.title" @error="failed=true"><div v-else class="cover-art" aria-hidden="true"><div class="cover-ring"></div><div class="cover-ring ring2"></div><div class="cover-symbol"><component :is="icon" :size="62" :stroke-width="1.35"/></div><div class="cover-particles"></div></div><div class="cover-overlay"></div><span class="cover-brand" dir="ltr">HIVAD / PLAY</span><span class="cover-genre">{{game.genre}}</span></div></template>
