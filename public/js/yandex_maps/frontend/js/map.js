import {renderMap} from './renders/map.js';
for(const el of document.querySelectorAll('[data-ym-map]')){if(el.dataset.initialized)continue;el.dataset.initialized='1';try{renderMap(el,JSON.parse(el.dataset.ymMap)).catch(e=>{el.textContent=e.message;});}catch(e){el.textContent='Ошибка данных карты';}}
