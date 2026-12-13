<script setup>
import {computed,ref,watch} from 'vue';
import {Gamepad2,CarFront,Type,Dices,Compass,Lightbulb,ZoomIn} from 'lucide-vue-next';
const props=defineProps({game:{type:Object,required:true}});
const conceptFiles={'demo-light':'light','demo-words':'words','demo-ludo':'ludo','demo-race':'race','demo-island':'island','demo-stage-lab':'city','demo-build-roadmap':'city'};
const concept=computed(()=>conceptFiles[props.game.code]);
const source=computed(()=>props.game.cover_url||(concept.value?'/play-art/'+concept.value+'.webp':null));
const illustrative=computed(()=>!props.game.cover_url&&!!concept.value);
const failed=ref(false);watch(source,()=>failed.value=false);
const icon=computed(()=>({puzzle:Lightbulb,racing:CarFront,word:Type,board:Dices,adventure:Compass})[props.game.art]||Gamepad2);
</script>
<template><div class="game-cover" :class="'art-'+(game.art||'puzzle')"><img data-image-zoom tabindex="0" role="button" v-if="source&&!failed" :src="source" :alt="illustrative?'تصویر مفهومی '+game.title:game.title" loading="lazy" decoding="async" @error="failed=true"><div v-else class="cover-art" aria-hidden="true"><div class="cover-ring"></div><div class="cover-ring ring2"></div><div class="cover-symbol"><component :is="icon" :size="62" :stroke-width="1.35"/></div><div class="cover-particles"></div></div><div class="cover-overlay"></div><span v-if="source&&!failed" class="cover-zoom-cue" aria-hidden="true"><ZoomIn :size="18"/></span><span class="cover-brand" dir="ltr">HIVAD / PLAY</span><span v-if="illustrative" class="cover-concept">تصویر مفهومی</span><span class="cover-genre">{{game.genre}}</span></div></template>
