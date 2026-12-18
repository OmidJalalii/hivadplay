import {test,expect} from '@playwright/test';

// These are browser UI contract tests, not server authorization tests.
// All member/staff responses in the mock tests are synthetic and confined to
// Playwright's page.route; there is no application-side authentication shortcut.
const packages=[
 {id:1,title:'آموزش صرف',description:'آشنایی',price:3000000,gift:0,training:true,market:false},
 {id:2,title:'آموزش + عضویت بازار',description:'مسیر کامل',price:5000000,gift:5000000,training:true,market:true,featured:true},
 {id:3,title:'عضویت بازار',description:'ارزیابی',price:8000000,gift:5000000,training:false,market:true}
];
const roadmap=[{title:'انتخاب ایده',days:4,description:'مرحله نمونه'}];
const game=(id,title)=>({id,title,description:'پروژه نمونه مرورگر',genre:'پازل',art:'puzzle',minimum:1000000,capacity:30000000,funding_floor:12000000,max_percent:15,duration_days:45,risk:'medium',risk_notes:'بدون تضمین درآمد',roadmap,status:'open',remaining:30000000,personal_amount:0,season:{title:'فصل آزمایشی'},opens_at:'2020-01-01T00:00:00Z',closes_at:'2099-01-01T00:00:00Z'});
const sampleGames=[{...game(101,'بازی نمونه نخست'),code:'demo-light'},{...game(102,'بازی نمونه دوم'),code:'demo-ludo'}];
const paginate=data=>({data,current_page:1,last_page:1,total:data.length});
function errors(page){const messages=[];page.on('pageerror',e=>messages.push(e.message));return messages;}
async function fit(page){await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+2)).toBe(true);}
async function shot(page,info,name){await info.attach(name,{body:await page.screenshot({fullPage:true}),contentType:'image/png'});}
async function mock(page,{verified=false,exam=false}={}){
 const user={id:700,name:'عضو نمونه',role:'member',active:true,membership_level:verified?2:1,created_at:'2026-01-01T00:00:00Z'};
 const order=verified||exam?{id:700,paid_at:'2026-01-01T00:00:00Z',snapshot:packages[1]}:null;
 const academy={packages,order,lessons:[],completed_ids:[],progress:{total:exam?2:0,completed:exam?2:0,percent:exam?100:0},attempt:exam?{id:70,status:'in_progress',score:null,expires_at:'2099-01-01T00:00:00Z',questions:[{id:1,prompt:'سؤال نمونه اول',options:['الف','ب','ج','د']},{id:2,prompt:'سؤال نمونه دوم',options:['یک','دو','سه','چهار']}]}:null,approved:verified,market_access:verified,gift_balance:5000000,demo:true};
 const projects=sampleGames.map(g=>({id:g.id,title:g.title,roadmap:g.roadmap,stages:[],journey:{paused:false,member_access:verified,demo:true,own_amount:1000000,own_ratio:8.3333,launch:{market_status:'open',ready:false,checks:{published:true,market_finished:false,funding:false,members:false,distribution:true,roadmap:true},closes_at:'2099-01-01T00:00:00Z'},council:null}}));
 const portfolio={projects:sampleGames.map(g=>({project:g,investment:{amount:1000000,created_at:'2026-01-01T00:00:00Z'}})),total:2000000};
 const fixtures={'/config':{demo:true},'/me':{user},'/academy':academy,'/portfolio':portfolio,'/stages':{projects},'/market':{market_access:true,demo:true,server_time:new Date().toISOString(),balances:{available_balance:5000000,gift_balance:5000000,cash_balance:0},seasons:[],projects:paginate(sampleGames)},'/club':{eligible:true,profile:{alias:null,visible:false},rank_enabled:verified,badges:[{code:'qualified',title:'نشان شایستگی',description:'ارزیابی',earned:verified}],stats:{completed_stages:0,completed_councils:0,distinct_helpful_peers:0}}};
 await page.route('**/api/v1/**',async route=>{
  const path=new URL(route.request().url()).pathname.replace('/api/v1','');
  if(path==='/notifications/sync'&&route.request().method()==='POST')return route.fulfill({json:{created:0,unread:0}});
  const response=fixtures[path];
  if(route.request().method()!=='GET'||!response)return route.fulfill({status:403,json:{message:'Outside UI fixture scope'}});
  return route.fulfill({json:response});
 });
}
test('real public entrance renders on desktop and mobile',async({page},info)=>{
 const err=errors(page);
 for(const width of [1440,390,360]){
  await page.setViewportSize({width,height:900});await page.goto('/login');
  await expect(page.locator('#mobile')).toBeVisible();await expect(page.locator('.login-card')).toBeVisible();await fit(page);
  await shot(page,info,'entrance-'+width);
 }
 expect(err).toEqual([]);
});
test('mock learner sees a focused entry journey, no admin sidebar',async({page},info)=>{
 const err=errors(page);await page.setViewportSize({width:390,height:844});await mock(page);await page.goto('/login');
 await expect(page.locator('.member-home')).toBeVisible();await expect(page.locator('.sidebar')).toHaveCount(0);await expect(page.locator('.play-bottom-nav')).toBeVisible();
 await page.getByRole('button',{name:'شروع مسیر'}).click();
 await expect(page.locator('.package-card')).toHaveCount(3);
 await page.locator('.package-card').filter({hasText:'آموزش + عضویت بازار'}).getByRole('button',{name:'انتخاب پکیج'}).click();
 await expect(page.locator('.package-card')).toHaveCount(0);
 await expect(page.getByRole('button',{name:'ثبت پرداخت آزمایشی'})).toBeDisabled();
 await page.locator('.checkout-panel input[type=checkbox]').check();
 await expect(page.getByRole('button',{name:'ثبت پرداخت آزمایشی'})).toBeEnabled();
 await fit(page);await shot(page,info,'entry-checkout-mobile');expect(err).toEqual([]);
});
test('mock exam shows one question at a time and preserves answer while navigating',async({page},info)=>{
 const err=errors(page);await mock(page,{exam:true});await page.goto('/login#/academy');
 await expect(page.locator('.question-card')).toHaveCount(1);
 await expect(page.getByRole('button',{name:'سؤال بعدی'})).toBeDisabled();
 await page.locator('.question-card input[type=radio]').nth(1).check();await page.getByRole('button',{name:'سؤال بعدی'}).click();
 await expect(page.locator('.question-card legend')).toHaveText('سؤال نمونه دوم');await expect(page.getByRole('button',{name:'ثبت نهایی آزمون'})).toBeDisabled();
 await page.getByRole('button',{name:'قبلی',exact:true}).click();await expect(page.locator('.question-card input[type=radio]').nth(1)).toBeChecked();
 await shot(page,info,'exam-one-question');expect(err).toEqual([]);
});
test('mock member keeps the selected game after refresh; extra sections stay collapsed',async({page},info)=>{
 const err=errors(page);await mock(page,{verified:true});await page.setViewportSize({width:390,height:844});await page.goto('/login#/portfolio');
 await page.locator('.hp-game-tile').filter({hasText:'بازی نمونه دوم'}).getByRole('button',{name:'ورود به مسیر بازی'}).click();
 await expect(page).toHaveURL(/#\/stages\?project=102/);await expect(page.getByRole('heading',{name:'بازی نمونه دوم',exact:true})).toBeVisible();
 await page.reload();await expect(page.getByRole('heading',{name:'بازی نمونه دوم',exact:true})).toBeVisible();
 const mission=page.getByRole('region',{name:'مأموریت فعلی بازی'});
 await expect(mission).toContainText('ثبت مشارکت اعضا هنوز تمام نشده است');
 await expect(mission).toContainText('منتظر چه هستیم؟');
 await expect(mission).toContainText('من چه کار کنم؟');
 const header=page.getByRole('region',{name:'خلاصه بازی'});
 await expect(header).toContainText('مشارکت شما');
 await expect(header).toContainText('درصد مشارکت');
 const headerInfo=header.getByRole('button',{name:'راهنما: درصد مشارکت یعنی چه؟'});
 await headerInfo.click();
 await expect(page.locator('.context-help-bubble')).toContainText('نه درصد مالکیت');
 const anchorCheck=async(trigger)=>{
  const popup=page.locator('.context-help-local');await expect(popup).toBeVisible();
  await expect.poll(async()=>{const a=await trigger.boundingBox(),b=await popup.boundingBox();return Math.min(Math.abs(b.y-a.y-a.height),Math.abs(b.y+b.height-a.y));}).toBeLessThan(15);
  const b=await popup.boundingBox(),v=page.viewportSize();expect(b.x).toBeGreaterThanOrEqual(0);expect(b.y).toBeGreaterThanOrEqual(0);expect(b.x+b.width).toBeLessThanOrEqual(v.width+1);expect(b.y+b.height).toBeLessThanOrEqual(v.height+1);
 };
 await anchorCheck(headerInfo);
 await page.getByRole('button',{name:'متوجه شدم'}).click();
 await expect(header).toContainText('مشارکت ثبت شده');
 await expect(header).toContainText('هنوز باز نشده');
 expect(await page.locator('.journey-roadmap').evaluate(el=>!!(el.compareDocumentPosition(document.querySelector('.game-mission'))&Node.DOCUMENT_POSITION_FOLLOWING))).toBe(true);
 await expect(mission.locator('.gm-registered')).toHaveCount(0);
 await expect(mission.locator('.gm-check')).toHaveCount(6);
 await expect(mission.getByRole('timer').locator('.gm-count-unit')).toHaveCount(4);
 await expect(mission.locator('.gm-count-head')).toContainText('تا پایان مهلت ثبت مشارکت');
 const timeInfo=mission.getByRole('button',{name:'راهنما: این زمان برای چیست؟'});
 await timeInfo.click();
 await expect(page.locator('.context-help-bubble')).toContainText('ساخت فقط پس از تکمیل شرایط و تأیید مدیر شروع می‌شود');
 await anchorCheck(timeInfo);
 await page.setViewportSize({width:1440,height:900});await timeInfo.scrollIntoViewIfNeeded();
 if(!(await page.locator('.context-help-local').count()))await timeInfo.click();
 await anchorCheck(timeInfo);await page.keyboard.press('Escape');await expect(page.locator('.context-help-bubble')).toHaveCount(0);
 await page.setViewportSize({width:390,height:844});await timeInfo.click();await anchorCheck(timeInfo);
 await page.getByRole('button',{name:'متوجه شدم'}).click();
 await expect(mission.locator('.gm-count-end')).toContainText('به وقت ایران');
 await expect(mission.locator('.gm-check[data-met="true"]')).toHaveCount(3);
 await expect(mission.locator('.gm-cta')).toHaveCount(0);
 await expect(page.locator('.jr-levels [data-position="1"]')).toHaveAttribute('data-state','completed');
 await expect(page.locator('.jr-levels [data-position="2"]')).toHaveAttribute('data-state','completed');
 await expect(page.locator('.jr-levels [data-position="3"]')).toHaveAttribute('data-state','next');
 await expect(page.locator('.jr-levels [data-state="current"]')).toHaveCount(0);
 await expect(page.locator('.jr-focus')).toContainText('گام بعدی، هنوز باز نشده است');
 await expect(page.locator('.hp-path [role=progressbar]')).toHaveAttribute('aria-valuenow','0');
 await expect(page.locator('.production-reports')).toHaveCount(0);
 await expect(page.getByRole('button',{name:/ردپای من در این بازی/})).toHaveCount(0);
 await expect(page.locator('.project-finance')).toBeVisible();
 await expect(page.locator('.jr-unlocks')).toContainText('دستاوردهای این بازی پس از پایان اولین مرحله ساخت');
 await expect(page.locator('.stage-chat-body')).toHaveCount(0);await fit(page);
 await shot(page,info,'game-journey-mobile');
 await page.goto('/login#/stages?project=999');await expect(page.getByText('این بازی در مسیر شما نیست.',{exact:true})).toBeVisible();
 await page.goto('/login#/admin-market');await expect(page.locator('.member-home')).toBeVisible();expect(err).toEqual([]);
});
test('mock market separates list and detail and shows risk before confirmation',async({page},info)=>{
 const err=errors(page);await mock(page,{verified:true});
 const estimated={...sampleGames[0],production_estimate:{min_minutes:36*1440,max_minutes:43*1440,levels:{}}};
 await page.route(url=>url.pathname==='/api/v1/market',route=>route.fulfill({json:{market_access:true,demo:true,balances:{available_balance:5000000,gift_balance:5000000},seasons:[],projects:paginate([estimated,sampleGames[1]])}}));
 await page.goto('/login#/market');
 await expect(page.locator('.game-card')).toHaveCount(2);
 await expect(page.locator('.game-card').first()).toContainText('۳۶ روز تا ۴۳ روز');
 await page.locator('.game-card').first().getByRole('button',{name:'کشف این بازی'}).click();
 await expect(page.locator('.game-grid')).toHaveCount(0);await expect(page.locator('.market-detail')).toContainText('بدون تضمین درآمد');
 await expect(page.locator('.market-detail')).toContainText('۳۶ روز تا ۴۳ روز');
 await shot(page,info,'market-detail-desktop');
 await page.getByRole('button',{name:'بازگشت به بازار'}).click();await expect(page.locator('.game-card')).toHaveCount(2);expect(err).toEqual([]);
});

test('demo concept artwork is served locally and labeled; welcome is dismissible',async({page},info)=>{
 const err=errors(page);await mock(page,{verified:true});await page.goto('/login');
 const welcome=page.getByRole('region',{name:'دستاورد جدید'});await expect(welcome).toBeVisible();
 await expect(welcome).toContainText('غیرقابل برداشت');
 await welcome.getByRole('button',{name:'متوجه شدم'}).click();await expect(welcome).toHaveCount(0);
 await page.reload();await expect(page.locator('.hp-mission')).toBeVisible();await expect(welcome).toHaveCount(0);
 await page.goto('/login#/market');await expect(page.locator('.game-card')).toHaveCount(2);
 const img=page.locator('.game-card img').first();
 await expect(img).toHaveAttribute('src','/play-art/light.webp');
 await expect.poll(()=>img.evaluate(el=>el.complete&&el.naturalWidth>0)).toBe(true);
 await expect(page.locator('.cover-concept').first()).toHaveText('تصویر مفهومی');
 await shot(page,info,'demo-market-art');expect(err).toEqual([]);
});

test('roadmap labels use actual positions and never invent a current stage',async()=>{
 const {roadmapSteps}=await import('../../resources/js/memberJourney.js');
 const roadmap=[{title:'ایده'},{title:'هنر'},{title:'تولید'}];
 const planned=roadmapSteps({roadmap,stages:[]},null);
 expect(planned.map(s=>s.position)).toEqual([3,4,5]);
 expect(planned.every(s=>!s.current&&!s.done)).toBe(true);
 const stages=[{id:31,position:3,status:'completed'},{id:32,position:4,status:'preparation'},{id:33,position:5,status:'scheduled'}];
 const steps=roadmapSteps({roadmap,stages},stages[1]);
 expect(steps.map(s=>[s.position,s.done,s.current])).toEqual([[3,true,false],[4,false,true],[5,false,false]]);
 expect(roadmapSteps({roadmap,stages},null).some(s=>s.current)).toBe(false);
});

test('mission follows readiness, access and current council phase',async()=>{
 const {gameMission}=await import('../../resources/js/memberJourney.js');
 const now=Date.parse('2026-01-01T00:00:00Z'),deadline='2026-01-02T00:00:00Z';
 const p={roadmap:[{title:'ایده'}],stages:[],journey:{paused:false,demo:true,member_access:true,launch:{ready:false,market_status:'open',checks:{funding:false},closes_at:deadline}}};
 expect(gameMission(p,null,now).title).toBe('ثبت مشارکت اعضا هنوز تمام نشده است');
 expect(gameMission(p,null,now).cta).toBeUndefined();
 p.journey.launch.ready=true;expect(gameMission(p,null,now).title).toBe('بازی آماده شروع ساخت است');
 const s={id:3,position:3,title:'ایده',status:'preparation',rest_until:deadline};
 expect(gameMission(p,s,now).deadline).toBe(deadline);
 s.status='admission';s.gate_close_at=deadline;s.quote={allowed:true};s.membership={status:'observer'};
 expect(gameMission(p,s,now).target).toBe('entry');
 p.journey.paused=true;expect(gameMission(p,s,now).cta).toBeUndefined();
 p.journey.paused=false;p.journey.member_access=false;expect(gameMission(p,s,now).cta).toBeUndefined();
 p.journey.member_access=true;s.membership.status='active';expect(gameMission(p,s,now).target).toBe('chat');
 expect(gameMission(p,s,Date.parse(deadline)).deadline).toBeUndefined();
 s.membership.status='observer';expect(gameMission(p,s,Date.parse(deadline)).title).toBe('مهلت ورود تمام شده است');
 s.membership.status='active';
 s.status='voting';p.journey.council={phase:'final_vote',deadline,has_seat:true,voted:false};
 expect(gameMission(p,s,now).target).toBe('vote-options');
 p.journey.council.voted=true;expect(gameMission(p,s,now).cta).toBe('مشاهده یا تغییر انتخاب');
 p.journey.council.current_step={title:'رأی‌گیری',vote_open:true};
 expect(gameMission(p,s,now)).toMatchObject({target:'vote-options',cta:'مشاهده گزینه‌های رأی'});
 delete p.journey.council.current_step;
 p.journey.council.phase='final_due';expect(gameMission(p,s,now).cta).toBeUndefined();
 s.status='awaiting_delivery';expect(gameMission(p,s,now).title).toBe('تیم در حال اجرای مرحله است');
 s.status='blocked';expect(gameMission(p,s,now).tone).toBe('blocked');
});

test('unlocks depend on actual reports and completed stages, not page visits',async()=>{
 const {journeyLevels,journeySections}=await import('../../resources/js/memberJourney.js');
 const p={roadmap:[{title:'ایده'},{title:'هنر'}],stages:[],journey:{sections:{latest_report_id:null,missing_reports:0,completed_stages:0}}};
 expect(journeyLevels(p,null).map(s=>s.state)).toEqual(['completed','completed','next','future']);
 expect(journeySections(p,null,{})).toMatchObject({reports:false,club:false,finance:true,auto:null,stageDetails:false});
 p.journey.sections.missing_reports=1;expect(journeySections(p,null,{})).toMatchObject({reports:true,auto:null});
 p.journey.sections.latest_report_id=9;expect(journeySections(p,null,{}).auto).toBe('reports:9');
 expect(journeySections(p,null,{tone:'action'}).auto).toBeNull();
 p.journey.sections.latest_report_id=null;p.journey.sections.completed_stages=1;
 p.stages=[{id:3,position:3,status:'completed'},{id:4,position:4,status:'admission'}];
 expect(journeyLevels(p,p.stages[1]).map(s=>s.state)).toEqual(['completed','completed','completed','current']);
 expect(journeySections(p,p.stages[1],{})).toMatchObject({club:true,auto:'club:1',stageDetails:true});
});

test('published report opens at the right time and stays closed after manual dismissal',async({page})=>{
 const err=errors(page);await mock(page,{verified:true});
 let latest=null;
 const project={id:102,title:'بازی نمونه دوم',roadmap:[{title:'انتخاب ایده',description:'مرحله نمونه'},{title:'طراحی ظاهر'}],stages:[],journey:{paused:false,member_access:true,demo:true,own_amount:1000000,launch:{ready:false,market_status:'open',checks:{funding:false}},sections:{latest_report_id:null,missing_reports:0,completed_stages:0}}};
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[{...project,journey:{...project.journey,sections:{...project.journey.sections,latest_report_id:latest}}}]}}));
 await page.route('**/api/v1/projects/102/reports?*',route=>route.fulfill({json:{coverage:{missing_count:0},reports:paginate([{id:latest,week_start:'2026-01-03',week_end:'2026-01-09',revision:1,progress:20,completed_work:'نمونه گزارش',media:[],blockers:'ندارد',next_plan:'آزمون',snapshot:null,published_at:'2026-01-10T00:00:00Z'}])}}));
 await page.goto('/login#/stages?project=102');
 await expect(page.locator('.jr-levels li')).toHaveCount(4);await expect(page.locator('.production-reports')).toHaveCount(0);
 const refresh=page.locator('.member-experience > .hp-subnav button');
 latest=10;await refresh.click();
 const reports=page.locator('.production-reports');await expect(reports.locator('.weekly-report')).toBeVisible();
 await reports.locator('.stage-chat-toggle').click();await expect(reports.locator('.stage-chat-body')).toHaveCount(0);
 const response=page.waitForResponse(r=>r.url().endsWith('/api/v1/stages'));await refresh.click();await response;
 await expect(reports.locator('.stage-chat-toggle')).toHaveAttribute('aria-expanded','false');
 latest=11;await refresh.click();await expect(reports.locator('.weekly-report')).toBeVisible();
 expect(err).toEqual([]);
});

