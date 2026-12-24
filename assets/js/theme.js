(function(){
var h=document.documentElement;
var bar=document.querySelector('.lp-nav-in,.topbar'); if(!bar)return;
var b=document.createElement('button'); b.type='button'; b.className='theme-sw';
b.innerHTML='<span class="sky" aria-hidden="true">✦ ✧</span><span class="knob" aria-hidden="true"><svg viewBox="0 0 24 24"><g class="sun" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M19 5l-1.5 1.5M6.500 17.500L5 19"/></g><path class="moon" fill="currentColor" d="M20 15A9 9 0 019 4a8.500 8.500 0 1011 11z"/></svg></span>';
function sync(){var l=h.dataset.theme==='light';b.setAttribute('aria-label',l?'Ganti ke mode gelap':'Ganti ke mode terang');b.title=b.getAttribute('aria-label');}
b.onclick=function(){var t=h.dataset.theme==='light'?'dark':'light';h.dataset.theme=t;try{localStorage.setItem('theme',t)}catch(e){}sync();};
sync(); bar.appendChild(b);
})();
