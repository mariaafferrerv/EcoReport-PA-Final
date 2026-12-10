// ===== EcoReport PA - Mapa con OpenStreetMap / Leaflet (versión 9) =====
console.log('EcoReport map.js v9 cargado');

// ----- Configuración -----
const ZOOM_MINIMO = 7;        // el mapa nunca se aleja más que esto (se ve todo Panamá)
const ZOOM_MAXIMO = 18;       // más cercano: nivel de calle/casa
const PASOS_ZOOM_OUT = 7;     // cuántas veces se puede alejar desde la vista inicial

// Rectángulo de respaldo (se usa si no existe frontend/data/panama.geojson)
const LIMITES_RESPALDO = L.latLngBounds([7.0, -83.1], [9.8, -77.1]);
const CENTRO_PANAMA = [8.5380, -80.7821];

let poligonosPanama=[];
let limitesCargados=false;
let limitesPanama = LIMITES_RESPALDO;

// ----- Crear el mapa -----
const mapa = L.map('mapa', {
    center: CENTRO_PANAMA,
    zoom: ZOOM_MINIMO,
    minZoom: ZOOM_MINIMO,
    maxZoom: ZOOM_MAXIMO,
    maxBounds: LIMITES_RESPALDO.pad(0.02),
    maxBoundsViscosity: 1.0
});

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    maxZoom: ZOOM_MAXIMO,
    maxNativeZoom: 19
}).addTo(mapa);

window.addEventListener('load', function () { mapa.invalidateSize(); });
window.addEventListener('resize', function () { mapa.invalidateSize(); });

// ----- Aviso en pantalla -----
let temporizadorAviso = null;
const Estado = L.Control.extend({
    options: { position: 'topright' },
    onAdd: function () {
        this.caja = L.DomUtil.create('div', 'estado-mapa');
        this.caja.style.display = 'none';
        return this.caja;
    },
    mostrar: function (texto, segundos) {
        clearTimeout(temporizadorAviso);
        this.caja.textContent = texto;
        this.caja.style.display = texto ? 'block' : 'none';
        if (texto && segundos) {
            const caja = this.caja;
            temporizadorAviso = setTimeout(function () { caja.style.display = 'none'; }, segundos * 1000);
        }
    }
});
const estado = new Estado();
mapa.addControl(estado);

// ----- ¿Un punto está dentro de Panamá? -----
function ecoRingContains(lat,lng,ring) {
    let inside=false;
    for(let i=0,j=ring.length-1;i<ring.length;j=i++) {
        const [xi,yi]=ring[i],[xj,yj]=ring[j];
        const cross=(lng-xi)*(yj-yi)-(lat-yi)*(xj-xi);
        if(Math.abs(cross)<1e-10 && lng>=Math.min(xi,xj)-1e-9 && lng<=Math.max(xi,xj)+1e-9 && lat>=Math.min(yi,yj)-1e-9 && lat<=Math.max(yi,yj)+1e-9) return true;
        if(((yi>lat)!==(yj>lat))&&lng<(xj-xi)*(lat-yi)/(yj-yi)+xi) inside=!inside;
    }
    return inside;
}
function ecoPolygonContains(lat,lng,polygons) {
    return polygons.some(p=>p.length&&ecoRingContains(lat,lng,p[0])&&!p.slice(1).some(r=>ecoRingContains(lat,lng,r)));
}
function estaEnPanama(latlng) {
    return limitesCargados&&ecoPolygonContains(latlng.lat,latlng.lng,poligonosPanama);
}
function cargarLimites() {
    return fetch('../data/panama.geojson').then(r=>{
        if(!r.ok) throw new Error('Contorno no disponible');
        return r.json();
    }).then(datos=>{
        const polygons=[];
        for(const feature of datos.features||[]) {
            const g=feature.geometry;
            if(g.type==='Polygon') polygons.push(g.coordinates);
            if(g.type==='MultiPolygon') polygons.push(...g.coordinates);
        }
        if(!polygons.length) throw new Error('Contorno inválido');
        const geo=L.geoJSON(datos,{style:{color:'#276642',weight:2,fillColor:'#65c58a',fillOpacity:0.035},interactive:false});
        limitesPanama=geo.getBounds();
        mapa.setMaxBounds(limitesPanama.pad(0.04));
        geo.addTo(mapa);
        poligonosPanama=polygons;
        limitesCargados=true;
    }).catch(err=>{
        console.warn(err.message);
        estado.mostrar('No se pudo cargar el contorno de Panamá. Recarga la página antes de crear reportes.');
    });
}

