<script setup>
import {formatDuration} from '../productionEstimate';
import {ref,computed,watch} from 'vue';
import {CheckCircle2,Vote,LockKeyhole,Trophy,Crown,ChevronDown,ChevronLeft,ChevronRight} from 'lucide-vue-next';
import {fa} from '../api';
import OptionMedia from './OptionMedia.vue';
import OptionSupport from './OptionSupport.vue';
import ContextHelp from './ContextHelp.vue';
const props=defineProps({stage:Object,council:Object,canVote:Boolean,busy:Boolean,admin:Boolean});
const emit=defineEmits(['vote','tie']);
const idx=ref(0),draft=ref([]),reason=ref('');
const questions=computed(()=>props.council.questions||[]);
const q=computed(()=>questions.value[Math.min(idx.value,questions.value.length-1)]);
const showQuestionNav=computed(()=>props.admin||questions.value.length>1);
watch(()=>questions.value.length,count=>{idx.value=Math.min(idx.value,Math.max(0,count-1));});
const completed=computed(()=>props.council.status==='completed');
const tieMode=computed(()=>props.admin&&props.council.phase==='tie_break'&&q.value?.result?.tie_ids?.length);
const limit=computed(()=>tieMode.value?q.value.result.needed:q.value?.max_choices||1);
const scores=computed(()=>completed.value?q.value?.result?.scores||{}:q.value?.public_support||{});
const options=computed(()=>{if(!q.value)return [];const ids=tieMode.value?q.value.result.tie_ids:q.value.allowed_ids;const list=props.stage.options.filter(o=>Number(o.stage_question_id)===Number(q.value.id)&&ids.includes(o.id));if(q.value.vote_public&&!completed.value&&q.value.rank_order?.length){const ranks=new Map(q.value.rank_order.map((id,i)=>[id,i]));return list.sort((a,b)=>(ranks.get(a.id)??999)-(ranks.get(b.id)??999)||a.id-b.id);}return (q.value.vote_public||completed.value)?list.sort((a,b)=>(completed.value?Number(q.value.result?.winner_ids?.includes(b.id))-Number(q.value.result?.winner_ids?.includes(a.id)):0)||(Number(scores.value[b.id]?.score??scores.value[b.id]??0)-Number(scores.value[a.id]?.score??scores.value[a.id]??0))||a.id-b.id):list;});
const leadingOption=computed(()=>{
 const first=options.value[0];
 if(!first)return null;
 if(completed.value)return q.value?.result?.winner_ids?.includes(first.id)?first.id:null;
 return q.value?.vote_public&&q.value.rank_order?.[0]===first.id
  &&Object.values(scores.value).some(score=>Number(score)>0)?first.id:null;
});
const tieOptions=computed(()=>q.value?.result?.tie_ids?.join(',')||'');
watch([()=>q.value?.id,tieMode,tieOptions],()=>{draft.value=[];reason.value='';});
const editable=computed(()=>tieMode.value||(!props.admin&&props.canVote&&q.value?.can_answer));
const selected=computed(()=>tieMode.value?draft.value:q.value?.own_choices||[]);
const previousTitles=computed(()=>{
 if(props.admin||completed.value||selected.value.length)return [];
 const titles=new Map(props.stage.options.map(option=>[option.id,option.title]));
 return (q.value?.previous_choices||[]).map(id=>titles.get(id)).filter(Boolean);
});
function toggle(id){
 if(!editable.value||props.busy)return;
 const current=selected.value;
 let next;
 if(current.includes(id))next=current.filter(value=>value!==id);
 else if(limit.value===1)next=[id];
 else if(current.length<limit.value)next=[...current,id];
 else return;
 if(tieMode.value){draft.value=next;return;}
 emit('vote',{question_id:q.value.id,option_ids:next});
}
function saveTie(){
 emit('tie',{question_id:q.value.id,option_ids:draft.value,reason:reason.value});
}
const fallbackReasons={
 approved_order:'حد نصاب کامل نشد. برای جایگاه‌های باقی‌مانده از ترتیب ثبت گزینه‌های تأییدشده استفاده شد.',
 leading_votes:'حد نصاب کامل نشد. نتیجه با رأی‌های همین نوبت تعیین شد.',
 default_tie:'حد نصاب کامل نشد و در امتیازها تساوی بود. گزینه‌های پیش‌فرض نتیجه را کامل کردند.',
 default_no_votes:'رأیی ثبت نشد. گزینه‌های پیش‌فرض انتخاب شدند.',
 default_unfilled:'رأی‌های این نوبت همهٔ جایگاه‌های برنده را پر نکردند. بقیه از گزینه‌های پیش‌فرض انتخاب شدند.',
};
const defaultTitles=computed(()=>props.stage.options.filter(option=>q.value?.default_option_ids?.includes(option.id)).map(option=>option.title));
function support(id){const total=Object.values(scores.value).reduce((n,v)=>n+Number(v?.score??v??0),0);return total?Math.round(100*Number(scores.value[id]?.score??scores.value[id]??0)/total):0;}
</script>
<template><section v-if="q" class="question-ballot">
 <div v-if="showQuestionNav" class="question-nav"><button type="button" class="icon-btn" :disabled="idx===0||busy" aria-label="سؤال قبلی" @click="idx--"><ChevronRight :size="20"/></button><b>سؤال {{fa(idx+1)}} از {{fa(questions.length)}}</b><button type="button" class="icon-btn" :disabled="idx>=questions.length-1||busy" aria-label="سؤال بعدی" @click="idx++"><ChevronLeft :size="20"/></button></div>
 <div v-if="showQuestionNav" class="question-progress"><button v-for="(item,i) in questions" :key="item.id" type="button" :aria-label="'سؤال '+fa(i+1)" :aria-current="i===idx?'step':undefined" :class="{current:i===idx,answered:item.own_choices?.length}" :disabled="busy" @click="idx=i">{{fa(i+1)}}</button></div>
 <h3>{{q.title}} <ContextHelp v-if="!admin&&editable&&!completed" :tip-key="'vote-how-'+stage.id+'-'+q.id" title="چطور رأی بدهم؟" anchored>با انتخاب گزینه، رأی شما همان لحظه ثبت می‌شود. تا پایان مهلت می‌توانید انتخابتان را تغییر دهید.</ContextHelp></h3><p v-if="q.description" class="justify">{{q.description}}</p>
 <div class="question-rules">
  <small>{{fa(q.max_choices)}} انتخاب مجاز · {{fa(q.winner_count)}} برنده <template v-if="!q.vote_public&&!completed"> · <LockKeyhole :size="13"/> نتیجه فعلاً مخفی است</template></small>
  <ContextHelp v-if="!completed" :tip-key="'vote-fallback-'+stage.id+'-'+q.id" title="اگر رأی کافی ثبت نشود چه می‌شود؟">
   <span>ابتدا رأی‌های ثبت‌شده در همین نوبت حساب می‌شوند. اگر هنوز جای برنده‌ای خالی باشد، اول گزینه‌های پیش‌فرض و بعد گزینه‌های تأییدشده به ترتیب ثبت انتخاب می‌شوند.</span>
   <span v-if="defaultTitles.length">گزینهٔ پیش‌فرض این سؤال {{defaultTitles.join('، ')}} است.</span>
  </ContextHelp>
 </div>
 <p v-if="tieMode" class="hint">برای رفع تساوی، {{fa(limit)}} گزینه از میان گزینه‌های مساوی انتخاب کنید و دلیل را ثبت کنید.</p>
 <p v-else-if="council.phase==='runoff'&&!q.can_answer" class="hint">این سؤال به دور دوم نیاز ندارد.</p>
 <p v-if="previousTitles.length" class="hint">
  <strong>انتخاب نوبت قبلی شما</strong> {{previousTitles.join('، ')}}
 </p>
 <p v-if="completed&&fallbackReasons[q.result?.fallback_reason]" class="academy-success">{{fallbackReasons[q.result.fallback_reason]}}</p>
 <TransitionGroup name="question-rank" tag="div" class="question-options" data-vote-options tabindex="-1" role="group" aria-label="گزینه‌های رأی">
  <article v-for="o in options" :key="o.id" class="question-option"
   :class="{chosen:admin&&selected.includes(o.id),'council-leading-option':leadingOption===o.id,winner:completed&&q.result?.winner_ids?.includes(o.id)}"
   :data-personal-choice="!admin&&selected.includes(o.id)">
   <details class="council-option-details">
    <summary class="question-option-heading">
     <b>{{o.title}}</b>
     <span v-if="!admin&&selected.includes(o.id)" class="council-personal-mark"><CheckCircle2 :size="13" aria-hidden="true"/> انتخاب شما</span>
     <span v-if="leadingOption===o.id" class="council-leader-mark" role="img" :aria-label="completed?'گزینهٔ برنده':'رتبهٔ اول'"><Crown :size="15" aria-hidden="true"/></span>
     <small v-if="completed&&q.result?.winner_ids?.length"><template v-if="q.result.winner_ids.includes(o.id)"><Trophy :size="16"/> برنده</template><template v-else>انتخاب نشد</template></small>
     <ChevronDown :size="16" aria-hidden="true"/>
    </summary>
    <div class="question-option-details">
     <img data-image-zoom tabindex="0" role="button" v-if="o.image_url" :src="o.image_url" :alt="o.title" loading="lazy">
     <OptionMedia :option="o" :stage-id="stage.id"/>
     <p v-if="o.description" class="justify">{{o.description}}</p>
     <small v-if="o.estimate_minutes">زمان اجرا {{formatDuration(o.estimate_minutes)}}</small>
     <a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer">مشاهده ویدئو</a>
    </div>
   </details>
   <OptionSupport v-if="q.vote_public||(completed&&scores[o.id]!==undefined)"
    :title="o.title" :percent="support(o.id)" :show-voters="q.vote_public" :voters="q.public_voters?.[o.id]"/>
   <button v-if="editable" type="button" class="vote-select" :aria-pressed="selected.includes(o.id)" :disabled="busy||(!selected.includes(o.id)&&selected.length>=limit&&limit!==1)" @click="toggle(o.id)"><component :is="selected.includes(o.id)?CheckCircle2:Vote" :size="17"/>{{selected.includes(o.id)?(tieMode?'انتخاب شده':'لغو انتخاب'):'انتخاب گزینه'}}</button>
  </article>
 </TransitionGroup>
 <div v-if="tieMode" class="question-save">
  <label>دلیل رفع تساوی<textarea v-model="reason" rows="2" maxlength="3000"/></label>
  <button type="button" class="btn primary" :disabled="busy||draft.length!==limit||!reason.trim()" @click="saveTie">ثبت رفع تساوی</button>
 </div>
 <p v-if="!admin&&editable&&!completed&&(busy||selected.length)" role="status" class="vote-saved">{{busy?'در حال ثبت…':'انتخاب شما ثبت شد.'}}</p><small v-if="completed&&q.result?.round===2">امتیازهای نمایش‌داده‌شده مربوط به گزینه‌های حاضر در دور دوم است.</small><p v-if="completed" class="academy-success"><Trophy :size="20"/> نتیجه سؤال قطعی شد.</p><p v-if="council.status==='blocked'" class="hint">نتیجه قطعی نشده است؛ حد نصاب یا شرایط شورا کامل نیست.</p>
 </section></template>
