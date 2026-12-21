const assert=require('node:assert/strict');
const fs=require('node:fs'),vm=require('node:vm');
const code=fs.readFileSync(__dirname+'/../addon/nfcom_document_view.js','utf8');
function screen(width,height,embedded=true,print=false){
 const paper={style:{},offsetWidth:794,scrollHeight:1050},fit={style:{}},events={};let printed=0;
 const body={dataset:{print:print?'1':'0'},classList:{toggle(){}}};
 const document={body,readyState:'complete',documentElement:{clientWidth:width},images:[],querySelector:s=>s==='.vps-paper'?paper:s==='.vps-paper-fit'?fit:null};
 const window={innerHeight:height,matchMedia:()=>({matches:width<=767}),addEventListener:(k,f)=>events[k]=f,print:()=>printed++};
 window.top=embedded?{}:window;
 vm.runInNewContext(code,{document,window,setTimeout:f=>f()});
 if(width<=767){assert(parseFloat(fit.style.width)<=width-16);assert(parseFloat(fit.style.height)<=height-24);}
 return {printed,paper,fit,window,events};
}
for(const [w,h] of [[320,480],[390,640],[430,720],[740,330]])screen(w,h);
assert.equal(screen(390,640,true,true).printed,0,'iframe must never call print');
assert.equal(screen(390,640,false,true).printed,1,'standalone prints only the document');
const wide=screen(1200,800);assert.equal(wide.paper.style.transform,'');
const workspace=fs.readFileSync(__dirname+'/../addon/nfcom_workspace.js','utf8');
assert(!workspace.includes('contentWindow.print('),'parent must not print an iframe on iOS');
assert(workspace.includes("if(autoPrint){submit(url,{'nfcom[]':ids,print:'1'},'_blank');return;}"));
console.log('OK: mobile portrait/landscape fits width and height; standalone print; iframe cannot invoke print.');
