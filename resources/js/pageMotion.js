// Progressive enhancement: content is never hidden while waiting for JS.
export function observePageMotion(root,selector){
 if(!root||!('IntersectionObserver' in window))return ()=>{};
 const preference=matchMedia('(prefers-reduced-motion: reduce)');
 const seen=new WeakSet(),pending=new Set();let frame=0;
 const observer=new IntersectionObserver(entries=>{for(const e of entries){if(!e.isIntersecting)continue;observer.unobserve(e.target);pending.delete(e.target);if(!preference.matches)e.target.classList.add('hp-revealed');seen.add(e.target);}},{threshold:0.08});
 function scan(){frame=0;for(const el of pending)if(!root.contains(el)){observer.unobserve(el);pending.delete(el);}if(preference.matches)return;for(const el of root.querySelectorAll(selector)){if(seen.has(el)||pending.has(el))continue;pending.add(el);observer.observe(el);}}
 function schedule(){if(!frame)frame=requestAnimationFrame(scan);}
 const mutation=new MutationObserver(schedule);mutation.observe(root,{childList:true,subtree:true});
 preference.addEventListener?.('change',schedule);scan();
 return ()=>{cancelAnimationFrame(frame);observer.disconnect();mutation.disconnect();preference.removeEventListener?.('change',schedule);pending.clear();};
}
const cleanups=new WeakMap();
const memberSelectors='.content > .panel,.page-intro,.production-intro,.panel-head,.stat-card,.module-card,.package-card,.member-home > section:not(.club-hero),.member-home > .hp-quick-grid,.member-home > .club-home-link,.member-home > details,.release-page > section:not(.release-hero),.game-summary,.journey-roadmap,.game-mission,.hp-game-tile,.member-market .game-card,.wallet-hero,.academy-entry-head';
function start(el,enabled){if(enabled&&!cleanups.has(el))cleanups.set(el,observePageMotion(el,memberSelectors));if(!enabled&&cleanups.has(el)){cleanups.get(el)();cleanups.delete(el);}}
export const memberMotion={mounted(el,b){start(el,b.value);},updated(el,b){start(el,b.value);},unmounted(el){start(el,false);}};