<style scoped>.question-ballot{display:grid;gap:10px;min-width:0}.question-nav{display:flex;align-items:center;justify-content:space-between;color:#eac66f}.question-progress{display:flex;gap:5px;overflow:auto}.question-progress button{flex:none;width:33px;height:33px;border:1px solid #ffffff25;background:none;color:#ddd;border-radius:50%;font:inherit;cursor:pointer}.question-progress button.current{border-color:#efd28b;color:#efd28b}.question-progress button.answered{background:#2c4138}.question-ballot h3{margin:0;color:#efd28b}.question-ballot small{color:#bfc1ca;font-size:12px}.question-ballot small svg{display:inline;vertical-align:middle}.question-options{display:grid;gap:8px}.question-option{display:grid;gap:8px;padding:12px;border:1px solid #ffffff1c;border-radius:13px;background:#23252d;min-width:0}.question-option.chosen{border-color:#d4b15b99}.question-option.winner{border-color:#83c8ad}.question-option-heading{display:flex;justify-content:space-between;align-items:center;gap:6px}.question-option img{max-width:100%;max-height:240px;object-fit:contain;border-radius:9px}.question-save{display:grid;gap:6px}.question-rank-move{transition:transform .45s cubic-bezier(.2,.7,.25,1)}@media(prefers-reduced-motion:reduce){.question-rank-move{transition:none}}.question-option-heading{cursor:pointer;list-style:none}.question-option-heading::-webkit-details-marker{display:none}.question-option-heading b{flex:1}.question-option-details{display:grid;gap:8px;padding-block-start:10px}.question-option details[open]>.question-option-heading>svg{transform:rotate(180deg)}
.question-rules{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
</style>
