// Portfolio carousel extracted from Hivad Studio index.php.
import '../css/studio-portfolio.css';

const root = document.getElementById('portfolio');
if (root) {
  const $ = selector => root.querySelector(selector);
  const $$ = selector => [...root.querySelectorAll(selector)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const PJ = [
    {"c":"game","t":"VR","n":"فتح المبین","d":"بازی واقعیت مجازی","i":"https://hivadit.com/wp-content/uploads/2025/04/029e7a49-9299-4b3f-b02c-e7c385cc85fe-1-300x300-1.jpg"},
    {"c":"game","t":"VR","n":"طریق القدس","d":"بازی واقعیت مجازی","i":"https://hivadit.com/wp-content/uploads/2025/04/tank_logo-300x300-1.jpg"},
    {"c":"game","t":"VR","n":"دفاع مقدس","d":"بازی واقعیت مجازی","i":"https://hivadit.com/wp-content/uploads/2025/04/image-10-300x300-1.png"},
    {"c":"ent","t":"VR","n":"شبیه‌ساز جرثقیل","d":"فولاد مبارکه — شبیه‌ساز VR","i":"https://omidjalali.ir/wp-content/uploads/2025/08/615.png0j8i1644263757-300x300.webp"},
    {"c":"ent","t":"VR","n":"سطح‌سنج","d":"فولاد مبارکه — آموزش VR","i":"https://omidjalali.ir/wp-content/uploads/2025/08/splash-copy-300x300.png"},
    {"c":"ent","t":"VR","n":"اوپراتور روغن","d":"سامانه دستگاهی","i":"https://omidjalali.ir/wp-content/uploads/2025/08/360_F_1452966931_HY2xNbCB6D3aFgp1Xfxe7QTq90ZNNFH0-1-300x300.jpg"},
    {"c":"ent","t":"VR","n":"باغ رضوان","d":"سامانه VR","i":""},
    {"c":"ent","t":"VR","n":"سامانه سرخ","d":"سامانه VR","i":"https://hivadit.com/wp-content/uploads/2025/04/81e21737-5194-4b5c-adc1-2c737497e0f7-300x300-1.jpg"},
    {"c":"ent","t":"AR","n":"دیدید","d":"سامانه AR","i":"https://hivadit.com/wp-content/uploads/2025/04/real-world-applications-of-augmented-reality_01-300x300-1.jpg"},
    {"c":"ent","t":"AR","n":"کتاب سرخ","d":"سامانه AR","i":""},
    {"c":"ent","t":"VR","n":"XRoom","d":"اتاق جلسات مجازی","i":"https://omidjalali.ir/wp-content/uploads/2025/08/xroom-300x300.webp"},
    {"c":"ent","t":"VR","n":"نمایشگاه مجازی","d":"اتاق بازرگانی","i":"https://hivadit.com/wp-content/uploads/2025/04/what-is-ar-07-300x300-1.jpg"},
    {"c":"game","t":"موبایل","n":"شهر سرخ","d":"بازی شهرسازی","i":"https://hivadit.com/wp-content/uploads/2025/04/21d89a1c-8ae9-4d9b-b0b3-1745bf2cbd1e-300x300-1.jpg"},
    {"c":"game","t":"موبایل","n":"پشتیبان","d":"بازی موبایل","i":"https://hivadit.com/wp-content/uploads/2025/04/image-8-300x300-1.png"},
    {"c":"game","t":"موبایل","n":"کوه نور","d":"تولد تاریکی","i":"https://hivadit.com/wp-content/uploads/2025/04/CanDo.ir_.LMF4_-1.webp"},
    {"c":"game","t":"موبایل","n":"کوه نور ۲","d":"بازگشت روشنایی","i":"https://hivadit.com/wp-content/uploads/2025/04/Gmail.DevelopBestApp.ML23-300x300-1.webp"},
    {"c":"game","t":"آنلاین","n":"اوشن هانت","d":"بازی NFT","i":"https://hivadit.com/wp-content/uploads/2025/04/Screenshot-2024-01-29-133646-300x300-1.png"},
    {"c":"game","t":"آنلاین","n":"بازی مافیا","d":"چندنفره آنلاین","i":"https://hivadit.com/wp-content/uploads/2025/04/%D8%A7%D8%B3%D9%85-%D8%A8%D8%B1%D8%A7-%DA%AF%D8%B1%D9%88%D9%87-%D9%85%D8%A7%D9%81%DB%8C%D8%A7-300x300-1.jpg"},
    {"c":"game","t":"آنلاین","n":"بازی حکم","d":"آنلاین","i":"https://hivadit.com/wp-content/uploads/2025/04/SAVE_20230419_102622-300x300-1.jpg"},
    {"c":"game","t":"آنلاین","n":"شلم شمار","d":"چندنفره","i":"https://hivadit.com/wp-content/uploads/2025/04/Screenshot_2021-08-20-12-46-57-243_it.omidjalali.Shelem-300x300-1.jpg"},
    {"c":"game","t":"آنلاین","n":"دراکینگ","d":"آنلاین","i":"https://hivadit.com/wp-content/uploads/2025/04/brass_dragon_by_vampireprincess007-300x300-1.jpg"},
    {"c":"game","t":"آنلاین","n":"تخته نرد","d":"نسخه اروپا و آنلاین","i":"https://hivadit.com/wp-content/uploads/2025/04/65d25af9-03bb-4df1-aaec-9a2cf83b2601-1-300x300-1.jpg"},
    {"c":"game","t":"آنلاین","n":"چیکا","d":"پرسش و پاسخ آنلاین","i":"https://hivadit.com/wp-content/uploads/2025/04/90775473-87f0-4358-a797-2c6691cd5ae9-300x300-1.jpg"},
    {"c":"edu","t":"موبایل","n":"روبوسرخ","d":"بازی آموزشی","i":"https://hivadit.com/wp-content/uploads/2025/04/com.erfankhoshnazar.robosorkh-596685921325-300x300-1.webp"},
    {"c":"edu","t":"موبایل","n":"جیب سرخ","d":"بازی آموزشی","i":"https://hivadit.com/wp-content/uploads/2025/04/com.erfankhoshnazar.jibeto-935423519358-300x300-1.webp"},
    {"c":"edu","t":"موبایل","n":"پازل خلاقیت","d":"اتاق بازی اصفهان — بازار","i":""},
    {"c":"edu","t":"موبایل","n":"بروکرو","d":"اتاق بازرگانی","i":"https://hivadit.com/wp-content/uploads/2025/04/Start-300x300-1.jpg"},
    {"c":"edu","t":"موبایل","n":"کاخ رشد","d":"بازی آموزشی","i":"https://hivadit.com/wp-content/uploads/2025/04/29547520-mae-com-dela-recem-nascido-bebe-maternidade-conceito-ai-gerado-pro-foto.jpg"}
  ];
  /* card fan */
  var ICO={VR:'<path d="M3 9a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3h-3l-2-3h-4l-2 3H6a3 3 0 0 1-3-3z"/>',AR:'<path d="M12 2l9 5v10l-9 5-9-5V7z"/><path d="M12 12l9-5M12 12v10M12 12L3 7"/>',"موبایل":'<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/>',"اپ":'<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/>',"سامانه":'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6"/>',"آنلاین":'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>'};
  var CC={game:'#F2D000',ent:'#8FD3FF',edu:'#FFA24A',app:'#B79CFF'};
  var fan=$('#fan'),cards=[],act=0,paused=false,timer=null,t0=0,DUR=2800,filt='all';
  PJ.forEach(function(p,i){var d=document.createElement('div');d.className='pk';d.dataset.c=p.c;d.style.setProperty('--c',CC[p.c]||'#F2D000');
    var ic='<svg viewBox="0 0 24 24">'+(ICO[p.t]||ICO["آنلاین"])+'</svg>';
    d.innerHTML='<div class="face"><div class="ix a"><b>'+p.n.charAt(0)+'</b>'+ic+'</div><div class="ix b"><b>'+p.n.charAt(0)+'</b>'+ic+'</div><span class="tg">'+p.t+'</span><div class="art"><i>'+p.n.charAt(0)+'</i>'+ic+(p.i?'<img class="ext" src="'+p.i+'" alt="'+p.n+'" loading="lazy">':'')+'</div><div class="tt"><h4>'+p.n+'</h4><p>'+p.d+'</p></div></div>';
    d.onclick=function(){if(moved)return;var k=list().indexOf(d);if(k>-1&&k!==act){go(k)}};
    fan.appendChild(d);cards.push(d)});
  function list(){return cards.filter(function(c){return filt==='all'||c.dataset.c===filt})}
  function layout(){var L=list(),n=L.length,sm=innerWidth<700,dx=sm?46:62,ang=sm?7:8;
    cards.forEach(function(c){c.classList.remove('act');if(L.indexOf(c)<0){c.style.opacity=0;c.style.pointerEvents='none';c.style.transform='translateY(80px) scale(.6)'}});
    L.forEach(function(c,k){var o=k-act;if(o>n/2)o-=n;if(o<-n/2)o+=n;var a=Math.abs(o);
      if(a>4){c.style.opacity=0;c.style.pointerEvents='none';c.style.zIndex=0;c.style.transform='translateX('+(o>0?1:-1)*dx*5+'px) rotate('+(o>0?1:-1)*ang*5+'deg) scale(.8)';return}
      c.style.pointerEvents='auto';c.style.opacity=a===0?1:Math.max(.35,1-a*.16);
      c.style.zIndex=100-a*10;c.style.filter=a===0?'none':'brightness('+(1-a*.1)+')';
      if(a===0){c.classList.add('act');c.style.transform='translateY(-8px) scale(1.04)'}
      else c.style.transform='translateX('+o*dx+'px) rotate('+o*ang+'deg) scale('+(1-a*.03)+')'});
    $('#fcur').textContent=n?act+1:0;$('#ftot').textContent=n}
  function go(k){var n=list().length;if(!n)return;act=(k+n)%n;layout();t0=performance.now()}
  var moved=false;
  $('#fprev').onclick=function(){go(act-1)};$('#fnext').onclick=function(){go(act+1)};
  fan.onmouseenter=function(){paused=true};fan.onmouseleave=function(){paused=false;t0=performance.now()};
  fan.addEventListener('touchstart',function(){paused=true},{passive:true});fan.addEventListener('touchend',function(){setTimeout(function(){paused=false;t0=performance.now()},1500)});
  var sx=null,lastStep=0;
  fan.addEventListener('dragstart',function(e){e.preventDefault()});
  $$('#fan img').forEach(function(im){im.draggable=false});
  function endDrag(){sx=null;fan.classList.remove('drag');setTimeout(function(){moved=false},50)}
  fan.addEventListener('pointerdown',function(e){if(e.button>0)return;sx=e.clientX;moved=false;fan.classList.add('drag')});
  fan.addEventListener('pointermove',function(e){if(sx===null)return;var d=e.clientX-sx;if(Math.abs(d)>6&&!moved){moved=true;fan.setPointerCapture(e.pointerId)}
    var now=performance.now();if(Math.abs(d)>80&&now-lastStep>260){go(act+(d<0?1:-1));sx=e.clientX;lastStep=now}});
  fan.addEventListener('pointerup',endDrag);fan.addEventListener('pointercancel',endDrag);fan.addEventListener('lostpointercapture',endDrag);
  fan.addEventListener('keydown',function(e){
    if(e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    e.preventDefault();
    go(act + (e.key === 'ArrowLeft' ? 1 : -1));
  });
  fan.addEventListener('error', e=>{if(e.target instanceof HTMLImageElement)e.target.remove()},true);
  var inView=false;new IntersectionObserver(function(es){inView=es[0].isIntersecting},{threshold:.2}).observe(fan);
  function tick(now){var bar=$('#fbar');if(!paused&&inView&&!reduce.matches&&!root.contains(document.activeElement)){var p=(now-t0)/DUR;bar.style.width=Math.min(p,1)*100+'%';if(p>=1)go(act+1)}else if(paused){}
    requestAnimationFrame(tick)}
  const filters = $$('.f');
  for (const button of filters) {
    button.addEventListener('click', () => {
      for (const filter of filters) {
        const selected = filter === button;
        filter.classList.toggle('on', selected);
        filter.setAttribute('aria-pressed', String(selected));
      }
      filt = button.dataset.f;
      go(0);
    });
  }
  addEventListener('resize',layout);layout();t0=performance.now();requestAnimationFrame(tick);
}
