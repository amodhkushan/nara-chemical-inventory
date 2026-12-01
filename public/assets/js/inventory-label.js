/**
 * Chemical code labels: a Code 128 barcode (code set B, so every character of NARA/ACL/ACT/01 is encodable) drawn as SVG
 * plus the printable label markup. A handheld scanner "types" the code, so scanning a label into the
 * Chemical Code box on the usage form selects the chemical and batch.
 *
 *   InvLabel.barcodeSvg('NARA/ACL/ACT/01')  -> '<svg ...>'
 *   InvLabel.labelHtml({code, chemical, lot, supplier, received, expiry, pack, institution})
 */
window.InvLabel = (function () {
    // Code 128 bar/space widths for symbols 0..106 (106 = stop, 7 elements)
    const PATTERNS = [
        '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222',
        '123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321',
        '232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121',
        '313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224',
        '111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
        '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113',
        '114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'
    ];
    const START_B = 104, STOP = 106;

    /** Symbol values for the text (throws on characters outside ASCII 32..126). */
    function encode(text) {
        const values = [START_B];
        let sum = START_B;
        for (let i = 0; i < text.length; i++) {
            const c = text.charCodeAt(i);
            if (c < 32 || c > 126) throw new Error('Character not supported in the barcode: ' + text[i]);
            const v = c - 32;
            values.push(v);
            sum += v * (i + 1);
        }
        values.push(sum % 103, STOP);
        return values;
    }

    /** '1' = bar module, '0' = space module */
    function modules(text) {
        let bits = '';
        encode(text).forEach((v) => {
            const p = PATTERNS[v];
            for (let i = 0; i < p.length; i++) bits += (i % 2 === 0 ? '1' : '0').repeat(Number(p[i]));
        });
        return bits;
    }

    function barcodeSvg(text, opts) {
        const o = Object.assign({ module: 1.6, height: 40, quiet: 10 }, opts || {});
        const bits = modules(text);
        const width = (bits.length + o.quiet * 2) * o.module;
        let bars = '';
        for (let i = 0; i < bits.length;) {
            if (bits[i] === '1') {
                let j = i;
                while (j < bits.length && bits[j] === '1') j++;
                bars += `<rect x="${((i + o.quiet) * o.module).toFixed(2)}" y="0" width="${((j - i) * o.module).toFixed(2)}" height="${o.height}"/>`;
                i = j;
            } else i++;
        }
        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${width.toFixed(2)} ${o.height}" width="100%" preserveAspectRatio="none" ` +
               `role="img" aria-label="Barcode ${window.escapeHtml(text)}" fill="#000">${bars}</svg>`;
    }

    function labelHtml(d) {
        const e = window.escapeHtml;
        return `
        <div class="co-label">
            <div class="co-label-head"><span>${e(d.institution || '')} · Chemistry Laboratory</span><span>${e(d.received || '')}</span></div>
            <div class="co-label-code">${e(d.code)}</div>
            <div class="co-label-bar">${barcodeSvg(d.code)}</div>
            <div class="co-label-name">${e(d.chemical)}</div>
            <div class="co-label-meta">
                <span><b>Lot</b> ${e(d.lot)}</span>
                <span><b>Pack</b> ${e(d.pack || '')}</span>
                <span><b>Exp</b> ${e(d.expiry || '—')}</span>
                <span class="co-label-wide"><b>Supplier</b> ${e(d.supplier || '—')}</span>
            </div>
        </div>`;
    }

    return { encode, modules, barcodeSvg, labelHtml };
})();
