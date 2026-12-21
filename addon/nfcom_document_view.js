(() => {
 'use strict';
 const start=()=>{
  const body=document.body,paper=document.querySelector('.vps-paper'),fit=document.querySelector('.vps-paper-fit');
  if(!paper||!fit)return;
  function resize(){
   paper.style.transform='';fit.style.width='';fit.style.height='';
   const mobile=window.matchMedia('(max-width:767px)').matches;
   body.classList.toggle('vps-fit-screen',mobile);
   if(!mobile)return;
   const toolbar=document.querySelector('.vps-document-toolbar');
   const availableWidth=Math.max(1,document.documentElement.clientWidth-16);
   const availableHeight=Math.max(1,window.innerHeight-(toolbar?toolbar.getBoundingClientRect().height:0)-24);
   const width=paper.offsetWidth,height=paper.scrollHeight;
   const scale=Math.min(1,availableWidth/width,availableHeight/height);
   paper.style.transform='scale('+scale+')';
   fit.style.width=(width*scale)+'px';fit.style.height=(height*scale)+'px';
  }
  window.addEventListener('resize',resize);window.addEventListener('orientationchange',resize);
  window.addEventListener('load',resize);resize();
  if(document.fonts)document.fonts.ready.then(resize);
  for(const img of document.images)if(!img.complete)img.addEventListener('load',resize,{once:true});
  // Printing must happen in the standalone document, never in an iframe on iOS.
  if(body.dataset.print==='1'&&window.top===window){
   const ready=()=>{resize();setTimeout(()=>window.print(),250);};
   if(document.readyState==='complete')ready();else window.addEventListener('load',ready,{once:true});
  }
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
