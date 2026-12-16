<script setup>
import {computed} from 'vue';
import {Check,Trophy,ChevronDown} from 'lucide-vue-next';
import {dateFa,fa} from '../api';
import {formatDuration} from '../productionEstimate';
import OptionMedia from './OptionMedia.vue';

const props=defineProps({stages:{type:Array,required:true}});
const history=computed(()=>props.stages.filter(stage=>stage.result&&(stage.status==='completed'||stage.status==='awaiting_delivery'&&stage.result.locked_at)).map(stage=>{
 const byId=new Map((stage.options||[]).map(option=>[Number(option.id),option]));
 const groups=stage.result.questions?Object.values(stage.result.questions):stage.result.winner?[{
  question_id:'legacy',winner_ids:[stage.result.winner],fallback_reason:stage.result.fallback_reason,
 }]:[];
 return {...stage,groups:groups.filter(group=>group.winner_ids?.length).map(group=>({
  ...group,
  winners:group.winner_ids.map(id=>byId.get(Number(id))||{id,title:'گزینهٔ ثبت‌شده'}),
  otherOptions:[...byId.values()].filter(option=>
   (group.question_id==='legacy'||Number(option.stage_question_id)===Number(group.question_id))
   &&!group.winner_ids.some(id=>Number(id)===Number(option.id))),
 }))};
}).filter(stage=>stage.groups.length||stage.result.report));
const decisionReasons={
 leading_votes:'نتیجه با رأی‌های همین نوبت تعیین شد.',
 default_no_votes:'رأیی ثبت نشد و گزینهٔ پیش‌فرض انتخاب شد.',
 default_tie:'گزینهٔ پیش‌فرض در رفع تساوی استفاده شد.',
 default_unfilled:'جایگاه‌های باقی‌مانده با گزینه‌های پیش‌فرض پر شدند.',
 approved_order:'ترتیب ثبت گزینه‌های تأییدشده در انتخاب نهایی اثر داشت.',
};
const latestDecision=computed(()=>history.value.findLast(stage=>stage.groups.length)?.id);
</script>

<template>
 <section v-if="history.length" class="journey-history" aria-label="نتیجهٔ مراحل">
  <h3><Trophy :size="19" aria-hidden="true"/> نتیجهٔ مراحل</h3>
  <details v-for="item in history" :key="item.id" class="history-card" :open="item.id===latestDecision">
   <summary>
    <span class="history-icon"><Check :size="18" aria-hidden="true"/></span>
    <span class="history-heading">
     <b>{{item.title}}</b>
     <span v-if="item.groups.length" class="history-winners">{{item.groups.flatMap(group=>group.winners.map(option=>option.title)).join('، ')}}</span>
     <small v-else>خروجی مرحله ثبت شد</small>
    </span>
    <ChevronDown :size="17" class="history-chevron" aria-hidden="true"/>
   </summary>
   <div class="history-content">
    <small v-if="item.result.locked_at||item.result.completed_at">ثبت نتیجه · {{dateFa(item.result.locked_at||item.result.completed_at)}}</small>
    <section v-for="group in item.groups" :key="group.question_id" class="history-question">
     <h4 v-if="group.title">{{group.title}}</h4>
     <p v-if="decisionReasons[group.fallback_reason]" class="history-reason">{{decisionReasons[group.fallback_reason]}}</p>
     <article v-for="option in group.winners" :key="option.id" class="history-option">
      <b><Trophy :size="15" aria-hidden="true"/> {{option.title}} <span class="history-result-label">برنده</span></b>
      <p v-if="option.description">{{option.description}}</p>
      <img v-if="option.image_url" data-image-zoom tabindex="0" role="button" :src="option.image_url" :alt="option.title" loading="lazy">
      <OptionMedia v-if="option.media?.length" :option="option" :stage-id="item.id"/>
      <a v-if="option.video_url" :href="option.video_url" target="_blank" rel="noopener noreferrer">مشاهده ویدئو</a>
      <dl v-if="option.cost!=null||option.estimate_minutes||option.estimate_days">
       <div v-if="option.cost!=null"><dt>هزینه برآوردی</dt><dd>{{fa(option.cost)}} تومان</dd></div>
       <div v-if="option.estimate_minutes||option.estimate_days"><dt>زمان برآوردی اجرا</dt><dd>{{formatDuration(option.estimate_minutes??option.estimate_days*1440)}}</dd></div>
      </dl>
     </article>
     <ul v-if="group.otherOptions.length" class="history-other-options">
      <li v-for="option in group.otherOptions" :key="option.id">
       <span>{{option.title}}</span><span class="history-result-label">انتخاب نشد</span>
      </li>
     </ul>
    </section>
    <p v-if="item.result.report" class="history-report">{{item.result.report}}</p>
   </div>
  </details>
 </section>
</template>

<style scoped>
.journey-history{display:grid;gap:8px;margin-top:16px}
.journey-history h3{display:flex;align-items:center;gap:7px;margin:0 0 4px;color:#efd28b;font-size:.95rem}
.history-card{border:1px solid #d4b15b39;border-radius:13px;background:#1c1e26;overflow:hidden}
.history-card summary{display:flex;align-items:center;gap:10px;list-style:none;cursor:pointer;padding:10px 12px}
.history-card summary::-webkit-details-marker{display:none}
.history-card summary:focus-visible{outline:2px solid #efd28b;outline-offset:-3px}
.history-icon{display:grid;place-items:center;flex:0 0 34px;height:34px;border-radius:10px;background:#87bd971b;color:#a6d5af}
.history-heading{display:grid;gap:3px;flex:1;min-width:0;overflow-wrap:anywhere}
.history-winners{color:#f2cf83;font-size:.83rem}
.history-chevron{flex:none;color:#e1bf79}
.history-card[open] .history-chevron{transform:rotate(180deg)}
.history-content{display:grid;gap:10px;padding:12px;border-top:1px solid #ffffff16}
.history-content small,.history-option dt{color:#bfc0cb}
.history-question{display:grid;gap:8px}
.history-question h4,.history-reason,.history-option p,.history-report{margin:0;line-height:1.8;overflow-wrap:anywhere}
.history-reason{color:#e7c778}
.history-option{display:grid;gap:7px;padding:11px;background:#ffffff05;border:1px solid #ffffff14;border-radius:10px}
.history-option b{display:flex;align-items:center;gap:6px;color:#f2cf83}
.history-option b svg{flex:none}
.history-option img{display:block;width:100%;max-height:220px;object-fit:contain;background:#101116;border-radius:8px}
.history-option dl{display:flex;flex-wrap:wrap;gap:8px 20px;margin:0;font-size:.82rem}
.history-option dd{margin:3px 0 0}
.history-report{white-space:pre-line;color:#c5c5cd}
.history-result-label{margin-inline-start:auto;white-space:nowrap;font-size:.75rem;color:#c3c5cf}
.history-option .history-result-label{color:#abd9ba}
.history-other-options{display:grid;gap:4px;margin:0;padding:0;list-style:none}
.history-other-options li{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:7px 10px;background:#ffffff05;border-radius:8px;overflow-wrap:anywhere}
</style>
