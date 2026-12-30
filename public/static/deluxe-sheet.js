(() => {
  const form = document.getElementById('deluxe-form');
  if (!form) return;
  const status = document.getElementById('sheet-save-status');
  const errors = document.getElementById('sheet-autosave-errors');
  const levelUp = document.getElementById('character-level-up');
  const manageClasses = document.getElementById('character-manage-classes');
  const retry = document.getElementById('retry-sheet-save');
  const effectsBoot=document.getElementById('sheet-equipment-effects');
  let equipmentEffects=effectsBoot?JSON.parse(effectsBoot.textContent):null;
  let dirty = Boolean(document.querySelector('.deluxe-errors:not([hidden])'));
  let timer;
  let revision = 0;
  let saving = false;
  let failed = null;
  let blocked = false;
  let attempts = 0;
  let currentSave = null;
  let saveError = '';

  const showError = message => {
    saveError = message;
    errors.textContent = message;
    errors.hidden = false;
  };
  const featureRows = [...form.querySelectorAll('[data-feature-row]:not([hidden])')];
  const defenseTable = document.getElementById('sheet-trait-defenses-table');
  const defenseEmpty = document.getElementById('sheet-trait-defenses-empty');
  const defenseBody = document.getElementById('sheet-trait-defense-rows');
  const updateDefenses = defenses => {
    if (!defenseBody || !defenses) return;
    defenseTable.hidden = defenses.length === 0;
    defenseEmpty.hidden = defenses.length > 0;
    defenseBody.replaceChildren(...defenses.map(defense => {
      const row = document.createElement('tr');
      const situation = document.createElement('th');
      situation.scope = 'row';
      situation.textContent = defense.situation;
      row.append(situation);
      row.insertCell().textContent = defense.check;
      const result = row.insertCell();
      result.textContent = defense.result;
      if (defense.formula) result.title = defense.formula;
      const traits = row.insertCell();
      defense.sources.forEach((source, index) => {
        if (index) traits.append(', ');
        if (source.url) {
          const link = document.createElement('a');
          link.href = source.url;
          link.target = '_blank';
          link.rel = 'noopener noreferrer';
          link.textContent = source.name;
          traits.append(link);
        } else {
          traits.append(source.name);
        }
      });
      return row;
    }));
  };
  const burnSummary = form.querySelector('[data-burn-summary]');
  const limits = form.querySelectorAll('[data-psi-limit]');
  function updatePsionics() {
    const value = name => form.elements.namedItem(name)?.value;
    const mod = stat => Number(value('ability.' + stat + (value('ability.' + stat + '.temp_score') ? '.temp_mod' : '.mod')));
    for (const output of limits) {
      const level = Number(output.dataset.classLevel), half = Math.floor(level / 2);
      if (output.dataset.psiLimit === 'mesmerist') output.textContent = Math.max(1, half) + Math.max(0, mod('cha'));
      if (output.dataset.psiLimit === 'occultist') output.textContent = Math.max(0, level + mod('int'));
      if (output.dataset.psiLimit === 'psychic') output.textContent = `Wis ${Math.max(0, half + mod('wis'))} · Cha ${Math.max(0, half + mod('cha'))}`;
    }
    if (!burnSummary) return;
    const con = mod('con');
    const damage = Number(value('psi_kineticist_count')) * Number(value('level'));
    burnSummary.textContent = `Limit ${Math.max(0, 3 + con)} · ${damage} nonlethal damage`;
  }
  if (burnSummary) {
    form.elements.namedItem('psi_kineticist_count').addEventListener('input', updatePsionics);
  }
  updatePsionics();
  const applyTotals = result => {
    updateDefenses(result.trait_defenses);
    if (levelUp && typeof result.can_level_up === 'boolean') levelUp.hidden = !result.can_level_up;
    if(result.equipment_effects)equipmentEffects=result.equipment_effects;
    for (const [name,value] of Object.entries(result.equipment_fields||{})) {
      const input=form.elements.namedItem(name);if(input)input.value=value;
    }
    const locked = new Set(result.readonly);
    for (const input of form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"])')) {
      input.readOnly = locked.has(input.name);
      if (result.formulas) window.PathkeeperFormulas?.update(input,result.formulas[input.name]);
      if (locked.has(input.name)) input.value = result.values[input.name];
    }
    updatePsionics();
    for (const kind of ['weapon', 'armor']) {
      const links = result[kind + '_links'];
      if (!links) continue;
      for (const link of form.querySelectorAll(`[data-${kind}-reference]`)) {
        const row = link.dataset[kind + 'Reference'];
        const input = form.elements.namedItem(`${kind}.${row}.name`);
        const reference = links[row];
        const linked = Boolean(reference && reference.name === input.value.trim());
        input.hidden = linked;
        link.hidden = !linked;
        link.textContent = linked ? reference.name : '';
        if (linked) link.href = reference.url;
        else link.removeAttribute('href');
      }
    }
    if (result.feature_links) {
      for (const row of featureRows) {
        const reference = result.feature_links[row.dataset.featureRow];
        const link = row.querySelector('a');
        link.textContent = reference?.name || '';
        if (reference) link.href = reference.url;
        else link.removeAttribute('href');
        link.hidden = !reference;
        const name = row.querySelector('.ds-feature-name');
        name.hidden = Boolean(reference);
        name.textContent = row.querySelector('input').value;
      }
    }
    const combatGear = new Set(result.combat_gear_rows);
    for (const row of form.querySelectorAll('[data-gear-row]')) {
      const slot = Number(row.dataset.gearRow);
      row.hidden = combatGear.has(slot) || !form.elements.namedItem(`gear.${slot}.name`).value;
    }
    window.PathkeeperEquipment?.update(result.equipment_state,result.equipment_groups);
    document.getElementById('sheet-character-name').textContent = result.name;
    document.title = `${result.name} · Pathkeeper`;
    const deleteName = document.getElementById('delete-character-name');
    if (deleteName) deleteName.textContent = result.name;
    const breadcrumb = document.querySelector('.topbar .breadcrumb strong');
    if (breadcrumb) breadcrumb.textContent = result.name;
  };
  const saveId = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');

  const runSave = async () => {
    clearTimeout(timer);
    if (!dirty || saving || blocked) return;
    if (!failed && !form.checkValidity()) {
      status.textContent = 'Not saved. Complete the required fields.';
      return;
    }
    // Retry the identical payload and identifier if a response was lost. A
    // subsequent edit waits for its acknowledgement before using the new version.
    const job = failed || { body: new FormData(form), id: saveId(), revision, effects:equipmentEffects?JSON.stringify(equipmentEffects):null };
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 15000);
    saving = true;
    retry.hidden = true;
    status.textContent = 'Saving…';
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new URLSearchParams(job.body),
        signal: controller.signal,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Sheet-Save-Id': job.id, ...(job.effects?{'X-Equipment-Effects':job.effects}:{}) }
      });
      if (response.status >= 500 || response.status === 429) throw new Error('Temporary save failure');
      if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
        // Application error pages may be HTML. Report their status without
        // mistaking them for a successful save or overwriting local edits.
        if (response.status === 409) {
          blocked = true;
          failed = null;
          status.textContent = 'Not saved. Character changed elsewhere.';
          showError('Reload before editing again. Your current edits have not been saved.');
          return;
        }
        if (response.status === 403 || response.status === 404 || response.redirected) {
          blocked = true;
          failed = null;
          status.textContent = 'Not saved. Reload and check your access.';
          showError('Your session or character access changed. Your current edits have not been saved.');
          return;
        }
        throw new Error('Unexpected save response');
      }
      const result = await response.json();
      if (!response.ok) {
        failed = null;
        if (response.status === 409 || response.status === 403 || response.status === 404) blocked = true;
        status.textContent = response.status === 409 ? 'Not saved. Character changed elsewhere.' : 'Not saved. Check your entries.';
        showError(result.errors?.join(' ') || result.detail || 'Reload before editing again.');
        // A newer edit may have corrected an invalid field while this request ran.
        if (job.revision !== revision && !blocked) timer = setTimeout(save, 0);
        return;
      }
      form.elements.namedItem('version').value = String(result.version);
      const deleteVersion = document.querySelector('#delete-character input[name="version"]');
      if (deleteVersion) deleteVersion.value = String(result.version);
      failed = null;
      attempts = 0;
      errors.hidden = true;
      saveError = '';
      for (const oldError of document.querySelectorAll('.deluxe-errors:not(#sheet-autosave-errors)')) oldError.hidden = true;
      if (job.revision === revision) {
        applyTotals(result);
        dirty = false;
        status.textContent = 'All changes saved';
      } else {
        status.textContent = 'Saving newer changes…';
        timer = setTimeout(save, 0);
      }
    } catch (error) {
      failed = job;
      attempts += 1;
      status.textContent = 'Not saved. Retrying…';
      showError('Changes are still on this page. Keep it open until all changes are saved.');
      retry.hidden = false;
      if (attempts <= 3) timer = setTimeout(save, 1000 * 2 ** (attempts - 1));
      else status.textContent = 'Not saved. Retry when connected.';
    } finally {
      clearTimeout(timeout);
      saving = false;
    }
  };

  const save = () => {
    if (saving) return;
    currentSave = runSave();
    return currentSave;
  };
  for (const link of [levelUp, manageClasses]) {
    link?.addEventListener('click', async event => {
      if (!window.PathkeeperSheet.hasPending) return;
      event.preventDefault();
      try {
        await window.PathkeeperSheet.flush();
        if (!link.hidden) window.location.assign(link.href);
      } catch (error) {
        showError(error.message);
      }
    });
  }
  window.PathkeeperSheet = {
    get hasPending() { return dirty || saving; },
    async flush() {
      clearTimeout(timer);
      if (blocked) throw new Error('Reload the character before continuing.');
      if (!form.checkValidity()) throw new Error('Complete the required sheet fields before continuing.');
      do {
        if (saving) await currentSave; else await save();
        if (blocked || failed || saveError) throw new Error(saveError || 'Save the sheet before continuing.');
      } while (dirty || saving);
    },
    applyPurchase(result) {
      for (const [name,value] of Object.entries(result.purchase_fields)) {
        const input = form.elements.namedItem(name);
        if (input) {if(input.type==='checkbox')input.checked=value==='1';else input.value=value;}
      }
      form.elements.namedItem('version').value = String(result.version);
      const deleteVersion = document.querySelector('#delete-character input[name="version"]');
      if (deleteVersion) deleteVersion.value = String(result.version);
      applyTotals(result);
      dirty = false;
      failed = null;
      saveError = '';
      errors.hidden = true;
      status.textContent = 'All changes saved';
      form.dispatchEvent(new Event('sheetpurchase'));
    }
  };

  const markDirty = () => {
    dirty = true;
    revision += 1;
    if (blocked) return;
    clearTimeout(timer);
    status.textContent = saving ? 'Saving newer changes…' : 'Unsaved changes';
    timer = setTimeout(save, 400);
  };
  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);
  form.addEventListener('focusout', () => { if (dirty && !saving && !blocked) save(); });
  form.addEventListener('submit', event => { event.preventDefault(); save(); });
  retry.addEventListener('click', () => { attempts = 0; save(); });
  window.addEventListener('online', () => { attempts = 0; save(); });
  window.addEventListener('beforeunload', event => {
    if (dirty) { event.preventDefault(); event.returnValue = ''; }
  });
  // Print the current values as flowing text so long entries can cross pages.
  const clearPrintValues = () => {
    form.querySelectorAll('.ds-print-value').forEach(value => value.remove());
  };
  window.addEventListener('beforeprint', () => {
    clearPrintValues();
    for (const field of form.querySelectorAll('.ds-page :is(input[type=text], input[type=number], textarea)')) {
      if (field.closest('[hidden]')) continue;
      const value = document.createElement('span');
      value.className = 'ds-print-value';
      value.hidden = true;
      value.textContent = field.value;
      field.after(value);
    }
  });
  window.addEventListener('afterprint', clearPrintValues);
  document.getElementById('print-sheet').addEventListener('click', () => window.print());
  if (dirty) {
    status.textContent = 'Unsaved changes';
    document.querySelector('.deluxe-errors:not([hidden])')?.focus();
    timer = setTimeout(save, 400);
  }
})();
