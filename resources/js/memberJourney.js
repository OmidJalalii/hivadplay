// Keep selection in the hash so refresh, links and Back preserve the game.
export function goToGame(id){const n=Number(id);if(Number.isSafeInteger(n)&&n>0)window.location.hash='#/stages?project='+n;}
export function takeRequestedProject(){const raw=new URLSearchParams(window.location.hash.split('?')[1]||'').get('project');const id=Number(raw);return Number.isSafeInteger(id)&&id>0?id:null;}
export function stageAction(s){
 if(!s)return {title:'در انتظار شروع مسیر',cta:'مشاهده بازی',actionable:false};
 if(s.status==='admission'&&s.membership?.status!=='active'&&s.quote?.allowed&&Date.parse(s.gate_close_at)>Date.now())return {title:'ورود به مرحله جدید',cta:'بررسی شرایط ورود',actionable:true,deadline:s.gate_close_at};
 if(s.status==='voting'&&s.membership?.status==='active')return {title:'شورای بازی شما فعال است',cta:'مشاهده شورا',actionable:true};
 return {title:({preparation:'تیم در حال آماده‌سازی است',admission:'در انتظار شروع شورا',awaiting_vote:'در انتظار آغاز شورا',voting:'شورا در جریان است',awaiting_delivery:'تیم در حال اجرای مرحله است',blocked:'مسیر فعلاً متوقف است',completed:'مرحله تکمیل شده',scheduled:'در انتظار شروع'})[s.status]||'مشاهده وضعیت',cta:'مشاهده مسیر',actionable:false};
}

/** The first two levels describe membership; the production roadmap starts at 3.
 * Do not compare missing stage IDs: uninitialized roadmap items are future items.
 */
export function roadmapSteps(project,currentStage){
 if(!project)return [];
 const actual=project.stages||[],planned=project.roadmap||[];
 const byPosition=new Map(actual.map((s,i)=>[Number(s.position||i+3),s]));
 const positions=[...new Set([...planned.map((_,i)=>i+3),...byPosition.keys()])].sort((a,b)=>a-b);
 return positions.map(position=>{
  const s=byPosition.get(position),plan=planned[position-3];
  const done=s?.status==='completed';
  const current=!!s&&s.id!=null&&currentStage?.id!=null&&s.id===currentStage.id&&!['scheduled','completed'].includes(s.status);
  return {...(plan||{}),...(s||{}),position,done,current,stateLabel:done?'تکمیل شده':current?(s.status==='blocked'?'مرحله فعلی · متوقف‌شده':'مرحله فعلی'):'در انتظار آغاز'};
 });
}
