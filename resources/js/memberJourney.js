// Navigation context is in-memory only; all permissions are enforced by the API.
let requestedProject=null;
export function goToGame(id){requestedProject=Number(id);window.location.hash='#/stages';}
export function takeRequestedProject(){const id=requestedProject;requestedProject=null;return id;}
export function stageAction(s){
 if(!s)return {title:'در انتظار شروع مسیر',cta:'مشاهده بازی',actionable:false};
 if(s.status==='admission'&&s.membership?.status!=='active'&&s.quote?.allowed&&Date.parse(s.gate_close_at)>Date.now())return {title:'ورود به مرحله جدید',cta:'بررسی شرایط ورود',actionable:true,deadline:s.gate_close_at};
 if(s.status==='voting'&&s.membership?.status==='active')return {title:'شورای بازی شما فعال است',cta:'مشاهده شورا',actionable:true};
 return {title:({preparation:'تیم در حال آماده‌سازی است',admission:'در انتظار شروع شورا',awaiting_vote:'در انتظار آغاز شورا',voting:'شورا در جریان است',awaiting_delivery:'تیم در حال اجرای مرحله است',blocked:'مسیر فعلاً متوقف است',completed:'مرحله تکمیل شده',scheduled:'در انتظار شروع'})[s.status]||'مشاهده وضعیت',cta:'مشاهده مسیر',actionable:false};
}
