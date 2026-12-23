(() => {
 const variants=[
 {id:1,direction:'Ngắn, tự tin',a:'Không cần dịp.',b:'Chỉ cần thèm.',body:'Bánh mặn, bánh ngọt và một ly hợp gu. Cơn thèm hôm nay, bạn chọn món nào?',cta:'Chọn món hợp gu'},
 {id:2,direction:'Giòn, vui, dễ nhớ',a:'Giòn một miếng.',b:'Mê cả ngày.',body:'Một chiếc bánh bạn thích, thêm một ly để dùng cùng. Phần ngon của ngày bắt đầu từ đây.',cta:'Khám phá thực đơn'},
 {id:3,direction:'Đời thường, có cá tính',a:'Đói thì ghé.',b:'Mê thì ở lại.',body:'Từ bánh mì cho lúc đói đến bánh ngọt cho lúc muốn chiều mình. Bếp Sớm có món hợp gu bạn.',cta:'Xem món đang có'},
 {id:4,direction:'Tối giản, nhẹ mà rõ',a:'Bớt vội.',b:'Thêm ngon.',body:'Dành một khoảng nghỉ cho món bánh bạn thích và một ly thật hợp gu.',cta:'Chọn chút ngon'},
 {id:5,direction:'Mạnh, thẳng, nổi bật',a:'Ngon không cần',b:'nói nhiều.',body:'Cứ để bánh lên tiếng. Ghé thực đơn, tìm món khiến bạn muốn thử ngay.',cta:'Để bánh lên tiếng'},
 {id:6,direction:'Có vần, gắn với tiệm',a:'Ăn một miếng.',b:'Nhớ một tiệm.',body:'Bếp Sớm dành một chỗ trong thực đơn cho món bạn sẽ muốn chọn thêm lần nữa.',cta:'Tìm món mình mê'},
 {id:7,direction:'Hiện đại, đúng gu',a:'Bánh vừa gu.',b:'Ngày vừa ý.',body:'Mặn hay ngọt, cà phê hay matcha. Chọn một tổ hợp thật giống bạn.',cta:'Chọn theo gu bạn'},
 {id:8,direction:'Ấm, có lời hẹn',a:'Hẹn nhau',b:'một miếng ngon.',body:'Một món bánh để chia sẻ, một ly để nhâm nhi. Mỗi người một gu, cùng ghé Bếp Sớm.',cta:'Hẹn với thực đơn'},
 {id:9,direction:'Ngọt, mềm, thanh lịch',a:'Ngọt vừa đủ.',b:'Mê vừa lâu.',body:'Bánh ngọt và đồ uống cho một khoảng nghỉ dễ chịu. Hôm nay, chiều mình một chút nhé.',cta:'Ghé thực đơn'},
 {id:10,direction:'Tươi, hướng vào cảm xúc',a:'Chút bánh thơm.',b:'Cả ngày có vị.',body:'Món bánh quen hay một lựa chọn mới? Ghé Bếp Sớm và tìm chút ngon cho ngày của bạn.',cta:'Tìm chút ngon hôm nay'}
 ];
 const stage=document.querySelector('[data-stage]'),grid=document.querySelector('[data-grid]'),options=document.querySelector('[data-options]');
 const direction=document.querySelector('[data-direction]'),count=document.querySelector('[data-count]'),overview=document.querySelector('[data-overview]');
 let active=0,all=false;
 const arrow='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>';
 const banner=v=>`<section class="banner-demo v${v.id}" aria-label="Mẫu ${v.id}: ${v.a} ${v.b}"><div class="demo-copy"><h2><span>${v.a}</span><em>${v.b}</em></h2><p>${v.body}</p><div class="demo-actions"><a class="demo-button" href="/thuc-don">${v.cta}${arrow}</a><span>Bếp Sớm · Bánh & đồ uống</span></div></div><div class="demo-photo"><img src="/brand/brand-hero.webp" alt="Bánh và cà phê của Bếp Sớm" width="1672" height="941"><img class="demo-extra" src="/media/products/02/20.webp" alt="Bánh mì trứng" width="625" height="625"></div></section>`;
 variants.forEach((v,i)=>{
  const button=document.createElement('button');button.type='button';button.textContent=String(v.id).padStart(2,'0');button.setAttribute('aria-label',`Mẫu ${v.id}: ${v.a} ${v.b}`);button.addEventListener('click',()=>select(i));options.append(button);
  const article=document.createElement('article');article.className='sample-card';article.innerHTML=`<header><span>Mẫu ${String(v.id).padStart(2,'0')}</span><strong>${v.direction}</strong><button type="button" data-view="${i}">Xem lớn ${arrow}</button></header><div class="demo-shell">${banner(v)}</div>`;grid.append(article);
 });
 const render=()=>{
  const v=variants[active];stage.innerHTML=`<div class="demo-shell">${banner(v)}</div>`;direction.textContent=v.direction;count.textContent=`${String(v.id).padStart(2,'0')} / 10`;
  [...options.children].forEach((button,i)=>button.setAttribute('aria-pressed',String(i===active)));
  stage.hidden=all;grid.hidden=!all;overview.setAttribute('aria-pressed',String(all));overview.textContent=all?'Xem từng mẫu':'Xem cả 10 mẫu';document.querySelector('.review-current').hidden=all;
  history.replaceState(null,'',`#${all?'tat-ca':String(v.id).padStart(2,'0')}`);
 };
 const select=i=>{active=(i+variants.length)%variants.length;all=false;render();};
 overview.addEventListener('click',()=>{all=!all;render();});document.querySelector('[data-prev]').addEventListener('click',()=>select(active-1));document.querySelector('[data-next]').addEventListener('click',()=>select(active+1));
 grid.addEventListener('click',event=>{const button=event.target.closest('[data-view]');if(button){select(Number(button.dataset.view));document.querySelector('.review-toolbar').scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});}});
 options.addEventListener('keydown',event=>{if(event.key==='ArrowLeft'||event.key==='ArrowRight'){event.preventDefault();select(active+(event.key==='ArrowRight'?1:-1));options.children[active].focus();}});
 const hash=location.hash.slice(1);if(hash==='tat-ca')all=true;else if(Number(hash)>=1&&Number(hash)<=10)active=Number(hash)-1;render();
})();