test('timer splits long deadlines into days and distinguishes the timed event from game launch',async()=>{
 const {gameMission,missionTimer,stageAction}=await import('../../resources/js/memberJourney.js');
 const now=Date.parse('2026-01-01T00:00:00Z'),deadline='2026-01-09T01:02:03Z';
 const p={roadmap:[{title:'ایده'}],stages:[],journey:{paused:false,demo:true,member_access:true,launch:{ready:false,market_status:'open',checks:{funding:false},closes_at:deadline}}};
 let m=gameMission(p,null,now);
 expect(missionTimer(m,now)).toMatchObject({days:8,hours:1,minutes:2,seconds:3,title:'تا پایان مهلت ثبت مشارکت'});
 expect(missionTimer(m,Date.parse(deadline)).total).toBe(0);
 expect(gameMission(p,null,Date.parse(deadline)).title).toBe('مهلت ثبت مشارکت تمام شده است');
 expect(missionTimer(gameMission(p,null,Date.parse(deadline)),Date.parse(deadline))).toBeNull();
 const stage={position:3,title:'ایده',status:'preparation',rest_until:deadline};
 expect(gameMission(p,stage,now).title).toBe('در انتظار شروع');
 expect(stageAction(stage).title).toBe('در انتظار شروع');
 expect(missionTimer(gameMission(p,stage,now),now).title).toBe('تا پایان آماده‌سازی برای شروع');
 expect(gameMission(p,stage,Date.parse(deadline)).title).toBe('در انتظار شروع');
 expect(missionTimer(gameMission(p,stage,Date.parse(deadline)),Date.parse(deadline))).toBeNull();
 expect(missionTimer(gameMission(p,{...stage,position:4},now),now).title).toBe('تا پایان زمان آماده‌سازی این مرحله');
 stage.status='admission';stage.gate_close_at=deadline;
 expect(missionTimer(gameMission(p,stage,now),now).title).toBe('تا پایان مهلت ورود به این مرحله');
 stage.status='voting';p.journey.council={phase:'final_vote',deadline,has_seat:true,voted:false};
 expect(missionTimer(gameMission(p,stage,now),now).title).toBe('تا پایان مهلت رأی‌گیری نهایی');
});

test('active game has a focused mission and opens chat directly without council summary',async({page})=>{
 const err=errors(page);await mock(page,{verified:true});await page.setViewportSize({width:390,height:844});
 const stage={id:300,position:3,title:'انتخاب داستان',description:'داستان نمونه',status:'admission',rules:{decision:true,rest_hours:0,gate_hours:48,entry_min:0,option_budget:1000000},membership:{status:'active'},quote:{allowed:false},options:[],gate_close_at:'2099-01-01T00:00:00Z'};
 const p={id:102,title:'بازی نمونه دوم',roadmap:[{title:'انتخاب داستان'}],stages:[stage],journey:{paused:false,member_access:true,demo:true,own_amount:1000000,own_ratio:12.5,council:null,sections:{latest_report_id:null,missing_reports:0,completed_stages:0}}};
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[p]}}));
 await page.route('**/api/v1/stages/300/chat',route=>route.fulfill({json:{messages:[],has_more:false,can_write:false,can_circle:false,circles:[],helpful_received:0,socket:null}}));
 await page.goto('/login#/stages?project=102');
 await expect(page.locator('.game-view-tabs button')).toHaveCount(3);
 await expect(page.locator('.game-mission')).toBeVisible();await expect(page.locator('.project-finance')).toBeHidden();
 await expect(page.locator('.stage-chat-body')).toHaveCount(0);
 await expect(page.locator('.journey-roadmap .jr-toggle')).toHaveAttribute('aria-expanded','false');
 await page.getByRole('button',{name:'راهنما: درصد مشارکت یعنی چه؟'}).click();
 await expect(page.locator('.context-help-bubble')).toContainText('نه درصد مالکیت');
 await page.getByRole('button',{name:'متوجه شدم'}).click();
 const chat=page.getByRole('button',{name:'معارفه',exact:true});await expect(chat).toBeEnabled();await chat.click();
 await expect(page.locator('.stage-chat-body')).toBeVisible();await expect(page.locator('.chat-empty')).toBeVisible();
 await expect(page.locator('.chat-compose')).toHaveCount(0);await expect(page.locator('.game-mission')).toBeHidden();
 await expect(page.locator('.game-chat-focus')).toBeVisible();
 await expect(page.locator('.game-summary')).toBeHidden();await expect(page.locator('.journey-roadmap')).toBeHidden();
 const response=page.waitForResponse(r=>r.url().endsWith('/api/v1/stages'));await page.getByRole('button',{name:'به‌روزرسانی بازی',exact:true}).click();await response;
 await expect(chat).toHaveAttribute('aria-pressed','true');await expect(page.locator('.stage-chat-body')).toBeVisible();
 await page.getByRole('button',{name:'پیشرفت و مالی',exact:true}).click();await expect(page.locator('.project-finance')).toBeVisible();
 await expect(page.locator('.stage-chat-body')).toHaveCount(0);await fit(page);expect(err).toEqual([]);
});

test('final stage decisions show winners and other options in the journey and finished game history',async({page})=>{
 await mock(page,{verified:true});
 await page.setViewportSize({width:390,height:844});
 const stage={id:300,position:3,title:'انتخاب داستان',status:'voting',rules:{decision:true},
  options:[{id:1,stage_question_id:9,title:'مسیر کوهستان'},{id:2,stage_question_id:9,title:'مسیر ساحلی'},
   {id:3,stage_question_id:10,title:'بار میوه'},{id:4,stage_question_id:10,title:'بار چوب'}],
  result:{locked_at:'2026-01-01T00:00:00Z',questions:[
   {question_id:9,title:'مسیر بازی',winner_ids:[1]},
   {question_id:10,title:'بار وانت',winner_ids:[3]},
  ]}};
 const project={id:102,title:'بازی نمونه دوم',roadmap:[],stages:[stage],journey:{member_access:true,demo:true}};
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[project]}}));
 await page.route('**/api/v1/stages/300/council',route=>route.fulfill({json:{council:null}}));
 await page.route('**/api/v1/stages/300/chat',route=>route.fulfill({json:{messages:[],can_write:false}}));
 const history=page.getByRole('region',{name:'نتیجهٔ مراحل'});
 await page.goto('/login#/stages?project=102');
 await expect(page.locator('.journey-roadmap')).toBeVisible();
 await expect(history).toHaveCount(0);

 stage.status='awaiting_delivery';
 await page.reload();
 const questions=history.locator('.history-question');
 for(const [index,winner,other] of [[0,'مسیر کوهستان','مسیر ساحلی'],[1,'بار میوه','بار چوب']]){
  const question=questions.nth(index);
  await expect(question.locator('.history-option')).toContainText(winner);
  await expect(question.locator('.history-option .history-result-label')).toHaveText('برنده');
  await expect(question.locator('.history-other-options')).toContainText(other);
  await expect(question.locator('.history-other-options .history-result-label')).toHaveText('انتخاب نشد');
 }
 await fit(page);

 stage.status='completed';
 await page.reload();
 await page.getByRole('button',{name:'سوابق و مالی',exact:true}).click();
 await expect(history.getByText('بار چوب',{exact:true})).toBeVisible();
});

