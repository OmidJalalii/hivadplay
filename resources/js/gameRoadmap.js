export function gameRoadmap(data, admin) {
 const levels=data.levels||[];
 const started=levels.some(level=>level.status!=='draft');
 const releaseDone=Boolean(data.released_at);
 const planReady=data.plan_count>0&&levels.length>=data.plan_count;
 const pendingContent=levels.find(level=>level.option_problem);
 const allDone=levels.length>0&&levels.every(level=>level.status==='completed');
 const active=levels.find(level=>!['draft','scheduled','completed'].includes(level.status));
 const row=(id,title,owner,description,done,ready,action,extra={})=>({
  id,title,owner,description,state:done?'done':ready?'ready':'waiting',action,...extra,
 });
 return [
  row('details','شناسنامه بازی','مدیر','عنوان، معرفی، فصل، بودجه و مهلت مشارکت را ثبت کنید.',true,true,admin?'ویرایش شناسنامه':null),
  row('plan','طراحی سطح‌ها','مدیر','سطح‌های تصمیم‌گیری و تحویل خروجی را بچینید. برای هر سطح، زمان و روند گفتگو و رأی را تعیین کنید.',planReady,true,admin?'مدیریت سطح‌ها':null),
  row('options','سؤال‌ها و گزینه‌ها','مدیر و تیم تولید','مدیر سؤال‌ها را می‌سازد. تیم برای هر سؤال گزینه، رسانه و برآورد می‌گذارد و مدیر گزینه‌ها را تأیید می‌کند.',planReady&&!pendingContent,planReady,planReady?'رفتن به گزینه‌ها':null,{position:pendingContent?.position??levels.find(level=>level.decision)?.position,detail:pendingContent?.option_problem}),
  row('market','عرضه و مشارکت','مدیر','بازی در فصل منتشر می‌شود و شروع اجرا به پایان فرصت یا تکمیل ظرفیت و احراز شرایط مشارکت بستگی دارد.',started||data.launch?.ready,planReady,admin?'مشخصات عرضه':null),
  row('launch','شروع اجرای بازی','مدیر','پس از احراز شرایط، اجرای بازی را شروع کنید تا اولین سطح وارد آماده‌سازی شود.',started,Boolean(data.launch?.ready),admin&&!started?'شرایط شروع':null),
  row('levels','اجرای سطح‌ها','مدیر و تیم تولید','ورود اعضا، گفتگو و رأی را مدیریت کنید. در سطح‌های تولید، خروجی را ثبت کنید تا سطح بعد آماده شود.',allDone,started,started?'رفتن به سطح جاری':null,{position:active?.position,blocked:active?.status==='blocked'}),
  row('release','نسخه نهایی و انتشار','تیم تولید و مدیر','تیم گزارش‌های دوره‌ای و مشخصات و لینک نسخهٔ نهایی را ثبت می‌کند. مدیر پس از تکمیل سطح‌ها بازی را منتشر می‌کند.',releaseDone,started,started||releaseDone?'گزارش و انتشار':null,{detail:data.release_prepared&&!releaseDone?'پیش‌نویس نسخهٔ نهایی ثبت شده است.':null}),
 ];
}
