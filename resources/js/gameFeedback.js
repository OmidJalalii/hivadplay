import {ref} from 'vue';
const storageKey='hivadplay.sound.v1';
function saved(){try{return localStorage.getItem(storageKey)!=='off';}catch{return true;}}
export const soundEnabled=ref(saved());
let audio=null;
function unlock(){
 if(!soundEnabled.value)return;
 try{const Audio=window.AudioContext||window.webkitAudioContext;if(!Audio)return;audio??=new Audio();if(audio.state==='suspended')audio.resume().catch(()=>{});}catch{}
}
export function initGameAudio(){window.addEventListener('pointerdown',unlock,{passive:true,capture:true});window.addEventListener('keydown',unlock,{capture:true});return ()=>{window.removeEventListener('pointerdown',unlock,true);window.removeEventListener('keydown',unlock,true);};}
export function toggleSound(){soundEnabled.value=!soundEnabled.value;try{localStorage.setItem(storageKey,soundEnabled.value?'on':'off');}catch{}if(soundEnabled.value)unlock();}
const motifs={welcome:[392,523,659,784],stage:[330,440,587,659],secret:[330,392,494],vote:[523,659],win:[523,659,784,1047],continue:[523,440,392],saved:[440,587],settled:[440,523,659],peer_up:[659,784],peer_down:[494,440]};
export function playGameSound(kind){
 if(!soundEnabled.value||!audio||audio.state!=='running')return;
 try{const notes=motifs[kind]||motifs.saved,t=audio.currentTime;notes.forEach((hz,i)=>{const o=audio.createOscillator(),g=audio.createGain();o.type='sine';o.frequency.value=hz;const start=t+i*.105;g.gain.setValueAtTime(0,start);g.gain.linearRampToValueAtTime(.045,start+.025);g.gain.exponentialRampToValueAtTime(.0001,start+.18);o.connect(g);g.connect(audio.destination);o.start(start);o.stop(start+.19);});}catch{}
}
export function gameFeedback(kind,title,detail='',meta={}){window.dispatchEvent(new CustomEvent('hivad-game-feedback',{detail:{kind,title,detail,meta}}));}
export function gameFeedbackOnce(id,kind,title,detail='',meta={}){const key='hivadplay.event.v2.'+id;try{if(sessionStorage.getItem(key))return;sessionStorage.setItem(key,'1');}catch{}gameFeedback(kind,title,detail,meta);}
