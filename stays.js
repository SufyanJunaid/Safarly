(() => {
  const root=document.querySelector('.catalog');
  const grid=root.querySelector('.stay-grid');
  const items=Array.from(grid.children);
  const [city,kind,feature,rate,sort]=root.querySelectorAll('select,input');
  const savedOnly=root.querySelector('.saved-only');
  const key='safarly.savedProperties';
  let saved=new Set();
  try {
    const previous=localStorage.getItem('travelgo.savedProperties');
    if (previous && !localStorage.getItem(key)) localStorage.setItem(key,previous);
    saved=new Set(JSON.parse(localStorage.getItem(key)||'[]'));
  } catch {}
  function render(){
    const favorites=savedOnly.getAttribute('aria-pressed')==='true';
    let count=0;
    const sorted=[...items].sort((a,b)=>Number(sort.value)*(a.dataset.rate-b.dataset.rate));
    sorted.forEach((item,index)=>{
      const data=item.dataset, selected=saved.has(data.id);
      item.hidden=!!((city.value && city.value!==data.city) ||
        (kind.value && kind.value!==data.kind) || (feature.value && !data.features.includes(feature.value)) ||
        (rate.value && fxValue(data.rate)>Number(rate.value)) || (favorites && !selected));
      if (!item.hidden) count++;
      const button=item.querySelector('.heart');
      button.textContent=selected?'♥':'♡';
      button.setAttribute('aria-pressed',String(selected));
      if(grid.children[index]!==item) grid.insertBefore(item,grid.children[index]);
    });
    root.querySelector('.demo-note b').textContent=count===0?'No matches. Try resetting the filters. ':count+(count===1?' stay · ':' stays · ');
  }
  for (const item of items) item.querySelector('.heart').onclick=()=>{
    const id=item.dataset.id;
    if(saved.has(id))saved.delete(id);else saved.add(id);
    try { localStorage.setItem(key,JSON.stringify([...saved])); } catch {}
    render();
  };
  root.querySelector('.stay-filters').addEventListener('input',render);
  savedOnly.onclick=()=>{
    savedOnly.setAttribute('aria-pressed',String(savedOnly.getAttribute('aria-pressed')!=='true'));
    render();
  };
  root.querySelector('.stay-filters button').onclick=()=>{
    for(const select of [city,kind,feature,sort])select.selectedIndex=0;
    rate.value='';
    savedOnly.setAttribute('aria-pressed','false');
    render();
  };
  document.addEventListener('currencychange',render);
  render();
})();
