<script setup>
import {computed,ref} from 'vue';
import {LockKeyhole,Check} from 'lucide-vue-next';
const art={verified:'shield',voice:'compass',milestone:'launch',helpful:'target',experienced:'cup',qualified:'book'};
const display=ref(null),inspected=ref(null);
function examine(badge){
 inspected.value=badge;
 display.value.showModal();
}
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
   <button type="button" class="inspect-badge" :aria-label="'جزئیات نشان '+b.title" @click="examine(b)">
    <img v-if="b.earned&&b.code==='qualified'" class="badge-merit" src="/play-art/merit-transparent.svg" alt="">
    <span v-else class="hp-prize" :data-prize="art[b.code]||'cup'" aria-hidden="true"></span>
   </button>
   <b>{{b.title}}</b>
   <small><component :is="b.earned?Check:LockKeyhole" :size="13"/> {{b.earned?'به دست آمده':b.unit?fa(b.count)+' از '+fa(b.goal)+' '+b.unit:'هنوز باز نشده'}}</small>
   <p>{{b.description}}</p>
   <progress :value="b.count" :max="b.goal" :aria-label="b.title"></progress>
   <button v-if="memberId&&b.earned" type="button" :aria-pressed="selected===b.code" @click="equip(b)">{{selected===b.code?'حذف از خانه':'نمایش در خانه'}}</button>
  </article>
 </div>
 <p v-if="feedback" class="hp-note" role="status">{{feedback}}</p>
 <Teleport to="body">
  <dialog ref="display" class="merit-reveal badge-detail" :aria-label="inspected?.title">
   <section v-if="inspected">
    <div class="medal-stage" aria-hidden="true">
     <template v-if="inspected.earned"><i v-for="i in 20" :key="i" :style="{'--angle':i*18+'deg','--delay':(i%5)*55+'ms'}"></i></template>
     <img v-if="inspected.code==='qualified'&&inspected.earned" src="/play-art/merit-transparent.svg" alt="">
     <span v-else class="hp-prize" :data-prize="art[inspected.code]||'cup'" :class="{locked:!inspected.earned}"></span>
    </div>
    <b class="merit-tag">{{inspected.earned?'این نشان را به دست آوردی':'مسیر دریافت نشان'}}</b>
    <h2>{{inspected.title}}</h2><p>{{inspected.description}}</p>
    <p v-if="inspected.unit" class="merit-score">{{fa(inspected.count)}} از {{fa(inspected.goal)}} {{inspected.unit}}</p>
    <div class="merit-actions">
     <button v-if="memberId&&inspected.earned" type="button" @click="equip(inspected);display.close()">{{selected===inspected.code?'حذف از خانه':'نمایش در خانه'}}</button>
     <button type="button" autofocus @click="display.close()">بستن</button>
    </div>
   </section>
  </dialog>
 </Teleport>
</template>
