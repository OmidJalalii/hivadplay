// Keep selection in the hash so refresh, links and Back preserve the game.
export function goToGame(id){const n=Number(id);if(Number.isSafeInteger(n)&&n>0)window.location.hash='#/stages?project='+n;}
export function takeRequestedProject(){const raw=new URLSearchParams(window.location.hash.split('?')[1]||'').get('project');const id=Number(raw);return Number.isSafeInteger(id)&&id>0?id:null;}
export function workshopMemberUrl(origin, projectId, separateHost=true){
 const url=new URL('/login',origin);
 if(separateHost&&url.protocol==='http:'){
  if(url.hostname==='127.0.0.1')url.hostname='localhost';
  else if(url.hostname==='localhost'||url.hostname==='[::1]')url.hostname='127.0.0.1';
 }
 url.hash='/stages?project='+projectId;
 return url.href;
}
export function stageAction(s){
 if(!s)return {title:'در انتظار شروع مسیر',cta:'مشاهده بازی',actionable:false};
 if(s.status==='preparation'&&Number(s.position)===3)return {title:'در انتظار شروع',cta:'مشاهده مسیر',actionable:false};
 if(s.status==='admission'&&s.membership?.status!=='active'&&s.quote?.allowed&&Date.parse(s.gate_close_at)>Date.now())return {title:'ورود به مرحله جدید',cta:'بررسی شرایط ورود',actionable:true,deadline:s.gate_close_at};
 if(s.status==='voting'&&s.membership?.status==='active')return {title:'شورای بازی شما فعال است',cta:'مشاهده شورا',actionable:true};
 return {title:({preparation:'تیم در حال آماده‌سازی است',admission:'در انتظار شروع شورا',awaiting_vote:'رأی‌گیری هنوز شروع نشده است',voting:'شورا در جریان است',awaiting_delivery:'تیم در حال اجرای مرحله است',blocked:'مسیر فعلاً متوقف است',completed:'مرحله تکمیل شده',scheduled:'در انتظار شروع'})[s.status]||'مشاهده وضعیت',cta:'مشاهده مسیر',actionable:false};
}

/** The first two levels describe membership; the production roadmap starts at 3.
 * Do not compare missing stage IDs: uninitialized roadmap items are future items.
 */
export const capitalUnavailable={
 capacity:'ظرفیت مشارکت بازی پر شده است.',
 share:'سهم شما به سقف مجاز رسیده است.',
 round:'سقف افزایش مشارکت این نوبت تکمیل شده است.',
 wallet:'اعتبار قابل استفادهٔ کیف پول شما کافی نیست.',
};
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

