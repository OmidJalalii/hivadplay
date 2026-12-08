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

export function gameMission(project,stage,now=Date.now()){
 const j=project?.journey;
 const future=d=>!!d&&Number.isFinite(Date.parse(d))&&Date.parse(d)>now;
 const out=(title,doing,waiting,you,next,extra={})=>({title,doing,waiting,you,next,tone:'waiting',...extra});
 if(!j)return out('در حال بررسی وضعیت','اطلاعات مرحله هنوز کامل نیست.','دریافت وضعیت ثبت‌شده از سامانه.','فعلاً اقدامی لازم نیست.','به‌روزرسانی وضعیت');
 if(j.paused)return out('مسیر فعلاً متوقف است','پروژه در وضعیت توقف ثبت شده است.','رفع توقف توسط مدیریت.','فعلاً رأی یا ورود جدید انجام ندهید.','اعلام وضعیت جدید',{tone:'blocked'});
 if(!stage){
  const steps=roadmapSteps(project,null);
  if(steps.length&&steps.every(s=>s.done))return out('مسیر ساخت ثبت‌شده تکمیل شد','تمام مراحل تعریف‌شده تکمیل شده‌اند.','گزارش‌های بعدی تیم، در صورت ثبت.','گزارش‌های بازی را دنبال کنید.','مشاهده گزارش‌های تولید',{tone:'success'});
  const l=j.launch;
  if(!l)return out('در انتظار آغاز مرحله','هنوز مرحله فعالی وجود ندارد.','فعال‌سازی مرحله توسط مدیریت.','فعلاً اقدامی لازم نیست.','اعلام مرحله بعد');
  if(l.ready)return out('آماده شروع ساخت','شرایط آغاز پروژه در بررسی فعلی برقرار است.','ثبت آغاز مسیر توسط مدیر؛ شروع خودکار نیست.','مشارکت شما ثبت شده؛ اقدام دیگری لازم نیست.','آماده‌سازی اولین مرحله',{checks:l.checks,tone:'success'});
  const open=l.market_status==='open'||l.market_status==='upcoming';
  return out(open?'در انتظار تکمیل شرایط آغاز':'در انتظار تعیین تکلیف شروع پروژه',
   open?'فرصت بازار هنوز پایان نیافته یا شرایط آغاز هنوز کامل نشده است.':'شرایط شروع ساخت هنوز کامل نیست.',
   open?'پایان فرصت یا تکمیل ظرفیت، سپس بررسی شروط آغاز.':'بررسی موارد باقی‌مانده توسط مدیریت.',
   'مشارکت شما ثبت شده است؛ پرداخت دیگری برای این انتظار لازم نیست.','فعال شدن مرحله ۳ پس از احراز همه شرایط',
   {checks:l.checks,deadline:l.market_status==='open'&&future(l.closes_at)?l.closes_at:null,tone:open?'waiting':'blocked'});
 }
 const name='مرحله '+stage.position+' · '+stage.title,active=stage.membership?.status==='active';
 const allowed=j.member_access&&j.demo;
 switch(stage.status){
  case 'preparation':return out('در حال آماده‌سازی مرحله',name+'؛ تیم در حال آماده‌کردن مسیر است.',future(stage.rest_until)?'پایان زمان آماده‌سازی و تأیید گزینه‌ها.':'تأیید گزینه‌ها و باز کردن ورود توسط مدیر.','فعلاً اقدامی لازم نیست.','باز شدن ورود به مرحله',{deadline:future(stage.rest_until)?stage.rest_until:null});
  case 'admission':
   if(!future(stage.gate_close_at))return out('مهلت ورود پایان یافته',name,'بررسی حد نصاب و ثبت نتیجه ورود توسط مدیر.','فعلاً اقدامی لازم نیست.','آغاز شورا یا اعلام وضعیت مرحله');
   if(active)return out('ورود شما تأیید شد',name,'پایان مهلت ورود و بررسی حد نصاب.','ورود شما ثبت شده؛ اقدامی لازم نیست.','آغاز شورا یا اجرای مرحله',{deadline:stage.gate_close_at,tone:'success'});
   if(allowed&&stage.quote?.allowed)return out('ورود به مرحله باز است',name,'ثبت انتخاب اعضا تا پایان مهلت.','در صورت تمایل شرایط ورود را بررسی و تأیید کنید.','بررسی ورود شما',{deadline:stage.gate_close_at,tone:'action',target:'entry',cta:'بررسی شرایط ورود'});
   return out('در حال مشاهده مرحله',name,'پایان ورود و بررسی شرایط.','ورود برای حساب شما در شرایط فعلی فعال نیست.','مشاهده وضعیت بعدی',{deadline:stage.gate_close_at});
  case 'awaiting_vote':return out('در انتظار آغاز شورا',name,'مدیر باید شورای تصمیم‌گیری را آغاز کند.','فعلاً اقدامی لازم نیست.','باز شدن رأی‌گیری');
  case 'voting':{
   const c=j.council;if(!c)return out('شورای بازی در جریان است',name,'دریافت وضعیت شورای ثبت‌شده.','اگر دسترسی شورا ندارید، مسیر بازی را دنبال کنید.','اعلام نتیجه شورا');
   const labels={discussion1:'گفت‌وگو و رأی اولیه',capital1:'بررسی و رأی · پنجره اول',discussion2:'گفت‌وگو و بررسی دوباره',capital2:'بررسی و رأی · پنجره دوم',locked_discussion:'گفت‌وگوی نهایی',final_vote:'رأی نهایی محرمانه',runoff:'دور دوم رأی‌گیری'};
   const live=!!labels[c.phase]&&future(c.deadline);
   if(!live){const wait={settle1:'پردازش پنجره اول',settle2:'پردازش پنجره دوم',final_due:'تثبیت نتیجه رأی',runoff_due:'تثبیت نتیجه دور دوم',tie_break:'ثبت رفع تساوی'}[c.phase]||'اعلام وضعیت بعدی شورا';return out(wait,name,'اقدام و ثبت نتیجه توسط مدیریت.','فعلاً اقدامی لازم نیست.','به‌روزرسانی وضعیت شورا');}
   const can=allowed&&c.has_seat;
   return out(labels[c.phase],name,'پایان بازه فعلی شورا؛ زمان بعدی طبق قواعد شورا.',
    can?(c.voted?'رأی شما ثبت شده؛ در صورت تمایل می‌توانید آن را بررسی کنید.':'در صورت تمایل گزینه‌ها را بررسی و رأی خود را ثبت کنید.'):'شما در حال مشاهده شورا هستید؛ ثبت رأی برای حساب شما فعال نیست.',
    'پایان بازه و اعلام گام بعدی',{deadline:c.deadline,tone:can&&!c.voted?'action':c.voted?'success':'waiting',...(can?{target:'council',cta:c.voted?'مشاهده رأی من':'ورود به شورا'}:{})});
  }
  case 'awaiting_delivery':return out('تیم در حال اجرای مرحله است',name,'ثبت گزارش اجرا و تکمیل مرحله توسط تیم و مدیر.','فعلاً اقدامی لازم نیست؛ گزارش‌های ساخت را دنبال کنید.','ثبت تکمیل مرحله و آماده‌سازی گام بعد');
  case 'blocked':return out('مرحله نیاز به بررسی دارد',name,'تعیین تکلیف حد نصاب، صلاحیت یا شرایط تصمیم‌گیری توسط مدیریت.','مشارکت ثبت‌شده شما حذف نمی‌شود؛ اقدامی لازم نیست.','اعلام تصمیم مدیریت',{tone:'blocked'});
  default:return out('در انتظار وضعیت بعدی',name,'ثبت وضعیت جدید توسط سامانه.','فعلاً اقدامی لازم نیست.','به‌روزرسانی وضعیت');
 }
}
