(function () {
'use strict';
function feedback(picker, text) { picker.querySelector('.agent-feedback').textContent = text; }
document.querySelectorAll('.agent-picker').forEach(function (picker) {
    var input=picker.querySelector('.agent-search'), hidden=picker.querySelector('.agent-id'), results=picker.querySelector('.agent-results');
    var timer, serial=0;
    input.addEventListener('input',function () {
        clearTimeout(timer); serial++; hidden.value=''; results.replaceChildren(); results.hidden=true;
        picker.dispatchEvent(new Event('agentchange',{bubbles:true}));
        var text=input.value.trim(), current=serial;
        if(text.length<2) { feedback(picker,'Escribí al menos dos caracteres.'); return; }
        feedback(picker,'Buscando agentes…');
        timer=setTimeout(function () {
            fetch('api.php?action=agents&q='+encodeURIComponent(text),{credentials:'same-origin'})
            .then(function(r){return r.json().then(function(data){if(!r.ok)throw new Error(data.error||'No se pudo buscar.');return data;});})
            .then(function(data){
                if(current!==serial)return;
                results.replaceChildren();
                feedback(picker,data.agents.length?'Seleccioná un agente de la lista.':'No se encontraron agentes.');
                data.agents.forEach(function(agent){
                    var button=document.createElement('button');button.type='button';button.className='agent-option';
                    button.textContent=agent.APELLIDOYNOMBRE+' · DNI '+agent.NRODOC+' · Legajo '+agent.IDRELOJ;
                    button.addEventListener('click',function(){
                        serial++;hidden.value=agent.IDRELOJ;input.value=agent.APELLIDOYNOMBRE+' · DNI '+agent.NRODOC;
                        results.hidden=true;feedback(picker,'Agente seleccionado.');input.focus();
                        picker.dispatchEvent(new Event('agentchange',{bubbles:true}));
                    });results.appendChild(button);
                });results.hidden=data.agents.length===0;
            }).catch(function(error){if(current===serial)feedback(picker,error.message);});
        },280);
    });
    input.addEventListener('keydown',function(event){
        if(event.key==='ArrowDown'&&!results.hidden){event.preventDefault();var first=results.querySelector('button');if(first)first.focus();}
        if(event.key==='Escape')results.hidden=true;
    });
    results.addEventListener('keydown',function(event){
        var options=Array.from(results.querySelectorAll('button')),i=options.indexOf(document.activeElement);
        if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();options[(i+(event.key==='ArrowDown'?1:-1)+options.length)%options.length].focus();}
        if(event.key==='Escape'){results.hidden=true;input.focus();}
    });
});
function hours(value){var n=Math.abs(Number(value));return (value<0?'-':'')+String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');}
var permission=document.querySelector('.permission-form');
if(permission){
    var box=permission.querySelector('.balance-box'),date=permission.querySelector('[name=fecha]'),balanceSerial=0;
    function loadBalance(){
        var agent=permission.querySelector('.agent-id').value,stamp=++balanceSerial;
        box.classList.remove('exceeded');
        if(!agent||!date.value){box.textContent='Seleccioná un agente y una fecha para consultar el cupo mensual.';return;}
        box.textContent='Consultando cupo mensual…';
        fetch('api.php?action=balance&agente='+encodeURIComponent(agent)+'&fecha='+encodeURIComponent(date.value),{credentials:'same-origin'})
        .then(function(r){return r.json().then(function(data){if(!r.ok)throw new Error(data.error||'No se pudo consultar el cupo.');return data;});})
        .then(function(b){
            if(stamp!==balanceSerial)return;
            var remaining=Number(b.minutos_disponibles)-Number(b.minutos_consumidos);
            box.textContent='Cupo del mes: '+hours(b.minutos_disponibles)+' · Consumido: '+hours(b.minutos_consumidos)+' · Saldo: '+hours(remaining)+' · Pendientes de devolución: '+b.pendientes+'.';
            if(remaining<0){box.classList.add('exceeded');box.textContent+=' Cupo excedido: podés continuar.';}
            else if(remaining===0){box.classList.add('exceeded');box.textContent+=' Sin saldo disponible: podés continuar.';}
        }).catch(function(error){if(stamp===balanceSerial)box.textContent=error.message;});
    }
    permission.addEventListener('agentchange',loadBalance);date.addEventListener('change',loadBalance);loadBalance();
}
document.querySelectorAll('.permission-form,.hours-form').forEach(function(form){
    form.addEventListener('submit',function(event){
        var id=form.querySelector('.agent-id');
        if(!id.value){event.preventDefault();var picker=form.querySelector('.agent-picker');feedback(picker,'Seleccioná un agente de los resultados antes de continuar.');picker.querySelector('input').focus();}
    });
});
document.querySelectorAll('.delete-form').forEach(function(form){
    form.addEventListener('submit',function(event){if(!window.confirm('¿Dar de baja este permiso? Se conservará su historial y se recalculará el consumo mensual.'))event.preventDefault();});
});
var search=document.querySelector('.table-search');
if(search)search.addEventListener('input',function(){
    var text=search.value.toLocaleLowerCase('es'),visible=0;
    document.querySelectorAll('.data-table tbody tr').forEach(function(row){row.hidden=!row.textContent.toLocaleLowerCase('es').includes(text);if(!row.hidden)visible++;});
    document.querySelector('.no-local-results').hidden=visible!==0;
});
})();