test('mission vote shortcut focuses the compact option list after the council loads',async({page})=>{
 await mock(page,{verified:true});
 await page.setViewportSize({width:360,height:720});
 await page.emulateMedia({reducedMotion:'reduce'});
 const deadline='2099-01-01T00:00:00Z';
 const current_step={title:'انتخاب اولیه',description:'گزینه دلخواه را انتخاب کنید.',vote_open:true,end:deadline};
 const stage={id:300,position:3,title:'انتخاب داستان',status:'voting',rules:{decision:true},membership:{status:'active'},
  options:[{id:11,stage_question_id:3,title:'بار تا سپیده‌دم',description:'جزئیات داستان برای رأی‌دهندگان',approved:true,cost:0}]};
 const council={phase:'final_vote',current_step,deadline,windows:Array(6).fill(deadline),starts_at:'2098-12-28T00:00:00Z',
  status:'running',own_stake:1000000,own_weight:10,own_requests:[],demo:true,vote_public:true,
  questions:[{id:3,title:'کدام داستان؟',winner_count:1,max_choices:1,can_answer:true,allowed_ids:[11],own_choices:[11],default_option_ids:[11],
   vote_public:true,public_support:{11:10},rank_order:[11],public_voters:{11:[{id:71,name:'عضو نمونه'}]}}]};
 let releaseCouncil;
 const councilReady=new Promise(resolve=>{releaseCouncil=resolve;});
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[{id:102,title:'بازی نمونه دوم',roadmap:[{title:stage.title}],stages:[stage],
  journey:{member_access:true,demo:true,own_amount:1000000,council:{phase:council.phase,current_step,deadline,has_seat:true}}}]}}));
 await page.route('**/api/v1/stages/300/council',async route=>{await councilReady;await route.fulfill({json:{council}});});
 await page.goto('/login#/stages?project=102');
 await page.getByRole('button',{name:'فعلاً رد کردن معرفی'}).click();
 await page.getByRole('button',{name:'مشاهده گزینه‌های رأی'}).click();
 releaseCouncil();
 const options=page.getByRole('group',{name:'گزینه‌های رأی',exact:true});
 await expect(options).toBeFocused();
 const card=options.locator('.question-option');
 await expect(card).toBeInViewport({ratio:1});
 await expect(card.locator('summary .council-personal-mark')).toContainText('انتخاب شما');
 await expect(card.getByRole('img',{name:'رتبهٔ اول'})).toBeVisible();
 await expect(card.getByRole('meter')).toHaveAttribute('aria-valuenow','100');
 await expect(card.getByRole('button',{name:'لغو انتخاب'})).toBeVisible();
 expect((await card.boundingBox()).height).toBeLessThan(144);
 await card.locator('summary').click();
 await expect(card.getByText('جزئیات داستان برای رأی‌دهندگان')).toBeVisible();
 await expect(card.getByRole('meter')).toBeVisible();
 const ruleHelp=page.getByRole('region',{name:'اگر رأی کافی ثبت نشود چه می‌شود؟'});
 await expect(page.getByText('ابتدا رأی‌های ثبت‌شده در همین نوبت حساب می‌شوند.',{exact:false})).toHaveCount(0);
 await page.getByRole('button',{name:'راهنما: اگر رأی کافی ثبت نشود چه می‌شود؟'}).click();
 await expect(ruleHelp).toBeVisible();
 await expect(ruleHelp).toContainText('بار تا سپیده‌دم');
 await ruleHelp.getByRole('button',{name:'بستن راهنما'}).click();
 await expect(ruleHelp).toHaveCount(0);
});

test('final level decision takes priority after advancing and recovers until acknowledged',async({page})=>{
 await mock(page,{verified:true});
 await page.setViewportSize({width:360,height:720});
 await page.emulateMedia({reducedMotion:'reduce'});
 const lockedAt='2026-12-18T07:00:00Z';
 const question={question_id:10,title:'کدام سبک؟',winner_ids:[11],scores:{11:{equal:4,score:72},12:{equal:2,score:28}}};
 const stage={id:300,position:3,title:'انتخاب گرافیک',status:'voting',rules:{decision:true},membership:{status:'active'},options:[
  {id:11,stage_question_id:10,title:'واقع‌گرایانه',approved:true},
  {id:12,stage_question_id:10,title:'کمیک و طنز',approved:true},
 ]};
 const next={id:301,position:4,title:'تولید و آزمایش',status:'scheduled',rules:{decision:false},options:[]};
 const decisions=[];
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[{id:102,title:'ته جاده',roadmap:[{title:stage.title},{title:next.title}],stages:[stage,next],
  journey:{member_access:true,demo:true,own_amount:1000000,decisions}}]}}));
 await page.route('**/api/v1/stages/300/council',route=>route.fulfill({json:{council:null}}));
 await page.goto('/login#/stages?project=102');
 await page.getByRole('button',{name:'فعلاً رد کردن معرفی'}).click();
 await page.evaluate(()=>window.dispatchEvent(new CustomEvent('hivad-game-feedback',{detail:{kind:'participation',title:'مشارکت ثبت شد',meta:{}}})));
 await expect(page.locator('.game-feedback[data-kind=participation]')).toBeVisible();
 stage.status='completed';
 stage.result={locked_at:lockedAt,questions:{10:question}};
 next.status='preparation';
 decisions.push({stage_id:stage.id,title:stage.title,locked_at:lockedAt,winner:'واقع‌گرایانه',questions:[{id:10,own_choices:[12]}]});
 await page.locator('.hp-subnav').getByRole('button',{name:'به‌روزرسانی',exact:true}).click();
 const result=page.getByRole('dialog',{name:'نتیجهٔ مرحله'});
 await expect(result).toHaveAttribute('data-outcome','lost');
 await expect(result.getByRole('heading',{name:'این بار انتخاب شما برنده نشد'})).toBeVisible();
 await expect(result.locator('.gf-result-winner')).toContainText('واقع‌گرایانه');
 await expect(result.locator('.gf-result-own')).toContainText('کمیک و طنز');
 await expect(result.locator('.gf-result-own')).toContainText('برنده نشد');
 await page.reload();
 await expect(result).toBeVisible();
 await result.getByRole('button',{name:'ادامه مسیر'}).click();
 await expect(result).toHaveCount(0);
 await page.reload();
 await expect(page.locator('.game-mission')).toBeVisible();
 await expect(result).toHaveCount(0);
});

test('member vote is saved with one click and public support is not shown during sealed voting',async({page})=>{
 await mock(page,{verified:true});const err=errors(page);
 const deadline='2099-01-01T00:00:00Z';let phase='discussion1',own=null,posts=0,peers=2,finished=false;
 const stage={id:300,position:3,title:'انتخاب داستان',description:'نمونه',status:'voting',rules:{decision:true},membership:{status:'active'},options:[{id:1,title:'داستان اول',description:'مسیر اول',approved:true,cost:1000000},{id:2,title:'داستان دوم',description:'مسیر دوم',approved:true,cost:1000000}]};
 const start='2098-12-28T00:00:00Z';const windows=[24,36,48,60,84,96].map(h=>new Date(Date.parse(start)+h*3600000).toISOString());
 const data=()=>({phase,status:finished?'completed':'running',starts_at:start,windows,own_stake:2000000,own_vote:own,own_weight:12,own_requests:[],agreeing_peers:phase==='final_vote'?null:peers,public_support:phase==='final_vote'?{}:own===2?{1:40,2:60}:{1:60,2:40},runoff_options:[],seat_count:8,paused:false,demo:true,result:finished?{winner:1,locked_at:deadline}:null});
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[{id:102,title:'بازی نمونه دوم',roadmap:[{title:'انتخاب داستان'}],stages:[stage],journey:{member_access:true,demo:true,own_amount:2000000,council:{phase,deadline,has_seat:true,voted:!!own}}}]}}));
 await page.route('**/api/v1/stages/300/council',route=>route.fulfill({json:{council:data()}}));
 await page.route('**/api/v1/stages/300/council/vote',route=>{posts++;own=route.request().postDataJSON().option_id;return route.fulfill({json:{council:data()}})});
 let reaction=null,reportBody=null;
 await page.route('**/api/v1/stages/300/chat/1/reaction',r=>{
  const value=r.request().postDataJSON().reaction;
  reaction=value==='none'?null:value;
  return r.fulfill({json:{ok:true}});
 });
 await page.route('**/api/v1/stages/300/chat/1/report',r=>{
  reportBody=r.request().postDataJSON();
  return r.fulfill({json:{ok:true}});
 });
 await page.route('**/api/v1/stages/300/chat',route=>route.fulfill({json:{messages:[{id:1,author:'عضو نمونه',avatar_url:'/api/v1/stages/300/chat/avatars/71?v=sample',body:'نظر من',created_at:'2026-01-01T10:00:00Z',helpful:1+Number(reaction==='helpful'),disagree:Number(reaction==='disagree'),my_reaction:reaction,vote_profile:{status:phase==='final_vote'?'private':'selected',option:phase==='final_vote'?null:'داستان اول',influence:11.88}},{id:2,author:'عضو دوم',body:'هنوز تصمیم نگرفتم',created_at:'2026-01-01T10:01:00Z',helpful:0,disagree:0,vote_profile:{status:phase==='final_vote'?'private':'unselected',option:null,influence:11.88}}],has_more:false,investor_count:3,can_react:true,can_write:false,can_circle:false,circles:[],helpful_received:0,socket:null}}));
 await page.route('**/api/v1/stages/300/chat/investors',r=>r.fulfill({json:{investors:[{id:71,name:'عضو نمونه',status:'voter',influence:20,wins:1,avatar_url:'/api/v1/stages/300/chat/investors/71/avatar?v=sample'},{id:72,name:'عضو دوم',status:'voter',influence:10,wins:3},{id:73,name:'عضو تماشاگر',status:'observer',influence:0,wins:0}]}}));
 await page.route('**/stages/300/chat/investors/71/avatar?*',r=>r.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"><rect width="32" height="32" fill="gold"/></svg>'}));
 await page.route('**/stages/300/chat/avatars/71?*',r=>r.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"><rect width="32" height="32" fill="gold"/></svg>'}));
 await page.setViewportSize({width:390,height:844});await page.goto('/login#/stages?project=102');
 const intro=page.locator('dialog.stage-option-show');await expect(intro).toBeVisible();await expect(intro.getByRole('heading',{name:'داستان اول'})).toBeVisible();await expect(intro).toContainText('مسیر اول');
 await intro.getByRole('button',{name:'گزینه بعدی'}).click();await expect(intro.getByRole('heading',{name:'داستان دوم'})).toBeVisible();await expect(intro).toContainText('مسیر دوم');await expect(intro).toContainText('هزینه برآوردی');expect(posts).toBe(0);
 await intro.getByRole('button',{name:'پایان معرفی و بررسی گزینه‌ها'}).click();await expect(intro).toHaveCount(0);await page.reload();await expect(page.getByRole('button',{name:'مرور معرفی گزینه‌ها'})).toBeVisible();await expect(intro).toHaveCount(0);
 await page.getByRole('button',{name:'مرور معرفی گزینه‌ها'}).click();await expect(intro).toBeVisible();await intro.getByRole('button',{name:'فعلاً رد کردن معرفی'}).click();await expect(intro).toHaveCount(0);await fit(page);await page.setViewportSize({width:1440,height:900});
 await expect(page.locator('.stage-chat-body')).toBeVisible();
 const option=page.locator('.council-option').filter({hasText:'داستان دوم'});
 await page.locator(".option-compare summary").click();await expect(page.locator(".hp-side article")).toHaveCount(2);await fit(page);await page.locator(".option-compare summary").click();
 await expect(page.locator('.social-avatar img').first()).toBeVisible();
 await expect(page.locator('.social-avatar').nth(1)).toHaveText('ع');
 await expect(page.locator('.chat-vote-choice')).toHaveCount(0);
 await page.getByRole('button',{name:'راهنما: اطلاعات رأی عضو نمونه',exact:true}).click();
 await expect(page.locator('.chat-vote-choice')).toHaveText('داستان اول');
 await expect(page.locator('.chat-vote-weight')).toHaveText('تأثیر ۱۱٫۸۸٪');
 const tip=page.locator('.context-help-anchored');await expect(tip).toBeVisible();
 const a=await page.getByRole('button',{name:'راهنما: اطلاعات رأی عضو نمونه',exact:true}).boundingBox(),b=await tip.boundingBox();expect(b.width).toBeLessThanOrEqual(225);expect(Math.min(Math.abs(b.y-a.y-a.height),Math.abs(b.y+b.height-a.y))).toBeLessThan(15);
 await page.getByRole('button',{name:'بستن راهنما'}).click();
 await page.getByRole('button',{name:'راهنما: اطلاعات رأی عضو دوم',exact:true}).click();await expect(page.locator('.chat-vote-choice')).toHaveText('انتخاب نکرده');await page.getByRole('button',{name:'بستن راهنما'}).click();
 await expect(page.locator('.chat-actions').first()).not.toContainText('مفید');
 await expect(option.getByRole('meter')).toHaveAttribute('aria-valuenow','40');
 await page.setViewportSize({width:390,height:844});
 await page.locator('.game-view-tabs button').nth(1).click();
 await expect(page.getByRole('combobox',{name:'موضوع پیام'})).toHaveCount(0);
 await expect(page.getByRole('combobox',{name:'فیلتر گفتگو'})).toHaveCount(0);
 await expect(page.locator('.chat-circles')).toHaveCount(0);
 const roster=page.locator('.chat-investors');await expect(roster.locator('.chat-investors-list')).toHaveCount(0);
 await roster.getByRole('button',{name:/سرمایه‌گذاران بازی/}).click();
 await expect(roster.locator('.chat-investor-row')).toHaveCount(3);
 await expect(roster.locator('.chat-investor-row').first()).toContainText('عضو نمونه');
 await expect(roster.locator('.chat-investor-row').last()).toContainText('تماشاگر');
 await expect(roster.locator('.investor-avatar img')).toBeVisible();
 const investorDialog=roster.getByRole('dialog',{name:'سرمایه‌گذاران بازی'});
 const wins=investorDialog.getByRole('button',{name:'مرتب‌سازی بر اساس برنده‌ها'});
 await wins.click();
 await expect(roster.locator('.chat-investor-row').first()).toContainText('عضو دوم');await fit(page);
 await wins.click();
 await expect(roster.locator('.chat-investor-row').first()).toContainText('تماشاگر');
 await page.keyboard.press('Escape');
 await expect(investorDialog).toHaveCount(0);
 await expect(roster.getByRole('button',{name:'سرمایه‌گذاران بازی'})).toContainText('۳');
 const actions=page.locator('.chat-actions').first();
 await actions.getByRole('button',{name:'پسندیدن پیام'}).click();
 await expect(actions.getByRole('button',{name:'پسندیدن پیام'})).toHaveAttribute('aria-pressed','true');
 await actions.getByRole('button',{name:'مخالفت با پیام'}).click();
 await expect(actions.getByRole('button',{name:'مخالفت با پیام'})).toHaveAttribute('aria-pressed','true');
 await actions.getByRole('button',{name:'مخالفت با پیام'}).click();
 await expect(actions.getByRole('button',{name:'مخالفت با پیام'})).toHaveAttribute('aria-pressed','false');
 await actions.getByRole('button',{name:'گزارش پیام'}).click();
 const reportDialog=page.getByRole('dialog',{name:'گزارش تخلف'});
 await reportDialog.getByLabel('دلیل گزارش').fill('گزارش آزمایشی');
 await reportDialog.getByRole('button',{name:'ارسال گزارش'}).click();
 await expect(reportDialog).toHaveCount(0);
 expect(reportBody).toEqual({reason:'گزارش آزمایشی'});
 const mobileInfo=page.getByRole('button',{name:'راهنما: اطلاعات رأی عضو نمونه',exact:true});await mobileInfo.click();await expect(page.locator('.context-help-anchored')).toBeVisible();await page.getByRole('button',{name:'بستن راهنما'}).click();
 const ballot=page.locator('.stage-chat-body details').filter({hasText:'رأی من'});
 await ballot.locator('summary').click();
 await ballot.getByRole('button',{name:'داستان دوم'}).click();
 await expect(ballot.locator('summary')).toContainText('داستان دوم');
 await fit(page);
 await page.getByRole('button',{name:'بازگشت به مأموریت'}).click();
 await page.setViewportSize({width:1440,height:900});
 await expect(option.getByRole('button',{name:'انتخاب شما'})).toHaveAttribute('aria-pressed','true');
 await expect(option).toHaveAttribute('data-personal-choice','true');
 await expect(option.locator('.council-personal-mark')).toBeVisible();
 await expect(option.getByRole('meter')).toHaveAttribute('aria-valuenow','60');expect(posts).toBe(1);
 await expect(page.locator('.council-timeflow')).toBeVisible();
 await expect(page.locator('.ct-permission')).toHaveAttribute('data-open','true');
 const first=page.locator('.council-option').filter({hasText:'داستان اول'});
 await first.getByRole('button',{name:'انتخاب این گزینه'}).click();
 await expect(first.getByRole('button',{name:'انتخاب شما'})).toBeVisible();expect(posts).toBe(2);
 await expect(first.locator('.council-personal-mark')).toHaveText('انتخاب شما');
 await expect(option.locator('.council-personal-mark')).toHaveCount(0);
 const sound=page.getByRole('button',{name:'قطع صدای رویدادها',exact:true});await sound.click();await expect(page.getByRole('button',{name:'فعال کردن صدای رویدادها',exact:true})).toBeVisible();expect(await page.evaluate(()=>localStorage.getItem('hivadplay.sound.v1'))).toBe('off');
 peers=3;await page.locator('.council-panel button[aria-label="به‌روزرسانی"]').click();await expect(page.locator('.game-feedback')).toContainText('هم‌نظر تازه!');
 phase='final_vote';await page.locator('.hp-subnav button[aria-label="به‌روزرسانی"]').first().click();
 await expect(page.locator('.council-options').getByRole('meter')).toHaveCount(0);
 await page.getByRole('button',{name:'راهنما: اطلاعات رأی عضو نمونه',exact:true}).click();await expect(page.locator('.chat-vote-choice')).toHaveText('رأی محرمانه');await page.getByRole('button',{name:'بستن راهنما'}).click();
 await expect(page.locator('.council-panel')).toContainText('تا پایان رأی‌گیری نهایی');await expect(page.locator('.secret-vote-banner')).toBeVisible();await expect(page.locator('.game-feedback')).toContainText('لحظه تصمیم نهایی');
 finished=true;phase='completed';await page.locator('.council-panel button[aria-label="به‌روزرسانی"]').click();
 await expect(page.locator('.game-feedback[data-kind="win"]')).toBeVisible();
 await expect(page.locator('.game-feedback[data-kind="win"]')).toContainText('داستان اول');
 await page.getByRole('button',{name:'بستن اعلان'}).click();
 await page.reload();await expect(page.locator('.council-outcome')).toBeVisible();await expect(page.locator('.game-feedback[data-kind="win"]')).toHaveCount(0);
 await page.setViewportSize({width:390,height:844});await fit(page);expect(err).toEqual([]);
});

