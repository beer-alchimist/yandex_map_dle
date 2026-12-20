import {esc} from './escape.js?v=1.0.2';
import {dropdown} from './selects.js?v=1.0.2';
const dialog=()=>document.querySelector('#ym-dialog');
let pending=null;
export function settleConfirmation(value=false) { const resolve=pending; pending=null; if(resolve)resolve(value); }
export function close() { settleConfirmation(false); if(dialog().open)dialog().close(); }
export function modal(title,body,footer='') {
    const d=dialog();
    d.innerHTML=`<header><h2>${esc(title)}</h2><button type="button" data-close aria-label="Закрыть">×</button></header>${body}${footer}<div class="ym-dialog-toasts" aria-live="polite"></div>`;
    if(!d.open)d.showModal(); return d;
}
export function confirmModal(title,message) {
    settleConfirmation(false);
    return new Promise(resolve=>{pending=resolve; modal(title,`<div class="ym-modal-body">${esc(message)}</div>`,`<footer><button type="button" data-close>Отмена</button><button type="button" class="ym-primary" data-confirm>Подтвердить</button></footer>`);});
}
export function formModal(kind,row={},paths=[]) {
    const theme=kind==='theme';
    const field=(key,label,type='text')=>`<div class="ym-field"><label for="ym-field-${key}">${label}</label><input id="ym-field-${key}" name="${key}" type="${type}" autocomplete="${type==='password'?'new-password':'off'}" value="${esc(row[key])}" aria-required="true">${key.startsWith('path_')?dropdown('path-'+key,paths.map(x=>({value:x,label:x})),row[key],'Выбрать TPL-файл'):''}<small data-error="${key}"></small></div>`;
    return modal((row.id?'Редактировать ':'Добавить ')+(theme?'тему':'конфигурацию API'),`<div id="ym-edit" data-kind="${kind}"><div class="ym-modal-body"><input type="hidden" name="id" value="${+row.id||0}"><div class="ym-form-grid">${field('name','Название *')}${field('code','Код *')}${theme?field('path_marker_theme','Шаблон маркера *')+field('path_balloon_theme','Шаблон окна *'):`<div class="ym-wide">${field('api_key','API ключ *','password')}<button type="button" data-action="show-password">Показать / скрыть</button></div>`}</div><label>Описание<textarea name="description">${esc(row.description)}</textarea><small data-error="description"></small></label><div class="ym-switch"><button type="button" role="switch" aria-checked="${Boolean(+row.is_default)}" data-default-switch ${+row.is_default?'disabled':''}><span></span></button><span>Использовать по умолчанию</span></div><input type="hidden" name="is_default" value="${+row.is_default?1:0}"></div><footer><button type="button" data-close>Отмена</button><button type="button" class="ym-primary" data-action="save">Сохранить</button></footer></div>`);
}
export function errors(values={}) { document.querySelectorAll('#ym-dialog [data-error]').forEach(el=>{el.textContent=values?.[el.dataset.error]||'';const input=document.getElementById('ym-field-'+el.dataset.error);if(input)input.setAttribute('aria-invalid',String(!!el.textContent));}); }
