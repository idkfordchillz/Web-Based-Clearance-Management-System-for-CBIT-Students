(function(){var d=document,r=d.documentElement;
function $(s,c){return (c||d).querySelector(s)}function $$(s,c){return [].slice.call((c||d).querySelectorAll(s))}
/* theme (remembered) and mobile menu */
var tb=$('#theme');if(tb)tb.onclick=function(){var t=r.dataset.theme==='dark'?'light':'dark';r.dataset.theme=t;try{localStorage.setItem('sjit-theme',t)}catch(e){}};
var mb=$('#menu');if(mb)mb.onclick=function(){d.body.classList.toggle('nav-open')};
/* loading state on submit, toast */
$$('form[data-load]').forEach(function(f){f.addEventListener('submit',function(e){if(e.submitter)e.submitter.classList.add('loading')})});
var t=$('.toast');if(t){setTimeout(function(){t.classList.add('out')},4500);t.onclick=function(){t.classList.add('out')}}
/* confirm before signing; ask for a reason before putting a request on hold */
$$('button[data-confirm]').forEach(function(b){b.addEventListener('click',function(e){if(!confirm(b.dataset.confirm))e.preventDefault()})});
$$('button[data-needs]').forEach(function(b){b.addEventListener('click',function(e){var i=b.form.elements[b.dataset.needs];if(!i.value.trim()){e.preventDefault();i.classList.add('need');i.focus();i.placeholder='Type the reason for the hold first'}})});
$$('.decide input[name=remarks]').forEach(function(i){i.oninput=function(){i.classList.remove('need')}});
/* admin overview: instant search and status filter */
var q=$('#q');if(q){var tr=$$('#tbl tbody tr'),fs=$('#fs'),none=$('#none');
 function flt(){var s=q.value.toLowerCase().trim(),n=0;tr.forEach(function(x){var ok=x.dataset.t.indexOf(s)>-1&&(!fs.value||x.dataset.s===fs.value);x.hidden=!ok;if(ok)n++});none.hidden=n>0}
 q.oninput=fs.onchange=flt}
})();