test('roadmap folds after five seconds, manual expansion stays and preparation stays open',async({page})=>{
 await mock(page,{verified:true});
 const stage={id:300,position:3,title:'انتخاب داستان',description:'نمونه',status:'admission',rules:{decision:true},membership:{status:'active'},options:[],gate_close_at:'2099-01-01T00:00:00Z'};
 const project={id:102,title:'بازی نمونه دوم',roadmap:[{title:'انتخاب داستان'}],stages:[stage],journey:{member_access:true,demo:true,own_amount:2000000,council:null}};
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[project]}}));
 await page.route('**/api/v1/stages/300/chat',route=>route.fulfill({json:{messages:[],has_more:false,can_write:false,can_circle:false,circles:[],helpful_received:0,socket:null}}));
 await page.clock.install();await page.goto('/login#/stages?project=102');
 const toggle=page.locator('.jr-toggle');
 await expect(toggle).toHaveAttribute('aria-expanded','true');
 await page.clock.runFor(5500);await expect(toggle).toHaveAttribute('aria-expanded','false');
 await toggle.click();await page.clock.runFor(6000);await expect(toggle).toHaveAttribute('aria-expanded','true');
 stage.status='preparation';await page.reload();await expect(toggle).toHaveAttribute('aria-expanded','true');
 await page.clock.runFor(6000);await expect(toggle).toHaveAttribute('aria-expanded','true');
});

test('council timeflow respects real window lengths and settlement barriers',async()=>{
 const {councilTimeline}=await import('../../resources/js/councilTimeline.js');
 const start=Date.parse('2026-01-01T00:00:00Z');
 const c={starts_at:new Date(start).toISOString(),windows:[24,36,48,60,84,96].map(h=>new Date(start+h*3600000).toISOString()),phase:'discussion1'};
 const at=h=>start+h*3600000;
 expect(councilTimeline(c,at(12)).percent).toBe(12.5);
 expect(councilTimeline(c,at(-1)).turnPercent).toBe(0);
 expect(councilTimeline(c,at(12)).turnPercent).toBe(50);
 expect(councilTimeline(c,at(40)).percent).toBe(25);
 expect(councilTimeline(c,at(40)).turnPercent).toBe(100);
 expect(councilTimeline(c,at(40)).steps[1].state).toBe('future');
 c.phase='settle1';expect(councilTimeline(c,at(80)).percent).toBe(37.5);
 expect(councilTimeline(c,at(80)).steps[2].state).toBe('future');
 c.phase='discussion2';expect(councilTimeline(c,at(42)).percent).toBe(43.75);
 expect(councilTimeline(c,at(42)).turnPercent).toBe(50);
 c.phase='final_due';expect(councilTimeline(c,at(100)).percent).toBe(100);
 c.phase='blocked';expect(councilTimeline(c,at(100)).percent).toBeNull();
 expect(councilTimeline({...c,starts_at:null},at(100))).toBeNull();
});

test('participation uses slider, then skippable welcome before automatic solo setup',async({page})=>{
 const err=errors(page);await mock(page,{verified:true});await page.setViewportSize({width:390,height:844});
 let invested=false,begins=0,amount=0;
 const g={...sampleGames[0],code:'demo-solo-lab',solo_demo:true,minimum:2000000,personal_limit_remaining:9000000,season:{title:'فصل آزمایشی',opens_at:'2020-01-01T00:00:00Z',closes_at:'2099-01-01T00:00:00Z'},roadmap:[{title:'انتخاب داستان',description:'مرحله اول'},{title:'طراحی گرافیک',description:'مرحله دوم'}],terms_version:'a'.repeat(64)};
 const fixture=()=>({id:g.id,title:g.title,roadmap:g.roadmap,stages:begins?[{id:300,position:3,title:'انتخاب داستان',status:'admission',rules:{decision:true},options:[],membership:{status:'observer'},quote:{allowed:true,required:0,previous_credit:0,missed:0},gate_close_at:new Date(Date.now()+180000).toISOString()}]:[],journey:{solo_demo:true,member_access:true,demo:true,own_amount:amount,launch:{ready:false,market_status:'open'}}});
 await page.route('**/api/v1/market?*',route=>route.fulfill({json:{market_access:true,demo:true,server_time:new Date().toISOString(),balances:{available_balance:5000000,gift_balance:5000000},seasons:[],projects:paginate([{...g,personal_amount:invested?amount:0}])}}));
 await page.route('**/api/v1/market/projects/101/invest',route=>{amount=route.request().postDataJSON().amount;invested=true;return route.fulfill({json:{investment:{amount}}});});
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:invested?[fixture()]:[]}}));
 await page.route('**/api/v1/demo-lab/begin',route=>{expect(route.request().postDataJSON().project_id).toBe(101);begins++;return route.fulfill({json:{message:'تیم آزمایشی آماده شد'}});});
 await page.route('**/api/v1/stages/300/chat',route=>route.fulfill({json:{messages:[],has_more:false,can_write:false,can_circle:false,circles:[],helpful_received:0,socket:null}}));
 await page.goto('/login#/market');
 await page.getByRole('button',{name:'کشف این بازی'}).click();
 const slider=page.getByRole('slider',{name:'مبلغ مشارکت'});await expect(slider).toBeVisible();
 await slider.focus();await slider.press('End');
 await expect(slider).toHaveAttribute('aria-valuetext','۵٬۰۰۰٬۰۰۰ تومان');
 await slider.press('Home');await expect(slider).toHaveAttribute('aria-valuetext','۲٬۰۰۰٬۰۰۰ تومان');
 await page.locator('.invest-form input[type=checkbox]').check();await page.getByRole('button',{name:'تأیید مشارکت آزمایشی'}).click();
 const welcome=page.getByRole('dialog',{name:'مسیر خلق بازی'});await expect(welcome).toBeVisible();expect(begins).toBe(0);expect(amount).toBe(2000000);
 await expect(welcome).toContainText('۲٬۰۰۰٬۰۰۰ تومان مشارکت ثبت‌شده');
 await welcome.getByRole('button',{name:'ادامه',exact:true}).click();await expect(welcome).toContainText('انتخاب داستان');
 await welcome.getByRole('button',{name:'رد کردن مرور مسیر'}).click();
 await expect(page).toHaveURL(/#\/stages\?project=101/);
 await expect(page.locator('.game-mission')).toContainText('ورود');expect(begins).toBe(1);
 await expect(page.locator('.gm-count-unit')).toHaveCount(2);
 await page.reload();await expect(page.locator('.game-mission')).toContainText('ورود');expect(begins).toBe(1);await fit(page);expect(err).toEqual([]);
});

test('long decision results scroll inside the dialog while the action stays visible',async({page})=>{
 await mock(page,{verified:true});await page.setViewportSize({width:360,height:560});await page.goto('/login');await expect(page.locator('.member-home')).toBeVisible();
 await page.getByRole('region',{name:'دستاورد جدید'}).getByRole('button',{name:'متوجه شدم'}).click();
 await page.evaluate(()=>window.dispatchEvent(new CustomEvent('hivad-game-feedback',{detail:{kind:'production',title:'تبریک! وارد ساخت بازی شدیم',detail:'نتایج',meta:{action:'reports',decisions:Array.from({length:6},(_,i)=>({stage_id:i+1,title:'مرحله '+(i+1),winner:'گزینه اول',own_choice:'گزینه دوم',own_weight:12,scores:[{title:'گزینه اول',votes:5,score:65},{title:'گزینه دوم',votes:3,score:30}]}))}}})));
 const dialog=page.locator('.game-feedback.gf-cinematic'),body=dialog.locator('.gf-event-body');await expect(dialog).toBeVisible();const action=dialog.getByRole('button',{name:'مشاهده گزارش تولید'});await expect(action).toBeInViewport();
 await expect.poll(()=>body.evaluate(el=>el.scrollHeight>el.clientHeight)).toBe(true);await body.evaluate(el=>el.scrollTop=el.scrollHeight);await expect(body.locator('.gf-decisions article').last()).toBeInViewport();await expect(action).toBeInViewport();
 await action.click();await expect(dialog).toHaveCount(0);
});
test('published game uses registered store links, media and nonfabricated report metrics',async({page})=>{
 await mock(page,{verified:true});await page.setViewportSize({width:390,height:844});
 const stage={id:301,position:3,title:'انتشار',status:'completed',rules:{decision:false},options:[]};
 const project={id:102,title:'بازی نمونه دوم',roadmap:[{title:'انتشار'}],stages:[stage],journey:{member_access:true,demo:true,own_amount:2000000,released_at:'2026-12-01T00:00:00Z',sections:{completed_stages:1}}};
 await page.route('**/api/v1/stages',route=>route.fulfill({json:{projects:[project]}}));
 await page.route('**/api/v1/projects/102/release',route=>route.fulfill({json:{released:true,released_at:project.journey.released_at,profile:{title:'نسخه نهایی بازی',description:'معرفی',links:[{label:'بازی آنلاین',url:'https://example.com/game'}],media:[]},demo:true,metrics:{weeks:2,downloads:120,installs:null,install_weeks:0,sales:10,series:[{week:'2026-11-24',downloads:20,installs:null,sales:0,revenue:0,expense:0},{week:'2026-12-01',downloads:120,installs:null,sales:10,revenue:100,expense:50,source:'گزارش نمونه'}]},totals:{revenue:100,expense:50,operating_result:50,committed:16000000},personal:{amount:2000000,ratio:12.5}}}));
 await page.route('**/projects/102/credits',r=>r.fulfill({json:{alias:null,names:[],stats:{completed_stages:1,tests:2}}}));
 await page.emulateMedia({reducedMotion:'reduce'});
 await page.goto('/login#/stages?project=102');const firstCeremony=page.locator('dialog.premiere[open]');await expect(firstCeremony).toBeVisible();
 await expect(firstCeremony.locator('header img')).toHaveAttribute('src','/play-art/merit-transparent.svg');
 await expect.poll(()=>firstCeremony.locator('header img').evaluate(img=>img.complete&&img.naturalWidth>0)).toBe(true);
 const alpha=await firstCeremony.locator('header img').evaluate(img=>{const c=document.createElement('canvas');c.width=c.height=img.naturalWidth;const x=c.getContext('2d');x.drawImage(img,0,0);return x.getImageData(0,0,1,1).data[3]});
 expect(alpha).toBeLessThan(20);
 await firstCeremony.getByRole('button',{name:'بستن'}).click();await page.reload();
 const released=page.locator('.release-page');await expect(released.getByRole('heading',{name:'نسخه نهایی بازی'})).toBeVisible();await expect(firstCeremony).toHaveCount(0);await expect(released.getByRole('link',{name:'بازی آنلاین'})).toHaveAttribute('href','https://example.com/game');await expect(released.locator('.release-kpis').first()).toContainText('۱۲۰');await expect(released.getByRole('img',{name:'نمودار روند عملکرد بازی'})).toBeVisible();await expect(released.getByRole('img',{name:'نمودار مقایسه درآمد و هزینه هفتگی'})).toBeVisible();await expect(released.locator('.trend-canvas canvas').first()).toBeVisible();await released.getByRole('combobox',{name:'شاخص نمودار'}).selectOption('installs');await expect(released.locator('.trend-empty')).toContainText('برای این شاخص هنوز داده ثبت نشده است');await expect(released.locator('.trend-values').first()).toContainText('—');await released.getByRole('combobox',{name:'شاخص نمودار'}).selectOption('downloads');await expect(released.getByRole('img',{name:'نمودار روند عملکرد بازی'})).toBeVisible();await released.getByRole('button',{name:'۴ گزارش',exact:true}).click();await expect(released.getByRole('button',{name:'۴ گزارش',exact:true})).toHaveAttribute('aria-pressed','true');await expect(page.locator('.journey-roadmap,.game-summary,.game-social-chat,.game-view-tabs,.game-chat-wait,.solo-demo-fab')).toHaveCount(0);await released.getByRole('button',{name:'مشاهده گزارش‌ها و اسناد مالی'}).click();await expect(page.getByRole('heading',{name:'سوابق و گزارش‌های مالی'})).toBeVisible();await expect(released).toBeHidden();await page.getByRole('button',{name:'بازگشت به صفحه بازی'}).click();await expect(released).toBeVisible();await expect(released.getByRole('button',{name:'۴ گزارش',exact:true})).toHaveAttribute('aria-pressed','true');await fit(page);
 const trends=released.locator('.trend-table').first();
 await trends.locator('summary').click();
 const downloads=trends.getByRole('button',{name:'مرتب‌سازی بر اساس دانلود'});
 await downloads.click();
 await expect(trends.locator('tbody tr').first()).toContainText('۲۰');
 await downloads.click();
 await expect(trends.locator('tbody tr').first()).toContainText('۱۲۰');
 await expect(downloads.locator('..')).toHaveAttribute('aria-sort','descending');
 await page.getByRole('button',{name:/جشن انتشار/}).click();
 const ceremony=page.locator('dialog.premiere');
 await expect(ceremony).toContainText('نسخهٔ تست‌شده');
 const download=page.waitForEvent('download',{timeout:6000});
 await ceremony.getByRole('button',{name:/دانلود کارت/}).click();
 expect((await download).suggestedFilename()).toBe('Hivad-102.png');
 await ceremony.getByRole('button',{name:'بستن'}).click();
});

