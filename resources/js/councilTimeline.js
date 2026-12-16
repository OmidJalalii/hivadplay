// A clock may advance only within the server-confirmed phase; settlement is a gate.
export const councilSteps=[['discussion1','معارفه'],['capital1','افزایش ۱'],['discussion2','گفتگو ۲'],['capital2','افزایش ۲'],['locked_discussion','قفل مبلغ'],['final_vote','رأی نهایی']];
export function councilTimeline(c,now=Date.now(),firstStage=true){
 const flow=c?.flow?.length?c.flow:null;
 const custom=c?.decision_steps?.length>0;const definitions={discussion:['discussion1','گفتگو',0],capital:['capital1','افزایش مشارکت',1],vote:['final_vote','رأی نهایی',5]};
 const compact=c?.flow_mode==='compact',steps=flow?flow.map(step=>[step.key,step.title]):custom?c.decision_steps.map(s=>definitions[s.kind].slice(0,2)):compact?[['discussion1','گفتگو و انتخاب'],['final_vote','رأی نهایی']]:councilSteps,windows=flow?flow.map(step=>step.end):custom?c.decision_steps.map(s=>c.windows?.[definitions[s.kind][2]]):compact?[c.windows?.[0],c.windows?.[5]]:(c?.windows||[]);
 const activities=(key,i)=>{
  if(flow){const step=flow[i];return {chat:!!step.chat_open,vote:!!step.vote_open,capital:!!step.capital_open};}
  return {
   chat:['discussion1','discussion2','locked_discussion'].includes(key),
   vote:!custom||key==='final_vote',
   capital:key==='capital1'||key==='capital2'||(compact&&!custom&&key==='discussion1'),
  };
 };
 const start=Date.parse(c?.starts_at),ends=windows.map(x=>Date.parse(x));
 if(!Number.isFinite(start)||ends.length!==steps.length||ends.some((n,i)=>!Number.isFinite(n)||n<(i?ends[i-1]:start)))return null;
 const end=ends.at(-1);if(end<=start)return null;
 const phase=c.phase,index=steps.findIndex(([k])=>k===phase),gate=(flow?{...Object.fromEntries(flow.filter(step=>step.capital_round).map(step=>['settle'+step.capital_round,flow.indexOf(step)])),final_due:steps.length-1,runoff:steps.length-1,runoff_due:steps.length-1,tie_break:steps.length-1,completed:steps.length-1}:custom?{settle1:steps.findIndex(([k])=>k==='capital1'),final_due:steps.length-1,runoff:steps.length-1,runoff_due:steps.length-1,tie_break:steps.length-1,completed:steps.length-1}:compact?{settle1:0,final_due:1,runoff:1,runoff_due:1,tie_break:1,completed:1}:{settle1:1,settle2:3,final_due:5,runoff:5,runoff_due:5,tie_break:5,completed:5})[phase];
 const known=index>=0||gate!==undefined;
 // Blocked without a known completed time must not look like a successful finish.
 const elapsed=known?Math.max(0,Math.min(end-start,Math.min(now,ends[index>=0?index:gate])-start)):0;
 const pct=n=>100*(n-start)/(end-start);
 const deadline=index>=0?ends[index]:null;
 const turnStart=index>0?ends[index-1]:start;
 const turnPercent=deadline===null?0:deadline===turnStart?100:100*Math.max(0,Math.min(1,(now-turnStart)/(deadline-turnStart)));
 return {percent:known?100*elapsed/(end-start):null,turnPercent,remaining:deadline===null?null:Math.max(0,Math.ceil((deadline-now)/1000)),gate:index<0,steps:steps.map(([key,label],i)=>({key,activities:activities(key,i),label:key==='discussion1'&&!firstStage&&!compact?'گفتگو ۱':label,end:windows[i],position:pct(ends[i]),width:pct(ends[i])-pct(i?ends[i-1]:start),state:index>=0?(i<index?'done':i===index?'current':'future'):gate!==undefined&&i<=gate?'done':'future'}))};
}
