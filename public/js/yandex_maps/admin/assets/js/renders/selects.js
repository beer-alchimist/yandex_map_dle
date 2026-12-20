import {esc} from './escape.js?v=1.0.2';
export function dropdown(id, rows, value='', placeholder='Выберите значение') {
    const selected = rows.find(r => String(r.value) === String(value));
    return `<div class="ym-select" data-ym-select="${esc(id)}" data-value="${esc(selected?.value ?? '')}"><button type="button" class="ym-select-trigger" data-select-open aria-expanded="false"><span>${esc(selected?.label ?? placeholder)}</span><span aria-hidden="true">⌄</span></button><div class="ym-select-menu" hidden>${rows.map(r=>`<button type="button" data-select-value="${esc(r.value)}" aria-pressed="${String(r.value)===String(value)}">${esc(r.label)}</button>`).join('') || '<span class="ym-select-empty">Нет вариантов</span>'}</div></div>`;
}
export function selectValue(id) { return document.getElementById(id)?.querySelector('[data-ym-select]')?.dataset.value ?? ''; }
export function setValue(id, value) {
    const el = document.getElementById(id)?.querySelector('[data-ym-select]');
    const option = [...(el?.querySelectorAll('[data-select-value]') ?? [])].find(x=>x.dataset.selectValue===String(value));
    if (!option) return false;
    el.dataset.value = String(value); el.querySelector('.ym-select-trigger span').textContent=option.textContent;
    el.querySelectorAll('[data-select-value]').forEach(x=>x.setAttribute('aria-pressed',String(x===option)));
    return true;
}
export function selects(state, previous={}) {
    for (const [id,rows] of [['theme',state.themes],['config',state.configs.filter(r=>+r.enabled)]]) {
        const hostId=`ym-${id}-select`, el=document.getElementById(hostId), old=selectValue(hostId);
        const def=String(rows.find(r=>+r.is_default)?.id ?? rows[0]?.id ?? '');
        const oldDefault=String(previous[id]?.find(r=>+r.is_default)?.id ?? '');
        const value=rows.some(r=>String(r.id)===old) && !(old===oldDefault && oldDefault!==def) ? old : def;
        el.innerHTML=dropdown(id,rows.map(r=>({value:String(r.id),label:r.name+(+r.is_default?' (по умолчанию)':'')})),value);
    }
}
