// Keep selection in the hash so refresh, links and Back preserve the game.
export function goToGame(id){const n=Number(id);if(Number.isSafeInteger(n)&&n>0)window.location.hash='#/stages?project='+n;}
export function takeRequestedProject(){const raw=new URLSearchParams(window.location.hash.split('?')[1]||'').get('project');const id=Number(raw);return Number.isSafeInteger(id)&&id>0?id:null;}
export function stageAction(s){
 if(!s)return {title:'در انتظار شروع مسیر',cta:'مشاهده بازی',actionable:false};
 if(s.status==='admission'&&s.membership?.status!=='active'&&s.quote?.allowed&&Date.parse(s.gate_close_at)>Date.now())return {title:'ورود به مرحله جدید',cta:'بررسی شرایط ورود',actionable:true,deadline:s.gate_close_at};
 if(s.status==='voting'&&s.membership?.status==='active')return {title:'شورای بازی شما فعال است',cta:'مشاهده شورا',actionable:true};
 return {title:({preparation:'تیم در حال آماده‌سازی است',admission:'در انتظار شروع شورا',awaiting_vote:'رأی‌گیری هنوز شروع نشده است',voting:'شورا در جریان است',awaiting_delivery:'تیم در حال اجرای مرحله است',blocked:'مسیر فعلاً متوقف است',completed:'مرحله تکمیل شده',scheduled:'در انتظار شروع'})[s.status]||'مشاهده وضعیت',cta:'مشاهده مسیر',actionable:false};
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
 if(!j)return out('در حال بررسی وضعیت','اطلاعات مرحله هنوز کامل نیست.','دریافت وضعیت ثبت‌شده از سامانه.','فعلاً کاری لازم نیست انجام دهید.','به‌روزرسانی وضعیت');
 if(j.paused)return out('مسیر فعلاً متوقف است','این بازی فعلاً متوقف شده است.','مدیر باید اجازه ادامه ساخت را بدهد.','فعلاً نمی‌توانید وارد مرحله جدید شوید یا رأی بدهید.','اعلام وضعیت جدید',{tone:'blocked'});
 if(!stage){
  const steps=roadmapSteps(project,null);
  if(steps.length&&steps.every(s=>s.done))return out('مسیر ساخت ثبت‌شده تکمیل شد','تمام مراحل تعریف‌شده تکمیل شده‌اند.','گزارش‌های بعدی تیم، در صورت ثبت.','گزارش‌های بازی را دنبال کنید.','مشاهده گزارش‌های تولید',{tone:'success'});
  const l=j.launch;
  if(!l)return out('در انتظار آغاز مرحله','هنوز مرحله فعالی وجود ندارد.','فعال‌سازی مرحله توسط مدیریت.','فعلاً کاری لازم نیست انجام دهید.','اعلام مرحله بعد');
  if(l.ready)return out('بازی آماده شروع ساخت است','همه شرایط لازم برای شروع ساخت فراهم شده است.','مدیر باید ساخت بازی را آغاز کند.','مشارکت شما ثبت شده؛ اقدام دیگری لازم نیست.','آماده‌سازی اولین مرحله',{checks:l.checks,tone:'success'});
  const open=l.market_status==='open'||l.market_status==='upcoming';
  return out(l.market_status==='upcoming'?'ثبت مشارکت هنوز شروع نشده است':open?'ثبت مشارکت اعضا هنوز تمام نشده است':'ساخت بازی هنوز شروع نشده است',
   open?'این بازی هنوز وارد مرحله ساخت نشده است.':'بعضی از شرایط لازم برای شروع ساخت هنوز آماده نیست.',
   l.market_status==='upcoming'?'ابتدا باید مهلت ثبت مشارکت باز شود.':open?'ثبت مشارکت تا پایان مهلت ادامه دارد، مگر اینکه ظرفیت بازی زودتر پر شود. پس از آن مدیر بررسی می‌کند که بودجه و تعداد اعضا برای شروع ساخت کافی است یا نه.':'مدیر باید موارد آماده‌نشده در فهرست بالا را بررسی کند.',
   'مشارکت شما ثبت شده است. فعلاً نیازی به پرداخت یا انجام کار دیگری ندارید.','وقتی همه شرایط آماده شد، مدیر مرحله ۳ را آماده می‌کند.',
   {checks:l.checks,deadline:l.market_status==='open'&&future(l.closes_at)?l.closes_at:null,tone:open?'waiting':'blocked'});
 }
 const name='مرحله '+stage.position+' · '+stage.title,active=stage.membership?.status==='active';
 const allowed=j.member_access&&j.demo;
 switch(stage.status){
  case 'preparation':return out('در حال آماده‌سازی مرحله',name+'؛ تیم در حال آماده‌کردن مسیر است.',future(stage.rest_until)?'تیم باید آماده‌سازی را تمام کند و مدیر گزینه‌ها را تأیید کند.':'مدیر باید گزینه‌ها را تأیید کند و اجازه ورود اعضا را بدهد.','فعلاً کاری لازم نیست انجام دهید.','باز شدن ورود به مرحله',{deadline:future(stage.rest_until)?stage.rest_until:null});
  case 'admission':
   if(!future(stage.gate_close_at))return out('مهلت ورود تمام شده است',name,'مدیر بررسی می‌کند که تعداد اعضای واردشده و مبالغ مشارکت آن‌ها شرایط لازم را دارد یا نه.','فعلاً کاری لازم نیست انجام دهید.','آغاز شورا یا اعلام وضعیت مرحله');
   if(active)return out('ورود شما تأیید شد',name,'مهلت ورود باید تمام شود تا مدیر تعداد اعضا و شرایط آن‌ها را بررسی کند.','ورود شما ثبت شده؛ اقدامی لازم نیست.','آغاز شورا یا اجرای مرحله',{deadline:stage.gate_close_at,tone:'success'});
   if(allowed&&stage.quote?.allowed)return out('ورود به مرحله باز است',name,'اعضا تا پایان مهلت تصمیم می‌گیرند وارد این مرحله شوند یا نه.','در صورت تمایل شرایط ورود را بررسی و تأیید کنید.','بررسی ورود شما',{deadline:stage.gate_close_at,tone:'action',target:'entry',cta:'بررسی شرایط ورود'});
   return out('در حال مشاهده مرحله',name,'پایان ورود و بررسی شرایط.','ورود برای حساب شما در شرایط فعلی فعال نیست.','مشاهده وضعیت بعدی',{deadline:stage.gate_close_at});
  case 'awaiting_vote':return out('رأی‌گیری هنوز شروع نشده است',name,'مدیر باید رأی‌گیری را باز کند.','فعلاً کاری لازم نیست انجام دهید.','باز شدن رأی‌گیری');
  case 'voting':{
   const c=j.council;if(!c)return out('شورای بازی در جریان است',name,'دریافت وضعیت شورای ثبت‌شده.','اگر دسترسی شورا ندارید، مسیر بازی را دنبال کنید.','اعلام نتیجه شورا');
   const labels={discussion1:'گفت‌وگو و رأی اولیه',capital1:'بررسی و رأی · پنجره اول',discussion2:'گفت‌وگو و بررسی دوباره',capital2:'بررسی و رأی · پنجره دوم',locked_discussion:'گفت‌وگوی نهایی',final_vote:'رأی نهایی محرمانه',runoff:'دور دوم رأی‌گیری'};
   const live=!!labels[c.phase]&&future(c.deadline);
   if(!live){const wait={settle1:'بررسی درخواست‌های افزایش مشارکت اول',settle2:'بررسی درخواست‌های افزایش مشارکت دوم',final_due:'در انتظار اعلام نتیجه رأی‌گیری',runoff_due:'در انتظار اعلام نتیجه دور دوم',tie_break:'رأی‌ها برابرند؛ منتظر تصمیم نهایی هستیم'}[c.phase]||'اعلام وضعیت بعدی شورا';return out(wait,name,'اقدام و ثبت نتیجه توسط مدیریت.','فعلاً کاری لازم نیست انجام دهید.','به‌روزرسانی وضعیت شورا');}
   const can=allowed&&c.has_seat;
   return out(labels[c.phase],name,'این نوبت رأی‌گیری باید تمام شود تا مرحله بعد مشخص شود.',
    can?(c.voted?'رأی شما ثبت شده؛ در صورت تمایل می‌توانید آن را بررسی کنید.':'در صورت تمایل گزینه‌ها را بررسی و رأی خود را ثبت کنید.'):'شما در حال مشاهده شورا هستید؛ ثبت رأی برای حساب شما فعال نیست.',
    'پس از پایان مهلت، گام بعدی مشخص می‌شود.',{deadline:c.deadline,tone:can&&!c.voted?'action':c.voted?'success':'waiting',...(can?{target:'council',cta:c.voted?'مشاهده رأی من':'ورود به شورا'}:{})});
  }
  case 'awaiting_delivery':return out('تیم در حال اجرای مرحله است',name,'تیم باید کار این مرحله را تمام کند و مدیر گزارش آن را تأیید کند.','فعلاً اقدامی لازم نیست؛ گزارش‌های ساخت را دنبال کنید.','ثبت تکمیل مرحله و آماده‌سازی گام بعد');
  case 'blocked':return out('مرحله نیاز به بررسی دارد',name,'مدیر باید بررسی کند چرا تعداد اعضا یا شرایط لازم برای ادامه مرحله کافی نبوده است.','مبلغ ثبت‌شده شما باقی می‌ماند. فعلاً کاری لازم نیست انجام دهید.','اعلام تصمیم مدیریت',{tone:'blocked'});
  default:return out('در انتظار وضعیت بعدی',name,'ثبت وضعیت جدید توسط سامانه.','فعلاً کاری لازم نیست انجام دهید.','به‌روزرسانی وضعیت');
 }
}

