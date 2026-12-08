import {api} from './api';

// Reverb speaks the Pusher WebSocket protocol. Only invalidations travel on
// the wire; message content is always fetched through the authorized API.
export function openStageChatSocket(config,onChange,onState){
 let socket=null,retry=null,heartbeat=null,stopped=false,delay=1000;
 const send=(event,data)=>{if(socket?.readyState===WebSocket.OPEN)socket.send(JSON.stringify({event,data}));};
 function clear(){clearTimeout(retry);clearInterval(heartbeat);retry=null;heartbeat=null;}
 function connect(){
  if(stopped||!config?.key||!config?.channel||typeof WebSocket==='undefined')return;
  const secure=config.secure||location.protocol==='https:';
  const protocol=secure?'wss':'ws';
  try{
   const host=config.host.includes(':')&&!config.host.startsWith('[')?'['+config.host+']':config.host;
   socket=new WebSocket(protocol+'://'+host+':'+config.port+'/app/'+encodeURIComponent(config.key)+'?protocol=7&client=js&version=8.4.0&flash=false');
  }catch{onState(false);retry=setTimeout(connect,Math.min(delay*=2,30000));return;}
  const active=socket;
  active.onmessage=async e=>{
   if(stopped||active!==socket)return;
   try{
    const packet=JSON.parse(e.data),data=typeof packet.data==='string'?JSON.parse(packet.data):packet.data;
    if(packet.event==='pusher:connection_established'){
     const auth=await api('/broadcasting/auth','POST',{socket_id:data.socket_id,channel_name:config.channel});
     if(stopped||active!==socket||active.readyState!==WebSocket.OPEN)return;
     send('pusher:subscribe',{channel:config.channel,auth:auth.auth});
     clearInterval(heartbeat);
     heartbeat=setInterval(()=>send('pusher:ping',{}),Math.max(10000,(Number(data.activity_timeout)||30)*500));
    }else if(packet.event==='pusher_internal:subscription_succeeded'){delay=1000;onState(true);onChange();}
    else if(packet.event==='pusher:ping')send('pusher:pong',{});
    else if(packet.event==='stage.chat.changed'&&packet.channel===config.channel)onChange();
    else if(packet.event==='pusher:error'||packet.event==='pusher:subscription_error')active.close();
   }catch{active.close();}
  };
  active.onerror=()=>{onState(false);active.close();};
  active.onclose=()=>{if(stopped||active!==socket)return;clear();onState(false);retry=setTimeout(connect,delay);delay=Math.min(delay*2,30000);};
 }
 connect();
 return ()=>{stopped=true;clear();if(socket){socket.onclose=null;socket.onmessage=null;socket.close();}onState(false);};
}
