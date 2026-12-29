// Educational, browser-only version. No authentication or reservations.
(() => {
  const panel=document.querySelector('#preview-results');
  const form=document.querySelector('.finder');
  const inputs=form.elements;
  const key='safarly.demo.trips';
  const storage=()=>JSON.parse(localStorage.getItem(key)||'[]');
  const {trips,stays,codes}=sampleCatalog;
  const today=new Date();
  today.setMinutes(today.getMinutes()-today.getTimezoneOffset());
  inputs.departure.min=today.toISOString().slice(0,10);
  inputs.departure.dispatchEvent(new Event('change',{bubbles:true}));
  function element(tag,text,cls) {
    const node=document.createElement(tag);
    node.textContent=text;
    if(cls)node.className=cls;
    return node;
  }
  function button(text,action) {
    const b=element('button',text);
    b.type='button';
    b.onclick=action;
    return b;
  }
  function show(title,detail='') {
    panel.className='panel pad';
    panel.style.marginBottom='24px';
    panel.replaceChildren(element('h2',title),element('p',detail));
    panel.focus({preventScroll:true});
    panel.scrollIntoView({block:'start'});
  }
  function price(amount) {
    const el=element('strong',formatPrice(amount),'money');
    el.dataset.amount=amount;
    el.dataset.base='USD';
    return el;
  }
  function offer(title,description,amount,image,action) {
    const row=element('div','','panel row');
    if(image){
      const thumb=element('div','','thumb');
      const img=document.createElement('img');
      img.src=image;img.alt='';
      thumb.append(img);row.append(thumb);
    }
    const body=element('div','');
    body.append(element('h3',title),element('span',description));
    row.append(body);
    if(amount!=null)row.append(price(amount));
    row.append(action);
    panel.append(row);
  }
  function save(title,detail,amount=null) {
    return button('Save trip',()=>{
      try {
        const saved=storage();
        if(!saved.some(t=>t.title===title && t.detail===detail)) {
          saved.unshift({title,detail,amount});
          localStorage.setItem(key,JSON.stringify(saved));
        }
        location.hash='saved';
        savedTrips();
      } catch { show('Browser storage unavailable','Enable site storage to save this plan.'); }
    });
  }
  function savedTrips() {
    show('My trips','Demo plans are saved only on this device. No reservations or payments are made.');
    storage().forEach(({title,detail,amount},index)=>offer(title,detail,amount,null,button('Remove',()=>{
      const saved=storage();saved.splice(index,1);localStorage.setItem(key,JSON.stringify(saved));savedTrips();
    })));
  }
  function links(list){
    const group=element('div','','partners');
    for(const [name,url] of Object.entries(list)){
      const a=element('a',name+' ↗');a.href=url;a.target='_blank';a.rel='noopener noreferrer';group.append(a);
    }
    panel.append(group);
  }
  function choose(kind,place) {
    inputs.type.value=kind;
    inputs.type[0].dispatchEvent(new Event('change',{bubbles:true}));
    if(kind==='Hotel')inputs.location.value=place;
    if(kind==='Flight')inputs.destination.value=codes[place]||place;
    if(kind==='Package')inputs.city.value=place;
    panel.replaceChildren();panel.className='';panel.style.marginBottom='';
    form.scrollIntoView({block:'center'});
  }
  function dates() {
    return [inputs.departure.value,inputs.return.disabled?'':inputs.return.value].filter(Boolean).join(' to ');
  }
  function catalog(list) {
    show('Destinations','Sample catalog prices in your selected currency.');
    for(const t of list) {
      const details=[t.type,dates()].filter(Boolean).join(' · ');
      offer(t.destination,details,t.price,null,t.type==='Package'?save(t.destination,details,t.price):
        button('Choose dates',()=>choose(t.type,t.destination)));
    }
  }
  function hotels(id) {
    const item=stays.find(h=>h.property_id===id);
    const place=item?.city || inputs.location.value.trim();
    const nights=(inputs.return.valueAsNumber-inputs.departure.valueAsNumber)/86400000;
    const rooms=Number(inputs.rooms.value);
    const guests=Number(inputs.adults.value)+Number(inputs.children.value);
    if(!(nights>0)){
      choose('Hotel',place);
      inputs.departure.focus();
      return;
    }
    const summary=dates()+' · '+rooms+' room(s) · '+guests+' guest(s)';
    show('Stays in '+place,summary+' · Sample totals before fees');
    const matches=stays.filter(h=>(item?h===item:(h.city+' '+h.title).toLowerCase().includes(place.toLowerCase())) && h.capacity*rooms>=guests);
    for(const h of matches){
      const total=h.nightly_usd*nights*rooms;
      offer(h.title,h.amenities,total,'assets/stay'+h.property_id+'.jpg',save(h.title,place+' · '+summary,total));
    }
    if(!matches.length)panel.append(element('p','No matching sample stays. Check the providers below.'));
    const query=new URLSearchParams({ss:place,checkin:inputs.departure.value,checkout:inputs.return.value,no_rooms:rooms,group_adults:inputs.adults.value,group_children:inputs.children.value});
    for(const age of new FormData(form).getAll('ages[]')) query.append('age',age);
    links({'Booking.com':'https://www.booking.com/searchresults.html?'+query,
      Airbnb:'https://www.airbnb.com/s/'+encodeURIComponent(place)+'/homes?checkin='+inputs.departure.value+'&checkout='+inputs.return.value,
      Agoda:'https://www.agoda.com/'});
  }
  async function flights() {
    const airports=new Map(await airportData);
    function airport(value){
      const code=value.trim().toUpperCase().replace(/^.*\(([A-Z]{3})\)$/,'$1');
      if(airports.has(code))return code;
      return [...airports].find(([,a])=>a[0].toUpperCase()===code)?.[0];
    }
    const a=airport(inputs.origin.value),b=airport(inputs.destination.value);
    if(!a || !b || a===b)return show('Check your route','Choose two different airports using their three-letter codes.');
    const out=inputs.departure.value,back=inputs.return.disabled?'':inputs.return.value;
    const route=a+(back?' ↔ ':' → ')+b;
    const description=dates()+' · '+inputs.kg.value+' kg checked baggage requested';
    show(route,'Compare fares on provider sites. This demo cannot issue tickets.');
    offer(route,description,null,null,save(route,description));
    const short=d=>d.replaceAll('-','').slice(2);
    const query=encodeURIComponent('Flights from '+a+' to '+b+' on '+out+(back?' returning '+back:' one way'));
    links({KAYAK:'https://www.kayak.com/flights/'+a+'-'+b+'/'+out+(back?'/'+back:''),
      'Google Flights':'https://www.google.com/travel/flights?q='+query,
      Skyscanner:'https://www.skyscanner.com/transport/flights/'+a+'/'+b+'/'+short(out)+'/'+(back?short(back)+'/':''),
      Wego:'https://www.wego.com/flights',Sastaticket:'https://www.sastaticket.pk/'});
  }
  form.addEventListener('submit',event=>{
    event.preventDefault();event.stopImmediatePropagation();
    const kind=inputs.type.value;
    if(kind==='Flight')return flights();
    if(kind==='Hotel')return hotels();
    catalog(trips.filter(t=>(kind==='All'||t.type===kind)&&(!inputs.city.value||t.destination===inputs.city.value)));
  },true);
  function navigate(){
    const [page,id]=location.hash.slice(1).split('-');
    if(page==='saved')savedTrips();
    if(page==='trips')catalog(trips);
    if(page==='trip'){
      const t=trips.find(t=>t.travel_id===Number(id));
      if(t)choose(t.type,t.destination);
    }
    if(page==='property')hotels(Number(id));
  }
  document.addEventListener('click',event=>{
    const a=event.target.closest('a[href^="#"]');
    if(a && a.hash===location.hash){event.preventDefault();navigate();}
  });
  window.addEventListener('hashchange',navigate);
  navigate();
})();
