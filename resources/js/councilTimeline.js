// A clock may advance only within the server-confirmed phase; settlement is a gate.
export const councilSteps=[['discussion1','معارفه'],['capital1','افزایش ۱'],['discussion2','گفتگو ۲'],['capital2','افزایش ۲'],['locked_discussion','قفل مبلغ'],['final_vote','رأی نهایی']];
export function councilTimeline(c,now=Date.now(),firstStage=true){
 const start=Date.parse(c?.starts_at),ends=(c?.windows||[]).map(x=>Date.parse(x));
 if(!Number.isFinite(start)||ends.length!==6||ends.some((n,i)=>!Number.isFinite(n)||n<=(i?ends[i-1]:start)))return null;
 const end=ends[5],phase=c.phase,index=councilSteps.findIndex(([k])=>k===phase),gate={settle1:1,settle2:3,final_due:5,runoff:5,runoff_due:5,tie_break:5,completed:5}[phase];
 const known=index>=0||gate!==undefined;
 // Blocked without a known completed time must not look like a successful finish.
 const elapsed=known?Math.max(0,Math.min(end-start,Math.min(now,ends[index>=0?index:gate])-start)):0;
 const pct=n=>100*(n-start)/(end-start);
 const deadline=index>=0?ends[index]:null;
 return {percent:known?100*elapsed/(end-start):null,remaining:deadline===null?null:Math.max(0,Math.ceil((deadline-now)/1000)),gate:index<0,steps:councilSteps.map(([key,label],i)=>({key,label:key==='discussion1'&&!firstStage?'گفتگو ۱':label,end:c.windows[i],position:pct(ends[i]),width:pct(ends[i])-pct(i?ends[i-1]:start),state:index>=0?(i<index?'done':i===index?'current':'future'):gate!==undefined&&i<=gate?'done':'future'}))};
}
