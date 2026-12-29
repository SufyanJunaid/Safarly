const finder = document.querySelector('.finder');
const fields = finder.elements;
const originInput = fields.origin, destinationInput = fields.destination;
const routeInputs = [originInput,destinationInput];
const airportData = fetch('assets/airports.json').then(r => r.json()).then(Object.entries).catch(()=>[]);
for (const input of routeInputs) {
    function suggestions() {
        const query = input.value.toLowerCase().trim();
        const matches = airports => airports.filter(([code,[city,name]]) =>
            (code+' '+city+' '+name).toLowerCase().includes(query));
        airportData.then(airports=>{
            if (input.value.toLowerCase().trim()!==query) return;
            const entries = query ? matches(airports).sort(([a],[b])=>
                Number(b===query.toUpperCase())-Number(a===query.toUpperCase())) :
                airports.filter(([code])=>['KHI','ISB','LHE','DXB','DOH','JED','LHR','CDG'].includes(code));
            input.list.replaceChildren(...entries.slice(0,20).map(([code,[city,name,country]])=>
                new Option(name+' · '+country,city+' ('+code+')')));
        });
    }
    input.addEventListener('input',suggestions);
    input.addEventListener('focus',suggestions);
}
finder.querySelector('.swap').onclick=()=>{
    [originInput.value,destinationInput.value]=[destinationInput.value,originInput.value];
};
function updateForm() {
    const kind = fields.type.value, flight = kind === 'Flight';
    const hotel = kind === 'Hotel';
    finder.classList.toggle('hotel-mode',hotel);
    for (const input of [fields.location,fields.rooms,fields.adults,fields.children]) input.disabled=!hotel;
    fields.location.required=hotel;
    finder.querySelectorAll('.child-ages select').forEach((el,i)=>{
        el.disabled = el.parentElement.hidden = !hotel || i >= Number(fields.children.value);
    });
    fields.adults.setCustomValidity(hotel && Number(fields.rooms.value)>Number(fields.adults.value) ? 'Select at least one adult per room.' : '');
    finder.querySelector('.departure span').textContent=hotel?'Check-in':'Departure';
    finder.querySelector('.return span').textContent=hotel?'Check-out':'Return';
    const start=fields.departure, end=fields.return;
    const day=86400000;
    end.min = hotel ? new Date((start.valueAsNumber || Date.parse(start.min))+day).toISOString().slice(0,10) : start.value || start.min;
    if(hotel && end.value && end.value<end.min) end.value='';
    const nights=(end.valueAsNumber-start.valueAsNumber)/day;
    document.querySelector('#night-count').textContent=nights>0 ? nights+(nights===1?' night':' nights') : '';
    const oneWay = flight && fields.journey.value === 'oneway';
    finder.classList.toggle('flight-mode',flight);
    finder.classList.toggle('single',oneWay);
    finder.method = flight?'post':'get';
    finder.action = flight?'flights.php':hotel?'hotels.php':'destinations.php';
    for (const input of [...routeInputs, ...fields.journey, fields.kg, fields.token]) input.disabled=!flight;
    fields.city.disabled=flight || hotel;
    for (const input of routeInputs) input.required=flight;
    fields.departure.required=fields.return.required=flight || hotel;
    fields.return.disabled=oneWay;
    for (const option of fields.city.options) {
        option.hidden = option.disabled = !!option.value && kind !== 'All' && option.dataset.type !== kind;
        if (option.disabled && option.selected) fields.city.value = '';
    }
}
finder.addEventListener('change',updateForm);
window.addEventListener('pageshow',updateForm);
updateForm();
finder.addEventListener('submit',()=>{
    if(fields.type.value==='Flight') finder.querySelector('.primary').textContent='Searching…';
});