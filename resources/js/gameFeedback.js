import {ref} from 'vue';
const storageKey='hivadplay.sound.v1';
function saved(){try{return localStorage.getItem(storageKey)!=='off';}catch{return true;}}
export const soundEnabled=ref(saved());
export const decisionRevealActive=ref(false);
let audio=null;
function unlock(){
 if(!soundEnabled.value)return;
 try{const Audio=window.AudioContext||window.webkitAudioContext;if(!Audio)return;audio??=new Audio();if(audio.state==='suspended')audio.resume().catch(()=>{});}catch{}
}
export function initGameAudio(){window.addEventListener('pointerdown',unlock,{passive:true,capture:true});window.addEventListener('keydown',unlock,{capture:true});return ()=>{window.removeEventListener('pointerdown',unlock,true);window.removeEventListener('keydown',unlock,true);};}
export function toggleSound(){soundEnabled.value=!soundEnabled.value;try{localStorage.setItem(storageKey,soundEnabled.value?'on':'off');}catch{}if(soundEnabled.value)unlock();}
const motifs={welcome:[392,523,659,784],stage:[330,440,587,659],secret:[330,392,494],vote:[523,659],win:[523,659,784,1047],continue:[523,440,392],saved:[440,587],participation:[392,523,659,880],settled:[440,523,659],peer_up:[659,784],peer_down:[494,440],wallet_credit:[392,523,659,784,1047],learning:[440,587,740],milestone:[392,523,659,880]};
export function playGameSound(kind){
 if(!soundEnabled.value||!audio||audio.state!=='running')return;
 try{const notes=motifs[kind]||motifs.saved,t=audio.currentTime;notes.forEach((hz,i)=>{const o=audio.createOscillator(),g=audio.createGain();o.type='sine';o.frequency.value=hz;const start=t+i*.105;g.gain.setValueAtTime(0,start);g.gain.linearRampToValueAtTime(.045,start+.025);g.gain.exponentialRampToValueAtTime(.0001,start+.18);o.connect(g);g.connect(audio.destination);o.start(start);o.stop(start+.19);});}catch{}
}
export function gameFeedback(kind,title,detail='',meta={}){window.dispatchEvent(new CustomEvent('hivad-game-feedback',{detail:{kind,title,detail,meta}}));}
export function gameFeedbackOnce(id,kind,title,detail='',meta={}){const key='hivadplay.event.v2.'+id;try{if(sessionStorage.getItem(key))return;sessionStorage.setItem(key,'1');}catch{}gameFeedback(kind,title,detail,meta);}

export function revealStageDecision(memberId, stageId, lockedAt, stageTitle, decisions){
 if(!decisions.length)return;
 const wins=decisions.some(row=>row.own_won);
 const misses=decisions.some(row=>row.own_choice&&(!row.own_won||row.own_partial));
 const outcome=wins?(misses?'mixed':'won'):misses?'lost':'neutral';
 const titles={won:'انتخاب شما برنده شد',mixed:'بخشی از انتخاب‌های شما برنده شد',lost:'این بار انتخاب شما برنده نشد',neutral:'نتیجهٔ مرحله مشخص شد'};
 gameFeedback(wins?'win':'continue',titles[outcome],stageTitle,{
  resultKey:'hivadplay.decision.v1.'+memberId+':'+stageId+':'+(lockedAt||'final'),outcome,decisions,
 });
}

export function decisionFeedbackRows(stage, result, questions, ownVote, ownWeight){
 const options=stage.options||[];
 const title=id=>options.find(option=>Number(option.id)===Number(id))?.title||'گزینهٔ ثبت‌شده';
 const groups=result.questions?Object.values(result.questions):[{winner_ids:[result.winner],scores:result.scores,title:stage.title}];
 return groups.filter(group=>group.winner_ids?.some(Boolean)).map(group=>{
  const winners=group.winner_ids.map(Number);
  const own=group.question_id==null?(ownVote?[ownVote]:[]):questions?.find(question=>Number(question.id)===Number(group.question_id))?.own_choices||[];
  const ids=new Set([...winners,...options.filter(option=>group.question_id==null||Number(option.stage_question_id)===Number(group.question_id)).map(option=>Number(option.id))]);
  const scores=[...ids].map(id=>({
   id,title:title(id),won:winners.includes(id),votes:group.scores?.[id]?.equal??null,
   score:group.scores?.[id]?.score==null?null:Math.round(Number(group.scores[id].score)*100)/100,
  }));
  return {
   stage_id:stage.id,question_id:group.question_id,title:group.title,winner:winners.map(title).join('، '),
   own_choice:own.length?own.map(title).join('، '):null,own_weight:own.length?ownWeight:null,
   own_won:own.some(id=>winners.includes(Number(id))),scores,
   own_partial:own.some(id=>winners.includes(Number(id)))&&own.some(id=>!winners.includes(Number(id))),
  };
 });
}
