<script setup>
import {ref,computed,onBeforeUnmount} from 'vue';
import {Users,RefreshCw,ArrowDown,ArrowUp,ArrowUpDown} from 'lucide-vue-next';
import {api,fa} from '../api';
import ChatDialog from './ChatDialog.vue';
import ChatMemberProfile from './ChatMemberProfile.vue';

const props=defineProps({stageId:{type:Number,required:true},count:Number});
const emit=defineEmits(['auth-error']);
const open=ref(false),rows=ref([]),sort=ref('influence'),direction=ref('descending');
const busy=ref(false),loaded=ref(false),error=ref(''),failed=ref(new Set());
const columns=[{key:'influence',label:'اثرگذاری'},{key:'wins',label:'برنده‌ها'}];
const labels={voter:'دارای حق رأی',observer:'تماشاگر',waiting:'منتظر شورا',inactive:'غیرفعال'};
const profile=ref(null);
let serial=0;
const displayCount=computed(()=>props.count??(loaded.value?rows.value.length:null));
const sorted=computed(()=>[...rows.value].sort((a,b)=>{
 const left=a[sort.value],right=b[sort.value];
 if(left==null||right==null)return left==null&&right==null?a.id-b.id:left==null?1:-1;
 return (direction.value==='ascending'?1:-1)*(left-right)||a.id-b.id;
}));
function order(key){
 direction.value=sort.value===key&&direction.value==='descending'?'ascending':'descending';
 sort.value=key;
}
async function load(){
 if(!open.value||busy.value)return;
 const token=++serial;
 busy.value=true;error.value='';
 try{
  const result=await api('/stages/'+props.stageId+'/chat/investors');
  if(token!==serial)return;
  rows.value=result.investors||[];loaded.value=true;
 }catch(e){
  if(token!==serial)return;
  error.value=e.message;
  if([401,403].includes(e.status)){rows.value=[];loaded.value=false;emit('auth-error',e);}
 }finally{if(token===serial)busy.value=false;}
}
function show(){open.value=true;load();}
function close(){profile.value=null;open.value=false;serial++;busy.value=false;}
onBeforeUnmount(()=>serial++);
</script>

<template>
 <div class="chat-investors">
  <button type="button" class="investor-trigger" aria-label="سرمایه‌گذاران بازی" title="سرمایه‌گذاران بازی" aria-haspopup="dialog" @click="show">
   <Users :size="19" aria-hidden="true"/><b v-if="displayCount!=null">{{fa(displayCount)}}</b>
  </button>
  <ChatDialog v-if="open" title="سرمایه‌گذاران بازی" @close="close">
   <p v-if="error" class="error-box" role="alert">{{error}} <button type="button" class="btn subtle" @click="load">تلاش دوباره</button></p>
   <p v-else-if="!loaded" role="status">در حال دریافت فهرست…</p>
   <p v-else-if="!rows.length">هنوز سرمایه‌گذاری ثبت نشده است.</p>
   <div v-else class="chat-investors-list">
    <table aria-label="لیست سرمایه‌گذاران">
     <thead><tr><th scope="col">نام</th>
      <th v-for="column in columns" :key="column.key" scope="col" :aria-sort="sort===column.key?direction:undefined">
       <button type="button" :aria-label="'مرتب‌سازی بر اساس '+column.label" @click="order(column.key)">
        {{column.label}} <component :is="sort!==column.key?ArrowUpDown:direction==='ascending'?ArrowUp:ArrowDown" :size="14" aria-hidden="true"/>
       </button>
      </th>
     </tr></thead>
     <tbody><tr v-for="member in sorted" :key="member.id" class="chat-investor-row">
      <td><div class="investor-name">
       <component :is="member.mine?'span':'button'" class="investor-avatar" :type="member.mine?undefined:'button'"
        :aria-label="member.mine?undefined:'نمایش پروفایل '+member.name" :aria-haspopup="member.mine?undefined:'dialog'"
        @click="!member.mine&&(profile=member)"><img v-if="member.avatar_url&&!failed.has(member.avatar_url)" :src="member.avatar_url" alt="" loading="lazy" @error="failed.add(member.avatar_url)"/><template v-else>{{(member.name||'ع').slice(0,1)}}</template></component>
       <span><b>{{member.name}} <small v-if="member.mine">· شما</small></b><small>{{labels[member.status]||'—'}}</small></span>
      </div></td>
      <td>{{member.influence==null?'—':fa(member.influence)+'٪'}}</td>
      <td>{{fa(member.wins)}}</td>
     </tr></tbody>
    </table>
   </div>
  </ChatDialog>
  <ChatMemberProfile v-if="profile" :name="profile.name" :avatar-url="profile.avatar_url" :label="labels[profile.status]"
   :influence="profile.influence" :wins="profile.wins" @close="profile=null"/>
 </div>
</template>

<style scoped>
.investor-trigger{display:flex;align-items:center;justify-content:center;gap:6px;min-width:42px;min-height:42px;padding:0 9px;background:transparent;border:0;border-radius:10px;color:#efd28b;font:inherit;cursor:pointer}
.investor-trigger:hover,.investor-trigger:focus-visible{background:#d4b15b20}
.chat-investors-list{overflow:auto;max-height:62dvh}
table{width:100%;border-collapse:collapse;font-size:12px;text-align:start}
th,td{padding:8px 5px;border-bottom:1px solid #ffffff17;text-align:center}
th{position:sticky;top:0;background:#20232d;color:#efd28b}
th:first-child,td:first-child{text-align:start}
th button{display:inline-flex;align-items:center;gap:3px;padding:5px 0;background:none;border:0;color:inherit;font:inherit;cursor:pointer;white-space:nowrap}
.investor-name{display:flex;align-items:center;gap:6px;overflow-wrap:anywhere}
.investor-name small{display:block;color:#bfc1ca}
.investor-name b small{display:inline}
.investor-avatar{flex:none;width:28px;height:28px;border-radius:50%;overflow:hidden;display:grid;place-items:center;background:#d4b15b20;color:#efd28b}
.investor-avatar img{width:100%;height:100%;object-fit:cover}
button.investor-avatar{padding:0;border:1px solid #d4b15b40;cursor:pointer}button.investor-avatar:focus-visible{outline:2px solid #efd28b}</style>
