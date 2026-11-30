(function(){
'use strict';
var form=document.querySelector('.permission-form');
if(!form)return;
var mode=form.querySelector('#modo_regreso'),exit=form.querySelector('#hora_salida'),arrival=form.querySelector('#hora_llegada');
var hours=form.querySelector('#duracion_horas'),minutes=form.querySelector('#duracion_minutos'),fields=form.querySelector('.duration-fields');
var hint=form.querySelector('#regreso-ayuda');
var typeInputs=form.querySelectorAll('[name=tipo_permiso]');
var modeField=mode?mode.closest('.field'):null;
var returned=!mode;
function selectedType(){return form.querySelector('[name=tipo_permiso]:checked,[name=tipo_permiso][type=hidden]');}
function isEntry(){var selected=selectedType();return selected&&selected.value==='A';}
function updateType(){
    var selected=selectedType();
    form.querySelector('.permit-details').hidden=!selected;
    if(!selected)return;
    var entry=isEntry();
    form.querySelector('label[for=hora_salida]').textContent=entry?'Hora de ingreso previsto':'Hora de salida';
    form.querySelector('label[for=hora_llegada]').textContent=entry?'Hora de ingreso real':(returned?'Hora real de llegada':'Hora de regreso prevista (opcional)');
    arrival.required=entry||returned;
    if(modeField)modeField.hidden=entry;
    if(entry&&mode)mode.value='hora';
    updateReturn();
    if(entry)hint.textContent=returned?'Al editar se mantiene DEVUELTO y se recalcula el consumo.':'La entrada efectiva no confirma la devolución. Después de la firma del jefe, registrá la devolución para consumir cupo.';
}
function updateReturn(){
    if(!mode)return;
    var duration=mode.value==='duracion';
    fields.hidden=!duration;hours.disabled=!duration;minutes.disabled=!duration;
    hours.required=duration;minutes.required=duration;arrival.readOnly=duration;
    arrival.setCustomValidity('');
    if(!duration){hint.textContent='El regreso es previsto. El estado se mantiene GENERADO hasta registrar la devolución.';return;}
    var h=Number(hours.value),m=Number(minutes.value);
    if(!exit.value||hours.value===''||minutes.value===''||!Number.isInteger(h)||!Number.isInteger(m)||h<0||h>23||m<0||m>59||h*60+m<=0){
        arrival.value='';hint.textContent='Ingresá la salida y una duración mayor que cero en horas y minutos.';return;
    }
    var parts=exit.value.split(':'),total=Number(parts[0])*60+Number(parts[1])+h*60+m;
    if(total>=1440){arrival.value='';hint.textContent='El regreso calculado queda al día siguiente. Revisá la duración.';return;}
    arrival.value=String(Math.floor(total/60)).padStart(2,'0')+':'+String(total%60).padStart(2,'0');
    hint.textContent='Regreso previsto calculado: '+arrival.value+'. El estado se mantiene GENERADO.';
}
if(mode){[mode,exit,hours,minutes].forEach(function(field){field.addEventListener('input',updateType);field.addEventListener('change',updateType);});}
typeInputs.forEach(function(field){field.addEventListener('change',updateType);});
updateType();
arrival.addEventListener('input',function(){arrival.setCustomValidity('');});
form.addEventListener('submit',function(event){
    if(mode&&mode.value==='duracion'){
        updateReturn();
        if(!arrival.value){event.preventDefault();hours.focus();return;}
    }
    if(event.submitter&&event.submitter.value==='return'&&!arrival.value){
        event.preventDefault();arrival.setCustomValidity('Confirmá la hora real de llegada para registrar la devolución.');arrival.reportValidity();arrival.focus();
    }
});
})();
