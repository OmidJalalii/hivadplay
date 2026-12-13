let csrf=document.querySelector('meta[name=csrf-token]')?.content||'';
export async function api(path,method='GET',body,signal){
 const opts={method,signal,credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'}};
 if(body instanceof FormData){opts.body=body;}else if(body!==undefined){opts.headers['Content-Type']='application/json';opts.body=JSON.stringify(body);}
 const response=await fetch('/api/v1'+path,opts);
 const data=await response.json().catch(()=>({}));
 if(data.csrf_token)csrf=data.csrf_token;
 if(!response.ok){const e=new Error(response.status===429?'درخواست‌ها زیاد است؛ کمی بعد دوباره تلاش کنید.':Object.values(data.errors||{}).flat()[0]||data.message||'ارتباط با سامانه برقرار نشد.');e.status=response.status;const retry=response.headers.get('Retry-After');e.retryAfter=retry?(Number.isFinite(Number(retry))?Math.max(1,Number(retry)):Math.max(1,(Date.parse(retry)-Date.now())/1000)||60):60;e.details=data.errors||{};throw e;}
 return data;
}
export const fa=n=>Number(n||0).toLocaleString('fa-IR');
export function dateFa(value){if(!value)return '—';try{return new Intl.DateTimeFormat('fa-IR-u-ca-persian',{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Tehran'}).format(new Date(value));}catch{return '—';}}
export const roleNames={admin:'مدیر کل',production:'مدیر تولید',finance:'مدیر مالی',member:'عضو'};

export function calendarDateFa(value){
 if(!value)return "—";
 return new Intl.DateTimeFormat("fa-IR-u-ca-persian",{dateStyle:"medium",timeZone:"UTC"}).format(new Date(value.slice(0,10)+"T00:00:00Z"));
}
