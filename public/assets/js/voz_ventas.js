(function (global) {
    const UNIDADES = {
        cero: 0, un: 1, uno: 1, una: 1, dos: 2, tres: 3, cuatro: 4, cinco: 5, seis: 6, siete: 7, ocho: 8, nueve: 9,
        diez: 10, once: 11, doce: 12, trece: 13, catorce: 14, quince: 15, dieciseis: 16, diecisiete: 17,
        dieciocho: 18, diecinueve: 19, veinte: 20, veintiuno: 21, veintiun: 21, veintidos: 22, veintitres: 23,
        veinticuatro: 24, veinticinco: 25, veintiseis: 26, veintisiete: 27, veintiocho: 28, veintinueve: 29
    };
    const DECENAS = { treinta: 30, cuarenta: 40, cincuenta: 50, sesenta: 60, setenta: 70, ochenta: 80, noventa: 90 };
    const CENTENAS = {
        cien: 100, ciento: 100, doscientos: 200, trescientos: 300, cuatrocientos: 400, quinientos: 500,
        seiscientos: 600, setecientos: 700, ochocientos: 800, novecientos: 900
    };
    const RUIDO = new Set(['kilo', 'kilos', 'kilogramo', 'kilogramos', 'kg', 'kgs', 'de', 'del', 'la', 'el', 'los', 'las', 'y', 'con', 'vender', 'vendo', 'venta', 'agrega', 'agregar', 'anota', 'anotar']);

    const normalizar = t => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9.,\s]/g, ' ').replace(/\s+/g, ' ').trim();
    const escapar = t => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    function palabrasANumero(tokens) {
        let total = 0, actual = 0, hay = false, i = 0;
        for (; i < tokens.length; i++) {
            const t = tokens[i];
            if (t in UNIDADES) { actual += UNIDADES[t]; hay = true; }
            else if (t in DECENAS) { actual += DECENAS[t]; hay = true; }
            else if (t in CENTENAS) { actual += CENTENAS[t]; hay = true; }
            else if (t === 'mil') { total += (actual || 1) * 1000; actual = 0; hay = true; }
            else if (t === 'medio' || t === 'media') { actual += 0.5; hay = true; }
            else if (t === 'cuarto') { actual += 0.25; hay = true; }
            else if (t === 'punto' || t === 'coma') {
                const frac = tokens.slice(i + 1).map(x => (x in UNIDADES ? UNIDADES[x] : /^\d$/.test(x) ? x : null)).filter(x => x !== null && x < 10);
                if (frac.length) actual += parseFloat('0.' + frac.join(''));
                break;
            }
        }
        return hay ? total + actual : null;
    }

    function extraerNumero(segmento) {
        const digitos = segmento.match(/\d+(?:[.,]\d+)?/);
        if (digitos) {
            const base = parseFloat(digitos[0].replace(',', '.'));
            return /\bmedio\b/.test(segmento) ? base + 0.5 : base;
        }
        const tokens = segmento.split(' ').filter(t => t && !RUIDO.has(t) || t === 'y' || t === 'con');
        const limpios = tokens.filter(t => t !== 'y' && t !== 'con' || tokens.includes('punto'));
        return palabrasANumero(limpios.length ? limpios : tokens.filter(t => t !== 'y'));
    }

    const ALIAS = {
        'pet': ['pet', 'pets', 'pete', 'peti', 'pe e te', 'p e t', 'pe et', 'botella', 'botellas', 'botella de plastico'],
        'hdpe': ['hdpe', 'hdp', 'hache de pe e', 'ache de pe e', 'h d p e', 'envase', 'envases', 'bote', 'botes'],
        'pvc': ['pvc', 'pe ve ce', 'p v c', 'tubo', 'tubos', 'tuberia'],
        'aluminio': ['lata', 'latas'],
        'cobre': ['cable', 'cables', 'alambre'],
        'fierro': ['acero', 'hierro', 'chatarra'],
        'acero': ['fierro', 'hierro'],
        'carton': ['corrugado', 'caja', 'cajas'],
        'papel periodico': ['periodico', 'periodicos', 'diario'],
        'papel bond': ['bond', 'hojas'],
        'archivo': ['documento', 'documentos'],
        'electronicos': ['electronico', 'ewaste', 'e waste', 'basura electronica'],
        'baterias': ['bateria', 'pila', 'pilas']
    };

    function nombresDe(m) {
        const crudo = m.nombre || '';
        const base = crudo.replace(/\(.*?\)/g, ' ');
        const parentesis = (crudo.match(/\(([^)]*)\)/g) || []).map(x => x.slice(1, -1));
        const lista = [crudo, base].concat(base.split('/'), parentesis, m.alias || []);
        const nombres = new Set();
        lista.map(normalizar).filter(Boolean).forEach(n => {
            nombres.add(n);
            (ALIAS[n] || []).forEach(a => nombres.add(a));
        });
        return Array.from(nombres);
    }

    function interpretar(texto, materiales) {
        const norm = normalizar(texto);
        let coincidencias = [];
        materiales.forEach(m => {
            nombresDe(m).forEach(nombre => {
                const re = new RegExp('\\b' + escapar(nombre) + '(?:s|es)?\\b', 'g');
                let r;
                while ((r = re.exec(norm)) !== null) {
                    coincidencias.push({ material: m, inicio: r.index, fin: r.index + r[0].length });
                }
            });
        });
        coincidencias.sort((a, b) => a.inicio - b.inicio || b.fin - a.fin);
        const sinSolape = [];
        coincidencias.forEach(c => {
            const ult = sinSolape[sinSolape.length - 1];
            if (!ult || c.inicio >= ult.fin) { sinSolape.push(Object.assign({}, c)); return; }
        });
        const unicas = [];
        sinSolape.forEach(c => {
            const ult = unicas[unicas.length - 1];
            if (ult && ult.material.id === c.material.id && extraerNumero(norm.slice(ult.fin, c.inicio)) === null) ult.fin = c.fin;
            else unicas.push(c);
        });

        const items = [], sinInterpretar = [];
        unicas.forEach((c, i) => {
            const previo = i ? unicas[i - 1].fin : 0;
            const siguiente = i + 1 < unicas.length ? unicas[i + 1].inicio : norm.length;
            let kilos = extraerNumero(norm.slice(previo, c.inicio));
            if (kilos === null) kilos = extraerNumero(norm.slice(c.fin, siguiente));
            if (kilos === null || kilos <= 0) sinInterpretar.push(c.material.nombre);
            else items.push({ id: c.material.id, nombre: c.material.nombre, kilos: Math.round(kilos * 100) / 100 });
        });
        return { items, sinInterpretar, texto };
    }

    function materialesDesdeSelect(select) {
        return Array.from(select.options).filter(o => o.value).map(o => ({ id: o.value, nombre: o.textContent.trim() }));
    }

    function iniciar(config) {
        const SR = global.SpeechRecognition || global.webkitSpeechRecognition;
        if (!SR) { config.alError && config.alError('Reconocimiento de voz no disponible. Use Chrome, Edge o Safari.'); return null; }
        const rec = new SR();
        rec.lang = 'es-MX';
        rec.interimResults = true;
        rec.continuous = false;
        rec.maxAlternatives = 1;
        let final = '';
        rec.onstart = () => config.alEstado && config.alEstado('escuchando');
        rec.onresult = e => {
            let parcial = '';
            for (let i = e.resultIndex; i < e.results.length; i++) {
                if (e.results[i].isFinal) final += e.results[i][0].transcript + ' ';
                else parcial += e.results[i][0].transcript;
            }
            config.alTranscripcion && config.alTranscripcion((final + parcial).trim());
        };
        rec.onerror = e => config.alError && config.alError(e.error === 'not-allowed' ? 'Permiso de micrófono denegado.' : 'Error de voz: ' + e.error);
        rec.onend = () => {
            config.alEstado && config.alEstado('inactivo');
            if (final.trim()) config.alResultado(interpretar(final, typeof config.materiales === 'function' ? config.materiales() : config.materiales));
            final = '';
        };
        rec.start();
        return rec;
    }

    global.VozVentas = { iniciar, interpretar, materialesDesdeSelect };
    if (typeof module !== 'undefined') module.exports = global.VozVentas;
})(typeof window !== 'undefined' ? window : globalThis);