test('compact council timeflow exposes two windows and stops at settlement',async()=>{
 const {councilTimeline}=await import('../../resources/js/councilTimeline.js');
 const start=Date.parse('2026-01-01T00:00:00Z'),at=h=>start+h*3600000,iso=h=>new Date(at(h)).toISOString();
 const c={flow_mode:'compact',starts_at:iso(0),windows:[24,24,24,24,24,48].map(iso),phase:'discussion1'};
 expect(councilTimeline(c,at(12)).steps.map(s=>s.key)).toEqual(['discussion1','final_vote']);
 expect(councilTimeline(c,at(12)).percent).toBe(25);
 c.phase='settle1';expect(councilTimeline(c,at(35)).percent).toBe(50);
 c.phase='final_vote';expect(councilTimeline(c,at(36)).percent).toBe(75);
});

test('wallet opens the charge receipt and lets the member reopen it',async({page})=>{
 await mock(page,{verified:true});
 await page.setViewportSize({width:360,height:760});
 let fail=true,credited=false;
 await page.route('**/api/v1/wallet?*',r=>r.fulfill({json:{
  demo:true,market_access:true,available_balance:credited?105000000:5000000,
  gift_balance:5000000,cash_balance:credited?100000000:0,
  entries:paginate(credited?[{id:8,kind:'demo_topup',amount:100000000,created_at:'2026-12-17T08:15:00Z'}]:[]),
 }}));
 await page.route('**/api/v1/wallet/topup',r=>{
  if(fail)return r.fulfill({status:422,json:{message:'شارژ ثبت نشد'}});
  credited=true;
  return r.fulfill({json:{entry:{id:8,kind:'demo_topup',amount:100000000},balances:{available_balance:105000000,gift_balance:5000000,cash_balance:100000000}}});
 });
 await page.goto('/login#/wallet');
 await page.getByRole('slider',{name:'مبلغ شارژ'}).press('End');
 await page.getByLabel('تأیید می‌کنم که این تراکنش صرفاً آزمایشی است.').check();
 const submit=page.getByRole('button',{name:'ثبت شارژ آزمایشی'});
 await submit.click();
 await expect(page.locator('.error-box')).toContainText('شارژ ثبت نشد');
 const receipt=page.getByRole('dialog',{name:'کیف پولت شارژ شد'});
 await expect(receipt).not.toBeVisible();
 fail=false;await submit.click();
 await expect(receipt).toBeVisible();
 await expect(receipt.locator('.gf-credit dd [aria-hidden=true]')).toHaveText('+۱۰۰٬۰۰۰٬۰۰۰ تومان');
 await expect(receipt).toContainText('۱۰۵٬۰۰۰٬۰۰۰ تومان');
 await receipt.getByRole('button',{name:'بازگشت به کیف پول'}).click();
 await expect(receipt).not.toBeVisible();
 await expect(page.locator('.wallet-amount')).toContainText('۱۰۵٬۰۰۰٬۰۰۰');
 await page.reload();
 await expect(receipt).not.toBeVisible();
 await page.getByRole('button',{name:'مشاهدهٔ رسید شارژ'}).click();
 await expect(receipt).toBeVisible();
 await expect(receipt).toContainText('۱۰۰٬۰۰۰٬۰۰۰ تومان');
 await page.keyboard.press('Escape');
 await expect(receipt).not.toBeVisible();
 await fit(page);
});

test('demo wallet previews the charge dialog without posting a transaction',async({page})=>{
 await mock(page,{verified:true});
 await page.emulateMedia({reducedMotion:'reduce'});
 await page.setViewportSize({width:360,height:760});
 let demo=true,posts=0;
 await page.route('**/api/v1/wallet?*',r=>r.fulfill({json:{
  demo,market_access:false,available_balance:5000000,gift_balance:5000000,cash_balance:0,entries:paginate([]),
 }}));
 await page.route('**/api/v1/wallet/topup',r=>{posts++;return r.fulfill({status:500});});
 await page.goto('/login#/wallet');
 const preview=page.getByRole('button',{name:'پیش‌نمایش دیالوگ شارژ'});
 await preview.click();
 const receipt=page.getByRole('dialog',{name:'کیف پولت شارژ شد'});
 await expect(receipt).toContainText('موجودی کیف پول تغییری نکرده است');
 await expect(receipt).toContainText('۷٬۰۰۰٬۰۰۰ تومان');
 await receipt.getByRole('button',{name:'بازگشت به کیف پول'}).click();
 await expect(page.locator('.wallet-amount')).toContainText('۵٬۰۰۰٬۰۰۰');
 expect(posts).toBe(0);
 demo=false;
 await page.reload();
 await expect(page.locator('.wallet-amount')).toContainText('۵٬۰۰۰٬۰۰۰');
 await expect(preview).toHaveCount(0);
});

test('wallet restores the receipt for a committed charge when its response never arrives',async({page})=>{
 await mock(page,{verified:true});
 await page.emulateMedia({reducedMotion:'reduce'});
 const err=errors(page);
 let request,posts=0,markCommitted;
 const committed=new Promise(resolve=>{markCommitted=resolve;});
 await page.route('**/api/v1/wallet?*',r=>r.fulfill({json:{
  demo:true,market_access:true,available_balance:request?7000000:5000000,
  gift_balance:5000000,cash_balance:request?2000000:0,
  entries:paginate(request?[{id:9,kind:'demo_topup',amount:2000000,reference:'demo-topup:700:'+request,created_at:'2026-12-17T09:05:00Z'}]:[]),
 }}));
 await page.route('**/api/v1/wallet/topup',r=>{
  posts++;
  request=r.request().postDataJSON().request_key;
  markCommitted();
  // Leave the POST pending until the browser replaces the document.
 });
 await page.goto('/login#/wallet');
 await page.getByLabel('تأیید می‌کنم که این تراکنش صرفاً آزمایشی است.').check();
 await page.getByRole('button',{name:'ثبت شارژ آزمایشی'}).click();
 await committed;
 await page.reload();
 const receipt=page.getByRole('dialog',{name:'کیف پولت شارژ شد'});
 await expect(receipt).toBeVisible();
 await expect(receipt).toContainText('۷٬۰۰۰٬۰۰۰ تومان');
 await receipt.getByRole('button',{name:'بازگشت به کیف پول'}).click();
 await page.reload();
 await expect(page.getByRole('button',{name:'مشاهدهٔ رسید شارژ'})).toBeVisible();
 await expect(receipt).not.toBeVisible();
 expect(posts).toBe(1);
 expect(err).toEqual([]);
});

test('merit reveal waits for approval, replays, and a real badge can be featured', async({page})=>{
 const err=errors(page);
 await mock(page,{verified:true});
 let approved=false;
 await page.route('**/api/v1/academy',r=>r.fulfill({json:{
  lessons:[],completed_ids:[],progress:{completed:2,total:2,percent:100},
  order:{id:41,snapshot:packages[1]},approved,market_access:approved,
  attempt:{id:91,status:approved?'approved':'pending',score:87,pass_mark:70},gift_balance:4000000,gift_awarded:approved?5000000:0
 }}));
 await page.setViewportSize({width:390,height:844});
 await page.goto('/login#/academy');
 await expect(page.getByText(/حد نصاب را کسب کردی/)).toBeVisible();
 await expect(page.locator('dialog[open]')).toHaveCount(0);
 approved=true;
 await page.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));
 const win=page.locator('.merit-reveal[open]');
 await expect(win).toContainText('۸۷ از ۱۰۰');
 await expect(win).toContainText('سطح ۲');
 await expect(win).toContainText('۵٬۰۰۰٬۰۰۰ تومان هدیه به کیف پولت اضافه شد');
 await expect(win).toContainText('۴٬۰۰۰٬۰۰۰ تومان');
 await fit(page);
 await page.keyboard.press('Escape');
 await page.reload();
 await expect(page.locator('.merit-replay')).toBeVisible();
 const badge=page.locator('.merit-replay img');await expect(badge).toHaveAttribute('src','/play-art/merit-transparent.svg');
 await expect.poll(()=>badge.evaluate(img=>img.complete&&img.naturalWidth>0)).toBe(true);
 await expect(badge).toHaveCSS('background-color','rgba(0, 0, 0, 0)');
 const alpha=await badge.evaluate(img=>{const c=document.createElement('canvas');c.width=img.naturalWidth;c.height=img.naturalHeight;const ctx=c.getContext('2d');ctx.drawImage(img,0,0);return ctx.getImageData(0,0,1,1).data[3];});expect(alpha).toBeLessThan(20);
 await expect(win).toHaveCount(0);
 await page.locator('.merit-replay').click();
 await win.getByRole('button',{name:'متوجه شدم'}).click();
 await page.goto('/login#/club');
 await page.getByRole('button',{name:'نمایش در خانه'}).click();
 await page.goto('/login#/dashboard');
 await expect(page.locator('.featured-rank')).toContainText('شایستگی');
 await expect(win).toHaveCount(0);
 await fit(page);expect(err).toEqual([]);
});
test('member hero stays full bleed during entrance and after animations',async({page})=>{
 await mock(page);
 for(const width of [1440,768,390,320]){
  await page.setViewportSize({width,height:860});
  await page.goto('/login#/dashboard');
  const hero=page.locator('.club-hero');
  await expect(hero).toBeVisible();
  await page.evaluate(()=>document.getAnimations().forEach(a=>{if(a.effect.getTiming().iterations===1)a.finish()}));
  const result=await hero.evaluate(el=>{
   const art=el.querySelector('.hp-home-art'),img=art.querySelector('img');
   return [Math.abs(art.getBoundingClientRect().left-el.getBoundingClientRect().left),getComputedStyle(img).animationName,getComputedStyle(el,'::after').animationName];
  });
  expect(result[0]).toBeLessThan(4);
  expect(result.slice(1)).toEqual(['none','none']);
  await fit(page);
 }
});

test('release lighting stays fixed at start, midpoint and end of motion',async({page})=>{
 await mock(page,{verified:true});
 const project={id:102,title:'بازی آزمایشی',roadmap:[{title:'انتشار'}],stages:[{id:301,position:1,title:'انتشار',status:'completed',rules:{decision:false},options:[]}],journey:{member_access:true,demo:true,released_at:'2026-12-01T00:00:00Z',sections:{completed_stages:1}}};
 await page.route('**/api/v1/stages',r=>r.fulfill({json:{projects:[project]}}));
 await page.route('**/api/v1/projects/102/release',r=>r.fulfill({json:{
  released:true,released_at:project.journey.released_at,profile:{title:project.title,description:'نمونه',simulation:true,version:'demo-1.0',links:[],media:[]},
  demo:true,metrics:{weeks:0,series:[]},totals:{},personal:{}
 }}));
 await page.route('**/projects/102/credits',r=>r.fulfill({json:{alias:null,names:[],stats:{}}}));
 await page.emulateMedia({reducedMotion:'no-preference'});
 for(const width of [1440,390]){
  await page.setViewportSize({width,height:900});
  await page.goto('/login#/stages?project=102');
  const hero=page.locator('.release-page .release-hero');
  await expect(hero.locator('[data-prize=launch]')).toBeVisible();
  if(width===1440){const celebration=page.locator('dialog.premiere[open]');await expect(celebration).toBeVisible();await celebration.getByRole('button',{name:'بستن'}).click();}
  await page.evaluate(()=>document.fonts.ready);
  await hero.scrollIntoViewIfNeeded();
  // Let adjacent cards settle so their shadows don't move across the bottom border.
  await page.evaluate(async()=>{
   await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
   await Promise.allSettled(document.getAnimations().filter(a=>a.animationName==='hp-reveal-in').map(a=>a.finished));
  });
  await expect.poll(()=>hero.evaluate(el=>getComputedStyle(el,'::after').animationName)).toBe('none');
  const frames=[];
  for(const t of [0,2500,5000]){
   await hero.evaluate((el,ms)=>{
    for(const a of el.getAnimations({subtree:true})){a.pause();a.currentTime=ms;}
   },t);
   frames.push(await hero.screenshot({animations:'allow'}));
  }
  expect(frames[0].equals(frames[1])&&frames[1].equals(frames[2])).toBe(true);
  await fit(page);
 }
});