export function automaticStageEntry(stage){
 return Number(stage?.position)===3&&Number(stage?.rules?.entry_min)===0
  ||stage?.rules?.flow_mode==='compact'&&stage?.quote?.allowed&&stage.quote.required===0;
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
  if(l.market_status==='open'&&l.closes_at&&Number.isFinite(Date.parse(l.closes_at))&&!future(l.closes_at))return out('مهلت ثبت مشارکت تمام شده است','زمان ثبت مشارکت به پایان رسیده است.','مدیر باید شرایط شروع ساخت را بررسی کند.','فعلاً کاری لازم نیست انجام دهید. برای دیدن نتیجه، بعداً دوباره به این صفحه سر بزنید.','اعلام وضعیت شروع ساخت',{checks:l.checks});
  const open=l.market_status==='open'||l.market_status==='upcoming';
  return out(l.market_status==='upcoming'?'ثبت مشارکت هنوز شروع نشده است':open?'ثبت مشارکت اعضا هنوز تمام نشده است':'ساخت بازی هنوز شروع نشده است',
   open?'این بازی هنوز وارد مرحله ساخت نشده است.':'بعضی از شرایط لازم برای شروع ساخت هنوز آماده نیست.',
   l.market_status==='upcoming'?'ابتدا باید مهلت ثبت مشارکت باز شود.':open?'ثبت مشارکت تا پایان مهلت ادامه دارد، مگر اینکه ظرفیت بازی زودتر پر شود. پس از آن مدیر بررسی می‌کند که بودجه و تعداد اعضا برای شروع ساخت کافی است یا نه.':'مدیر باید موارد آماده‌نشده در فهرست بالا را بررسی کند.',
   'مشارکت شما ثبت شده است. فعلاً نیازی به پرداخت یا انجام کار دیگری ندارید.','وقتی همه شرایط آماده شد، مدیر مرحله ۳ را آماده می‌کند.',
   {checks:l.checks,deadline:l.market_status==='open'&&future(l.closes_at)?l.closes_at:null,deadlineKind:'market',tone:open?'waiting':'blocked'});
 }
 const name='مرحله '+stage.position+' · '+stage.title,active=stage.membership?.status==='active';
 const allowed=j.member_access&&j.demo;
 switch(stage.status){
  case 'preparation':{
   const deadline=future(stage.rest_until)?stage.rest_until:null;
   if(Number(stage.position)===3)return out('در انتظار شروع',name,'ورود به مرحله اول پس از آماده‌سازی و تأیید مدیر باز می‌شود.','فعلاً کاری لازم نیست انجام دهید.','باز شدن ورود به مرحله اول',{deadline,deadlineKind:'first_preparation'});
   return out(deadline?'زمان استراحت و انتظار':'در حال آماده‌سازی مرحله',name+'؛ تیم در حال آماده‌کردن مسیر است.',deadline?'تیم باید آماده‌سازی را تمام کند و مدیر گزینه‌ها را تأیید کند.':'پس از تأیید گزینه‌ها، ورود در زمان مقرر باز می‌شود.','فعلاً کاری لازم نیست انجام دهید.','باز شدن ورود به مرحله',{deadline,deadlineKind:'preparation'});
  }
  case 'admission':
  case 'awaiting_vote':{
   const progress=stage.admission_progress;
   const open=stage.status==='admission'&&future(stage.gate_close_at);
   const decision=stage.rules?.decision!==false;
   const count=progress?new Intl.NumberFormat('fa-IR').format(progress.qualified):null;
   const required=progress?new Intl.NumberFormat('fa-IR').format(progress.required):null;
   const quorum=progress&&progress.qualified<progress.required
    ? 'تا این لحظه '+count+' نفر واجد شرایط وارد شده‌اند. حداقل '+required+' نفر لازم است.'
    : progress&&!progress.distribution_ok?'شرط سهم مشارکت اعضا هنوز برقرار نیست.':'';
   const waiting=open?'فرصت ورود اعضا هنوز باز است.'+(quorum?' '+quorum:progress?' اعضای لازم برای ادامه وارد شده‌اند.':'')
    :quorum||'مهلت ورود تمام شده و سامانه در حال آماده‌کردن گام بعدی است.';
   const next='با پایان مهلت ورود یا تکمیل حد نصاب و شرط سهم اعضا، زمان‌بندی خودکار شروع می‌شود.';
   const timer=open?{deadline:stage.gate_close_at,deadlineKind:'admission'}:{};
   if(active&&decision&&j.member_access){
    const first=stage.rules?.decision_steps?.[0];
    const chatOpen=stage.rules?.flexible_flow?!!first?.chat_open:!first||first.kind==='discussion';
    return out(first?.title||(chatOpen?'گفتگوی اعضا':'نوبت اول شورا'),name,
     (first?.description?first.description+' ':'')+waiting,
     (chatOpen?'می‌توانید از همین حالا گفتگو کنید.':'می‌توانید گزینه‌های نوبت اول را بررسی کنید.')+' تایمر نوبت هنوز شروع نشده است.',
     next,{...timer,tone:'action',target:chatOpen?'chat':'entry',cta:chatOpen?'ورود به گفتگو':'مشاهده گزینه‌ها'});
   }
   if(active)return out('ورود شما ثبت شد',name,waiting,'زمان‌بندی مرحله خودکار شروع می‌شود.',next,{...timer,tone:'success'});
   if(allowed&&automaticStageEntry(stage))return out(open?'ورود شما هنوز ثبت نشده است':'مهلت ورود تمام شده است',name,
    (open?'سامانه ورود رایگان شما را خودکار بررسی می‌کند. ':'')+waiting,'نیازی به پرداخت یا تأیید دستی ندارید.',next,timer);
   if(open&&allowed&&stage.quote?.allowed)return out('ورود به مرحله باز است',name,waiting,'برای شرکت، شرایط ورود را بررسی و تأیید کنید.',next,{...timer,tone:'action',target:'entry',cta:'بررسی شرایط ورود'});
   return out(open?'در حال مشاهدهٔ مرحله':'مهلت ورود تمام شده است',name,waiting,
    !j.member_access?'صلاحیت حساب برای ورود به این مرحله فعال نیست.':'در حال حاضر امکان ثبت ورود برای حساب شما وجود ندارد.',next,timer);
  }
  case 'voting':{
   const c=j.council;if(!c)return out('شورای بازی در جریان است',name,'دریافت وضعیت شورای ثبت‌شده.','اگر دسترسی شورا ندارید، مسیر بازی را دنبال کنید.','اعلام نتیجه شورا');
   const labels={discussion1:Number(stage.position)===3?'معارفه و انتخاب اولیه':'گفت‌وگو و انتخاب اولیه',capital1:'بررسی و رأی · پنجره اول',discussion2:'گفت‌وگو و بررسی دوباره',capital2:'بررسی و رأی · پنجره دوم',locked_discussion:'گفت‌وگوی نهایی',final_vote:'رأی نهایی محرمانه',runoff:'دور دوم رأی‌گیری'};
   if(c.flow_mode==='compact'&&c.phase==='discussion1')labels.discussion1='گفتگو و انتخاب اولیه';
   if(c.decision_steps?.length){labels.discussion1='گفتگو';labels.capital1='افزایش اختیاری مشارکت';}if(c.vote_public)labels.final_vote='رأی نهایی شفاف';
   if(/^settle\d+$/.test(c.phase))return out('در حال باز شدن نوبت بعدی',name,'مهلت افزایش مشارکت تمام شد.','نوبت بعدی خودکار باز می‌شود.','');
   const live=Boolean(labels[c.phase]||c.current_step)&&future(c.deadline);
   if(!live){const wait={final_due:'در انتظار اعلام نتیجه رأی‌گیری',runoff_due:'در انتظار اعلام نتیجه دور دوم',tie_break:'رأی‌ها برابرند؛ منتظر تصمیم نهایی هستیم'}[c.phase]||'اعلام وضعیت بعدی شورا';return out(wait,name,'بررسی شرایط و ثبت نتیجه؛ موارد استثنایی با مدیریت.','فعلاً کاری لازم نیست انجام دهید.','به‌روزرسانی وضعیت شورا');}
   if(c.decision_steps?.length&&['discussion1','capital1'].includes(c.phase)){const chat=c.phase==='discussion1';return out(labels[c.phase],name,chat?'در این نوبت فقط گفتگو انجام می‌شود.':'افزایش مشارکت اختیاری است.',allowed&&c.has_seat?(chat?'گزینه‌ها را بررسی کنید و نظر خود را در گفتگو بنویسید.':'در صورت تمایل میزان مشارکت را افزایش دهید.'):'در حال مشاهده این نوبت هستید.','پس از پایان مهلت، نوبت بعدی آغاز می‌شود.',{deadline:c.deadline,deadlineKind:c.phase,tone:'action',...(allowed&&c.has_seat?{target:chat?'chat':'council',cta:chat?'ورود به گفتگو':'مشاهده شرایط مشارکت'}:{})});}
   if(c.current_step){
    const step=c.current_step;
    const canIncrease=step.capital_open&&c.capital_available!==0;
    const target=step.vote_open?'vote-options':canIncrease?'council':step.chat_open?'chat':null;
    const canAct=allowed&&c.has_seat&&target;
    const cta=step.vote_open?'مشاهده گزینه‌های رأی':canIncrease?'افزایش مشارکت':'ورود به گفتگو';
    return out(step.title,name,step.description,
     canAct?'':!c.has_seat?'در حال مشاهدهٔ نوبت هستید.':capitalUnavailable[c.capital_block_reason]||'در این نوبت اقدامی لازم نیست.',
     '',{deadline:c.deadline,deadlineKind:c.phase,tone:canAct?'action':'waiting',...(canAct?{target,cta}:{})});
   }
   const can=allowed&&c.has_seat&&c.can_vote_now!==false;
   return out(labels[c.phase],name,'این نوبت رأی‌گیری باید تمام شود تا مرحله بعد مشخص شود.',
    can?(c.voted?'مأموریت انجام شد؛ تا پایان مهلت می‌توانید رأی خود را تغییر دهید.':'گزینه‌ها را بررسی و انتخاب کنید.'):'شما در حال مشاهده شورا هستید؛ ثبت رأی برای حساب شما فعال نیست.',
    'پس از پایان مهلت، گام بعدی مشخص می‌شود.',{deadline:c.deadline,deadlineKind:c.phase,tone:can&&!c.voted?'action':c.voted?'success':'waiting',...(can?{target:'vote-options',cta:c.voted?'مشاهده یا تغییر انتخاب':'مشاهده گزینه‌ها'}:{})});
  }
  case 'awaiting_delivery':return out(stage.rules?.decision===false?'ساخت و اجرای بازی':stage.position===3&&stage.result?.winner?'سناریو انتخاب شد':'تیم در حال اجرای مرحله است',name,'تیم باید خروجی واقعی را ثبت کند.','فعلاً اقدامی لازم نیست.','گزارش ساخت و گام بعد',{...(stage.rules?.decision===false?{target:'reports',cta:'مشاهده گزارش تولید'}:{})});
  case 'blocked':
   if(stage.admission_progress){
    const {qualified,required,distribution_ok}=stage.admission_progress;
    const reason=qualified<required?'هنوز تعداد اعضای واردشده به حداقل لازم نرسیده است.':!distribution_ok?'سهم مشارکت یکی از اعضا از سقف این مرحله بیشتر است.':'شرایط ادامه فراهم است و سامانه مرحله را به‌روز می‌کند.';
    return out('مرحله موقتاً متوقف است',name,reason,'مشارکت شما محفوظ است. فعلاً کاری لازم نیست.', 'ادامهٔ خودکار پس از تکمیل شرایط',{tone:'blocked'});
   }
   if(j.council?.phase==='blocked'){
    const reason=j.council.blocked_reason==='missing_votes'?'مهلت رأی‌گیری تمام شد و تعداد رأی‌های این نوبت کافی نبود.':'مهلت رأی‌گیری تمام شد و شرایط اعلام نتیجه کامل نبود.';
    return out('رأی‌گیری متوقف شده است',name,reason,'مشارکت شما محفوظ است. فعلاً کاری لازم نیست.','مدیر باید برای ادامه رأی‌گیری اقدام کند.',{tone:'blocked'});
   }
   return out('مرحله نیاز به بررسی دارد',name,'مدیر باید بررسی کند چرا تعداد اعضا یا شرایط لازم برای ادامه مرحله کافی نبوده است.','مبلغ ثبت‌شده شما باقی می‌ماند. فعلاً کاری لازم نیست انجام دهید.','اعلام تصمیم مدیریت',{tone:'blocked'});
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
 const reports=report>0||missing>0||stage?.status==='awaiting_delivery'&&stage?.rules?.decision===false,club=completed>0;
 const auto=mission?.tone==='action'?null:report>0?'reports:'+report:club?'club:'+completed:null;
 return {reports,club,finance:true,missing,auto,stageDetails:!!stage&&!['preparation','scheduled'].includes(stage.status)};
}

