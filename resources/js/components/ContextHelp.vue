<script setup>
import {ref,onMounted,onBeforeUnmount,watch,nextTick} from 'vue';
import {Info,X,MessageCircle} from 'lucide-vue-next';
const props=defineProps({tipKey:{type:String,required:true},title:{type:String,default:'راهنمای هیواد'},auto:Boolean,scope:String,signals:Array,anchored:Boolean});
const opened=ref(false),root=ref(null),trigger=ref(null),bubble=ref(null);let timer;const recent=[];const placement=ref({});let anchorFrame=0,resizeObserver=null;
const storage=()=> 'hivadplay.help.v1.'+props.tipKey;
function remember(){try{localStorage.setItem(storage(),'seen');}catch{}}
function seen(){try{return localStorage.getItem(storage())==='seen';}catch{return true;}}
function viewport(){const v=window.visualViewport;return {left:(v?.offsetLeft||0)+8,top:(v?.offsetTop||0)+8,right:(v?.offsetLeft||0)+(v?.width||innerWidth)-8,bottom:(v?.offsetTop||0)+(v?.height||innerHeight)-8};}
function anchorRect(){
 const el=trigger.value;if(!el||!el.getClientRects().length)return null;
 const a=el.getBoundingClientRect(),v=viewport();let {left,top,right,bottom}=v;
 for(let p=el.parentElement;p&&p!==document.body;p=p.parentElement){
  const c=getComputedStyle(p),r=p.getBoundingClientRect();
  if(/auto|scroll|hidden|clip/.test(c.overflowX)){left=Math.max(left,r.left);right=Math.min(right,r.right);}
  if(/auto|scroll|hidden|clip/.test(c.overflowY)){top=Math.max(top,r.top);bottom=Math.min(bottom,r.bottom);}
 }
 if(a.right<=left||a.left>=right||a.bottom<=top||a.top>=bottom)return null;
 return a;
}
function position(){
 if(!opened.value||!bubble.value)return;
 const a=anchorRect();if(!a){close();return;}
 const v=viewport(),gap=8,el=bubble.value;
 const width=Math.min(props.anchored?225:320,Math.max(1,v.right-v.left));
 // Measure natural height independently of the previous placement's max-height.
 const height=Math.min(el.scrollHeight+2,props.anchored?200:340,Math.max(1,v.bottom-v.top));
 const below=Math.max(0,v.bottom-a.bottom-gap),above=Math.max(0,a.top-gap-v.top);
 const useBelow=below>=height||below>=above;
 const space=useBelow?below:above;
 const maxHeight=Math.max(1,Math.min(height,space));
 const left=Math.max(v.left,Math.min(v.right-width,a.right-width));
 const top=useBelow?a.bottom+gap:a.top-gap-maxHeight;
 placement.value={visibility:'visible',left:left+'px',top:top+'px',width:width+'px',maxHeight:maxHeight+'px'};
}
function reposition(){if(!anchorFrame)anchorFrame=requestAnimationFrame(()=>{anchorFrame=0;position();});}
function open(){if(!anchorRect())return;window.dispatchEvent(new CustomEvent('hivad-help-open',{detail:root.value}));placement.value={visibility:'hidden'};opened.value=true;remember();nextTick(position);}
function otherOpen(e){if(e.detail!==root.value)close();}
function close(focus=false){opened.value=false;placement.value={};if(focus)nextTick(()=>trigger.value?.focus());}
function outside(e){if(opened.value&&!root.value?.contains(e.target)&&!bubble.value?.contains(e.target))close();}
function escape(e){if(e.key==='Escape'&&opened.value)close(true);}
function available(){return !seen()&&!document.hidden&&anchorRect()&&!document.querySelector('.game-feedback,[role="dialog"],.context-help-bubble');}
function schedule(){clearTimeout(timer);if(props.auto&&!seen())timer=setTimeout(()=>{if(available())open();},1200);}
function signal(e){if(!props.scope||!props.signals?.includes(e.detail?.type)||e.detail?.scope!==props.scope||seen())return;const now=Date.now();while(recent.length&&now-recent[0]>45000)recent.shift();recent.push(now);if(recent.length>=3&&available()){recent.length=0;open();}}
onMounted(()=>{document.addEventListener('pointerdown',outside);document.addEventListener('keydown',escape);window.addEventListener('hivad-help-signal',signal);window.addEventListener('hivad-help-open',otherOpen);schedule();});
function stopPositioning(){window.removeEventListener('scroll',reposition,true);window.removeEventListener('resize',reposition);window.visualViewport?.removeEventListener('resize',reposition);window.visualViewport?.removeEventListener('scroll',reposition);resizeObserver?.disconnect();resizeObserver=null;cancelAnimationFrame(anchorFrame);anchorFrame=0;}
watch(opened,async v=>{if(!v){stopPositioning();return;}await nextTick();if(!opened.value)return;window.addEventListener('scroll',reposition,true);window.addEventListener('resize',reposition);window.visualViewport?.addEventListener('resize',reposition);window.visualViewport?.addEventListener('scroll',reposition);if('ResizeObserver' in window){resizeObserver=new ResizeObserver(reposition);if(trigger.value)resizeObserver.observe(trigger.value);if(bubble.value)resizeObserver.observe(bubble.value);}position();});
watch(()=>[props.tipKey,props.auto],()=>{close();schedule();});
onBeforeUnmount(()=>{stopPositioning();clearTimeout(timer);document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',escape);window.removeEventListener('hivad-help-signal',signal);window.removeEventListener('hivad-help-open',otherOpen);});
</script>
<template><span ref="root" class="context-help"><button ref="trigger" type="button" class="context-help-trigger icon-btn" :aria-expanded="opened" :aria-label="'راهنما: '+title" @click="opened?close():open()"><Info :size="18"/></button><Teleport to="body"><span v-if="opened" ref="bubble" class="context-help-bubble context-help-local" :class="{'context-help-anchored':anchored}" :style="placement" role="region" :aria-label="title"><span class="context-help-head"><MessageCircle :size="19"/><b>{{title}}</b><button class="icon-btn" type="button" aria-label="بستن راهنما" @click="close(true)"><X :size="17"/></button></span><span class="context-help-copy"><slot/></span><button v-if="!anchored" type="button" class="text-btn context-help-done" @click="close(true)">متوجه شدم</button></span></Teleport></span></template>