test('inspect an earned badge and return to the collection',async({page})=>{
 await mock(page,{verified:true});
 await page.goto('/login#/club');
 await page.getByRole('button',{name:/جزئیات نشان/}).first().click();
 const dialog=page.getByRole('dialog',{name:'نشان شایستگی'});
 await expect(dialog).toBeVisible();
 await dialog.getByRole('button',{name:'نمایش در خانه'}).click();
 await expect(dialog).not.toBeVisible();
 await expect(page.getByRole('button',{name:'حذف از خانه'})).toBeVisible();
});

test('demo skip requests a server score and still waits for review',async({page})=>{
 await mock(page,{exam:true});
 await page.setViewportSize({width:360,height:760});
 await page.goto('/login#/academy');
 const skip=page.getByRole('button',{name:/رد کردن آزمون آزمایشی/});
 await expect(page.locator('.question-card')).toBeVisible();
 await expect(skip).toHaveCount(0);
 let skipped=false;
 await page.route('**/api/v1/academy',async r=>{
  const attempt=skipped?{id:70,status:'pending',score:80,pass_mark:70}:{id:70,status:'in_progress',score:null,expires_at:'2099-01-01T00:00:00Z',questions:[{id:1,prompt:'نمونه',options:['۱','۲','۳','۴']}]};
  return r.fulfill({json:{order:{id:700,snapshot:packages[2]},demo:true,can_skip_demo:true,attempt,lessons:[],progress:{total:0,completed:0},completed_ids:[],gift_balance:0}});
 });
 await page.route('**/api/v1/academy/exam/70/demo-skip',r=>{
  expect(r.request().method()).toBe('POST');
  expect(r.request().postDataJSON()).toEqual({});
  skipped=true;
  return r.fulfill({json:{attempt:{id:70,status:'pending',score:80}}});
 });
 await page.reload();
 await skip.click();
 await expect(page.locator('.exam-status')).toContainText('۸۰');
 await expect(page.locator('.exam-status')).toContainText('در انتظار بررسی مدیر');
 await expect(page.locator('.game-feedback')).toContainText('حد نصاب آزمون را کسب کردی');
 await expect(skip).toHaveCount(0);
 await fit(page);
});

test('playtest submits feedback and tracks a reply on mobile',async({page})=>{
 await mock(page,{verified:true});
 await page.setViewportSize({width:360,height:780});
 const stage={id:301,position:3,title:'تولید',status:'awaiting_delivery',rules:{decision:false},options:[]};
 const project={id:102,title:'آزمایش',roadmap:[],stages:[stage],journey:{member_access:true,sections:{}}};
 await page.route('**/api/v1/stages',r=>r.fulfill({json:{projects:[project]}}));
 const items={data:[]};
 await page.route('**/projects/102/playtest?*',r=>r.fulfill({json:{builds:[{id:1,version:'beta',url:'https://example.com',active:true}],items}}));
 await page.route('**/projects/102/playtest/feedback',r=>{
  expect(r.request().postDataBuffer().toString()).toContain('خطای ذخیره بازی');
  items.data.push({id:8,build_id:1,kind:'bug',body:'خطای ذخیره بازی',state:'fixed',reply:'بررسی و اصلاح شد'});
  return r.fulfill({json:{id:8}});
 });
 await page.goto('/login#/stages?project=102');
 await page.getByRole('button',{name:'پیشرفت و مالی'}).click();
 await page.locator('.lab-box summary').click();
 await page.locator('.lab-box textarea').fill('خطای ذخیره بازی');
 await page.getByRole('button',{name:'ارسال بازخورد'}).click();
 await expect(page.locator('.lab-box')).toContainText('بررسی و اصلاح شد');
 await fit(page);
});

test('experience frames and seasonal ranking use server values',async({page})=>{
 await mock(page,{verified:true});await page.setViewportSize({width:360,height:820});
 const xp={grade:2,total:60,frame:1,thresholds:[0,40,100,180,300,450,650,900],weights:{lesson:10,exam:50,vote:30,peer:15,test:40},counts:{lesson:1,exam:1,vote:0,peer:0,test:0},market:true};
 await page.route('**/experience',r=>r.fulfill({json:xp}));
 await page.route('**/experience/frame',r=>{expect(r.request().postDataJSON()).toEqual({frame:2});return r.fulfill({json:{...xp,frame:2}})});
 await page.route('**/experience/season',r=>r.fulfill({json:{rows:[{alias:'سازنده برتر',total:90}]}}));
 await page.goto('/login#/club');
 const frames=page.locator('.xp-frames button');
 await expect(frames).toHaveCount(8);
 await expect(frames.nth(2)).toBeDisabled();
 await frames.nth(1).click();
 await expect(frames.nth(1)).toHaveAttribute('aria-pressed','true');
 await page.getByText('لیگ تجربهٔ این فصل').click();
 await expect(page.locator('.xp-card')).toContainText('سازنده برتر');
 await fit(page);
});

test('cinematic feedback and academy track icons have no filled backgrounds',async({page})=>{
 await mock(page,{exam:true});await page.setViewportSize({width:390,height:844});await page.goto('/login#/academy');
 const track=page.locator('.academy-step-track');
 await expect(track.locator('li')).toHaveCount(4);
 await expect(track.locator('[aria-current="step"]')).toHaveCount(1);
 for(const marker of await track.locator('li > span').all()){
  await expect(marker).toHaveCSS('background-color','rgba(0, 0, 0, 0)');
  await expect(marker).toHaveCSS('background-image','none');
 }
 for(const step of await track.locator('li').all())await expect(step).toHaveCSS('background-color','rgba(0, 0, 0, 0)');
 await page.evaluate(()=>window.dispatchEvent(new CustomEvent('hivad-game-feedback',{detail:{kind:'continue',title:'نتیجه انتخاب این مرحله',detail:'گزینه اول'}})));
 const symbol=page.locator('.game-feedback.gf-cinematic .gf-line-symbol');
 await expect(symbol.locator('svg')).toBeVisible();await expect(page.locator('.game-feedback .hp-prize')).toHaveCount(0);
 await expect(symbol).toHaveCSS('background-color','rgba(0, 0, 0, 0)');await expect(symbol).toHaveCSS('background-image','none');await expect(symbol).toHaveCSS('box-shadow','none');
 await expect(page.locator('.game-feedback.gf-cinematic .gf-footer button')).toBeVisible();
});

test('profile image editor crops and saves a square image on mobile for member and staff',async({page})=>{
 for(const role of ['member','production','admin']){
  await mock(page,{verified:true});
  const u={id:700,name:'کاربر تصویر',role,active:true,membership_level:2,avatar_url:null};
  await page.route('**/api/v1/me',r=>r.fulfill({json:{user:u}}));
  let uploaded=false;
  await page.route('**/api/v1/me/avatar',async r=>{
   if(r.request().method()==='POST'){expect(r.request().headers()['content-type']).toContain('multipart/form-data');expect(r.request().postDataBuffer().includes(Buffer.from('image/jpeg'))).toBe(true);uploaded=true;u.avatar_url='/avatar-test.jpg';}
   else{u.avatar_url=null;}
   return r.fulfill({json:{user:u}});
  });
  await page.setViewportSize({width:360,height:650});await page.goto('/login#/profile');
  const editor=page.locator('.profile-avatar-control');await expect(editor).toBeVisible();await expect(page.locator('.profile-avatar-editor')).toHaveCount(0);
  const png=await page.evaluate(()=>{const c=document.createElement('canvas');c.width=800;c.height=400;const x=c.getContext('2d');x.fillStyle='#dbab42';x.fillRect(0,0,800,400);return c.toDataURL().split(',')[1];});
  const chooserPromise=page.waitForEvent('filechooser');await editor.getByRole('button',{name:'تغییر عکس پروفایل'}).click();const chooser=await chooserPromise;await chooser.setFiles({name:'test.png',mimeType:'image/png',buffer:Buffer.from(png,'base64')});
  const crop=page.locator('dialog.hp-crop[open]');await expect(crop).toBeVisible();await expect(crop.locator('canvas')).toBeVisible();
  await crop.getByRole('button',{name:'چرخش راست'}).click();await crop.getByRole('button',{name:'قرینه افقی'}).click();
  await crop.getByRole('slider').focus();await crop.getByRole('slider').press('End');
  await crop.getByRole('button',{name:'تأیید برش'}).click();await expect(crop).toHaveCount(0);
  await expect(editor.locator('.profile-avatar-trigger img')).toHaveAttribute('src','/avatar-test.jpg');expect(uploaded).toBe(true);
  const menu=page.locator('dialog.profile-avatar-menu');await expect(menu).toBeHidden();await editor.getByRole('button',{name:'تغییر عکس پروفایل'}).click();await expect(menu).toBeVisible();await menu.getByRole('button',{name:'حذف عکس پروفایل'}).click();await expect(menu).toBeHidden();await expect(editor.locator('.profile-avatar-trigger img')).toHaveCount(0);await fit(page);
  await page.unroute('**/api/v1/me');await page.unroute('**/api/v1/me/avatar');await page.unroute('**/api/v1/**');
 }
});

test('UI never references opaque legacy award artwork',async()=>{
 const {readdir,readFile}=await import('node:fs/promises');
 const {join}=await import('node:path');
 const {fileURLToPath}=await import('node:url');
 const root=fileURLToPath(new URL('../../resources/',import.meta.url));
 const offenders=[];
 async function walk(dir){for(const entry of await readdir(dir,{withFileTypes:true})){const p=join(dir,entry.name);if(entry.isDirectory())await walk(p);else if(/\.(vue|css|js|php|ts)$/.test(p)&&/\/play-art\/(merit|awards)\.webp\b/.test(await readFile(p,'utf8')))offenders.push(p);}}
 await walk(root);expect(offenders).toEqual([]);
});

test('SMS cooldown counts down and an existing session code can be used',async({page})=>{
 await page.clock.install();
 await page.route('**/api/v1/config',r=>r.fulfill({json:{demo:false}}));
 await page.route('**/api/v1/me',r=>r.fulfill({status:401,json:{message:'Unauthenticated'}}));
 let requests=0;
 await page.route('**/api/v1/auth/request',r=>{
  requests++;
  if(requests===1)return r.fulfill({status:429,headers:{'Retry-After':'4'},json:{
   message:'برای این شماره به‌تازگی درخواست کد ثبت شده است.',retry_after:4,retry_scope:'mobile',
  }});
  return r.fulfill({json:{demo:false,mobile:'09120000001',resend_in:45,expires_in:150,reused:true}});
 });
 await page.goto('/login');
 await page.getByLabel('شماره موبایل').fill('09120000001');
 await page.getByRole('button',{name:'دریافت کد ورود'}).click();
 await expect(page.getByRole('alert')).toContainText('برای این شماره به‌تازگی درخواست کد ثبت شده است.');
 await expect(page.getByRole('button',{name:/درخواست بعدی تا/})).toBeDisabled();
 await page.clock.runFor(5000);
 await page.getByRole('button',{name:'دریافت کد ورود'}).click();
 await expect(page.getByLabel('کد تأیید')).toBeVisible();
 await expect(page.getByRole('status').filter({hasText:'کد قبلی هنوز معتبر است'})).toBeVisible();
 await expect(page.getByRole('button',{name:/ارسال مجدد تا/})).toBeDisabled();
 expect(requests).toBe(2);
});

test('login card keeps comfortable interior spacing and usable OTP at narrow mobile widths',async({page})=>{
 await page.route('**/api/v1/config',r=>r.fulfill({json:{demo:true}}));
 await page.route('**/api/v1/me',r=>r.fulfill({status:401,json:{message:'Unauthenticated'}}));
 await page.route('**/api/v1/auth/request',r=>r.fulfill({json:{demo:true,mobile:'09120000001',resend_in:60,expires_in:180}}));
 for(const width of [320,360,390,768,1440]){
  await page.setViewportSize({width,height:width<=390?568:900});await page.goto('/login');
  const card=page.locator('.login-card'),field=page.locator('#mobile'),accounts=page.locator('.demo-accounts');
  await expect(field).toBeVisible();await fit(page);
  const check=async(el)=>{await expect(el).toBeVisible();const a=await card.boundingBox(),b=await el.boundingBox();expect(b.x-a.x).toBeGreaterThanOrEqual(12);expect(a.x+a.width-b.x-b.width).toBeGreaterThanOrEqual(12);};
  await check(card.locator('.input-icon'));await check(card.getByRole('button',{name:'دریافت کد ورود'}));
  await expect(accounts).toHaveJSProperty('open',width>760);
  if(width<=760)await accounts.locator('summary').click();
  await accounts.getByRole('button',{name:'09120000001',exact:true}).click();
  await expect(field).toHaveValue('09120000001');await fit(page);
  await card.getByRole('button',{name:'دریافت کد ورود'}).click();await expect(page.locator('#code')).toBeVisible();
  await check(page.locator('#code'));await check(card.getByRole('button',{name:'ورود به پنل'}));await fit(page);
  await card.getByRole('button',{name:'ویرایش شماره'}).click();await expect(field).toBeVisible();
 }
});

test('game navigation resets scroll and exposes loading or retry instead of a blank page',async({page})=>{
 await mock(page,{verified:true});await page.setViewportSize({width:390,height:500});await page.goto('/login#/portfolio');
 const card=page.locator('.hp-game-tile').last();await card.getByRole('button',{name:'ورود به مسیر بازی'}).scrollIntoViewIfNeeded();
 await page.route('**/api/v1/stages',async r=>{await new Promise(resolve=>setTimeout(resolve,550));await r.fulfill({status:503,json:{message:'دریافت اطلاعات موقتاً ممکن نیست'}});});
 await card.getByRole('button',{name:'ورود به مسیر بازی'}).click();
 await expect(page.getByRole('status').filter({hasText:'در حال آماده‌سازی مسیر بازی'}).or(page.getByText('در حال دریافت مسیر بازی…',{exact:true}))).toBeVisible();
 await expect(page.getByRole('button',{name:'تلاش دوباره'})).toBeVisible();
 await page.unroute('**/api/v1/stages');await page.getByRole('button',{name:'تلاش دوباره'}).click();
 await expect(page.getByRole('heading',{name:'بازی نمونه دوم',exact:true})).toBeVisible();
 await expect.poll(()=>page.evaluate(()=>window.scrollY)).toBeLessThan(5);
});

test('game route recovers the same project from malformed data without reload',async({page})=>{
 await mock(page,{verified:true});
 let count=0;
 await page.route('**/api/v1/stages',r=>++count===1?r.fulfill({contentType:'text/html',body:'temporary failure'}):r.fallback());
 await page.goto('/login#/portfolio');
 await page.locator('.hp-game-tile').last().getByRole('button',{name:'ورود به مسیر بازی'}).click();
 await expect(page.locator('.game-summary').getByRole('heading',{name:'بازی نمونه دوم',exact:true})).toBeVisible();
 expect(count).toBeGreaterThanOrEqual(2);
 await expect(page).toHaveURL(/stages\?project=102/);
});

