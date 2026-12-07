<?php declare(strict_types=1); ?>
<section data-fleet-gallery>
<h2>Photo gallery</h2>
<p>First photo is the cover. Up to 30 photos per vehicle; select up to 10 per upload. JPEG, PNG or WebP, maximum 15 MB each and 50 MB per batch.</p>
<form data-photo-upload method="post" enctype="multipart/form-data" action="<?= e(app_url($fleetBase.'/media/upload')) ?>">
<?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>">
<label data-photo-drop style="padding:18px;border:2px dashed #aaa;border-radius:10px">Choose or drop photos<input required type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"></label>
<div data-photo-preview class="fleet-fields"></div><p data-photo-status role="status" aria-live="polite"></p><button type="submit">Upload photos</button>
</form>
<form data-photo-order method="post" action="<?= e(app_url($fleetBase.'/media/reorder')) ?>">
<?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>"><div data-order-inputs></div><button type="submit" disabled>Save gallery order</button>
</form>
<p>Drag photo cards to change the order, or use the move buttons for keyboard and touch access.</p>
<div data-photo-grid class="fleet-fields"><?php foreach($media as $i=>$photo): ?>
<form draggable="true" data-photo-id="<?= (int)$photo['id'] ?>" method="post" action="<?= e(app_url($fleetBase.'/media/manage')) ?>">
<?= csrf_field() ?><input type="hidden" name="model_id" value="<?= $id ?>"><input type="hidden" name="media_id" value="<?= (int)$photo['id'] ?>">
<img draggable="false" style="max-width:100%;height:130px;object-fit:contain" src="<?= e(app_url('/vehicle-media/'.(int)$photo['id'])) ?>" alt="<?= e($model['make'].' '.$model['model']) ?>">
<span data-photo-label><?= $i===0?'Cover photo':'Photo '.($i+1) ?></span>
<div><?php foreach(['cover'=>'Set cover','up'=>'Move up','down'=>'Move down','delete'=>'Delete'] as $action=>$label): ?><button name="action" value="<?= e($action) ?>"><?= e($label) ?></button><?php endforeach; ?></div></form><?php endforeach; ?></div>
</section>
<script>
(function(){
 const root=document.querySelector('[data-fleet-gallery]');if(!root||root.dataset.ready)return;root.dataset.ready='1';
 const form=root.querySelector('[data-photo-upload]'), input=form.querySelector('input[type=file]'),preview=root.querySelector('[data-photo-preview]'),status=root.querySelector('[data-photo-status]'),drop=root.querySelector('[data-photo-drop]');
 const upload=form.querySelector('button[type=submit]');let busy=false, generation=0, urls=[];
 function clearPreview(){urls.forEach(URL.revokeObjectURL);urls=[];preview.replaceChildren();}
 async function compress(file){
   if(file.type==='image/png'||!window.createImageBitmap)return file;
   let bitmap;
   try{
     bitmap=await createImageBitmap(file);
     const ratio=Math.min(1,1920/Math.max(bitmap.width,bitmap.height));
     const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(bitmap.width*ratio));canvas.height=Math.max(1,Math.round(bitmap.height*ratio));
     const ctx=canvas.getContext('2d');if(!ctx)return file;
     ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);
     const blob=await new Promise(resolve=>canvas.toBlob(resolve,file.type,0.84));
     return blob&&blob.type===file.type&&blob.size<file.size?new File([blob],file.name,{type:file.type}):file;
   }catch(e){return file;}finally{if(bitmap)bitmap.close();}
 }
 async function prepare(files){
   const seq=++generation;clearPreview();
   if(files.length<1||files.length>10||files.length+<?= count($media) ?>>30||files.some(f=>!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>15*1024*1024)){
      input.value='';status.textContent='Choose valid images within the photo limits.';busy=false;upload.disabled=false;return;
   }
   if(!window.DataTransfer){status.textContent='Original images will be uploaded.';return;}
   busy=true;upload.disabled=true;status.textContent='Preparing photos…';
   const transfer=new DataTransfer();
   for(const file of files){const result=await compress(file);if(seq!==generation)return;transfer.items.add(result);}
   if(seq!==generation)return;
   if(Array.from(transfer.files).reduce((sum,f)=>sum+f.size,0)>50*1024*1024){input.value='';status.textContent='Batch exceeds 50 MB.';busy=false;upload.disabled=false;return;}
   input.files=transfer.files;
   for(const file of input.files){const url=URL.createObjectURL(file);urls.push(url);const img=document.createElement('img');img.src=url;img.alt=file.name;img.style.cssText='width:100%;height:120px;object-fit:contain';preview.append(img);}
   status.textContent=input.files.length+' photos ready to upload.';busy=false;upload.disabled=false;
 }
 input.addEventListener('change',()=>prepare(Array.from(input.files)));
 drop.addEventListener('dragover',e=>e.preventDefault());
 drop.addEventListener('drop',e=>{e.preventDefault();if(window.DataTransfer)prepare(Array.from(e.dataTransfer.files));});
 form.addEventListener('submit',e=>{if(busy)e.preventDefault();});
 const grid=root.querySelector('[data-photo-grid]'),order=root.querySelector('[data-photo-order]'),fields=order.querySelector('[data-order-inputs]');let dragged=null;
 grid.addEventListener('dragstart',e=>{dragged=e.target.closest('[data-photo-id]');if(dragged)e.dataTransfer.setData('text/plain',dragged.dataset.photoId);});
 grid.addEventListener('dragover',e=>{if(dragged)e.preventDefault();});
 grid.addEventListener('drop',e=>{e.preventDefault();const target=e.target.closest('[data-photo-id]');if(!dragged||!target||target===dragged)return;const cards=Array.from(grid.children);if(cards.indexOf(dragged)<cards.indexOf(target))target.after(dragged);else target.before(dragged);fields.replaceChildren();Array.from(grid.children).forEach((card,index)=>{const field=document.createElement('input');field.type='hidden';field.name='order[]';field.value=card.dataset.photoId;fields.append(field);card.querySelector('[data-photo-label]').textContent=index===0?'Cover photo':'Photo '+(index+1);});order.querySelector('button').disabled=false;});
 grid.addEventListener('dragend',()=>{dragged=null;});
})();
</script>
