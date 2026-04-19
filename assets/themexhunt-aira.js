(function () {
  const cfg = window.themexhuntAiraConfig || {};
  const blockedDomains = new Set([
    'gmail.com','yahoo.com','hotmail.com','outlook.com','aol.com','icloud.com','protonmail.com','live.com','msn.com','me.com',
    'mail.com','yandex.com','gmx.com','gmx.net','web.de','fastmail.com','tutanota.com','hushmail.com','zoho.com','name.com'
  ]);

  const formConfigs = {
    quarterly: {
      form: 'themexhuntAiraQuarterlyForm',
      status: 'themexhuntAiraQuarterlyStatus',
      submit: 'themexhuntAiraQuarterlySubmit',
      result: 'themexhuntAiraQuarterlyResult',
      empty: 'themexhuntAiraQuarterlyEmpty',
      tableWrap: 'themexhuntAiraQuarterlyTableWrap',
      tbody: 'themexhuntAiraQuarterlyTbody',
      meta: 'themexhuntAiraQuarterlyMetaLine',
      fields: {
        name: 'themexhuntAiraQuarterlyName',
        organization: 'themexhuntAiraQuarterlyOrg',
        sector: 'themexhuntAiraQuarterlySector',
        division: 'themexhuntAiraQuarterlyDivision',
        country: 'themexhuntAiraQuarterlyCountry',
        email: 'themexhuntAiraQuarterlyEmail',
        quarter: 'themexhuntAiraQuarterlyQuarter',
        year: 'themexhuntAiraQuarterlyYear',
        c1: 'themexhuntAiraQuarterlyC1',
        c2: 'themexhuntAiraQuarterlyC2',
        c3: 'themexhuntAiraQuarterlyC3'
      }
    },
    regional: {
      form: 'themexhuntAiraRegionalForm',
      status: 'themexhuntAiraRegionalStatus',
      submit: 'themexhuntAiraRegionalSubmit',
      result: 'themexhuntAiraRegionalResult',
      empty: 'themexhuntAiraRegionalEmpty',
      tableWrap: 'themexhuntAiraRegionalTableWrap',
      tbody: 'themexhuntAiraRegionalTbody',
      meta: 'themexhuntAiraRegionalMetaLine',
      fields: {
        name: 'themexhuntAiraRegionalName',
        organization: 'themexhuntAiraRegionalOrg',
        region: 'themexhuntAiraRegionalRegion',
        country: 'themexhuntAiraRegionalCountry',
        category: 'themexhuntAiraRegionalCategory',
        email: 'themexhuntAiraRegionalEmail',
        year: 'themexhuntAiraRegionalYear',
        c1: 'themexhuntAiraRegionalC1',
        c2: 'themexhuntAiraRegionalC2',
        c3: 'themexhuntAiraRegionalC3'
      }
    }
  };

  const $ = (id) => document.getElementById(id);
  const hasQuarterly = !!$(formConfigs.quarterly.form);
  const hasRegional = !!$(formConfigs.regional.form);
  if (!hasQuarterly && !hasRegional) return;

  let countries = [];
  let sectors = {};

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (m) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
    });
  }

  function populateSelect(el, options, placeholder) {
    if (!el) return;
    el.innerHTML = '';
    const ph = document.createElement('option');
    ph.value = '';
    ph.textContent = placeholder || 'Select';
    el.appendChild(ph);

    options.forEach(function (item) {
      const opt = document.createElement('option');
      opt.value = item.value;
      opt.textContent = item.label;
      el.appendChild(opt);
    });
  }

  function setStatus(type, msg, statusType) {
    const el = $(formConfigs[type].status);
    if (!el) return;
    el.textContent = msg || '';
    el.className = 'themexhunt-aira-status' + (statusType ? ' ' + statusType : '');
  }

  function setEmptyState(type, show, message) {
    const emptyEl = $(formConfigs[type].empty);
    const tableWrap = $(formConfigs[type].tableWrap);
    if (emptyEl) {
      emptyEl.textContent = show ? (message || 'No data found.') : '';
      emptyEl.hidden = !show;
    }
    if (tableWrap) tableWrap.style.display = show ? 'none' : '';
  }

  function isBusinessEmail(email) {
    if (!email || email.indexOf('@') === -1) return false;
    const domain = email.split('@').pop().toLowerCase().trim();
    return !blockedDomains.has(domain);
  }

  function getCurrentQuarter() {
    const month = new Date().getMonth() + 1;
    if (month <= 3) return 'Q1';
    if (month <= 6) return 'Q2';
    if (month <= 9) return 'Q3';
    return 'Q4';
  }

  function getCurrentYear() {
    return new Date().getFullYear();
  }

  function renderTable(type, rows) {
    const tbody = $(formConfigs[type].tbody);
    if (!tbody) return;
    tbody.innerHTML = '';

    rows.forEach(function (r) {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td>' + escapeHtml(r.category || '') + '</td>' +
        '<td>' + escapeHtml(r.title || '') + '</td>' +
        '<td>' + escapeHtml(r.description || '') + '</td>' +
        '<td>' + escapeHtml(r.likelihood || '') + '</td>' +
        '<td>' + escapeHtml(r.impact || '') + '</td>';
      tbody.appendChild(tr);
    });
  }

  function normalizeRisk(item) {
    if (!item || typeof item !== 'object') {
      return { category: 'General', title: String(item || ''), description: '', likelihood: '', impact: '' };
    }
    return {
      category: item.category || item.categoryName || item.type || 'General',
      title: item.title || item.risk || item.name || '',
      description: item.description || item.details || item.summary || '',
      likelihood: item.likelihood || item.probability || '',
      impact: item.impact || item.severity || ''
    };
  }

  function getRisks(data) {
    let risks = [];
    if (Array.isArray(data)) risks = data;
    else if (Array.isArray(data.risks)) risks = data.risks;
    else if (data.data && Array.isArray(data.data.risks)) risks = data.data.risks;
    else if (data.result && Array.isArray(data.result.risks)) risks = data.result.risks;
    return risks.map(normalizeRisk).filter(function (r) {
      return r.title || r.description || r.likelihood || r.impact;
    });
  }

  function showResults(type, rows, metaLine, statusText) {
    const result = $(formConfigs[type].result);
    if (!result) return;
    $(formConfigs[type].meta).textContent = metaLine || '';
    if (!rows.length) {
      setEmptyState(type, true, statusText || 'No data found.');
      const tbody = $(formConfigs[type].tbody);
      if (tbody) tbody.innerHTML = '';
    } else {
      setEmptyState(type, false, '');
      renderTable(type, rows);
    }
    result.hidden = false;
    result.style.display = '';
    result.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function resetForm(type) {
    const cfgForm = formConfigs[type];
    const form = $(cfgForm.form);
    const result = $(cfgForm.result);
    if (!form) return;
    form.reset();
    if (result) {
      result.hidden = true;
      result.style.display = '';
    }
    setStatus(type, '', '');

    if (type === 'quarterly') {
      const division = $(cfgForm.fields.division);
      populateSelect(division, [], 'Select a sector first');
      division.disabled = true;
      const quarter = $(cfgForm.fields.quarter);
      if (quarter) quarter.value = '';
      const year = $(cfgForm.fields.year);
      if (year) year.value = '';
    }

    if (type === 'regional') {
      const country = $(cfgForm.fields.country);
      populateSelect(country, [], 'Select a region first');
      country.disabled = true;
      const year = $(cfgForm.fields.year);
      if (year) year.value = '';
    }
  }

  function setupTabs() {
    const tabs = document.querySelectorAll('[data-aira-tab]');
    const panels = document.querySelectorAll('[data-aira-panel]');
    if (!tabs.length || !panels.length) return;

    function activate(name) {
      tabs.forEach(function (tab) {
        const active = tab.getAttribute('data-aira-tab') === name;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      panels.forEach(function (panel) {
        const active = panel.getAttribute('data-aira-panel') === name;
        panel.classList.toggle('is-active', active);
        panel.hidden = !active;
      });
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activate(tab.getAttribute('data-aira-tab'));
      });
    });

    activate(cfg.defaultTab === 'regional' ? 'regional' : 'quarterly');
  }

  function initQuarterlyData() {
    const sectorEl = $(formConfigs.quarterly.fields.sector);
    const divisionEl = $(formConfigs.quarterly.fields.division);
    const countryEl = $(formConfigs.quarterly.fields.country);
    if (!sectorEl || !divisionEl || !countryEl) return;

    const sectorNames = Object.keys(sectors).sort(function (a, b) { return a.localeCompare(b); });
    populateSelect(sectorEl, sectorNames.map(function (name) { return { value: name, label: name }; }), 'Select a sector');
    populateSelect(countryEl, countries.map(function (name) { return { value: name, label: name }; }), 'Select a country');

    sectorEl.addEventListener('change', function () {
      const selected = sectorEl.value;
      if (!selected) {
        populateSelect(divisionEl, [], 'Select a sector first');
        divisionEl.disabled = true;
        return;
      }
      const divisions = (sectors[selected] || []).map(function (item) { return item.name; }).sort(function (a, b) { return a.localeCompare(b); });
      populateSelect(divisionEl, divisions.map(function (name) { return { value: name, label: name }; }), 'Select a division');
      divisionEl.disabled = false;
    });
  }

  function initRegionalData() {
    const regionEl = $(formConfigs.regional.fields.region);
    const countryEl = $(formConfigs.regional.fields.country);
    const categoryEl = $(formConfigs.regional.fields.category);
    const yearEl = $(formConfigs.regional.fields.year);
    if (!regionEl || !countryEl || !categoryEl || !yearEl) return;

    const regions = Object.keys(cfg.regions || {}).sort(function (a, b) { return a.localeCompare(b); });
    populateSelect(regionEl, regions.map(function (name) { return { value: name, label: name }; }), 'Select a region');

    const categories = (cfg.regionalRiskCategories || []).map(function (name) { return { value: name, label: name }; });
    populateSelect(categoryEl, categories, 'Select a risk category');

    const currentYear = getCurrentYear();
    const years = [];
    for (let y = currentYear + 1; y >= currentYear - 4; y--) {
      years.push({ value: String(y), label: String(y) });
    }
    populateSelect(yearEl, years, 'Current');

    regionEl.addEventListener('change', function () {
      const region = regionEl.value;
      if (!region) {
        populateSelect(countryEl, [], 'Select a region first');
        countryEl.disabled = true;
        return;
      }
      const names = (cfg.regions[region] || []).filter(function (name) { return countries.indexOf(name) !== -1; }).sort(function (a, b) { return a.localeCompare(b); });
      populateSelect(countryEl, names.map(function (name) { return { value: name, label: name }; }), 'Select a country');
      countryEl.disabled = false;
    });
  }

  function collectPayload(type) {
    const ids = formConfigs[type].fields;
    const payload = {
      form_type: type,
      name: $(ids.name).value.trim(),
      organization: $(ids.organization).value.trim(),
      email: $(ids.email).value.trim(),
      consent_ai_disclaimer: $(ids.c1).checked,
      consent_marketing: $(ids.c2).checked,
      consent_usage_non_resale: $(ids.c3).checked,
      upstream_api: cfg.upstreamApi || ''
    };

    if (type === 'quarterly') {
      payload.industry_sector = $(ids.sector).value;
      payload.division = $(ids.division).value;
      payload.location = $(ids.country).value;
      payload.quarter = $(ids.quarter).value || getCurrentQuarter();
      payload.year = Number($(ids.year).value) || getCurrentYear();
    } else {
      payload.region = $(ids.region).value;
      payload.location = $(ids.country).value;
      payload.risk_category = $(ids.category).value;
      payload.year = Number($(ids.year).value) || getCurrentYear();
    }

    return payload;
  }

  function validatePayload(type, payload) {
    if (!payload.name || !payload.organization || !payload.email) return 'Please complete all required fields.';
    if (!isBusinessEmail(payload.email)) return 'Must be a business email.';
    if (!payload.consent_ai_disclaimer || !payload.consent_marketing || !payload.consent_usage_non_resale) {
      return 'Please accept all required consent checkboxes.';
    }

    if (type === 'quarterly') {
      if (!payload.industry_sector || !payload.division || !payload.location) return 'Please complete all required fields.';
    } else {
      if (!payload.region || !payload.location || !payload.risk_category) return 'Please complete all required fields.';
    }
    return '';
  }

  async function submitForm(type, e) {
    e.preventDefault();
    const submitBtn = $(formConfigs[type].submit);
    const payload = collectPayload(type);
    const error = validatePayload(type, payload);
    if (error) {
      setStatus(type, error, 'error');
      return;
    }

    submitBtn.disabled = true;
    setStatus(type, type === 'regional' ? 'Generating regional report...' : 'Generating snapshot...', '');

    try {
      const res = await fetch(cfg.restUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': cfg.restNonce || ''
        },
        body: JSON.stringify(payload)
      });

      const data = await res.json().catch(function () { return {}; });
      if (!res.ok) throw new Error(data.error || data.message || 'Request failed');

      const rows = getRisks(data);
      let meta = '';
      if (type === 'quarterly') {
        meta = [payload.industry_sector, payload.division, payload.location, payload.quarter + ' ' + payload.year].join(' : ');
      } else {
        meta = [payload.region, payload.location, payload.risk_category, String(payload.year)].join(' : ');
      }
      showResults(type, rows, meta, data.message || 'No data found.');
      setStatus(type, type === 'regional' ? 'Regional report generated successfully.' : 'Snapshot generated successfully.', 'ok');
    } catch (err) {
      setStatus(type, err.message || 'Request failed.', 'error');
      showResults(type, [], '', err.message || 'Request failed.');
    } finally {
      submitBtn.disabled = false;
    }
  }

  async function loadDatasets() {
    try {
      const results = await Promise.all([
        fetch(cfg.countriesUrl, { cache: 'no-store' }),
        fetch(cfg.sectorsUrl, { cache: 'no-store' })
      ]);

      if (!results[0].ok) throw new Error('Failed to load countries data.');
      if (!results[1].ok) throw new Error('Failed to load sector data.');

      countries = await results[0].json();
      sectors = await results[1].json();

      initQuarterlyData();
      initRegionalData();
    } catch (err) {
      if (hasQuarterly) setStatus('quarterly', err.message || 'Dataset load error', 'error');
      if (hasRegional) setStatus('regional', err.message || 'Dataset load error', 'error');
    }
  }

  if (hasQuarterly) {
    $(formConfigs.quarterly.form).addEventListener('submit', function (e) { submitForm('quarterly', e); });
  }
  if (hasRegional) {
    $(formConfigs.regional.form).addEventListener('submit', function (e) { submitForm('regional', e); });
  }

  document.querySelectorAll('[data-aira-reset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      resetForm(btn.getAttribute('data-aira-reset'));
    });
  });

  setupTabs();
  loadDatasets();
})();