test('admin opens project tools from the game and requests only that game reports',async({page})=>{
 const user={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const projects=sampleGames.map(p=>p.id===102?{...p,roadmap:[...p.roadmap,{title:'مرحلهٔ آینده',days:4,description:'طراحی'}]}:p);
 const futureOption={id:42,title:'طراحی آزمایشی',description:'نمونه',cost:0,approved:false};
 const stages=[
  {id:31,position:3,title:'مرحلهٔ جاری',status:'preparation',rules:{decision:true},options:[]},
  {id:32,position:4,title:'مرحلهٔ آینده',status:'scheduled',rules:{decision:true},options:[futureOption]},
 ];
 let removed=false;
 let chatUrl, scopedMarketUrl, liveReads=0;
 await page.route('**/api/v1/**',route=>{
  const url=new URL(route.request().url());
  const path=url.pathname.replace('/api/v1','');
  if(path==='/stages/32/options/42'&&route.request().method()==='DELETE'){
   removed=true;
   stages[1].options=[];
   return route.fulfill({json:{ok:true}});
  }
  if(path==='/admin/market'&&url.searchParams.has('project_id')){
   scopedMarketUrl=url;
   return route.fulfill({json:{projects:[projects[1]],seasons:[]}});
  }
  if(path==='/admin/roadmap/102')return route.fulfill({json:{plan_count:2,levels:stages.map(stage=>({...stage,decision:true})),launch:{ready:true,checks:{funding:true}},demo:true}});
  if(path==='/admin/games/102/live'){
   liveReads++;
   return route.fulfill({json:{
    server_now:new Date().toISOString(),paused:false,released_at:null,levels:stages,
    current:{...stages[0],status:'admission',active:liveReads>1?2:1,observers:0},
    funding:{total:2000000,increases:0,investors:2,capacity:30000000,floor:1000000},
    members:paginate([{id:72,name:'عضو تازه',status:'active',entry_amount:0}]),
    events:[{id:'join-1',type:'admission',title:'عضو وارد سطح شد',actor:'عضو تازه',at:new Date().toISOString()}],
   }});
  }
  if(path==='/admin/chat'){
   chatUrl=url;
   return route.fulfill({json:{pending_reports:1,stages:[],messages:paginate([])}});
  }
  const responses={
   '/me':{user},'/config':{demo:true},
   '/admin/market':{projects,seasons:[],stats:{},investments:paginate([])},
   '/admin/stages':{projects:projects.map(project=>({...project,stages:project.id===102?stages:[]}))},
  };
  return route.fulfill({json:responses[path]||{}});
 });
 await page.goto('/login#/admin-market');
 const card=page.locator('.admin-game').filter({hasText:'بازی نمونه دوم'});
 await card.getByRole('button',{name:'مدیریت بازی'}).click();
 await expect(page).toHaveURL(/admin-game\?project=102/);
 await expect(page.locator('.admin-game-grid')).toHaveCount(0);
 await expect(page.getByRole('heading',{name:'بازی نمونه دوم',exact:true})).toBeVisible();
 expect(scopedMarketUrl.searchParams.get('project_id')).toBe('102');
 const dashboard=page.getByRole('region',{name:'داشبورد مدیریت بازی'});
 await expect(dashboard.getByRole('link',{name:'عضو تازه'})).toHaveAttribute('href','#/admin-member?member=72');
 await expect(dashboard.getByRole('region',{name:'اعضای سطح جاری'})).toContainText('۲ واردشده',{timeout:8000});
 await page.getByRole('button',{name:'مسیر ساخت بازی',exact:true}).click();
 await page.reload();
 await expect(page.getByRole('heading',{name:'بازی نمونه دوم',exact:true})).toBeVisible();
 const roadmap=page.getByRole('region',{name:'مسیر ساخت بازی'});
 await expect(roadmap).toBeVisible();
 const firstLevel=roadmap.getByRole('button',{name:/مرحلهٔ جاری/});
 await expect(firstLevel.locator('..')).toHaveAttribute('data-state','ready');
 stages[0].status='completed';
 stages[1].status='preparation';
 await roadmap.getByRole('button',{name:'به‌روزرسانی وضعیت'}).click();
 await expect(firstLevel.locator('..')).toHaveAttribute('data-state','done');
 await expect(roadmap.getByRole('button',{name:/مرحلهٔ آینده/}).locator('..')).toHaveAttribute('data-state','ready');
 await firstLevel.click();
 await expect(page).toHaveURL(/level=3&section=execution/);
 await expect(page.getByRole('heading',{name:'وضعیت اجرای سطح'})).toBeVisible();
 stages[1].status='scheduled';
 await page.getByRole('link',{name:'بازگشت به فهرست سطوح'}).click();
 await page.getByRole('button',{name:'مشخصات، مبالغ و رسانه'}).click();
 await expect(page.locator('button[aria-label="آپلود و برش تصویر کاور"]')).toBeVisible();
 await expect(page.locator('.hp-file-add').filter({hasText:'آپلود ویدئو MP4 یا WebM'})).toBeVisible();
 await page.getByRole('button',{name:'گزارش تخلف',exact:true}).click();
 await expect(page.getByText('۱ گزارش در انتظار بررسی')).toBeVisible();
 expect(chatUrl.searchParams.get('project_id')).toBe('102');
 expect(chatUrl.searchParams.get('reported')).toBe('1');
 await expect(page.getByRole('navigation',{name:'منوی اصلی'}).getByText('مدیریت گفتگوها')).toHaveCount(0);
 await page.getByRole('button',{name:'سطح‌سازی و مراحل'}).click();
 await expect(page.locator('.admin-level-list')).toBeVisible();await expect(page.locator('.stage-detail')).toHaveCount(0);
 await page.getByRole('button',{name:/مرحلهٔ آینده/}).click();
 await expect(page).toHaveURL(/tool=stages&level=4/);await expect(page.locator('.admin-level-list')).toHaveCount(0);await expect(page.locator('.stage-detail')).toHaveCount(1);await expect(page.getByRole('heading',{name:/مرحلهٔ آینده/})).toBeVisible();
 await page.reload();await expect(page.getByRole('heading',{name:/مرحلهٔ آینده/})).toBeVisible();
 await expect(page.getByRole('button',{name:'افزودن گزینه'})).toHaveCount(0);
 await expect(page.getByText('طراحی آزمایشی',{exact:true})).toHaveCount(0);
 await page.getByRole('button',{name:/گزینه‌های قبلی بدون سؤال/}).click();
 await expect(page.getByText('طراحی آزمایشی',{exact:true})).toBeVisible();
 await page.getByRole('button',{name:'ویرایش',exact:true}).click();
 await expect(page.locator('.stage-form input').first()).toHaveValue('طراحی آزمایشی');
 await page.getByRole('button',{name:'انصراف',exact:true}).click();
 const addMedia=page.getByRole('button',{name:'افزودن عکس، ویدئو یا PDF'});
 await expect(addMedia).toBeVisible();
 const chooserPromise=page.waitForEvent('filechooser');
 await addMedia.click();
 const chooser=await chooserPromise;
 await chooser.setFiles({name:'sample.pdf',mimeType:'application/pdf',buffer:Buffer.from('%PDF-1.4')});
 await expect(page.getByRole('button',{name:/بارگذاری.*فایل/})).toBeVisible();
 await page.getByRole('button',{name:'حذف گزینه',exact:true}).click();
 expect(removed).toBe(false);
 await page.getByRole('button',{name:'تأیید حذف گزینه',exact:true}).click();
 await expect(page.getByText('گزینه حذف شد.')).toBeVisible();
 await expect(page.getByText('طراحی آزمایشی')).toHaveCount(0);
 expect(removed).toBe(true);
 await page.getByRole('link',{name:'بازگشت به فهرست سطوح'}).click();await expect(page.locator('.admin-level-list')).toBeVisible();await expect(page.locator('.stage-detail')).toHaveCount(0);await fit(page);
 await page.getByRole('link',{name:'بازگشت به فهرست بازی‌ها'}).click();
 await expect(page.locator('.admin-game-grid')).toBeVisible();
});

test('production staff opens the active level from the build roadmap',async({page})=>{
 const user={id:8,name:'عضو تیم تولید',role:'production',active:true};
 const game={id:102,title:'بازی نمونه',roadmap:[{title:'سناریو'},{title:'طراحی گرافیک'}]};
 const stages=[
  {id:31,position:3,title:'سناریو',status:'completed',rules:{decision:false},options:[]},
  {id:32,position:4,title:'طراحی گرافیک',status:'preparation',rules:{decision:true},options:[],questions:[]},
 ];
 const responses={
  '/config':{demo:true},'/me':{user},'/production/projects':{projects:[game]},
  '/production/roadmap/102':{plan_count:2,levels:stages,launch:{ready:true},demo:true},
  '/production/stages':{projects:[{...game,stages}]},
 };
 await page.setViewportSize({width:390,height:844});
 await page.route('**/api/v1/**',r=>r.fulfill({json:responses[new URL(r.request().url()).pathname.replace('/api/v1','')]||{}}));
 await page.goto('/login#/production?project=102');
 const guide=page.getByRole('region',{name:'مسیر ساخت بازی'});
 await expect(guide).toBeVisible();
 await expect(guide.getByRole('button',{name:'شروع اجرای بازی'})).toHaveCount(0);
 const active=guide.getByRole('button',{name:/طراحی گرافیک/});
 await expect(active.locator('..')).toHaveAttribute('data-state','ready');
 await fit(page);
 await active.click();
 await expect(page.locator('.stage-detail').getByRole('heading',{name:/طراحی گرافیک/})).toBeVisible();
});

test('admin sends a cropped image and emoji from the level chat on mobile',async({page})=>{
 const err=errors(page);
 const admin={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const game={...sampleGames[1],roadmap:[{title:'فیزیک و گیم‌پلی',days:2,description:'تست اعضای تیم'}]};
 const stage={id:24,position:3,title:'فیزیک و گیم‌پلی',status:'voting',rules:{decision:true},options:[]};
 const photo=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR4kAAAAASUVORK5CYII=','base64');
 const imageUrl='/api/v1/stages/24/chat/1/image';
 const responses={'/me':{user:admin},'/config':{demo:true},'/admin/market':{projects:[game],seasons:[]},'/admin/stages':{projects:[{...game,stages:[stage]}]}};
 let posted=null;
 await page.route('**/api/v1/**',r=>{
  const path=new URL(r.request().url()).pathname.replace('/api/v1','');
  if(path==='/stages/24/chat/1/image')return r.fulfill({contentType:'image/png',body:photo});
  if(path==='/stages/24/chat'){
   if(r.request().method()==='POST'){
    posted=r.request().postDataBuffer()?.toString();
    return r.fulfill({status:201,json:{id:1}});
   }
   return r.fulfill({json:{can_write:true,can_react:true,investor_count:5,messages:posted?[{id:1,mine:true,staff:true,author:'مدیر نمونه',body:'پیشنهاد تیم 💡',image_url:imageUrl,created_at:'2026-12-18T07:00:00Z'}]:[]}});
  }
  return r.fulfill({json:responses[path]||{}});
 });
 await page.setViewportSize({width:360,height:720});
 await page.goto('/login#/admin-game?project=102&tool=stages&level=3&section=chat');
 const room=page.locator('.stage-detail .stage-chat');
 await room.getByRole('textbox',{name:'متن پیام'}).fill('پیشنهاد تیم ');
 await room.getByLabel('انتخاب ایموجی').click();
 await room.getByRole('button',{name:'💡',exact:true}).click();
 await room.locator('input[type=file]').setInputFiles({name:'reference.png',mimeType:'image/png',buffer:photo});
 const crop=page.getByRole('dialog',{name:'ویرایش تصویر'});
 await expect(crop.locator('canvas')).toBeVisible();
 await crop.getByRole('button',{name:'تأیید برش'}).click();
 await expect(crop).toHaveCount(0);
 await room.getByRole('button',{name:'ارسال پیام'}).click();
 await expect(room.getByText('پیشنهاد تیم 💡')).toBeVisible();
 await expect(room.getByText('تیم هیواد',{exact:true})).toBeVisible();
 await expect(room.locator('img.chat-attachment')).toHaveAttribute('src',imageUrl);
 expect(posted).toContain('name="image"');
 expect(posted).toContain('پیشنهاد تیم 💡');
 await fit(page);
 expect(err).toEqual([]);
});

test('admin can advance discussion and record multi-question consensus',async({page})=>{
 const user={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const game={...sampleGames[1],roadmap:[{title:'طراحی بازی',days:2,description:'شرح'}]};
 const options=[{id:11,stage_question_id:3,title:'اول',approved:true,cost:0},{id:12,stage_question_id:3,title:'دوم',approved:true,cost:0},{id:13,stage_question_id:3,title:'سوم',approved:true,cost:0}];
 const stage={id:24,position:3,title:'طراحی بازی',status:'voting',rules:{decision:true},options};
 const future='2099-01-01T00:00:00Z';
 const council={phase:'discussion1',status:'running',decision_steps:[{kind:'discussion',minutes:20},{kind:'vote',minutes:15}],flow_mode:'compact',
  can_advance:true,can_record_consensus:true,demo:true,seat_count:8,own_requests:[],own_stake:0,public_support:{},
  windows:Array(6).fill(future),ends_at:future,starts_at:'2026-12-12T00:00:00Z',
  questions:[{id:3,title:'کدام دو گزینه؟',winner_count:2,max_choices:2,allowed_ids:[11,12,13],own_choices:[],public_support:{},rank_order:[]}]};
 let submitted;
 const responses={'/me':{user},'/config':{demo:true},'/admin/market':{projects:[game],seasons:[]},'/admin/stages':{projects:[{...game,stages:[stage]}]}};
 await page.route('**/api/v1/**',r=>{
  const path=new URL(r.request().url()).pathname.replace('/api/v1','');
  if(path.endsWith('/council/advance')){
   expect(r.request().postDataJSON()).toEqual({phase:'discussion1'});
   council.phase='final_vote';
  }
  if(path.endsWith('/council/consensus')){
   submitted=r.request().postDataJSON();
   Object.assign(council,{phase:'completed',status:'completed',can_advance:false,can_record_consensus:false,result:{method:'consensus',consensus_reason:submitted.reason}});
   stage.status='completed';
  }
  return r.fulfill({json:path.includes('/council')?{council}:responses[path]||{}});
 });
 await page.goto('/login#/admin-game?project=102&tool=stages&level=3&section=execution');
 await page.getByRole('button',{name:'پایان نوبت و ادامه'}).click();
 await page.getByRole('button',{name:'تأیید پایان نوبت'}).click();
 await expect(page.getByRole('button',{name:'پایان زودتر رأی‌گیری'})).toBeVisible();
 await page.getByRole('button',{name:'ثبت نتیجهٔ توافق'}).click();
 await page.getByRole('checkbox',{name:'اول',exact:true}).check();
 await page.getByRole('checkbox',{name:'دوم',exact:true}).check();
 await expect(page.getByRole('checkbox',{name:'سوم',exact:true})).toBeDisabled();
 await page.getByLabel('دلیل ثبت توافق').fill('توافق اعضا در گفتگو');
 await page.getByRole('button',{name:'تأیید و ثبت نتیجه'}).click();
 await expect(page.getByText('نتیجه با توافق شورا ثبت شد. توافق اعضا در گفتگو')).toBeVisible();
 expect(submitted).toEqual({phase:'final_vote',choices:{3:[11,12]},reason:'توافق اعضا در گفتگو'});
});

test('admin sees missing quorum and reopens the blocked ballot',async({page})=>{
 const user={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const game={...sampleGames[1],roadmap:[{title:'انتخاب سناریو',days:2}]};
 const stage={id:24,position:3,title:'انتخاب سناریو',status:'blocked',rules:{decision:true},options:[]};
 const future='2099-01-01T00:00:00Z';
 const council={phase:'blocked',status:'blocked',flow_mode:'compact',demo:true,seat_count:8,own_requests:[],
  public_support:{},windows:Array(6).fill(future),ends_at:future,starts_at:'2026-12-12T00:00:00Z',
  recovery:{eligible:8,seats:8,required:7,can_reopen:true,ballots:[{title:'سناریو',voters:6},{title:'مکانیک',voters:7}]}};
 const responses={'/me':{user},'/config':{demo:true},'/admin/market':{projects:[game],seasons:[]},'/admin/stages':{projects:[{...game,stages:[stage]}]}};
 await page.route('**/api/v1/**',r=>{
  const path=new URL(r.request().url()).pathname.replace('/api/v1','');
  if(path.endsWith('/council/reopen')){
   expect(r.request().postDataJSON()).toEqual({minutes:20});
   stage.status='voting';
   Object.assign(council,{status:'running',phase:'final_vote',recovery:null,can_advance:true});
  }
  return r.fulfill({json:path.includes('/council')?{council}:responses[path]||{}});
 });
 await page.goto('/login#/admin-game?project=102&tool=stages&level=3&section=execution');
 await expect(page.getByText('سناریو · ۶ رأی از حداقل ۷ رأی لازم')).toBeVisible();
 await page.getByLabel('مهلت جدید رأی‌گیری (دقیقه)').fill('20');
 await page.getByRole('button',{name:'بازگشایی رأی‌گیری'}).click();
 await expect(page.getByRole('button',{name:'پایان زودتر رأی‌گیری'})).toBeVisible();
 await expect(page.getByRole('button',{name:'بازگشایی رأی‌گیری'})).toHaveCount(0);
});

test('draft level list opens one editor, adds and removes a level without changing other levels',async({page})=>{
 const user={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const project={...sampleGames[1],funded:0,season_id:1,published:false,paused:false,roadmap:[{title:'ایده اولیه',days:4,description:'شرح اول'},{title:'طراحی اولیه',days:6,description:'شرح دوم'}]};
 const requests=[],questions=[],options=[];
 const stages=()=>project.roadmap.map((plan,index)=>({
  id:1020+index,position:index+3,title:plan.title,description:plan.description,status:'draft',
  rules:{decision:true,option_budget:0},options:index===0?options:[],questions:index===0?questions:[],
 }));
 await page.route('**/api/v1/**',r=>{
  const path=new URL(r.request().url()).pathname.replace('/api/v1','');
  if(path==='/admin/market/projects/102'&&r.request().method()==='PUT'){
   const body=r.request().postDataJSON();requests.push(body.roadmap);Object.assign(project,body);return r.fulfill({json:{project}});
  }
  if(path==='/admin/stages/1020/questions'&&r.request().method()==='POST'){
   questions.push({...r.request().postDataJSON(),id:40+questions.length});return r.fulfill({json:{ok:true}});
  }
  if(path==='/admin/stages/1020/options'&&r.request().method()==='POST'){
   const option={...r.request().postDataJSON(),id:50+options.length};options.push(option);return r.fulfill({json:{option}});
  }
  const data={'/me':{user},'/config':{demo:true},'/admin/market':{projects:[project],seasons:[]},'/admin/stages':{projects:[{...project,stages:stages()}]}};
  return r.fulfill({json:data[path]||{}});
 });
 await page.setViewportSize({width:390,height:844});await page.goto('/login#/admin-game?project=102&tool=stages');
 await expect(page.locator('.admin-level-row')).toHaveCount(2);await expect(page.locator('.roadmap-editor-row')).toHaveCount(0);await expect(page.locator('.admin-level-list').getByRole('button',{name:'افزودن سطح'})).toBeEnabled();
 await page.getByRole('button',{name:/طراحی اولیه/}).click();
 await expect(page.getByRole('button',{name:'سؤال‌ها و گزینه‌ها',exact:true})).toHaveAttribute('aria-pressed','true');
 await expect(page.getByLabel('عنوان مرحله')).toBeHidden();
 await page.getByRole('button',{name:'وضعیت اجرا',exact:true}).click();
 await expect(page.getByRole('heading',{name:'وضعیت اجرای سطح'})).toBeVisible();
 await expect(page.getByRole('button',{name:'افزودن سؤال',exact:true})).toBeHidden();
 await page.getByRole('button',{name:'تنظیمات و زمان‌بندی',exact:true}).click();
 await expect(page.locator('.roadmap-editor-row')).toHaveCount(1);await expect(page.getByLabel('عنوان مرحله')).toHaveValue('طراحی اولیه');
 await expect(page.getByLabel('مدت پیش‌بینی‌شده سطح (ساعت)')).toHaveValue('144');await page.getByLabel('مدت پیش‌بینی‌شده سطح (ساعت)').fill('36');await page.getByLabel('عنوان مرحله').fill('طراحی اصلاح‌شده');await page.getByRole('button',{name:'ذخیره سطح',exact:true}).click();
 await expect(page.getByRole('button',{name:'سؤال‌ها و گزینه‌ها',exact:true})).toHaveAttribute('aria-pressed','true');
 await page.getByRole('link',{name:'بازگشت به فهرست سطوح'}).click();
 await expect(page.locator('.admin-level-row')).toHaveCount(2);expect(requests[0][0].title).toBe('ایده اولیه');expect(requests[0][1].title).toBe('طراحی اصلاح‌شده');expect(requests[0][1].hours).toBe(36);expect(requests[0][0]).toEqual({title:'ایده اولیه',days:4,description:'شرح اول'});
 await page.getByRole('button',{name:'افزودن سطح'}).click();await expect(page.locator('.roadmap-editor-row')).toHaveCount(1);
 await page.getByLabel('مدت پیش‌بینی‌شده سطح (ساعت)').fill('5');await page.getByLabel('عنوان مرحله').fill('سطح تازه');await page.getByLabel('موضوع تصمیم یا خروجی').fill('شرح سطح تازه');
 const flow=page.locator('.level-flow-builder');await expect(flow.locator('.level-flow-step')).toHaveCount(2);
 await flow.getByRole('button',{name:'حذف گفتگو'}).click();await expect(flow.locator('.level-flow-step')).toHaveCount(1);
 await flow.getByRole('button',{name:'افزودن گفتگو'}).click();await flow.getByLabel('نمایش رأی').selectOption('public');await flow.getByLabel('مدت (ساعت)').first().fill('0');await flow.getByLabel('مدت (دقیقه)').first().fill('25');
 await page.getByRole('button',{name:'ذخیره و ورود به سطح',exact:true}).click();
 await expect(page).toHaveURL(/level=5/);
 await expect(page.getByRole('button',{name:'افزودن گزینه',exact:true})).toHaveCount(0);
 await expect(page.getByRole('button',{name:'افزودن سؤال',exact:true})).toBeVisible();
 expect(requests.at(-1).at(-1).rules.decision_steps).toEqual([{kind:'discussion',minutes:25},{kind:'vote',hours:24,visibility:'public'}]);expect(requests.at(-1).at(-1).rules.council_hours).toBe(25);expect(requests.at(-1).at(-1).hours).toBe(5);
 await page.getByRole('button',{name:'تنظیمات و زمان‌بندی',exact:true}).click();
 await page.getByRole('button',{name:'حذف این سطح'}).click();await page.getByRole('button',{name:'تأیید حذف سطح'}).click();
 await expect(page.locator('.admin-level-row')).toHaveCount(2);expect(requests.at(-1).map(x=>x.title)).toEqual(['ایده اولیه','طراحی اصلاح‌شده']);await fit(page);
 await page.getByRole('button',{name:/ایده اولیه/}).click();
 for(const title of ['سبک گرافیک','امکانات بازی']){
  await page.getByRole('button',{name:'افزودن سؤال',exact:true}).click();
  await page.getByLabel('متن سؤال').fill(title);
  await page.getByRole('button',{name:'ذخیره سؤال'}).click();
  await expect(page.locator('.question-admin-row').filter({hasText:title})).toBeVisible();
 }
 const graphic=page.locator('.question-admin-row').filter({hasText:'سبک گرافیک'});
 const features=page.locator('.question-admin-row').filter({hasText:'امکانات بازی'});
 await expect(page.getByRole('button',{name:'افزودن گزینه'})).toHaveCount(0);
 await features.getByRole('button',{name:'مدیریت گزینه‌ها'}).click();
 await expect(page.getByRole('heading',{name:'امکانات بازی',exact:true})).toBeVisible();
 await expect(page.getByRole('button',{name:'افزودن سؤال'})).toHaveCount(0);
 await page.getByRole('button',{name:'افزودن گزینه'}).click();
 await page.getByLabel('عنوان',{exact:true}).fill('حالت دونفره');
 await page.getByLabel('توضیحات',{exact:true}).fill('شرح گزینه');
 await page.getByLabel('زمان اجرا (دقیقه)').fill('25');
 await page.getByRole('button',{name:'ذخیره گزینه'}).click();
 await expect(page.getByText('حالت دونفره',{exact:true})).toBeVisible();
 await page.getByRole('button',{name:'بازگشت به سؤال‌ها'}).click();
 await expect(features).toContainText('۱ گزینه');
 await graphic.getByRole('button',{name:'مدیریت گزینه‌ها'}).click();
 await expect(page.getByText('حالت دونفره',{exact:true})).toHaveCount(0);
 await page.getByRole('button',{name:'بازگشت به سؤال‌ها'}).click();
 expect(options[0]).toMatchObject({stage_question_id:41,estimate_minutes:25});
 await fit(page);
 await page.goBack();await expect(page.locator('.admin-level-list')).toBeVisible();
});

test('image previews: game cover selection opens crop and previews the new file before saving',async({page})=>{
 const user={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const project={...sampleGames[1],funded:0,season_id:1,published:false,paused:false};
 let writes=0;
 await page.route('**/api/v1/**',r=>{
  const path=new URL(r.request().url()).pathname.replace('/api/v1','');
  if(r.request().method()!=='GET')writes++;
  const data={'/me':{user},'/config':{demo:true},'/admin/market':{projects:[project],seasons:[]}};
  return r.fulfill({json:data[path]||{}});
 });
 await page.setViewportSize({width:390,height:844});await page.goto('/login#/admin-game?project=102&tool=details');
 const cover=page.locator('.admin-cover-edit');
 await expect(cover.locator('.game-cover')).toBeVisible();
 const png=await page.evaluate(()=>{const c=document.createElement('canvas');c.width=800;c.height=450;const x=c.getContext('2d');x.fillStyle='#cb9b40';x.fillRect(0,0,800,450);return c.toDataURL().split(',')[1];});
 const file={name:'cover.png',mimeType:'image/png',buffer:Buffer.from(png,'base64')};
 const chooser=page.waitForEvent('filechooser');await cover.getByRole('button',{name:'آپلود و برش تصویر کاور'}).click();await (await chooser).setFiles(file);
 const crop=page.locator('dialog.hp-crop[open]');await expect(crop.locator('canvas')).toBeVisible();
 await crop.getByRole('button',{name:'تأیید برش'}).click();
 const preview=cover.getByAltText('پیش‌نمایش کاور انتخابی');await expect(preview).toBeVisible();await expect.poll(()=>preview.evaluate(i=>i.complete&&i.naturalWidth>0)).toBe(true);
 expect(writes).toBe(0);
 const first=await preview.getAttribute('src');
 await cover.getByRole('button',{name:'ویرایش و برش تصویر'}).click();await expect(crop).toBeVisible();await crop.getByRole('button',{name:'انصراف',exact:true}).click();await expect(preview).toHaveAttribute('src',first);
 await cover.getByRole('button',{name:'حذف فایل انتخابی'}).click();await expect(preview).toHaveCount(0);await expect(cover.locator('.game-cover')).toBeVisible();await fit(page);
});

test('level list shows the add action and explains server-reported roadmap lock',async({page})=>{
 const user={id:1,name:'مدیر نمونه',role:'admin',active:true};
 const project={...sampleGames[1],funded:0,roadmap_lock_reason:'پس از ثبت اولین مشارکت، تغییر تعداد و قواعد سطوح مجاز نیست.'};
 await page.route('**/api/v1/**',r=>{const path=new URL(r.request().url()).pathname.replace('/api/v1','');const data={'/me':{user},'/config':{demo:true},'/admin/market':{projects:[project],seasons:[]},'/admin/stages':{projects:[{...project,stages:[]}]}};return r.fulfill({json:data[path]||{}});});
 await page.setViewportSize({width:390,height:844});await page.goto('/login#/admin-game?project=102&tool=stages');
 const list=page.locator('.admin-level-list');await expect(list.getByRole('button',{name:'افزودن سطح'})).toBeVisible();await expect(list.getByRole('button',{name:'افزودن سطح'})).toBeDisabled();await expect(list.locator('.admin-level-lock-note')).toContainText('اولین مشارکت');await fit(page);
 await page.goto('/login#/admin-game?project=102&tool=stages&level=new');await expect(page.locator('.admin-level-lock-note')).toBeVisible();await expect(page.locator('.roadmap-editor-row')).toHaveCount(0);
});
