export async function api(action,data={}) {
 const root=document.querySelector('#ym-admin');
 const body=new URLSearchParams({...data,action,dle_hash:root.dataset.hash});
 try { const r=await fetch(root.dataset.api,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}); let x;try{x=await r.json();}catch{return {status:false,message:`Некорректный ответ сервера (HTTP ${r.status})`,data:null,errors:{}};} if(typeof x?.status!=='boolean')throw Error('Некорректный формат ответа');if(!r.ok&&x.status)return {status:false,message:`Ошибка HTTP ${r.status}`,data:null,errors:{}};return x; }
 catch(e){return {status:false,message:e.message==='Failed to fetch'?'Не удалось подключиться к серверу':(e.message||'Не удалось получить ответ сервера'),data:null,errors:{}};}
}
