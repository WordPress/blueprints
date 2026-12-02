(() => {
  'use strict';

  function parseCatalog(text, rowLimit = 500) {
    if (text.includes('\0')) throw new Error('Export a UTF-8 CSV. This file contains a NUL character.');
    text = text.replace(/^\uFEFF/, '');
    const rows = [];
    let row = [], field = '', quoted = false, closed = false;
    let cells = 0;
    function recordName() {
      return rows.length ? 'data record ' + rows.length : 'the header';
    }
    function finishField() {
      row.push(field);
      field = '';
      closed = false;
      cells++;
      if (row.length > 128 || cells > 500000) throw new Error('Use an export with up to 128 columns and 500,000 cells.');
    }
    function finishRow() {
      finishField();
      if (rows.length && row.length !== rows[0].length) {
        throw new Error('Data record ' + rows.length + ' has a different number of columns from its header.');
      }
      rows.push(row);
      row = [];
      if (rows.length > rowLimit + 1) throw new Error('Use a sample of up to ' + rowLimit.toLocaleString('en-US') + ' data records.');
    }
    for (let i = 0; i < text.length; i++) {
      const c = text[i];
      if (quoted) {
        if (c !== '"') field += c;
        else if (text[i + 1] === '"') { field += '"'; i++; }
        else { quoted = false; closed = true; }
      } else if (c === ',') finishField();
      else if (c === '\r' || c === '\n') {
        if (row.length || field.length || closed) finishRow();
        if (c === '\r' && text[i + 1] === '\n') i++;
      } else if (c === '"' && field === '' && !closed) quoted = true;
      else if (c === '"' || closed) throw new Error('Unexpected quotation mark or text after a quoted field in ' + recordName() + '.');
      else field += c;
    }
    if (quoted) throw new Error('Incomplete quoted field in ' + recordName() + '.');
    if (row.length || field.length || closed) finishRow();
    const headers = rows.shift();
    if (!headers || !rows.length) throw new Error('Include a header and at least one data record.');
    if (headers.some(h => !h.trim()) || new Set(headers.map(h => h.trim())).size !== headers.length) {
      throw new Error('Give each column a distinct, nonblank heading.');
    }
    return {headers, rows};
  }

  function gtinIssue(value) {
    if (!value.trim()) return 'Missing GTIN';
    if (!/^(?:\d{8}|\d{12}|\d{13}|\d{14})$/.test(value)) return 'GTIN length or characters';
    let sum = 0, weight = 3;
    for (let i = value.length - 2; i >= 0; i--) {
      sum += Number(value[i]) * weight;
      weight = 4 - weight;
    }
    if (Number(value.at(-1)) !== (10 - sum % 10) % 10) return 'GTIN check digit';
    if (/^0+$/.test(value)) return 'All-zero GTIN';
    return '';
  }

  function checkCatalog(data, skuColumn, gtinColumn = -1) {
    const {headers, rows} = data;
    const validColumn = index => Number.isInteger(index) && index >= 0 && index < headers.length;
    if (!validColumn(skuColumn) || (gtinColumn !== -1 && !validColumn(gtinColumn)) || gtinColumn === skuColumn) {
      throw new Error('Choose a SKU column and, optionally, a different GTIN column.');
    }
    const frequency = new Map();
    for (const row of rows) {
      const sku = row[skuColumn];
      if (sku.trim()) frequency.set(sku, (frequency.get(sku) || 0) + 1);
    }
    const flags = [];
    let missingSku = 0, repeatedSku = 0, gtinRows = 0;
    rows.forEach((row, index) => {
      const reasons = [];
      const sku = row[skuColumn];
      if (!sku.trim()) { missingSku++; reasons.push('Missing SKU'); }
      else if (frequency.get(sku) > 1) { repeatedSku++; reasons.push('Repeated exact SKU'); }
      if (gtinColumn !== -1) {
        const issue = gtinIssue(row[gtinColumn]);
        if (issue) { gtinRows++; reasons.push(issue); }
      }
      if (reasons.length) flags.push({record: index + 1, reasons});
    });
    return {total: rows.length, flagged: flags.length, missingSku, repeatedSku, gtinRows: gtinColumn === -1 ? null : gtinRows, flags};
  }

  const fieldNames = {
    sku: ['sku', 'seller sku', 'item number', 'stock keeping unit', 'item id', 'variant sku'],
    gtin: ['gtin', 'upc', 'ean', 'barcode', 'variant barcode'],
    uom: ['uom', 'unit of measure', 'selling unit', 'meta: selling unit'],
    spec: ['spec url', 'spec sheet url', 'datasheet url', 'specification url'],
    card: ['card mpn', 'card model', 'related card mpn'],
    target: ['destination mpn', 'destination model', 'target mpn']
  };
  const checkLabels = {
    sku: 'Missing and repeated SKUs', gtin: 'GTIN format and check digit',
    uom: 'Missing selling unit', spec: 'Missing or malformed specification links',
    pair: 'Card and destination part-number comparison'
  };
  const advice = {
    'Missing SKU': 'Find the selling identifier in your item master.',
    'Repeated exact SKU': 'Check whether these rows describe different packs or variants.',
    'Missing selling unit': 'Confirm the sellable unit against the source record.',
    'Missing specification link': 'Add the approved manufacturer document link.',
    'Malformed specification link': 'Check that the export contains a complete HTTP or HTTPS address.',
    'Card and destination MPNs differ': 'Compare both part numbers against the intended linked item.',
    'Incomplete card comparison': 'Supply both part numbers for this related-item relationship.'
  };
  const ambiguousColumn = -2;
  function column(headers, key) {
    const normal = s => s.trim().toLowerCase().replace(/[_-]+/g, ' ').replace(/\s+/g, ' ');
    let match = -1;
    for (const [index, heading] of headers.entries()) {
      if (!fieldNames[key].includes(normal(heading))) continue;
      if (match >= 0) return ambiguousColumn;
      match = index;
    }
    return match;
  }
  function usableSpec(value) {
    if (!/^https?:\/\/[^/\\?#\s]+/i.test(value) || /[\s\\]/.test(value)) return false;
    try { return Boolean(new URL(value).hostname); } catch { return false; }
  }
  function diagnose(data, sku, mapping) {
    if (sku === ambiguousColumn) throw new Error('More than one column matches the selling SKU. Choose the SKU column to check.');
    const cols = {};
    const used = new Map([[sku, 'SKU']]);
    const fieldLabels = { gtin: 'GTIN', uom: 'Selling unit', spec: 'Specification link',
      card: 'Related-card part number', target: 'Destination part number' };
    for (const key of Object.keys(fieldNames)) {
      if (key === 'sku') continue;
      let index = mapping ? mapping[key] : column(data.headers, key);
      if (index === undefined || (!mapping && index === sku)) index = -1;
      if (index === ambiguousColumn) {
        throw new Error('More than one column matches ' + fieldNames[key][0] + '. Choose the intended column or “Skip this field”.');
      }
      if (!Number.isInteger(index) || index < -1 || index >= data.headers.length) {
        throw new Error('Choose a column from this file for each field.');
      }
      if (index >= 0) {
        if (used.has(index)) {
          throw new Error(fieldLabels[key] + ' uses the same CSV column as ' + used.get(index) +
            '. Choose a different column for ' + fieldLabels[key] + ' or select “Skip this field”.');
        }
        used.set(index, fieldLabels[key]);
      }
      cols[key] = index;
    }
    const base = checkCatalog(data, sku, cols.gtin);
    const reasons = new Map(base.flags.map(f => [f.record, [...f.reasons]]));
    const checks = ['sku'];
    for (const key of ['gtin', 'uom', 'spec']) if (cols[key] >= 0) checks.push(key);
    const checkPair = cols.card >= 0 && cols.target >= 0;
    if (checkPair) checks.push('pair');
    data.rows.forEach((row, index) => {
      const flags = reasons.get(index + 1) || [];
      if (cols.uom >= 0 && !row[cols.uom].trim()) flags.push('Missing selling unit');
      if (cols.spec >= 0) {
        const spec = row[cols.spec].trim();
        if (!spec) flags.push('Missing specification link');
        else if (!usableSpec(spec)) flags.push('Malformed specification link');
      }
      if (checkPair) {
        const a = row[cols.card].trim(), b = row[cols.target].trim();
        if (Boolean(a) !== Boolean(b)) flags.push('Incomplete card comparison');
        if (a && b && a !== b) flags.push('Card and destination MPNs differ');
      }
      if (flags.length) reasons.set(index + 1, flags);
    });
    const items = [...reasons].sort(([a], [b]) => a - b).flatMap(([record, flags]) =>
      flags.map(reason => ({record, reason, action: advice[reason] || 'Verify the barcode against the manufacturer record for this pack.'})));
    return {rows: base.total, flagged: reasons.size, items, checks};
  }
  function summary(r) {
    const count = (n, name) => n + ' ' + name + (n === 1 ? '' : 's');
    return r.flagged + ' of ' + count(r.rows, 'row') + ' flagged. ' + count(r.items.length, 'finding') +
      ' across ' + count(r.checks.length, 'check') + '.';
  }
  function formatReport(r, fictional = false) {
    const skipped = Object.keys(checkLabels).filter(key => !r.checks.includes(key));
    const title = fictional ? 'Catalog CSV Review | Fictional example' : 'Catalog CSV Review';
    return [title, summary(r),
      'Checked: ' + r.checks.map(key => checkLabels[key]).join('; '),
      'Skipped: ' + (skipped.map(key => checkLabels[key]).join('; ') || 'none'),
      'Record 1 is the first data row. Verify findings against your approved source before publishing.',
      'This screen checks supplied fields only. Link availability and manufacturer documents require separate verification.', '',
      ...(r.items.length ? r.items.map(x => 'Record ' + x.record + ' | ' + x.reason + ' | ' + x.action) : ['No flags under the checks listed above.'])
    ].join('\r\n') + '\r\n';
  }
  function formatReviewCsv(result, data, sku, mapping) {
    const columnsByReason = {
      'Missing SKU': [sku], 'Repeated exact SKU': [sku],
      'Missing selling unit': [mapping.uom],
      'Missing specification link': [mapping.spec], 'Malformed specification link': [mapping.spec],
      'Card and destination MPNs differ': [mapping.card, mapping.target],
      'Incomplete card comparison': [mapping.card, mapping.target]
    };
    const lines = [['Source record', 'Selling SKU', 'Finding', 'Source column', 'Source value',
      'Comparison column', 'Comparison value', 'Suggested check', 'Reviewer', 'Decision', 'Approved value']];
    for (const finding of result.items) {
      const row = data.rows[finding.record - 1];
      const [first, second] = columnsByReason[finding.reason] || [mapping.gtin];
      lines.push([finding.record, row[sku], finding.reason, data.headers[first], row[first],
        second === undefined ? '' : data.headers[second], second === undefined ? '' : row[second],
        finding.action, '', '', '']);
    }
    function spreadsheetCell(value) {
      let text = String(value);
      if (/^[\s\u0000-\u001f]*[=+@\-＝＋＠－]|^[\t\r\n]/u.test(text)) text = "'" + text;
      return '"' + text.replaceAll('"', '""') + '"';
    }
    return lines.map(row => row.map(spreadsheetCell).join(',')).join('\r\n') + '\r\n';
  }
  function startCatalogReview() {
    const el = id => document.getElementById('ccr-' + id);
    const input = el('sample-file'), select = el('sample-sku'), status = el('sample-status');
    const optional = Object.fromEntries(Object.keys(fieldNames).filter(key => key !== 'sku')
      .map(key => [key, el('sample-' + key)]));
    let data = null, result = null, revision = 0, isExample = false;
    function reset() {
      revision++;
      isExample = false;
      data = null;
      result = null;
      status.textContent = '';
      select.replaceChildren();
      for (const field of Object.values(optional)) field.replaceChildren();
      el('optional-mapping').open = false;
      el('column-mapping').hidden = true;
      el('sample-results').hidden = true;
      el('findings').replaceChildren();

    }
    function render() {
      el('sample-results').hidden = true;

      result = null;
      if (!data || select.value === '') {
        status.textContent = 'Choose the column that contains your selling SKU.';
        return;
      }
      const mapping = Object.fromEntries(Object.entries(optional).map(([key, field]) => [key, Number(field.value)]));
      try {
        result = diagnose(data, Number(select.value), mapping);
      } catch (error) {
        el('optional-mapping').open = true;
        status.textContent = error.message;
        return;
      }
      status.textContent = isExample ? 'Fictional example loaded.' : 'Report ready.';
      el('report-heading').textContent = isExample ? 'Fictional example report' : 'Catalog report';
      el('finding-count').textContent = summary(result);
      el('checks-run').textContent = result.checks.map(key => checkLabels[key]).join(' · ');
      const skipped = Object.keys(checkLabels).filter(k => !result.checks.includes(k));
      el('skipped-checks').textContent = skipped.length ? 'Skipped for this file: ' + skipped.map(key => checkLabels[key]).join(' · ') + '.' : 'All five checks ran.';
      if ((mapping.card >= 0) !== (mapping.target >= 0)) {
        el('skipped-checks').textContent += ' Choose both part-number columns to run the card comparison.';
      }
      const items = result.items.map(x => {
        const li = document.createElement('li'), strong = document.createElement('strong');
        strong.textContent = 'Record ' + x.record + ' · ' + x.reason;
        li.append(strong, document.createTextNode(' — ' + x.action));
        return li;
      });
      el('findings').replaceChildren(...items);
      el('sample-results').hidden = false;
    }
    function loadText(text, fictional = false) {
      data = parseCatalog(text);
      isExample = fictional;
      for (const [key, field] of Object.entries({sku: select, ...optional})) {
        const required = key === 'sku';
        const match = column(data.headers, key);
        field.replaceChildren();
        if (match === ambiguousColumn) {
          field.add(new Option('Multiple matches — choose a column', String(ambiguousColumn)));
          if (!required) el('optional-mapping').open = true;
        }
        if (!required || match !== ambiguousColumn) {
          field.add(new Option(required ? 'Select your SKU column' : 'Skip this field', required ? '' : '-1'));
        }
        data.headers.forEach((heading, i) => field.add(new Option(heading, String(i))));
        if (match >= 0) field.value = String(match);
      }
      el('column-mapping').hidden = false;
      render();
    }
    input.addEventListener('change', async () => {
      reset();
      const file = input.files[0], current = revision;
      if (!file) return;
      try {
        if (file.size > 512 * 1024) throw new Error('Use a sample of 512 KiB or less.');
        const bytes = await file.arrayBuffer();
        if (current !== revision) return;
        let text;
        try { text = new TextDecoder('utf-8', {fatal:true}).decode(bytes); }
        catch { throw new Error('Export a UTF-8 CSV and try again.'); }
        loadText(text);
      } catch (error) { if (current === revision) status.textContent = error.message; }
    });
    for (const field of [select, ...Object.values(optional)]) field.addEventListener('change', render);
    el('clear-sample').addEventListener('click', () => { reset(); input.value = ''; input.focus(); });
    el('try-example').addEventListener('click', () => {
      reset(); input.value = '';
      loadText('sku,uom,spec_url,card_mpn,destination_mpn\n001,EA,https://example.com/valve.pdf,V-10,V-10\n002,,spec.pdf,V-20,V-25\n002,PK,https://example.com/elbow.pdf,E-30,E-30', true);
    });
    function download(content, type, filename) {
      const url = URL.createObjectURL(new Blob([content], {type}));
      const link = document.createElement('a');
      link.href = url;
      link.download = filename;
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    }
    el('download-report').addEventListener('click', () => {
      if (!result) return;
      download(formatReport(result, isExample), 'text/plain;charset=utf-8',
        isExample ? 'fictional-catalog-report.txt' : 'catalog-report.txt');
    });
    el('download-review').addEventListener('click', () => {
      if (!result) return;
      const mapping = Object.fromEntries(Object.entries(optional).map(([key, field]) => [key, Number(field.value)]));
      download(formatReviewCsv(result, data, Number(select.value), mapping), 'text/csv;charset=utf-8',
        isExample ? 'fictional-catalog-review.csv' : 'catalog-review.csv');
    });
    window.addEventListener('pagehide', () => { reset(); input.value = ''; });
  }
  startCatalogReview();
})();
