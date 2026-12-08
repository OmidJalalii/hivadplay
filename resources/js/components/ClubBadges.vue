<script setup>
import {badgeIcons} from '../club';
defineProps({badges:{type:Array,default:()=>[]}});
</script>
<template>
 <div class="club-badge-wall"><div v-for="b in badges" :key="b.code" class="club-badge" :class="{earned:b.earned}"><div class="club-badge-symbol"><component :is="badgeIcons[b.code]" :size="32" :stroke-width="1.5"/></div><b>{{b.title}}</b><small>{{b.earned?'به دست آمده':'در مسیر دستیابی'}}</small><p>{{b.description}}</p></div></div>
</template>
