document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('[data-service-tree]').forEach(tree=>{
    const next=tree.querySelector('.kg-tree-next');
    const detail=tree.querySelector('.kg-service-detail');
    const makeButton=(item,level)=>{
      const button=document.createElement('button');
      button.type='button'; button.className='kg-tree-option';
      const label=document.createElement('span'); label.textContent=item.title;
      const arrow=document.createElement('b'); arrow.textContent=item.leaf?'↗':'←';
      button.append(label,arrow);
      button.addEventListener('click',()=>{
        next.querySelectorAll('.kg-tree-level').forEach((el,i)=>{if(i>=level)el.remove();});
        detail.hidden=true; detail.replaceChildren();
        if(item.leaf && item.url){window.location.href=item.url;return;}
        render(item.children||[],level+1);
      });
      return button;
    };
    const render=(items,level)=>{
      const old=next.querySelector('.kg-tree-level[data-level="'+level+'"]');
      if(old)old.remove();
      const wrap=document.createElement('div'); wrap.className='kg-tree-level'; wrap.dataset.level=level;
      items.forEach(item=>wrap.appendChild(makeButton(item,level)));
      if(items.length===0){
        const note=document.createElement('p'); note.className='kg-tree-empty'; note.textContent='زیرشاخه‌ای برای این گزینه ثبت نشده است.'; wrap.appendChild(note);
      }
      next.appendChild(wrap);
    };
    tree.querySelectorAll(':scope > .kg-tree-option').forEach(button=>{
      button.addEventListener('click',()=>{
        next.replaceChildren(); detail.hidden=true;
        let items=[]; try{items=JSON.parse(button.dataset.children||'[]');}catch(e){}
        render(items,1);
        tree.querySelectorAll(':scope > .kg-tree-option').forEach(b=>b.classList.toggle('is-active',b===button));
      });
    });
  });
});
