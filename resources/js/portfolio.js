// Progressive enhancement: all public content is server rendered.
const links = [...document.querySelectorAll('.rail [data-section]')];
const sections = links.map(link => document.getElementById(link.dataset.section)).filter(Boolean);
if (sections.length) {
    let queued = false;
    const sync = () => {
        let current = sections[0].id;
        for (const section of sections) if (section.getBoundingClientRect().top <= innerHeight * .38) current = section.id;
        if (scrollY + innerHeight >= document.documentElement.scrollHeight - 5) current = sections.at(-1).id;
        links.forEach(link => { const active = link.dataset.section === current; link.classList.toggle('active',active); if(active) link.setAttribute('aria-current','location'); else link.removeAttribute('aria-current'); });
        queued=false;
    };
    addEventListener('scroll',()=>{if(!queued){queued=true;requestAnimationFrame(sync);}},{passive:true}); sync();
}
for (const tabs of document.querySelectorAll('[data-filter-target]')) {
    tabs.addEventListener('click',event=>{
        const button=event.target.closest('button[data-filter]'); if(!button)return;
        tabs.querySelectorAll('button').forEach(b=>{b.classList.toggle('active',b===button);b.setAttribute('aria-pressed',String(b===button));});
        document.getElementById(tabs.dataset.filterTarget)?.querySelectorAll('[data-category]').forEach(card=>{card.hidden=button.dataset.filter!=='*' && card.dataset.category!==button.dataset.filter;});
    });
}
const dialog=document.getElementById('evidence-dialog');
if(dialog && typeof dialog.showModal==='function') {
    let trigger=null;
    document.addEventListener('click',event=>{
        const link=event.target.closest('a[data-evidence]'); if(!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)return;
        const url=new URL(link.href,location.href); if(url.origin!==location.origin)return;
        event.preventDefault(); trigger=link;
        document.getElementById('evidence-title').textContent=link.dataset.label;
        const view=document.getElementById('evidence-view'); view.replaceChildren();
        // PDF opens in a separate browser tab rather than embedding potentially active documents.
        if(link.dataset.kind==='image'){const img=document.createElement('img');img.src=url.href;img.alt=link.dataset.label;view.append(img);}
        else {const a=document.createElement('a');a.href=url.href;a.target='_blank';a.rel='noopener noreferrer';a.textContent='Open PDF document in a new tab';view.append(a);}
        document.getElementById('evidence-original').href=url.href;dialog.showModal();
    });
    dialog.querySelector('.close').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('close',()=>{document.getElementById('evidence-view').replaceChildren();document.getElementById('evidence-original').removeAttribute('href');trigger?.focus();});
    dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
}
const hero=document.querySelector('#home:not(.no-motion)');const portrait=hero?.querySelector('.portrait');
if(hero&&portrait){const motion=matchMedia('(prefers-reduced-motion: reduce)'), pointer=matchMedia('(hover: hover) and (pointer: fine)');portrait.addEventListener('animationend',()=>portrait.classList.add('is-ready'),{once:true});hero.addEventListener('pointermove',event=>{if(motion.matches||!pointer.matches||!portrait.classList.contains('is-ready'))return;const b=hero.getBoundingClientRect();portrait.style.transform=`translate3d(${((event.clientX-b.left)/b.width-.5)*10}px,${((event.clientY-b.top)/b.height-.5)*8}px,0)`;});hero.addEventListener('pointerleave',()=>portrait.style.transform='');motion.addEventListener('change',()=>portrait.style.transform='');}


// Without JS or with reduced motion, the affiliation list stays manually scrollable.
for (const button of document.querySelectorAll('[data-affiliate-toggle]')) {
    const content = button.closest('.affiliate-content');
    if (!content) continue;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let paused = false;
    const apply = () => {
        content.classList.toggle('motion-enabled', !motion.matches);
        content.classList.toggle('motion-paused', paused);
        button.hidden = motion.matches;
        button.textContent = paused ? 'Resume motion' : 'Pause motion';
    };
    button.addEventListener('click', () => { paused = !paused; apply(); });
    motion.addEventListener('change', apply);
    apply();
}
