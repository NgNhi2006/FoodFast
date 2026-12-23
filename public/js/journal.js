(() => {
 const toc=document.querySelector('[data-journal-toc]');
 if(!toc)return;
 const wide=matchMedia('(min-width:1280px)');
 const updateLayout=()=>{toc.open=wide.matches;};
 updateLayout();wide.addEventListener('change',updateLayout);
 const links=[...toc.querySelectorAll('a[href^="#"]')];
 const headings=links.map(link=>document.getElementById(link.hash.slice(1))).filter(Boolean);
 const threshold=Math.max(120,(parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop)||0)+40);
 let scheduled=false;
 const updateCurrent=()=>{
  scheduled=false;
  let current=null;
  for(const heading of headings){if(heading.getBoundingClientRect().top<=threshold)current=heading.id;}
  links.forEach(link=>{if(link.hash===`#${current}`)link.setAttribute('aria-current','location');else link.removeAttribute('aria-current');});
 };
 window.addEventListener('scroll',()=>{if(!scheduled){scheduled=true;requestAnimationFrame(updateCurrent);}},{passive:true});
 links.forEach(link=>link.addEventListener('click',()=>{if(!wide.matches)toc.open=false;}));
 updateCurrent();
})();