// ----- Ubicación actual -----
let marcadorUbicacion = null;
let circuloPrecision = null;
let ultimaPosicion = null; // { latlng, precision, origen }
let idSeguimiento = null;

// Zoom inicial según la precisión: casa/calle si es buena, zona si es aproximada
function zoomSegunPrecision(precision) {
    if (precision <= 50) return 17;
    if (precision <= 200) return 16;
    if (precision <= 1000) return 15;
    if (precision <= 5000) return 13;
    return 12;
}

// Centra el mapa y limita el zoom out a PASOS_ZOOM_OUT pasos desde esa vista
function centrarEn(latlng, precision) {
    const zoom = Math.min(ZOOM_MAXIMO, zoomSegunPrecision(precision));
    mapa.setView(latlng, zoom);
    mapa.setMinZoom(Math.max(ZOOM_MINIMO, zoom - PASOS_ZOOM_OUT));
}

function pintarUbicacion(latlng, precision) {
    if (circuloPrecision) mapa.removeLayer(circuloPrecision);
    if (marcadorUbicacion) mapa.removeLayer(marcadorUbicacion);

    circuloPrecision = null;

    marcadorUbicacion = L.marker(latlng, {
        title: 'Su ubicación actual',
        alt: 'Marcador de ubicación actual'
    }).addTo(mapa);

    marcadorUbicacion.bindPopup(
        '<div style="text-align:center;padding:4px 8px;">' +
            '<strong style="color:#dc2626;font-size:15px;">Usted está aquí</strong><br>' +
            '<span style="color:#64748b;font-size:12px;">Ubicación actual</span>' +
        '</div>'
    );
}
// Procesa una posición (del navegador o por internet)
function usarPosicion(latlng, precision, esPrimera, origen) {
    if (!estaEnPanama(latlng)) {
        estado.mostrar('Tu ubicación (' + latlng.lat.toFixed(4) + ', ' + latlng.lng.toFixed(4) +
            ') está fuera de Panamá, por eso el mapa se queda en Panamá.');
        return;
    }

    ultimaPosicion = { latlng: latlng, precision: precision, origen: origen };
    pintarUbicacion(latlng, precision);

    if (origen === 'internet') {
        estado.mostrar('Ubicación aproximada por tu conexión a internet (puede estar a varios km). ' +
            'Para mayor exactitud, permite la ubicación del navegador.');
    } else if (precision > 1000) {
        estado.mostrar('Ubicación aproximada (±' + (precision / 1000).toFixed(1) + ' km). ' +
            'Esta computadora no tiene GPS; en un teléfono será más exacta.');
    } else {
        estado.mostrar('Ubicación encontrada (±' + Math.round(precision) + ' m).', 6);
    }

    if (esPrimera) centrarEn(latlng, precision);
}

// Respaldo: ubicación aproximada según la conexión a internet (sin clave)
function ubicarPorInternet(motivo) {
    console.warn('Usando ubicación por internet. Motivo:', motivo);
    const servicios = [
        { url: 'https://ipwho.is/', leer: function (d) { return d.success === false ? null : [d.latitude, d.longitude]; } },
        { url: 'https://ipapi.co/json/', leer: function (d) { return d.error ? null : [d.latitude, d.longitude]; } }
    ];

    function probar(i) {
        if (i >= servicios.length) {
            estado.mostrar(motivo + ' No se pudo obtener ninguna ubicación; usa el mapa de Panamá.');
            return;
        }
        fetch(servicios[i].url)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                const c = servicios[i].leer(d);
                if (!c || c[0] == null || c[1] == null) throw new Error('Respuesta sin coordenadas');
                usarPosicion(L.latLng(c[0], c[1]), 5000, true, 'internet');
            })
            .catch(function () { probar(i + 1); });
    }
    probar(0);
}

