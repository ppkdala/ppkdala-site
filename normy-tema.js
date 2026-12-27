// Список документов на тематических страницах. Берёт свежие данные из normy.json
{
const $=i=>document.getElementById(i),B=document.body.dataset,W=/\.docx?$/i;
const el=(t,x)=>{const e=document.createElement(t);if(x)e.textContent=x;return e};
const ok=u=>/^https:\/\//.test(u);
const link=(a,u,c,t)=>{a.href=W.test(u)?'https://view.officeapps.live.com/op/view.aspx?src='+encodeURIComponent(u):u;a.target='_blank';a.rel='noopener';const x=(u.match(/\.(rar|zip)$/i)||[])[1];a.textContent=c+(x?', скачать '+x.toLowerCase():'');a.setAttribute('aria-label',c+', '+t)};
const row=(c,t,u)=>{const li=el('li'),s=el('span'),a=el('a');li.append(el('b',t));link(a,u,c,t);s.append(a);if(W.test(u)){const x=u.split('.').pop().toLowerCase(),b=el('a','скачать '+x);b.className='x';b.href=u;b.setAttribute('aria-label','Скачать файл '+x+', '+c);s.append(b)}li.append(s);return li};
const q=$('tq'),n=$('tn'),norm=s=>s.toLowerCase().replace(/ё/g,'е');
const go=()=>{if(!q)return;const w=norm(q.value.trim()).split(/\s+/).filter(Boolean);let k=0;document.querySelectorAll('#t1 li,#t2 li').forEach(l=>{const y=w.every(z=>norm(l.textContent).includes(z));l.hidden=!y;k+=y});n.textContent=k?'Найдено '+k:'Ничего не найдено. Попробуйте другое слово.'};
if(q){q.oninput=go;go()}
fetch('normy.json',{cache:'no-cache'}).then(r=>r.json()).then(d=>{
const off=new Set(d.off||[]),re=new RegExp(B.re),tk=B.tk==='1';
document.querySelectorAll('#t1 a').forEach(a=>{const u=a.getAttribute('href'),f=(d.fix||{})[u];if(off.has(u)){const li=a.closest('li');a.remove();if(!li.querySelector('a'))li.remove()}else if(f&&ok(f.url))link(a,f.url,f.code,a.closest('li').querySelector('b').textContent)});
const it=d.groups.flatMap(g=>g.items).filter(x=>ok(x[2])&&!off.has(x[2])&&(tk||!x[0].startsWith('Т'))&&re.test(x[0]+'|'+x[1]));
if(it.length)$('t2').replaceChildren(...it.map(x=>row(...x)));
$('tu').textContent='Перечень сверен '+new Date(d.updated+'T12:00').toLocaleDateString('ru-RU',{day:'numeric',month:'long',year:'numeric'});
go()}).catch(()=>{});
}
