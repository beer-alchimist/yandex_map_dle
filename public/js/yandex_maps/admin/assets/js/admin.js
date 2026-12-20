import {init} from './events/manager.js?v=1.0.2';
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