function iniciarSeguimiento() {
    if (idSeguimiento !== null) return;

    idSeguimiento = navigator.geolocation.watchPosition(
        function (pos) {
            usarPosicion(
                L.latLng(pos.coords.latitude, pos.coords.longitude),
                pos.coords.accuracy,
                false,
                'navegador'
            );
        },
        function (err) {
            console.warn('Seguimiento:', err.code, err.message);
        },
        { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 }
    );
}

function ubicarUsuario() {
    // Si ya hay una ubicación del navegador, el botón vuelve a centrarla.
    // Si solo hay una aproximación por IP, vuelve a solicitar la ubicación.
    if (ultimaPosicion && ultimaPosicion.origen === 'navegador') {
        centrarEn(ultimaPosicion.latlng, ultimaPosicion.precision);
        return;
    }

    if (!window.isSecureContext) {
        ubicarPorInternet(
            'La ubicación exacta solo funciona en HTTPS o en localhost (ahora: ' +
            location.origin + ').'
        );
        return;
    }

    if (!('geolocation' in navigator)) {
        ubicarPorInternet('Tu navegador no permite obtener la ubicación.');
        return;
    }

    estado.mostrar('Solicitando ubicación precisa al navegador… Permite el acceso si aparece el aviso.');

    navigator.geolocation.getCurrentPosition(
        function (pos) {
            usarPosicion(
                L.latLng(pos.coords.latitude, pos.coords.longitude),
                pos.coords.accuracy,
                true,
                'navegador'
            );
            iniciarSeguimiento();
        },
        function (err) {
            const motivos = {
                1: 'Permiso de ubicación denegado (actívalo con el candado junto a la dirección).',
                2: 'El navegador no pudo determinar tu ubicación (revisa que la ubicación de Windows esté activada).',
                3: 'Se agotó el tiempo buscando tu ubicación.'
            };

            ubicarPorInternet(motivos[err.code] || 'No se pudo obtener tu ubicación.');
        },
        { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 }
    );
}

// Botón "Mi ubicación"
const BotonUbicacion = L.Control.extend({
    options: { position: 'topleft' },
    onAdd: function () {
        const boton = L.DomUtil.create('button', 'boton-ubicacion');
        boton.type = 'button';
        boton.title = 'Ir a mi ubicación';
        boton.setAttribute('aria-label', 'Ir a mi ubicación');
        boton.textContent = '◎';
        L.DomEvent.disableClickPropagation(boton);
        L.DomEvent.on(boton, 'click', ubicarUsuario);
        return boton;
    }
});
mapa.addControl(new BotonUbicacion());


// ----- Reportes ciudadanos: ubicación elegida, envío pendiente y reportes aprobados -----
const reporteConfig = window.ECOREPORT_CONFIG || {};
let puntoReporteSeleccionado = null;
let marcadorPuntoReporte = null;
let botonReportar = null;
let capaReportesAprobados = L.layerGroup().addTo(mapa);

function escaparHTML(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, function (c) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
}

