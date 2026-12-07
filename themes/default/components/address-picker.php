<?php declare(strict_types=1); ?>
<div data-rental-address data-model="<?= (int)($addressModelId??0) ?>" data-endpoint="<?= e(app_url('/api/rental-addresses')) ?>">
<label><?= e($addressLabel??'Delivery and return address') ?><input type="search" data-address-query autocomplete="off" placeholder="Street, building, city"></label>
<input type="hidden" name="<?= e($addressTokenName??'address_token') ?>" data-address-token>
<div data-address-results style="display:grid;gap:6px"></div><p data-address-status role="status" aria-live="polite"></p>
<small>Address data © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>. Search powered by Photon.</small>
</div>
<script>
(function(){
 const root=document.currentScript.previousElementSibling;if(!root||root.dataset.ready)return;root.dataset.ready='1';
 const form=root.closest('form'),input=root.querySelector('[data-address-query]'),token=root.querySelector('[data-address-token]'),results=root.querySelector('[data-address-results]'),status=root.querySelector('[data-address-status]');
 const modelSelect=form&&form.querySelector('select[name=model_id]');let timer,seq=0,controller;
 function reset(){token.value='';results.replaceChildren();status.textContent='';seq++;if(controller)controller.abort();clearTimeout(timer);}
 input.addEventListener('input',()=>{reset();if(input.value.trim().length>=3)timer=setTimeout(search,1100);});
 if(modelSelect)modelSelect.addEventListener('change',()=>{reset();input.value='';});
 async function search(){
  const id=++seq;controller=new AbortController();status.textContent='Searching addresses…';
  try{
   const url=new URL(root.dataset.endpoint,location.origin);url.searchParams.set('q',input.value.trim());url.searchParams.set('model_id',modelSelect?modelSelect.value:root.dataset.model);
   const response=await fetch(url,{credentials:'same-origin',signal:controller.signal,headers:{Accept:'application/json'}});const data=await response.json();
   if(id!==seq)return;results.replaceChildren();if(data.error){status.textContent=data.error;return;}
   status.textContent=data.items.length?'Select an address below.':'No address found.';
   for(const item of data.items){
    const button=document.createElement('button');button.type='button';button.textContent=item.label+(item.distance===null?'':' — '+item.distance+' km')+(item.allowed?'':' (outside delivery area)');button.disabled=!item.allowed;
    if(!item.allowed)button.style.opacity='.65';
    button.addEventListener('click',()=>{input.value=item.label;token.value=item.token;results.replaceChildren();status.textContent=item.distance===null?'Address selected.':'Address accepted: '+item.distance+' km.';});results.append(button);
   }
   if(data.items.length&&data.items.every(item=>!item.allowed))status.textContent='All suggested addresses are outside the delivery area.';
  }catch(e){if(id===seq&&e.name!=='AbortError')status.textContent='Address search is temporarily unavailable.';}
 }
 if(form)form.addEventListener('submit',e=>{if((root.dataset.model!=='0'||modelSelect||input.value.trim()!=='')&&!token.value){e.preventDefault();status.textContent='Select a valid address from the suggestions.';}});
})();
</script>
