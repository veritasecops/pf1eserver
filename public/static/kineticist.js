(() => {
  const section = document.getElementById('psionics');
  const rules = section?.querySelector('[data-kinetic-elements]');
  if (!rules) return;
  const blasts = new Map(Object.entries(JSON.parse(rules.dataset.kineticElements))
    .map(([element, options]) => [element.toLowerCase(), options]));
  const outputs = [...section.querySelectorAll('[data-kinetic-summary]')];
  const sources = [...section.querySelectorAll('[data-kinetic-source] [data-class-ability-input]')]
    .map(input => [input.closest('[data-kinetic-source]').dataset.kineticSource, input]);
  for (const output of outputs) {
    const key = output.dataset.kineticSummary;
    sources.push([key, section.querySelector(`[name="psi_kineticist_${key}"]`)]);
  }

  // Summaries are display-only. Autosave still submits each original choice once.
  function refresh() {
    const choices = {element: [], expanded: [], blast: [], infusions: [], talents: []};
    function add(key, text) {
      if (text && !choices[key].some(saved => saved.toLowerCase() === text.toLowerCase())) {
        choices[key].push(text);
      }
    }
    for (const [key, input] of sources) {
      for (const line of input.value.split('\n')) add(key, line.trim());
    }
    for (const focus of [...choices.element, ...choices.expanded]) {
      const options = blasts.get(focus.toLowerCase());
      if (options?.length === 1) add('blast', options[0] + ' blast');
    }
    if (!choices.element.length && choices.expanded.length) add('element', 'Primary focus unassigned');
    for (const focus of choices.expanded) add('element', focus + ' (expanded)');
    for (const output of outputs) {
      const lines = choices[output.dataset.kineticSummary];
      output.replaceChildren(...(lines.length ? lines : ['Unassigned']).map(text => {
        const line = document.createElement('div');
        line.textContent = text;
        return line;
      }));
    }
  }
  for (const [, input] of sources) input.addEventListener('input', refresh);
  refresh();
})();
