<script setup>
import {ref,computed,onMounted,onBeforeUnmount,nextTick,watch} from 'vue';
import {MessageCircle,Send,Reply,ThumbsUp,ThumbsDown,Flag,X,Users,ChevronDown,RefreshCw,ShieldCheck,Smile} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey} from '../market';
import {openStageChatSocket} from '../stageChatSocket';
import ContextHelp from './ContextHelp.vue';
import ChatInvestors from './ChatInvestors.vue';
import ChatDialog from './ChatDialog.vue';
import ChatMemberProfile from './ChatMemberProfile.vue';
import CropFilePicker from './CropFilePicker.vue';
// Future advanced levels can restore topic and circle controls without losing records.
const lobbyEnabled=false;
const props=defineProps({ballot:Object,stage:{type:Object,required:true},embedded:Boolean,active:Boolean,refreshToken:String,focused:Boolean,title:{type:String,default:'گفتگوی اعضا'}});const emit=defineEmits(['auth-error']);
const opened=ref(false),data=ref(null),messages=ref([]),draft=ref(''),reply=ref(null),error=ref(''),busy=ref(false),live=ref(false),older=ref(false),reporting=ref(null),reason=ref(''),notice=ref(''),list=ref(null),historyBefore=ref(null);
let stopSocket=null,poller=null,refreshTimer=null,disposed=false,sequence=0,key=requestKey(),socketKey='';
const topic=ref(''),filter=ref('');
const failedAvatars=ref(new Set());
const attachment=ref(null),composer=ref(null),emojiMenu=ref(null);
const emojis=['😀','😂','😍','🤔','😮','😅','👏','👍','🙌','❤️','🔥','🎮','🚚','🏁','🎉','💡'];
const topics=computed(()=>(props.stage.options||[]).filter(o=>o.approved));
function applyFilter(){load(null)}
const base=computed(()=>'/stages/'+props.stage.id+'/chat');
const canReact=computed(()=>data.value?.can_react??data.value?.can_write??false);
const memberProfile=ref(null);
const reportError=ref(''),reportBusy=ref(false);
const visible=computed(()=>messages.value.length>0);
const chatDay=new Intl.DateTimeFormat('fa-IR',{timeZone:'Asia/Tehran',year:'numeric',month:'numeric',day:'numeric'});
function dayKey(value){
 const date=Date.parse(value);
 return Number.isFinite(date)?chatDay.format(date):null;
}
const groupedMessages=computed(()=>{
 let previous=null;
 return messages.value.map(message=>{
  const day=dayKey(message.created_at);
  const continuation=!message.hidden&&message.author_id!=null&&day!==null
   &&previous?.authorId===message.author_id&&previous.day===day;
  previous=message.hidden?null:{authorId:message.author_id,day};
  return {message,continuation};
 });
});
const voteLabels={waiting:'هنوز شروع نشده',unselected:'انتخاب نکرده',private:'رأی محرمانه',not_eligible:'بدون حق رأی'};
function voteLabel(m){const p=m.vote_profile;return p?.status==='selected'?p.option:voteLabels[p?.status]||'';}
function timeLabel(value){try{return new Intl.DateTimeFormat('fa-IR',{hour:'2-digit',minute:'2-digit',hour12:false,timeZone:'Asia/Tehran'}).format(new Date(value));}catch{return '—';}}
function scheduleRefresh(){if(disposed||!opened.value)return;clearTimeout(refreshTimer);refreshTimer=setTimeout(()=>load(historyBefore.value),180);}
function scrollDown(){nextTick(()=>{if(list.value)list.value.scrollTop=list.value.scrollHeight;});}
function attach(config){
 const k=config?JSON.stringify(config):'';
 if(k===socketKey)return;stopSocket?.();socketKey=k;
 stopSocket=config?openStageChatSocket(config,scheduleRefresh,v=>{live.value=v;}):null;
}
async function load(before=historyBefore.value){
 const seq=++sequence;
 try{
  const args=new URLSearchParams();
  if(before)args.set('before',before);
  if(filter.value)args.set('topic',filter.value);
  const r=await api(base.value+(args.size?'?'+args:''));
  if(disposed||!opened.value||seq!==sequence)return;
  const previous=messages.value,nearEnd=!list.value||list.value.scrollHeight-list.value.scrollTop-list.value.clientHeight<100;
  messages.value=r.messages;older.value=r.has_more;historyBefore.value=before;
  data.value=r;error.value='';attach(r.socket);
  if(!before&&(!previous.length||nearEnd))scrollDown();
 }catch(e){if(disposed||seq!==sequence)return;error.value=e.message;if([401,403].includes(e.status)){messages.value=[];data.value=null;stopSocket?.();socketKey='';emit('auth-error',e);}}
}
function toggle(){
 opened.value=!opened.value;
 if(opened.value){load();poller=setInterval(()=>{if(!busy.value)load();},live.value?15000:5000);}
 else{clearInterval(poller);clearTimeout(refreshTimer);stopSocket?.();stopSocket=null;socketKey='';sequence++;messages.value=[];data.value=null;historyBefore.value=null;}
}
function onDraft(){key=requestKey();}
function attachImage(file){attachment.value=file;onDraft();}
async function insertEmoji(emoji){
 const field=composer.value;
 const start=field?.selectionStart??draft.value.length,end=field?.selectionEnd??start;
 const text=draft.value.slice(0,start)+emoji+draft.value.slice(end);
 if(text.length>2000)return;
 draft.value=text;onDraft();emojiMenu.value.open=false;
 await nextTick();field?.focus();field?.setSelectionRange(start+emoji.length,start+emoji.length);
}
async function perform(fn,success){
 if(busy.value)return false;busy.value=true;error.value='';notice.value='';
 try{await fn();notice.value=success||'';await load();return true;}catch(e){error.value=e.message;emit('auth-error',e);return false;}finally{busy.value=false;}
}
async function send(){
 if(!data.value?.can_write||(!draft.value.trim()&&!attachment.value)||busy.value)return;
 const content={body:draft.value.trim(),topic:topic.value||null,reply_to_id:reply.value?.id||null,request_key:key};
 let payload=content;
 if(attachment.value){
  payload=new FormData();
  for(const [name,value] of Object.entries(content))if(value!=null)payload.set(name,value);
  payload.set('image',attachment.value);
 }
 if(await perform(()=>api(base.value,'POST',payload),'پیام ثبت شد.')){draft.value='';attachment.value=null;filter.value=topic.value;reply.value=null;key=requestKey();historyBefore.value=null;await load(null);scrollDown();}
}
async function react(m,r){if(!canReact.value||m.mine||m.hidden)return;await perform(()=>api(base.value+'/'+m.id+'/reaction','POST',{reaction:m.my_reaction===r?'none':r}));}
function beginReply(m){if(!data.value?.can_write||m.hidden)return;reply.value=m;key=requestKey();}
async function circle(id){if(!data.value?.can_circle)return;await perform(()=>api(base.value+'/circle','POST',{option_id:data.value.my_circle===id?null:id}),'گروه هم‌فکری به‌روز شد.');}
function openReport(message){
 reporting.value=message.id;reason.value='';reportError.value='';
}
function closeReport(){
 reporting.value=null;reason.value='';reportError.value='';
}
async function submitReport(){
 if(!reporting.value||!reason.value.trim()||reportBusy.value)return;
 const id=reporting.value;
 reportBusy.value=true;reportError.value='';notice.value='';
 try{
  await api(base.value+'/'+id+'/report','POST',{reason:reason.value.trim()});
  closeReport();notice.value='گزارش برای بررسی ارسال شد.';
 }catch(e){
  if(reporting.value===id)reportError.value=e.message;
  emit('auth-error',e);
 }finally{reportBusy.value=false;}
}
watch(()=>props.active,v=>{if(props.embedded&&v!==opened.value)toggle();},{immediate:true});
watch(()=>props.refreshToken,()=>{if(opened.value&&!busy.value)load();});
watch(()=>props.focused,focused=>{if(focused&&opened.value&&!historyBefore.value)scrollDown();});
onBeforeUnmount(()=>{disposed=true;sequence++;clearInterval(poller);clearTimeout(refreshTimer);stopSocket?.();});
</script>
<template>
 <section class="stage-chat" :class="{'social-chat':embedded,'chat-fullscreen':focused}">
  <button v-if="!embedded" type="button" class="stage-chat-toggle" :aria-expanded="opened" @click="toggle"><span class="stage-chat-symbol"><MessageCircle :size="23"/></span><span><b>اتاق هم‌فکری</b></span><ChevronDown :size="20" :class="{rotated:opened}"/></button>
  <header v-else class="game-chat-header">
   <MessageCircle :size="20" aria-hidden="true"/><h3>{{title}}</h3>
   <ChatInvestors v-if="opened" :key="stage.id" :stage-id="Number(stage.id)" :count="data?.investor_count" @auth-error="e=>emit('auth-error',e)"/>
  </header>
  <div v-if="opened" class="stage-chat-body">
   <div v-if="!embedded" class="chat-inline-tools">
    <ChatInvestors :key="stage.id" :stage-id="Number(stage.id)" :count="data?.investor_count" @auth-error="e=>emit('auth-error',e)"/>
    <button type="button" class="icon-btn" aria-label="به‌روزرسانی گفتگو" @click="load()"><RefreshCw :size="17"/></button>
   </div>
   <div class="hp-tools" v-if="ballot?.canVote">
     <details><summary>رأی من · {{ballot.options.find(o=>o.id===ballot.own)?.title||'انتخاب کن'}} · {{ballot.remaining}}</summary>
      <button v-for="o in ballot.options" :key="o.id" class="btn subtle" :disabled="ballot.busy||ballot.own===o.id" @click="ballot.selectOption(o.id)">{{o.title}} {{ballot.own===o.id?'✓':''}}</button>
      <p v-if="ballot.error" role="alert">{{ballot.error}}</p>
     </details>
    </div>
   <select v-if="lobbyEnabled&&topics.length" v-model="filter" aria-label="فیلتر گفتگو" @change="applyFilter"><option value="">همه</option><option v-for="o in topics" :key="o.id" :value="o.id">{{o.title}}</option></select>
   <div v-if="error" class="error-box" role="alert">{{error}}</div><p v-if="notice" class="hp-note" role="status">{{notice}}</p>
   <details v-if="data?.pin||data?.highlights?.length" class="hp-tools"><summary>{{data.pin?'پیام سنجاق‌شده و ':''}}خلاصهٔ منتخب اعضا</summary><b v-if="data.pin">{{data.pin}}</b><p v-for="(m,i) in data.highlights" :key="i">{{fa(m.likes)}} پسند · {{m.excerpt}}</p></details>
   <div ref="list" class="chat-stream" aria-label="پیام‌های اتاق">
    <div class="chat-history-actions"><button v-if="historyBefore" class="text-btn chat-older" @click="load(null)">بازگشت به تازه‌ترین پیام‌ها</button><button v-if="older" class="text-btn chat-older" @click="load(messages[0]?.id)">پیام‌های قدیمی‌تر</button></div>
    <p v-if="!data&&!error" class="hp-note">در حال دریافت پیام‌ها...</p><div v-else-if="data&&!visible" class="chat-empty"><MessageCircle :size="30"/><b>هنوز گفت‌وگویی ثبت نشده است.</b><small>{{data.can_write?'اولین نفر باشید که نظرش را می‌نویسد.':'پیام‌های اعضا در اینجا نمایش داده می‌شوند.'}}</small></div>
    <article v-for="{message:m,continuation} in groupedMessages" :key="m.id" class="chat-message" :class="{mine:m.mine,hidden:m.hidden,'chat-continuation':continuation}">
     <div v-if="m.hidden" class="hp-note">پیام توسط مدیریت پنهان شده است.</div>
     <template v-else>
      <component :is="m.mine||continuation?'span':'button'" class="social-avatar"
       :type="m.mine||continuation?undefined:'button'" :aria-label="m.mine||continuation?undefined:'نمایش پروفایل '+m.author"
       :aria-haspopup="m.mine||continuation?undefined:'dialog'" @click="!m.mine&&!continuation&&(memberProfile=m)"  :class="{'chat-avatar-space':continuation}" :aria-hidden="m.mine||continuation?true:undefined"><template v-if="!continuation"><img v-if="m.avatar_url&&!failedAvatars.has(m.avatar_url)" :src="m.avatar_url" alt="" loading="lazy" decoding="async" @error="failedAvatars.add(m.avatar_url)"/><template v-else>{{(m.mine?'ش':m.author||'ع').slice(0,1)}}</template></template></component>
      <div class="chat-bubble">
      <small v-if="lobbyEnabled&&m.topic" class="gold-text">{{topics.find(o=>o.id===m.topic)?.title}}</small><div v-if="!continuation" class="chat-author"><b>{{m.mine?'شما':m.author}}</b><span v-if="m.staff" class="chat-staff"><ShieldCheck :size="13"/> تیم هیواد</span><ContextHelp v-if="m.vote_profile&&!m.staff" anchored :tip-key="'chat-vote-'+stage.id+'-'+m.id" :title="'اطلاعات رأی '+(m.mine?'شما':m.author)"><span v-if="voteLabel(m)" class="chat-vote-choice" :data-state="m.vote_profile.status">{{voteLabel(m)}}</span><span v-if="m.vote_profile.influence!=null" class="chat-vote-weight">تأثیر {{fa(m.vote_profile.influence)}}٪</span></ContextHelp></div>
      
      <div v-if="m.reply" class="chat-reply"><b>{{m.reply.author}}</b><small>{{m.reply.excerpt}}</small></div>
      <p v-if="m.body" class="chat-text">{{m.body}}</p>
      <img v-if="m.image_url" :src="m.image_url" class="chat-attachment" alt="عکس پیوست پیام" loading="lazy" data-image-zoom tabindex="0" role="button">
      <div class="chat-message-foot"><div class="chat-actions"><button type="button" :disabled="!canReact||m.mine||busy" :class="{active:m.my_reaction==='helpful'}" :aria-pressed="m.my_reaction==='helpful'" aria-label="پسندیدن پیام" title="پسندیدن" @click="react(m,'helpful')"><ThumbsUp :size="13"/> <span v-if="m.helpful">{{fa(m.helpful)}}</span></button><button type="button" :disabled="!canReact||m.mine||busy" :class="{active:m.my_reaction==='disagree'}" :aria-pressed="m.my_reaction==='disagree'" aria-label="مخالفت با پیام" title="مخالفت" @click="react(m,'disagree')"><ThumbsDown :size="13"/> <span v-if="m.disagree">{{fa(m.disagree)}}</span></button><button v-if="data?.can_write" type="button" @click="beginReply(m)" aria-label="پاسخ" title="پاسخ"><Reply :size="14"/></button><button v-if="!m.mine" type="button" @click="openReport(m)" aria-label="گزارش پیام" title="گزارش پیام"><Flag :size="12"/></button></div><time :title="dateFa(m.created_at)">{{timeLabel(m.created_at)}}</time></div>
      </div>
     </template>
    </article>
   </div>
   <ChatMemberProfile v-if="memberProfile" :name="memberProfile.author" :avatar-url="memberProfile.avatar_url"
    :label="memberProfile.staff?'تیم هیواد':'عضو گفتگو'" :influence="memberProfile.staff?null:memberProfile.vote_profile?.influence"
    @close="memberProfile=null"/>
   <ChatDialog v-if="reporting" title="گزارش تخلف" @close="closeReport">
    <form class="form-stack" @submit.prevent="submitReport">
     <label>دلیل گزارش<textarea v-model="reason" maxlength="500" required rows="3" autofocus/></label>
     <p v-if="reportError" class="error-box" role="alert">{{reportError}}</p>
     <div class="chat-form-actions"><button type="button" class="btn subtle" @click="closeReport">انصراف</button><button class="btn primary" :disabled="reportBusy||!reason.trim()">ارسال گزارش</button></div>
    </form>
   </ChatDialog>
   <select v-if="lobbyEnabled&&data?.can_write&&topics.length" v-model="topic" aria-label="موضوع پیام" @change="onDraft"><option value="">پیام عمومی</option><option v-for="o in topics" :key="o.id" :value="o.id">دربارهٔ {{o.title}}</option></select>
   <form v-if="data?.can_write" class="chat-compose" @submit.prevent="send">
    <div v-if="reply" class="chat-reply chat-reply-select"><span>پاسخ به {{reply.author||'پیام'}}: {{reply.body?.slice(0,70)||'عکس'}}</span><button type="button" class="icon-btn" aria-label="لغو پاسخ" @click="reply=null;key=requestKey()"><X :size="17"/></button></div>
    <div class="chat-compose-row"><textarea ref="composer" v-model="draft" :disabled="busy" @input="onDraft" rows="2" dir="auto" maxlength="2000" placeholder="نظرت را بنویس…" aria-label="متن پیام"/><button class="btn primary" :disabled="busy||(!draft.trim()&&!attachment)" aria-label="ارسال پیام"><Send :size="20"/></button></div>
    <div class="chat-compose-tools">
     <details ref="emojiMenu" class="chat-emojis"><summary class="icon-btn" aria-label="انتخاب ایموجی"><Smile :size="19" aria-hidden="true"/></summary>
      <div class="chat-emoji-grid"><button v-for="emoji in emojis" :key="emoji" type="button" class="icon-btn" :disabled="busy" @click="insertEmoji(emoji)">{{emoji}}</button></div>
     </details>
     <CropFilePicker :model-value="attachment" compact label="افزودن عکس به پیام" :disabled="busy" :max-bytes="4*1024*1024" @update:model-value="attachImage"/>
    </div>
   </form>
   <details v-if="lobbyEnabled&&data?.circles?.length" class="chat-circles"><summary><Users :size="17"/> گروه‌های هم‌فکری اختیاری</summary><p class="hp-note">این گروه‌ها فقط برای گفت‌وگو درباره گزینه‌ها هستند. عضویت در گروه شما را مجبور به رأی دادن یا پرداخت پول نمی‌کند و قدرت رأی را تغییر نمی‌دهد.</p><div v-for="c in data.circles" :key="c.id" class="chat-circle-row"><div><b>{{c.title}}</b><small>{{fa(c.members)}} عضو</small></div><button v-if="data.can_circle" type="button" class="btn subtle" :disabled="busy" @click="circle(c.id)">{{data.my_circle===c.id?'خروج از گروه':'هم‌فکری'}}</button></div></details>
   <p v-if="data?.helpful_received" class="hp-note chat-credit"><ThumbsUp :size="12"/> {{fa(data.helpful_received)}} پسند دریافت‌شده · بدون اثر مالی یا رأی</p>
  </div>
 </section>
</template>

<style scoped>
.stage-chat .game-chat-header{padding:4px 12px;gap:8px;min-height:46px}
.game-chat-header h3{margin-inline-end:auto;font-size:14px;min-width:0}
.chat-inline-tools{display:flex;align-items:center;justify-content:flex-end;gap:4px}
</style>
