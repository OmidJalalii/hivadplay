<script setup>
import {computed,ref} from 'vue';
import {LockKeyhole,Check} from 'lucide-vue-next';
import {badgeIcons} from '../club';
import {fa} from '../api';
const props=defineProps({badges:{type:Array,default:()=>[]},stats:Object,memberId:Number});
const goals={
 voice:['completed_councils',1,'شورا'],milestone:['completed_stages',1,'مرحله'],
 helpful:['distinct_helpful_peers',3,'عضو متمایز'],experienced:['completed_stages',3,'مرحله']
};
const wall=computed(()=>props.badges.map(b=>{
 const [field,goal,unit]=goals[b.code]||[null,1,''];
 const count=b.earned?goal:Math.min(Number(props.stats?.[field]??0),goal);
 return {...b,count,goal,unit};
}));
const selected=ref(''),feedback=ref('');
const key='hp-featured-'+props.memberId;
if(props.memberId)try{selected.value=localStorage.getItem(key)||'';}catch{}
function equip(b){
 if(!props.memberId||!b.earned)return;
 const next=selected.value===b.code?'':b.code;
 try{
  localStorage.setItem(key,next);
  selected.value=next;
  feedback.value=next?'«'+b.title+'» در صفحهٔ خانه‌ات روی همین دستگاه نمایش داده می‌شود.':'نشان منتخب از خانه برداشته شد.';
 }catch{feedback.value='ذخیرهٔ انتخاب در این مرورگر امکان‌پذیر نیست.';}
}
</script>
<template>
 <div class="club-badge-wall">
  <article v-for="b in wall" :key="b.code" class="club-badge" :class="{earned:b.earned,featured:selected===b.code&&b.earned}">
   <img v-if="b.earned&&b.code==='qualified'" class="badge-merit" src="/play-art/merit.webp" alt="">
   <div v-else class="club-badge-symbol"><component :is="badgeIcons[b.code]" :size="32" :stroke-width="1.7"/></div>
   <b>{{b.title}}</b>
   <small><component :is="b.earned?Check:LockKeyhole" :size="13"/> {{b.earned?'به دست آمده':b.unit?fa(b.count)+' از '+fa(b.goal)+' '+b.unit:'هنوز باز نشده'}}</small>
   <p>{{b.description}}</p>
   <progress :value="b.count" :max="b.goal" :aria-label="b.title"></progress>
   <button v-if="memberId&&b.earned" type="button" :aria-pressed="selected===b.code" @click="equip(b)">{{selected===b.code?'حذف از خانه':'نمایش در خانه'}}</button>
  </article>
 </div>
 <p v-if="feedback" class="hp-note" role="status">{{feedback}}</p>
</template>
