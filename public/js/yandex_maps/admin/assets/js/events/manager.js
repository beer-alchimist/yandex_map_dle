import {api} from './api.js?v=1.0.2';
import {tab} from './tabs.js?v=1.0.2';
import {refreshPreview} from './preview.js?v=1.0.2';
import {toast} from '../renders/toast.js?v=1.0.2';
import {renderTable} from '../renders/tables.js?v=1.0.2';
import {selects,setValue} from '../renders/selects.js?v=1.0.2';
import {modal,close,confirmModal,formModal,errors,settleConfirmation} from '../renders/modal.js?v=1.0.2';
const views={themes:{query:'',page:1,size:10},configs:{query:'',page:1,size:10}};
let root,state={themes:[],configs:[]},busy=false,started=false;
function apply(s){const previous={theme:state.themes,config:state.configs};state=s;for(const k of Object.keys(views))redraw(k);selects(state,previous);}
function redraw(k){renderTable(k,state[k],views[k]);}
function visiblePreview(){return !root.querySelector('[data-page=preview]').hidden;}
async function mutate(action,data){const r=await api(action,data);if(r.status){apply(r.data);if(visiblePreview())void refreshPreview(false);}return r;}
function closeMenus(except=null){root.querySelectorAll('[data-select-open][aria-expanded=true]').forEach(b=>{if(b===except)return;b.setAttribute('aria-expanded','false');b.nextElementSibling.hidden=true;});}
function choose(b){const el=b.closest('[data-ym-select]'),id=el.dataset.ymSelect,value=b.dataset.selectValue;el.dataset.value=value;el.querySelector('.ym-select-trigger span').textContent=b.textContent;el.querySelectorAll('[data-select-value]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));closeMenus();if(id.startsWith('size-')){const k=id.slice(5);if(views[k]){views[k].size=Number(value);views[k].page=1;redraw(k);}}else if(id.startsWith('path-')){const input=root.querySelector('#ym-field-'+id.slice(5));if(input)input.value=value;} }
async function click(e){if(!root)return;const target=e.target;if(!(target instanceof Element))return;const b=target.closest('button');if(!root.contains(target)){closeMenus();return;}if(!b||!root.contains(b)){if(!target.closest('[data-ym-select]'))closeMenus();return;}
 e.preventDefault();
 if(b.hasAttribute('data-toast-close')){b.closest('.ym-toast')?.remove();return;}
 if(b.hasAttribute('data-confirm')){settleConfirmation(true);close();return;}
 if(b.hasAttribute('data-close')){if(!busy||!root.querySelector('#ym-edit'))close();return;}
 if(busy||b.disabled)return;
 if(b.hasAttribute('data-select-open')){const open=b.getAttribute('aria-expanded')==='true';closeMenus(b);b.setAttribute('aria-expanded',String(!open));b.nextElementSibling.hidden=open;if(!open)b.nextElementSibling.querySelector('button')?.focus();return;}
 if(b.hasAttribute('data-select-value')){choose(b);return;}closeMenus();
 if(b.hasAttribute('data-default-switch')){const checked=b.getAttribute('aria-checked')!=='true';b.setAttribute('aria-checked',String(checked));root.querySelector('#ym-edit [name=is_default]').value=checked?'1':'0';return;}
 if(b.dataset.tab){tab(b.dataset.tab);if(b.dataset.tab==='preview')void refreshPreview(false);return;}
 if(b.dataset.pageKind){const k=b.dataset.pageKind;if(views[k]){views[k].page=Math.max(1,views[k].page+Number(b.dataset.step));redraw(k);}return;}
 const action=b.dataset.action;if(!action)return;
 if(action==='show-password'){const i=root.querySelector('#ym-edit [name=api_key]');if(i)i.type=i.type==='password'?'text':'password';return;}
 busy=true;b.disabled=true;
 try {
  const id=Number(b.dataset.id)||0;
  if(action==='save'){
   const f=root.querySelector('#ym-edit');if(!f)return;errors({});const data={};for(const field of f.querySelectorAll('input[name],textarea[name]'))data[field.name]=field.value;
   const r=await mutate(f.dataset.kind+'-save',data);if(r.status){close();toast(r.message,true);}else{errors(r.errors);toast(r.message,false);}return;
  }
  if(action==='preview'){await refreshPreview();return;}
  if(action==='theme-preview'){tab('preview');setValue('ym-theme-select',id);await refreshPreview(false);return;}
  if(action==='config-reveal'){const r=await api('config-get',{id});if(r.status){const d=modal('API ключ','<div class="ym-modal-body"><code id="ym-revealed"></code></div>','<footer><button type="button" data-close>Закрыть</button></footer>');d.querySelector('#ym-revealed').textContent=r.data.api_key;}else toast(r.message,false);return;}
  const [kind,op]=action.split('-');if(!['theme','config'].includes(kind))return;
  if(op==='add'||op==='edit'){let row={},paths=[];if(id){const r=await api(kind+'-get',{id});if(!r.status){toast(r.message,false);return;}row=r.data;}if(kind==='theme'){const r=await api('template-list');if(r.status)paths=r.data;else toast(r.message,false);}formModal(kind,row,paths);return;}
  const msg={delete:'Удалить запись? Это действие нельзя отменить.',default:'Новая запись будет применена на всех картах сайта.',toggle:'Изменить активность конфигурации?',copy:'Создать копию конфигурации?'}[op];if(msg&&await confirmModal('Подтверждение',msg)){const r=await mutate(action,{id});toast(r.message,r.status);}
 }catch(err){toast(err.message||'Ошибка операции',false);}finally{busy=false;b.disabled=false;}
}
export async function init(){if(started)return;root=document.querySelector('#ym-admin');if(!root)return;started=true;
 document.addEventListener('click',click);
 document.addEventListener('input',e=>{if(!root.contains(e.target))return;const k=e.target.dataset.search;if(views[k]){views[k].query=e.target.value;views[k].page=1;redraw(k);}});
 document.addEventListener('keydown',e=>{if(!root.contains(e.target))return;if(e.key==='Escape'){const menu=e.target.closest('[data-ym-select]');if(menu?.querySelector('[aria-expanded=true]')){e.preventDefault();closeMenus();menu.querySelector('[data-select-open]').focus();return;}}if(e.key==='Enter'&&e.target.matches('input:not([type=hidden])')){e.preventDefault();if(e.target.closest('#ym-edit')&&!busy)root.querySelector('[data-action=save]')?.click();}});
 document.addEventListener('cancel',e=>{if(e.target.id!=='ym-dialog')return;e.preventDefault();if(!busy||!root.querySelector('#ym-edit'))close();},true);
 document.addEventListener('close',e=>{if(e.target.id==='ym-dialog'&&!e.target.open)settleConfirmation(false);},true);
 document.addEventListener('submit',e=>{if(e.target.closest('#ym-admin')||e.target.contains(root)&&root.contains(document.activeElement))e.preventDefault();},true);
 const initial=await api('state');if(initial.status){apply(initial.data);void refreshPreview(false);}else toast(initial.message,false);
}
