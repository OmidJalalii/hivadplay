import {fa} from './api';

export function formatDuration(minutes) {
 const days=Math.floor(minutes/1440), hours=Math.floor(minutes%1440/60), rest=minutes%60;
 return [days&&fa(days)+' روز',hours&&fa(hours)+' ساعت',rest&&fa(rest)+' دقیقه'].filter(Boolean).join(' و ') || fa(0)+' دقیقه';
}

export function productionEstimate(estimate, fallbackDays) {
 if(!estimate)return fallbackDays==null?'—':fa(fallbackDays)+' روز';
 const min=formatDuration(estimate.min_minutes);
 return estimate.min_minutes===estimate.max_minutes?min:min+' تا '+formatDuration(estimate.max_minutes);
}