export function journeyLevels(project,currentStage){
 const steps=roadmapSteps(project,currentStage),next=steps.find(s=>!s.done);
 return [
  {position:1,title:'شروع عضویت',description:'انتخاب آموزش یا شرکت مستقیم در آزمون',state:'completed',stateLabel:'انجام شده'},
  {position:2,title:'ورود به بازار',description:'قبولی در آزمون، تأیید مدیر و انتخاب بازی',state:'completed',stateLabel:'انجام شده'},
  ...steps.map(s=>({...s,state:s.done?'completed':s.current?'current':!currentStage&&s.position===next?.position?'next':'future',
   stateLabel:s.done?'انجام شده':s.current?(s.status==='blocked'||project.journey?.paused?'متوقف شده':'مرحله فعلی'):!currentStage&&s.position===next?.position?'مرحله بعد':'هنوز شروع نشده'}))
 ];
}
export function journeySections(project,stage,mission){
 const s=project?.journey?.sections;
 const completed=Number(s?.completed_stages??project?.stages?.filter(x=>x.status==='completed').length??0);
 const report=Number(s?.latest_report_id||0),missing=Number(s?.missing_reports||0);
 const reports=report>0||missing>0,club=completed>0;
 const auto=mission?.tone==='action'?null:report>0?'reports:'+report:club?'club:'+completed:null;
 return {reports,club,finance:true,missing,auto,stageDetails:!!stage&&!['preparation','scheduled'].includes(stage.status)};
}