/** A deadline describes only the current timed window, not a promised launch. */
export function missionTimer(mission,now=Date.now()){
 const end=Date.parse(mission?.deadline);
 if(!Number.isFinite(end))return null;
 const total=Math.max(0,Math.ceil((end-now)/1000));
 const copy={
  market:['تا پایان مهلت ثبت مشارکت','اعضا تا این زمان فرصت دارند در بازی مشارکت کنند؛ اگر ظرفیت زودتر پر شود، مهلت زودتر تمام می‌شود.','پس از پایان مهلت دوباره وضعیت بازی را ببینید. ساخت فقط پس از تکمیل شرایط و تأیید مدیر شروع می‌شود.'],
  first_preparation:['تا پایان آماده‌سازی برای شروع','این شمارش معکوس مهلت آماده‌سازی مرحله اول را نشان می‌دهد.','ورود به مرحله اول پس از تأیید مدیر باز می‌شود.'],
  preparation:['تا پایان زمان آماده‌سازی این مرحله','این زمان مربوط به آماده‌سازی تیم است، نه آغاز قطعی مرحله بعد.','پس از این زمان وضعیت مرحله را بررسی کنید؛ باز شدن ورود به تأیید مدیر بستگی دارد.'],
  admission:['تا پایان مهلت ورود به این مرحله','اعضا فقط تا پایان این مهلت می‌توانند ورود خود به مرحله را ثبت کنند.','با پایان مهلت یا تکمیل حد نصاب و شرط سهم اعضا، زمان‌بندی شروع می‌شود. وضعیت در همین صفحه خودکار به‌روز می‌شود.'],
  discussion1:['تا پایان معارفه و انتخاب اولیه','این مهلت مربوط به نوبت فعلی شورا است، نه نتیجه نهایی بازی.','پس از پایان این نوبت وضعیت شورا را بررسی کنید.'],
  capital1:['تا پایان نوبت اول افزایش اختیاری مشارکت','در این نوبت، درخواست افزایش مبلغ اختیاری است.','پس از پایان مهلت، وضعیت درخواست‌ها و گام بعد شورا را بررسی کنید.'],
  discussion2:['تا پایان نوبت دوم گفت‌وگو و رأی','این مهلت مربوط به نوبت فعلی شورا است.','پس از پایان این نوبت وضعیت شورا را بررسی کنید.'],
  capital2:['تا پایان نوبت دوم افزایش اختیاری مشارکت','در این نوبت، درخواست افزایش مبلغ اختیاری است.','پس از پایان مهلت، وضعیت درخواست‌ها و گام بعد شورا را بررسی کنید.'],
  locked_discussion:['تا پایان گفت‌وگوی نهایی','در این بازه افزایش مبلغ بسته است.','پس از پایان گفت‌وگو، وضعیت رأی‌گیری نهایی را بررسی کنید.'],
  final_vote:['تا پایان مهلت رأی‌گیری نهایی','این زمان آخرین مهلت ثبت رأی در نوبت فعلی است، نه زمان قطعی اعلام نتیجه.','پس از پایان مهلت برای دیدن نتیجه یا گام بعد سر بزنید.'],
  runoff:['تا پایان مهلت دور دوم رأی‌گیری','این زمان مربوط به دور دوم رأی‌گیری است.','پس از پایان مهلت نتیجه را بررسی کنید؛ اعلام نتیجه ممکن است نیاز به بررسی مدیر داشته باشد.']
 }[mission.deadlineKind]||['تا پایان مهلت فعلی','این زمان مربوط به همین مرحله است.','پس از پایان مهلت، وضعیت جدید را بررسی کنید.'];
 return {total,days:Math.floor(total/86400),hours:Math.floor(total/3600)%24,minutes:Math.floor(total/60)%60,seconds:total%60,title:mission.deadlineKind==='discussion1'&&mission.title==='گفت‌وگو و انتخاب اولیه'?'تا پایان گفت‌وگوی اول':copy[0],meaning:copy[1],returnHint:copy[2]};
}
