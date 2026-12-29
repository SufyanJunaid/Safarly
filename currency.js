const currencyPicker=document.getElementById('currency');
if(!document.cookie.includes('safarly_currency=') && document.cookie.includes('travelgo_currency=')){
  document.cookie='safarly_currency='+currencyPicker.value+'; Path=/; Max-Age=31536000; SameSite=Lax';
}
const currencyNames=typeof Intl.DisplayNames==='function'?new Intl.DisplayNames(['en'],{type:'currency'}):null;
function fxValue(value,base='USD',target=currencyPicker.value) {
  const digits=['JPY','KRW','VND'].includes(target)?0:['BHD','JOD','KWD','OMR'].includes(target)?3:2;
  const amount=Number(value)*travelRates[target][0]/travelRates[base][0];
  return Math.round((amount+Number.EPSILON*amount)*10**digits)/10**digits;
}
function formatPrice(value,base='USD') {
  const code=currencyPicker.value;
  const amount=fxValue(value,base);
  return (code==='USD'?'$':code+' ')+amount.toLocaleString('en-US',{minimumFractionDigits:Number.isInteger(amount)?0:2,maximumFractionDigits:3});
}
let previousCurrency=currencyPicker.value;
function updateCurrency(){
  const code=currencyPicker.value;
  for(const option of currencyPicker.options) {
    option.textContent=option.selected || !currencyNames ? option.value : option.value+' · '+currencyNames.of(option.value);
  }
  document.querySelectorAll('[data-amount]').forEach(el=>el.textContent=formatPrice(el.dataset.amount,el.dataset.base));
  document.querySelectorAll('[data-original]').forEach(el=>el.hidden=el.dataset.original===code);
  document.querySelectorAll('[data-price-limit]').forEach(el=>{
    if(el.value && code!==previousCurrency) el.value=fxValue(el.value,previousCurrency,code);
    el.placeholder='Max '+code+(el.dataset.priceLimit==='night'?' / night':'');
    el.title=el.getAttribute('aria-label')+' in '+code;
  });
  const budgetCode=document.querySelector('[name=budget_currency]');
  if(budgetCode)budgetCode.value=code;
  const note=document.getElementById('fx-note');
  if(note)note.textContent='Prices in '+code+' · Conversions are estimates · '+(code==='USD'?'USD base':'1 USD ≈ '+travelRates[code][0]+' '+code+' · '+travelRates[code][1]);
  previousCurrency=code;
  document.dispatchEvent(new Event('currencychange'));
}
currencyPicker.addEventListener('change',()=>{
  document.cookie='safarly_currency='+currencyPicker.value+'; Path=/; Max-Age=31536000; SameSite=Lax';
  updateCurrency();
});
window.addEventListener('pageshow',()=>{
  const match=document.cookie.match(/(?:^|; )safarly_currency=([A-Z]{3})(?:;|$)/);
  if(match && travelRates[match[1]])currencyPicker.value=match[1];
  updateCurrency();
});
document.addEventListener('DOMContentLoaded',updateCurrency);