function abrirModalReporte(tipo) {
    let modal = document.getElementById('eco-report-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'eco-report-modal';
        modal.className = 'report-modal';
        modal.innerHTML = '<section class="report-dialog" role="dialog" aria-modal="true" aria-labelledby="report-modal-title"><button type="button" class="report-close" aria-label="Cerrar">×</button><div id="report-modal-content"></div></section>';
        document.body.appendChild(modal);
        modal.addEventListener('click', function (event) {
            if (event.target === modal || event.target.closest('.report-close')) modal.classList.remove('is-open');
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') modal.classList.remove('is-open');
        });
    }
    const content = modal.querySelector('#report-modal-content');
    if (tipo === 'login') {
        content.innerHTML = '<h2 id="report-modal-title">Inicia sesión para reportar</h2><p>Para enviar un reporte ambiental, primero debes iniciar sesión o crear una cuenta.</p><div class="report-auth-actions"><a class="report-login-link" href="login/login.php">Iniciar sesión</a><a class="report-register-link" href="login/login.php">Crear cuenta</a><button type="button" class="report-cancel" data-close>Ahora no</button></div>';
    } else {
        const lat = puntoReporteSeleccionado.lat.toFixed(6);
        const lng = puntoReporteSeleccionado.lng.toFixed(6);
        content.innerHTML = '<h2 id="report-modal-title">Crear reporte ambiental</h2><p>El reporte se enviará a revisión. Solo aparecerá en el mapa cuando un administrador lo apruebe.</p>' +
            '<form action="reports/crear.php" method="post" enctype="multipart/form-data">' +
            '<input type="hidden" name="csrf_token" value="' + escaparHTML(reporteConfig.csrfToken) + '">' +
            '<input type="hidden" name="lat" value="' + lat + '"><input type="hidden" name="lng" value="' + lng + '">' +
            '<label for="report-categoria">Tipo de contaminación</label><select id="report-categoria" name="categoria" required><option value="">Selecciona una categoría</option><option value="basura">Basura</option><option value="aire">Aire</option><option value="agua">Agua</option><option value="otra">Otra</option></select>' +
            '<label for="report-descripcion">Describe lo ocurrido</label><textarea id="report-descripcion" name="descripcion" maxlength="5000" required placeholder="Describe el problema ambiental..."></textarea>' +
            '<label for="report-foto">Foto del suceso</label><input id="report-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>' +
            '<p class="report-coords">Ubicación seleccionada: ' + lat + ', ' + lng + '</p>' +
            '<div class="report-actions"><button type="button" class="report-cancel" data-close>Cancelar</button><button class="report-send" type="submit">Enviar reporte</button></div></form>';
    }
    content.querySelectorAll('[data-close]').forEach(function (el) { el.addEventListener('click', function () { modal.classList.remove('is-open'); }); });
    modal.classList.add('is-open');
}

let reportesPublicados = [];
let filtrosActivos = {categoria:'', desde:'', hasta:''};
const filtroForm = document.getElementById('map-filters');
const filtroStatus = document.getElementById('map-filter-status');

function coincideFiltro(reporte, filtros) {
    const fecha = String(reporte.fecha || '').slice(0, 10);
    return (!filtros.categoria || reporte.categoria === filtros.categoria)
        && (!filtros.desde || fecha >= filtros.desde)
        && (!filtros.hasta || fecha <= filtros.hasta);
}

function pintarReportesFiltrados() {
    capaReportesAprobados.clearLayers();
    let count = 0;
    reportesPublicados.filter(r => coincideFiltro(r, filtrosActivos)).forEach(function (r) {
        const lat = Number(r.lat), lng = Number(r.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        const latlng = L.latLng(lat, lng);
        if (limitesCargados && !estaEnPanama(latlng)) return;
        const categoria = ['basura','aire','agua','otra'].includes(r.categoria) ? r.categoria : 'otra';
        const icon = L.divIcon({className:'report-location-icon',html:'<div class="report-marker report-' + categoria + '"></div>',iconSize:[30,30],iconAnchor:[15,15]});
        const marker = L.marker(latlng,{icon:icon,title:'Reporte aprobado: '+categoria});
        const fotoUrl = 'reports/foto.php?id=' + encodeURIComponent(r.id);
        const popup = '<div class="reporte-popup"><strong>' + escaparHTML(categoria.toUpperCase()) + '</strong><p>' + escaparHTML(r.descripcion) + '</p><p>' + escaparHTML(r.fecha) + '</p><img src="' + escaparHTML(fotoUrl) + '" alt="Foto del reporte" style="max-width:220px;max-height:150px;border-radius:8px"></div>';
        marker.bindPopup(popup).addTo(capaReportesAprobados);
        count++;
    });
    if (filtroStatus) filtroStatus.textContent = count === 1 ? '1 reporte visible' : count + ' reportes visibles';
}

if (filtroForm) {
    filtroForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const data = new FormData(filtroForm);
        const next = {categoria:String(data.get('categoria') || ''), desde:String(data.get('desde') || ''), hasta:String(data.get('hasta') || '')};
        if (next.desde && next.hasta && next.desde > next.hasta) {
            if (filtroStatus) filtroStatus.textContent = 'La fecha inicial no puede superar la fecha final.';
            return;
        }
        filtrosActivos = next;
        pintarReportesFiltrados();
    });
    filtroForm.addEventListener('reset', function () {
        filtrosActivos = {categoria:'', desde:'', hasta:''};
        pintarReportesFiltrados();
    });
}

