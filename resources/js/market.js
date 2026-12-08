export const riskLabels={low:'کمتر',medium:'متوسط',high:'زیاد'};
export const marketStatuses={open:'فرصت باز',upcoming:'به‌زودی',closed:'پایان فرصت',full:'تکمیل ظرفیت',paused:'متوقف',draft:'پیش‌نویس'};
export const artLabels={puzzle:'پازل',racing:'مسابقه‌ای',word:'کلمات',board:'بردگیم',adventure:'ماجراجویی'};
export function requestKey(){
 if(globalThis.crypto?.randomUUID)return crypto.randomUUID();
 return '10000000-1000-4000-8000-100000000000'.replace(/[018]/g,c=>(Number(c)^crypto.getRandomValues(new Uint8Array(1))[0]&15>>Number(c)/4).toString(16));
}
