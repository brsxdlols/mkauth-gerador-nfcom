const fs=require('fs'),vm=require('vm'),assert=require('assert');
const elements=new Map(),events={};
function el(id){if(!elements.has(id))elements.set(id,{id,open:false,value:'',checked:false,disabled:false,addEventListener(n,f){this[n]=f},showModal(){this.open=true},close(){this.open=false},focus(){},querySelectorAll(){return[]}});return elements.get(id)}
const document={getElementById:el,addEventListener(n,f){events[n]=f}};
const boot={csrf:'x',test_id:'x',sender:{name:'Provedor',email:'from@example.com',transport:'Mutt'},template:{subject:'Assunto',body:'Texto',include_logo:true},can_configure:true,logo_available:true};
const context={document,fetch:async()=>({ok:true,json:async()=>boot}),alert:()=>{}};
vm.runInNewContext(fs.readFileSync(require('path').join(__dirname,'../addon/nfcom_mail.js'),'utf8'),context);
async function click(selector){events.click({target:{closest:s=>s===selector?{}:null},preventDefault(){}});await new Promise(r=>setImmediate(r));}
(async()=>{await click('.bf-nfcom-mail-test');assert(el('bf-nfcom-test-dialog').open);assert(!el('bf-nfcom-template-dialog').open);assert.equal(el('bf-test-from').value,'Provedor <from@example.com> (Mutt)');el('bf-test-close').click();await click('.bf-nfcom-mail-config');assert(el('bf-nfcom-template-dialog').open);assert(!el('bf-nfcom-test-dialog').open);console.log('OK: Testar abre somente teste; Configurar abre somente modelo.');})().catch(e=>{console.error(e);process.exit(1)});