function cargarReportesAprobados() {
    fetch('reports/api.php', {headers:{'Accept':'application/json'}, cache:'no-store'})
        .then(function (r) { if (!r.ok) throw new Error('No se pudieron cargar los reportes'); return r.json(); })
        .then(function (reportes) {
            if (!Array.isArray(reportes)) throw new Error('Respuesta de reportes no válida');
            reportesPublicados = reportes;
            pintarReportesFiltrados();
        })
        .catch(function (err) {
            if (filtroStatus) filtroStatus.textContent = 'No se pudieron actualizar los reportes.';
            console.warn(err.message);
        });
}

const estadoSeleccion = document.getElementById('map-selection-status');
botonReportar = document.getElementById('map-report-action');
if (botonReportar) {
    botonReportar.addEventListener('click', function () {
        if (!puntoReporteSeleccionado) {
            const mensaje = 'Primero selecciona una ubicación en el mapa.';
            estado.mostrar(mensaje, 5);
            if (estadoSeleccion) estadoSeleccion.textContent = mensaje;
            mapa.getContainer().focus({preventScroll: true});
            mapa.getContainer().scrollIntoView({block: 'nearest', behavior: 'auto'});
            return;
        }
        if (!reporteConfig.loggedIn) { abrirModalReporte('login'); return; }
        if (reporteConfig.role !== 'usuario') {
            estado.mostrar('Los reportes ciudadanos se envían desde una cuenta de usuario.', 6);
            return;
        }
        abrirModalReporte('form');
    });
}

mapa.on('click',function(event){
    if (reporteConfig.role === 'admin') return;
    const ll=event.latlng;
    if (!limitesCargados) { estado.mostrar('El contorno no está disponible. Recarga el mapa.',5); return; }
    if (!estaEnPanama(ll)) { estado.mostrar('Selecciona un punto dentro del territorio terrestre de Panamá.',5); return; }
    puntoReporteSeleccionado=ll;
    if (marcadorPuntoReporte) mapa.removeLayer(marcadorPuntoReporte);
    marcadorPuntoReporte=L.circleMarker(ll,{radius:8,color:'#fff',weight:2,fillColor:'#f4a62a',fillOpacity:1}).addTo(mapa);
    marcadorPuntoReporte.bindPopup('Ubicación del reporte').openPopup();
    if (estadoSeleccion) {
        estadoSeleccion.textContent = 'Ubicación seleccionada: ' + ll.lat.toFixed(5) + ', ' + ll.lng.toFixed(5);
        estadoSeleccion.classList.add('is-selected');
    }
    estado.mostrar(botonReportar ? 'Ubicación seleccionada. Pulsa “Crear reporte” para continuar.' : 'Ubicación seleccionada.', 5);
});

if (reporteConfig.flash && reporteConfig.flash.mensaje) {
    const toast=document.createElement('div');
    toast.className='report-toast '+(reporteConfig.flash.tipo==='error'?'error':'ok');
    toast.textContent=reporteConfig.flash.mensaje;
    document.body.appendChild(toast);
    setTimeout(function(){toast.remove();},6500);
}

cargarReportesAprobados();
setInterval(cargarReportesAprobados,60000);
// ----- Arranque: primero los límites, luego la ubicación -----
cargarLimites().then(function () {
    pintarReportesFiltrados();
    // Una ubicación explícita desde Mis reportes o administración prevalece sobre la geolocalización.
    const params = new URLSearchParams(window.location.search);
    if (!params.has('lat') || !params.has('lng')) {
        if (reporteConfig.role !== 'admin') ubicarUsuario();
        return;
    }
    const lat = Number(params.get('lat'));
    const lng = Number(params.get('lng'));
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
    const punto = L.latLng(lat, lng);
    if (!limitesPanama.contains(punto)) return;
    mapa.setView(punto, 16);
    L.circleMarker(punto, {radius: 10, color: '#193a4b', weight: 3, fillColor: '#f4d35e', fillOpacity: 1})
        .addTo(mapa).bindPopup('Ubicación del reporte consultado').openPopup();
});