(() => {
  const root = document.documentElement;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const toggle = document.querySelector('.motion-switch');
  let paused = false;
  try { paused = localStorage.getItem('safarly.pauseMotion') === 'yes'; } catch {}
  const enabled = () => !paused && !reduced.matches;
  function syncMotion() {
    root.classList.toggle('motion-off',paused);
    if (!toggle) return;
    toggle.hidden = reduced.matches;
    toggle.classList.toggle('paused',paused);
    toggle.title = paused ? 'Play animations' : 'Pause animations';
    toggle.setAttribute('aria-label',toggle.title);
  }
  toggle?.addEventListener('click',()=>{
    paused = !paused;
    try { localStorage.setItem('safarly.pauseMotion',paused?'yes':'no'); } catch {}
    syncMotion();
  });
  reduced.addEventListener('change',syncMotion);
  syncMotion();

  const finder=document.querySelector('.finder');
  if (finder) {
    const tabs=finder.querySelector('.tabs');
    tabs.addEventListener('change',()=>{
      if (!enabled()) return;
      finder.querySelector('.fields').animate(
        [{opacity:.55,transform:'translateY(6px)'},{opacity:1,transform:'none'}],
        {duration:240,easing:'ease-out'});
    });
    for (const link of document.querySelectorAll('.cloud-card')) {
      link.addEventListener('click',event=>{
        if(event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const kind=link.dataset.tab;
        const field=finder.elements[{Flight:'destination',Hotel:'location',Package:'city'}[kind]];
        if (!field) return;
        event.preventDefault();
        finder.querySelector('input[name="type"][value="'+kind+'"]').click();
        field.value=link.dataset.place;
        field.dispatchEvent(new Event('change',{bubbles:true}));
        (kind==='Flight' ? finder.elements.origin : finder.elements.departure).focus({preventScroll:true});
        if(finder.getBoundingClientRect().bottom>innerHeight) {
          finder.scrollIntoView({block:'nearest',behavior:enabled()?'smooth':'instant'});
        }
      });
    }
  }
  if (!('IntersectionObserver' in window)) return;
  const observer = new IntersectionObserver(entries=>{
    let order=0;
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const node=entry.target;
      observer.unobserve(node);
      if(!enabled() || node.matches(':focus-within')) continue;
      node.style.setProperty('--delay',Math.min(order++,4)*55+'ms');
      node.classList.add('reveal');
      node.addEventListener('animationend',()=>node.classList.remove('reveal'),{once:true});
    }
  },{rootMargin:'0px 0px 32px'});
  document.querySelectorAll('.card,.team-card,.row,.stay-summary,.offer,.compare,.property-layout').forEach(node=>observer.observe(node));
})();
