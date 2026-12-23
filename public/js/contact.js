(() => {
 const topic=document.querySelector('#care-topic'),form=document.querySelector('#contact-form'),message=document.querySelector('#noidung'),count=document.querySelector('[data-contact-count]');
 if(!topic||!form)return;
 const links=[...document.querySelectorAll('[data-contact-topic]')];
 const reflectTopic=()=>{links.forEach(link=>{if(link.dataset.contactTopic===topic.value)link.setAttribute('aria-current','true');else link.removeAttribute('aria-current');});};
 links.forEach(link=>link.addEventListener('click',event=>{event.preventDefault();topic.value=link.dataset.contactTopic;topic.dispatchEvent(new Event('change',{bubbles:true}));form.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth',block:'start'});topic.focus({preventScroll:true});}));
 topic.addEventListener('change',reflectTopic);reflectTopic();
 if(message&&count){const updateCount=()=>{count.textContent=`${message.value.length.toLocaleString('vi-VN')} / 2.000`;};message.addEventListener('input',updateCount);updateCount();}
})();
