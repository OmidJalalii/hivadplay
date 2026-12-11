<script setup>
import {ref,computed,onMounted,onBeforeUnmount,watch} from 'vue';
import {playGameSound} from '../gameFeedback';
import {api,fa} from '../api';
const props=defineProps({project:Object,release:Object,memberId:[Number,String],active:{type:Boolean,default:true}});
const dialog=ref(),count=ref(0),record=ref(),alias=ref(''),confirm=ref(false),error=ref(''),busy=ref(false);
const profile=computed(()=>props.release.profile);
const poster=computed(()=>profile.value.media.find(m=>m.kind==='image')?.url||'/play-art/skyline.webp');
const trailer=computed(()=>profile.value.media.find(m=>m.kind==='video')?.url);
const root='/projects/'+props.project.id+'/credits';
let timer,autoTimer;const shown=new Set();
const celebrationKey=computed(()=>props.release.released&&props.release.released_at&&props.memberId!=null?['hivadplay.premiere.v1',props.memberId,props.project.id,props.release.released_at].join(':'):null);
function seen(key){try{return shown.has(key)||localStorage.getItem(key)==='seen';}catch{return shown.has(key);}}
function remember(key){if(!key)return;shown.add(key);try{localStorage.setItem(key,'seen');}catch{}}
function reveal(sound=true){clearInterval(timer);const counting=count.value>0;count.value=0;if(counting&&sound&&dialog.value?.open)playGameSound('production');}
function schedule(){clearTimeout(autoTimer);const key=celebrationKey.value;if(!key||seen(key)||!props.active||document.hidden||dialog.value?.open)return;autoTimer=setTimeout(()=>{if(!props.active||document.hidden||seen(key)||key!==celebrationKey.value)return;if(document.querySelector('dialog[open],.game-feedback.gf-cinematic')){schedule();return;}open();},350);}
onMounted(()=>{document.addEventListener('visibilitychange',schedule);schedule();});
watch([celebrationKey,()=>props.active],schedule,{flush:'post'});
onBeforeUnmount(()=>{clearTimeout(autoTimer);reveal(false);document.removeEventListener('visibilitychange',schedule);});
async function refresh(change=false){
 if(busy.value)return;
 busy.value=true;error.value='';
 try{
  const body=record.value?.alias?{visible:false}:{visible:true,confirm:confirm.value,alias:alias.value};
  record.value=await api(root,change?'PUT':'GET',change?body:undefined);
  confirm.value=false;
 }catch(e){error.value=e.message}finally{busy.value=false}
}
function open(){
 if(!dialog.value||dialog.value.open)return;
 clearInterval(timer);clearTimeout(autoTimer);
 dialog.value.showModal();remember(celebrationKey.value);refresh();
 if(!matchMedia('(prefers-reduced-motion: reduce)').matches){
  count.value=3;
  timer=setInterval(()=>{if(count.value<=1)reveal();else count.value--},800);
 }else{count.value=0;playGameSound('production');}
}
async function card(){
 try{
  const canvas=document.createElement('canvas');canvas.width=1080;canvas.height=1080;
  const ctx=canvas.getContext('2d'),art=new Image(),medal=new Image();
  art.src='/play-art/skyline.webp';medal.src='/play-art/merit-transparent.svg';
  await Promise.all([document.fonts.ready,art.decode(),medal.decode()]);
  ctx.fillStyle='#101119';ctx.fillRect(0,0,1080,1080);ctx.drawImage(art,0,0,1080,720);
  const fade=ctx.createLinearGradient(0,0,0,720);fade.addColorStop(0,'#10111955');fade.addColorStop(1,'#101119');ctx.fillStyle=fade;ctx.fillRect(0,0,1080,720);
  ctx.drawImage(medal,300,120,480,480);ctx.textAlign='center';ctx.direction='rtl';
  ctx.strokeStyle='#ffd454';ctx.lineWidth=3;ctx.strokeRect(28,28,1024,1024);
  [profile.value.title,record.value.alias||'عضو تیم سازندگان','نشان انتشار · '+(props.release.demo||profile.value.simulation?'نسخهٔ نمایشی':'هیواد پلی'),'HIVAD PLAY   /   '+props.project.id].forEach((line,i)=>{
   ctx.fillStyle=i%2?'#ffffff':'#ffd454';ctx.font='800 '+[65,48,38,30][i]+'px Vazirmatn, sans-serif';ctx.fillText(line,540,656+100*i,960);
  });
  const link=document.createElement('a');link.download='Hivad-'+props.project.id+'.png';link.href=canvas.toDataURL();link.click();
 }catch{error.value='ساخت کارت ممکن نشد. دوباره تلاش کن.'}
}
</script>
<template>
<button class="btn primary full" @click="open">جشن انتشار · کارنامه و کارت یادگاری</button>
<Teleport to="body"><dialog ref="dialog" class="premiere" aria-label="جشن انتشار" @close="reveal(false);dialog.querySelector('video')?.pause()">
 <button class="btn subtle premiere-close" @click="dialog.close()">بستن</button>
 <div v-if="count" class="premiere-count"><b :key="count">{{fa(count)}}</b><button class="btn subtle" @click="reveal()">رد کردن شمارش</button></div>
 <section v-else>
  <header :style="{backgroundImage:'linear-gradient(#1114,#10121b),url('+poster+')'}">
   <img src="/play-art/merit-transparent.svg" alt=""><small>HIVAD PLAY · {{fa(project.id)}}</small>
   <h2>نشان انتشار «{{profile.title}}»</h2><p>{{release.demo||profile.simulation?'جشن آزمایشی انتشار':'بازی منتشر شد!'}}</p>
  </header>
  <video v-if="trailer" controls playsinline preload="none" :src="trailer" aria-label="تریلر بازی"/>
  <p v-if="error" role="alert">{{error}}</p>
  <template v-if="record">
   <div class="launch-gates"><span v-for="(label,k) in {completed_stages:'مرحله',completed_councils:'شورا با رأی من',distinct_helpful_peers:'عضو حامی بازخورد',tests:'نسخهٔ تست‌شده'}" :key="k">{{fa(record.stats[k])}} {{label}}</span></div>
   <h3>همراهان ساخت</h3><p>{{record.names.join(' · ')||'هنوز نامی ثبت نشده است.'}}</p>
   <form v-if="!record.alias" @submit.prevent="refresh(true)">
    <input v-model.trim="alias" aria-label="نام نمایشی" placeholder="نام نمایشی" minlength="3" maxlength="40" required>
    <label><input type="checkbox" v-model="confirm" required> نامم در فهرست اعضای همین بازی نمایش داده شود.</label>
    <button class="btn subtle" :disabled="busy||!confirm">ثبت نام نمایشی</button>
   </form>
   <button v-else class="btn subtle" @click="refresh(true)" :disabled="busy">حذف نامم از فهرست</button>
   <button class="btn primary" @click="card">دانلود کارت یادگاری برای اشتراک‌گذاری</button>
  </template>
 </section>
</dialog></Teleport>
</template>
<style scoped>
.premiere{width:min(620px,94vw);max-height:90dvh;overflow:auto;padding:0;color:#fff;border:1px solid #ffd65a88;border-radius:24px;background:#10121b;text-align:center}
.premiere::backdrop{background:#040508e6}
.premiere-close{position:absolute;top:10px;left:10px;z-index:1}
.premiere header{background-size:cover;background-position:center;padding:40px 12px 20px;color:#ffda63}
.premiere img{display:block;width:min(40%,220px);height:auto;margin:auto;background:none;box-shadow:none;object-fit:contain}
.premiere :is(form,.launch-gates){display:grid;gap:12px;padding:16px}
.premiere button{margin:8px;max-width:94%;white-space:normal}
.premiere video{width:94%;max-height:38vh}
.premiere-count{display:grid;justify-items:center;padding:80px 0;background:radial-gradient(#8d5018,transparent 70%)}
.premiere-count b{font-size:90px;color:gold}
@media(prefers-reduced-motion:no-preference){.premiere-count b,.premiere img{animation:rise .7s ease-out both}}
@keyframes rise{from{transform:scale(.55) rotate(-10deg);opacity:0}to{transform:none;opacity:1}}
</style>
