// Node.js: node tests/frontend.cjs. Componentes con DOM/Leaflet simulados.
const fs=require('node:fs'),path=require('node:path');
const read=p=>fs.readFileSync(path.join(__dirname,'..',p),'utf8');
let ok=0,fail=0;
function check(test,name){if(test){ok++;console.log('OK '+name);}else{fail++;console.log('FALLO '+name);}}
for(const n of ['map.js','navigation.js','auth.js','admin-actions.js']){
    try{new Function(read('frontend/js/'+n));check(true,'Sintaxis '+n);}catch(e){check(false,'Sintaxis '+n);}
}
const js=read('frontend/js/map.js');
const geom=new Function(js.slice(js.indexOf('function ecoRingContains('),js.indexOf('function estaEnPanama('))+';return ecoPolygonContains;')();
const polys=JSON.parse(read('frontend/data/panama.geojson')).features.flatMap(f=>f.geometry.type==='MultiPolygon'?f.geometry.coordinates:[f.geometry.coordinates]);
for(const [name,lat,lng,want] of [['Panamá',8.99,-79.52,true],['David',8.43,-82.43,true],['Santiago',8.10,-80.98,true],['Colón',9.35,-79.90,true],['Costa Rica',8.65,-82.96,false],['Acandí',8.511,-77.278,false],['Mar abierto',8,-79,false]])check(geom(lat,lng,polys)===want,'Contorno: '+name);
const markers=[],layer={clearLayers(){markers.length=0;}};
const L={latLng:(lat,lng)=>({lat,lng}),divIcon:x=>x,marker:(position,options)=>({bindPopup(popup){this.popup=popup;return this;},addTo(){markers.push({position,options,popup:this.popup});return this;}})};
const events={},form={values:{},addEventListener:(n,f)=>{events[n]=f;}},status={textContent:''};
const document={getElementById:id=>id==='map-filters'?form:id==='map-filter-status'?status:null};
const FormData=function(f){this.get=k=>f.values[k]??null;};
const component=new Function('document','FormData','L','capaReportesAprobados','estaEnPanama','limitesCargados',js.slice(js.indexOf('function escaparHTML('),js.indexOf('function abrirModalReporte('))+js.slice(js.indexOf('let reportesPublicados = []'),js.indexOf('function cargarReportesAprobados()'))+';return {load(r){reportesPublicados=r;pintarReportesFiltrados();}};')(document,FormData,L,layer,p=>geom(p.lat,p.lng,polys),true);
component.load([
{id:1,categoria:'agua',fecha:'2026-12-05 00:00:00',lat:8.99,lng:-79.52,descripcion:'<script>alert(1)</script>'},
{id:2,categoria:'basura',fecha:'2026-12-06 23:59:59',lat:8.43,lng:-82.43,descripcion:'Basura'},
{id:3,categoria:'aire',fecha:'2026-12-07 12:00:00',lat:8.10,lng:-80.98,descripcion:'Aire'},
{id:4,categoria:'agua',fecha:'2026-12-05',lat:8.511,lng:-77.278,descripcion:'Fuera'},
{id:5,categoria:'agua',fecha:'2026-12-05',lat:'invalido',lng:-80,descripcion:'Inválido'}]);
check(markers.length===3&&status.textContent==='3 reportes visibles','Marcadores válidos y contador');
check(markers[0].popup.includes('&lt;script&gt;')&&!markers[0].popup.includes('<script>'),'Popup escapa HTML');
check(markers[0].popup.includes('reports/foto.php?id=1'),'Foto usa endpoint autorizado');
check(markers[0].options.icon.html.includes('report-agua'),'Color por categoría');
function filter(values){form.values=values;let prevented=false;events.submit({preventDefault(){prevented=true;}});return prevented;}
check(filter({categoria:'agua'})&&markers.length===1&&status.textContent==='1 reporte visible','Filtro por categoría');
filter({desde:'2026-12-05',hasta:'2026-12-06'});check(markers.length===2,'Fechas inclusivas');
filter({categoria:'basura',desde:'2026-12-06',hasta:'2026-12-06'});check(markers.length===1&&markers[0].popup.includes('id=2'),'Categoría y fecha combinadas');
filter({desde:'2026-12-08',hasta:'2026-12-05'});check(status.textContent.includes('no puede superar')&&markers.length===1,'Rango invertido');
filter({desde:'2027-01-01'});check(markers.length===0&&status.textContent==='0 reportes visibles','Sin coincidencias');
events.reset();check(markers.length===3,'Limpiar filtros');
const docEvents={},menuEvents={};let focused=false;
const inside={},menu={open:true,contains:x=>x===inside,querySelector:()=>({focus(){focused=true;}}),addEventListener:(n,f)=>{menuEvents[n]=f;}};
new Function('document',read('frontend/js/navigation.js'))({querySelectorAll:()=>[menu],addEventListener:(n,f)=>{docEvents[n]=f;}});
docEvents.click({target:inside});check(menu.open,'Clic dentro conserva menú');
docEvents.click({target:{}});check(!menu.open,'Clic fuera cierra menú');
menu.open=true;docEvents.keydown({key:'Escape'});check(!menu.open&&focused,'Escape cierra y recupera foco');
menu.open=true;menuEvents.focusout({relatedTarget:{}});check(!menu.open,'Salida de foco cierra menú');
function element(){return {hidden:false,textContent:'',attrs:{},dataset:{},classList:{toggle(){}},addEventListener(n,f){this[n]=f;},setAttribute(k,v){this.attrs[k]=v;}};}
const tabs=[element(),element()];tabs[0].dataset.tab='login';tabs[1].dataset.tab='register';
const nodes=Object.fromEntries(['login-form','register-form','form-title','form-subtitle'].map(x=>[x,element()]));
new Function('document',read('frontend/js/auth.js'))({querySelectorAll:()=>tabs,getElementById:x=>nodes[x],addEventListener:(n,f)=>f()});
tabs[1].click();check(nodes['login-form'].hidden&&!nodes['register-form'].hidden&&tabs[1].attrs['aria-selected']==='true','Pestaña Crear cuenta');
tabs[0].click();check(!nodes['login-form'].hidden&&nodes['register-form'].hidden&&tabs[0].attrs['aria-selected']==='true','Pestaña Iniciar sesión');
let submit,prevent=false,answer=false;
new Function('document','window',read('frontend/js/admin-actions.js'))({addEventListener:(n,f)=>{submit=f;}},{confirm:()=>answer});
const evt={target:{getAttribute:()=> '¿Aprobar?'},preventDefault(){prevent=true;}};
submit(evt);check(prevent,'Cancelar confirmación bloquea envío');
answer=true;prevent=false;submit(evt);check(!prevent,'Confirmación permite envío');
const nav=read('frontend/pages/shared/navigation.php');
check(nav.includes("'inicio' => ['Mapa', 'index.php']")&&nav.includes("'acerca' => ['Acerca de', 'acerca/acerca.php']")&&nav.includes("'legal' => ['Legal', 'legal/legal.php']")&&nav.includes("'equipo' => ['Equipo', 'equipo/equipo.php']"),'Navegación institucional común');
check(nav.includes("'perfil' => ['Mi perfil'")&&nav.includes("'mis-reportes' => ['Mis reportes'")&&nav.includes('Cerrar sesión'),'Opciones de cuenta');
check(read('frontend/pages/login/logout.php').includes("header('Location: ../index.php?logout=1');"),'Salida independiente de carpeta');
check(read('frontend/pages/index.php').includes('JSON_HEX_TAG'),'Datos de sesión codificados en script');
check(read('frontend/pages/login/login.php').includes("$activeTab === 'register' ? ' active'"),'Pestaña de registro conservada tras validación');
check(!read('frontend/pages/index.php').includes('href="#"'),'Sin enlaces sociales vacíos');
check(read('frontend/pages/acerca/acerca.php').includes('id="faq"'),'Preguntas frecuentes disponibles');
console.log('Frontend: '+ok+' correctas, '+fail+' fallidas.');
process.exitCode=fail?1:0;
