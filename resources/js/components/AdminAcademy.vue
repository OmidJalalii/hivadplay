<script setup>
import {formatDuration} from "../productionEstimate";
import MoneyInput from "./MoneyInput.vue";
import {ref,computed,onMounted,nextTick} from 'vue';
import {GraduationCap,Package,BookOpen,ClipboardCheck,ShieldCheck,Plus,Pencil,CheckCircle2,X,RefreshCw} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const emit=defineEmits(['auth-error','updated']);
const data=ref(null),tab=ref(new URLSearchParams(location.hash.split('?')[1]||'').get('tab')==='reviews'?'reviews':'packages'),reviewPage=ref(1),orderPage=ref(1),busy=ref(false),error=ref(''),notice=ref(''),editor=ref(null),form=ref({}),review=ref(null);
const reviewDialog=ref(null),editorDialog=ref(null);
const tabs=[{key:'packages',label:'پکیج‌ها',icon:Package},{key:'lessons',label:'درس‌ها',icon:BookOpen},{key:'questions',label:'بانک سؤال',icon:ClipboardCheck},{key:'reviews',label:'ارزیابی اعضا',icon:ShieldCheck},{key:'orders',label:'سفارش‌های آزمایشی',icon:Package}];
const labels={pending:'در انتظار بررسی',approved:'تأیید شده',failed:'مردود آزمون',rejected:'رد شده'};
const rows=computed(()=>data.value?.[tab.value]||[]);
const defaults={packages:{title:'',description:'',price:0,gift:0,training:true,market:false,featured:false,active:true},lessons:{title:'',body:'',video_url:'',minutes:10,position:1,published:false},questions:{prompt:'',options:['','','',''],correct_index:0,published:false}};
async function load(){try{data.value=await api('/admin/academy?review_page='+reviewPage.value+'&order_page='+orderPage.value);}catch(e){error.value=e.message;emit('auth-error',e);}}
async function edit(item=null){
 editor.value=tab.value;form.value=item?JSON.parse(JSON.stringify(item)):JSON.parse(JSON.stringify(defaults[tab.value]));error.value='';
 await nextTick();
 if(!editorDialog.value?.open)editorDialog.value?.showModal();
}
async function openReview(r){
 review.value={id:r.id,name:r.name,decision:'approve',note:''};error.value='';
 await nextTick();
 if(!reviewDialog.value?.open)reviewDialog.value?.showModal();
}
function switchTab(key){tab.value=key;editor.value=null;review.value=null;error.value='';}
async function perform(fn,message){if(busy.value)return;busy.value=true;error.value='';notice.value='';try{await fn();notice.value=message;editor.value=null;review.value=null;await load();emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function save(){const kind=editor.value;const body={};for(const k of Object.keys(defaults[kind]))body[k]=form.value[k];if(kind==='packages'){body.price=Number(body.price);body.gift=Number(body.gift);}if(kind==='lessons'){body.minutes=Number(body.minutes);body.position=Number(body.position);body.video_url=body.video_url||null;}if(kind==='questions')body.correct_index=Number(body.correct_index);await perform(()=>api('/admin/academy/'+kind+(form.value.id?'/'+form.value.id:''),form.value.id?'PUT':'POST',body),'اطلاعات ذخیره شد.');}
async function decide(){const r=review.value;await perform(()=>api('/admin/academy/reviews/'+r.id,'POST',{decision:r.decision,note:r.decision==='reject'?r.note.trim():null}),'نتیجه ارزیابی ثبت شد.');}
function snapshot(s){if(typeof s==='string'){try{return JSON.parse(s);}catch{return {};}}return s||{};}
onMounted(load);
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><GraduationCap :size="17"/> مدیریت آکادمی</div><h2>دروازه <span>شروع مشارکت</span></h2><p class="justify">مدیریت قیمت و خدمات پکیج‌ها، محتوای آموزش، آزمون و صلاحیت اعضا.</p></div><div class="hp-prize" data-prize="book" aria-hidden="true"></div></section>
 <div v-if="error&&!review&&!editor" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
 <div class="academy-metrics panel"><div><small>سفارش آزمایشی</small><strong>{{fa(data?.stats?.orders)}}</strong></div><div><small>در انتظار بررسی</small><strong>{{fa(data?.stats?.pending)}}</strong></div><div><small>ارزیابی تأییدشده</small><strong>{{fa(data?.stats?.approved)}}</strong></div><div><small>اعتبار هدیه صادرشده (آزمایشی)</small><strong>{{fa(data?.stats?.gift)}} تومان</strong></div></div>
 <section class="panel">
  <div class="academy-tabs"><button v-for="t in tabs" :key="t.key" class="academy-tab" :class="{selected:tab===t.key}" @click="switchTab(t.key)"><component :is="t.icon" :size="18"/>{{t.label}}</button></div>
  <div class="panel-head"><div><h3>{{tabs.find(t=>t.key===tab)?.label}}</h3><p>تغییرات پکیج روی سفارش‌های قبلی اثر نمی‌گذارد؛ سؤال آزمون فعال نیز دارای نسخه ثبت‌شده است.</p></div><div class="inline-actions"><button class="icon-btn" aria-label="به‌روزرسانی" @click="load"><RefreshCw :size="18"/></button><button v-if="!['reviews','orders'].includes(tab)" class="btn primary" @click="edit()"><Plus :size="17"/> افزودن</button></div></div>
  <template v-if="tab==='packages'"><div class="admin-academy-list"><article v-for="p in rows" :key="p.id" class="academy-admin-row"><div><b>{{p.title}}</b><small>{{fa(p.price)}} تومان · هدیه {{fa(p.gift)}} · {{p.training?'آموزش':'بدون آموزش'}} · {{p.market?'دارای امکان مشارکت':'بدون امکان مشارکت'}}</small></div><span class="status-tag" :class="p.active?'success':'inactive'">{{p.active?'فعال':'غیرفعال'}}</span><button class="icon-btn edit-btn" aria-label="ویرایش" @click="edit(p)"><Pencil :size="17"/></button></article></div></template>
  <template v-else-if="tab==='lessons'"><article v-for="l in rows" :key="l.id" class="academy-admin-row"><div><b>{{fa(l.position)}}. {{l.title}}</b><small>{{fa(l.minutes)}} دقیقه · {{l.video_url?'دارای لینک ویدئو':'متنی'}}</small></div><span class="status-tag" :class="l.published?'success':'inactive'">{{l.published?'منتشر شده':'پیش‌نویس'}}</span><button class="icon-btn edit-btn" aria-label="ویرایش" @click="edit(l)"><Pencil :size="17"/></button></article></template>
  <template v-else-if="tab==='questions'"><article v-for="q in rows" :key="q.id" class="academy-admin-row"><div><b>{{q.prompt}}</b><small>پاسخ صحیح: {{q.options[q.correct_index]}}</small></div><span class="status-tag" :class="q.published?'success':'inactive'">{{q.published?'فعال':'غیرفعال'}}</span><button class="icon-btn edit-btn" aria-label="ویرایش" @click="edit(q)"><Pencil :size="17"/></button></article></template>
  <template v-else-if="tab==='reviews'"><article v-for="a in data?.reviews?.data||[]" :key="a.id" class="academy-admin-row"><div><b>{{a.name}} · {{a.mobile}}</b><small>{{snapshot(a.package_snapshot).title}} · <b v-if="a.demo_skipped">رد کردن آزمایشی · </b>نمره {{fa(a.score)}} از ۱۰۰ · {{dateFa(a.submitted_at)}}</small><small v-if="a.review_note">{{a.review_note}}</small></div><span class="status-tag" :class="a.status==='approved'?'success':'gold'">{{labels[a.status]}}</span><button v-if="a.status==='pending'" class="btn subtle" @click="openReview(a)">بررسی</button></article>
   <div v-if="!data?.reviews?.data?.length" class="empty-state">درخواستی ثبت نشده است.</div>
   <div v-if="data?.reviews?.last_page>1" class="pagination"><span>صفحه {{fa(reviewPage)}}</span><div><button class="btn subtle" :disabled="reviewPage===1" @click="reviewPage--;load()">قبلی</button><button class="btn subtle" :disabled="reviewPage>=data.reviews.last_page" @click="reviewPage++;load()">بعدی</button></div></div>
  </template>
  <template v-else><article v-for="o in data?.orders?.data||[]" :key="o.id" class="academy-admin-row"><div><b>{{o.name}} · {{snapshot(o.snapshot).title}}</b><small>{{dateFa(o.paid_at)}} · {{o.reference}}</small></div><span>{{fa(snapshot(o.snapshot).price)}} تومان</span><span class="status-tag gold">صوری</span></article><div v-if="!data?.orders?.data?.length" class="empty-state">سفارشی وجود ندارد.</div><div v-if="data?.orders?.last_page>1" class="pagination"><span>صفحه {{fa(orderPage)}}</span><div><button class="btn subtle" :disabled="orderPage===1" @click="orderPage--;load()">قبلی</button><button class="btn subtle" :disabled="orderPage>=data.orders.last_page" @click="orderPage++;load()">بعدی</button></div></div></template>
 </section>
 <Teleport to="body"><dialog v-if="editor" ref="editorDialog" class="panel academy-review-dialog" dir="rtl" aria-labelledby="academy-editor-title" @close="editor=null"><div class="panel-head"><div><h3 id="academy-editor-title">{{form.id?'ویرایش':'افزودن'}} {{tabs.find(t=>t.key===editor)?.label}}</h3></div><button class="icon-btn" aria-label="بستن" @click="editorDialog.close()"><X :size="21"/></button></div>
  <div v-if="error" class="error-box" role="alert">{{error}}</div>
  <form class="form-stack" @submit.prevent="save">
   <template v-if="editor==='packages'"><label>عنوان<input v-model="form.title" required maxlength="120"></label><label>توضیحات<textarea v-model="form.description" required rows="3"></textarea></label><div class="form-grid"><label>قیمت (تومان)<MoneyInput :min="0" :max="1000000000" v-model="form.price" required/></label><label>اعتبار هدیه (تومان)<MoneyInput :min="0" :max="1000000000" v-model="form.gift" required/></label></div><label v-for="item in [{k:'training',l:'شامل آموزش'},{k:'market',l:'شامل دسترسی مشارکت'},{k:'featured',l:'پکیج پیشنهادی'},{k:'active',l:'قابل خرید'}]" :key="item.k" class="toggle-row"><input type="checkbox" v-model="form[item.k]">{{item.l}}</label></template>
   <template v-else-if="editor==='lessons'"><label>عنوان درس<input v-model="form.title" required maxlength="150"></label><label>محتوای درس<textarea v-model="form.body" rows="8" required></textarea></label><label>لینک ویدئو (HTTPS، اختیاری)<input type="url" v-model="form.video_url" dir="ltr"></label><div class="form-grid"><label>مدت (دقیقه)<input type="number" min="1" max="600" v-model.number="form.minutes" required><small v-if="Number.isFinite(form.minutes)&&form.minutes>=0" class="muted">معادل {{formatDuration(form.minutes)}}</small></label><label>ترتیب<input type="number" min="0" max="1000" v-model.number="form.position" required></label></div><label class="toggle-row"><input type="checkbox" v-model="form.published"> انتشار درس</label></template>
   <template v-else><label>متن سؤال<textarea v-model="form.prompt" rows="3" required></textarea></label><label v-for="(opt,i) in form.options" :key="i">گزینه {{fa(i+1)}}<input v-model="form.options[i]" required maxlength="500"></label><label>پاسخ صحیح<select v-model.number="form.correct_index"><option v-for="i in [0,1,2,3]" :key="i" :value="i">گزینه {{fa(i+1)}}</option></select></label><label class="toggle-row"><input type="checkbox" v-model="form.published"> فعال در آزمون‌های جدید</label></template>
   <div class="modal-actions"><button type="button" class="btn subtle" @click="editorDialog.close()">انصراف</button><button class="btn primary" :disabled="busy">ذخیره</button></div>
  </form>
 </dialog></Teleport>
 <Teleport to="body"><dialog v-if="review" ref="reviewDialog" class="panel academy-review-dialog" dir="rtl" aria-labelledby="review-title" @close="review=null"><div class="panel-head"><div><h3 id="review-title">بررسی صلاحیت {{review.name}}</h3><p>تصمیم و نام مدیر بررسی‌کننده ذخیره می‌شوند.</p></div><button class="icon-btn" aria-label="بستن" @click="reviewDialog.close()"><X :size="21"/></button></div>
  <div v-if="error" class="error-box" role="alert">{{error}}</div>
  <form class="form-stack" @submit.prevent="decide"><label>نتیجه<select v-model="review.decision"><option value="approve">تأیید صلاحیت</option><option value="reject">رد درخواست</option></select></label><label v-if="review.decision==='reject'" class="review-rejection-reason">دلیل رد درخواست<textarea v-model.trim="review.note" required maxlength="3000" rows="4"></textarea></label><div v-else class="hint">اگر پکیج امکان مشارکت داشته باشد، تأیید مدیر سطح ۲ و هدیه آزمایشی را فعال می‌کند. برای پکیج فقط آموزشی، نتیجه آموزش تأیید می‌شود.</div><div class="modal-actions"><button type="button" class="btn subtle" @click="reviewDialog.close()">انصراف</button><button class="btn primary" :disabled="busy">ثبت تصمیم</button></div></form>
 </dialog></Teleport>
</template>

<style scoped>
.academy-review-dialog{width:min(560px,calc(100vw - 24px));max-height:85dvh;margin:auto;overflow:auto;color:#f5f1e7;background:#20232d}
.review-rejection-reason{display:grid;gap:8px}
.review-rejection-reason textarea{display:block;width:100%;box-sizing:border-box;padding:10px 12px;resize:vertical;border:1px solid #ffffff30;border-radius:10px;background:#161820;color:inherit;font:inherit}
.review-rejection-reason textarea:focus-visible{outline:2px solid #ffdb52;outline-offset:2px}
.academy-review-dialog::backdrop{background:#090a10b8}
</style>
