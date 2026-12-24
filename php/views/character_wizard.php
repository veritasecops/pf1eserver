<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/searchable-select.css?v=20261105-dropdowns"><link rel="stylesheet" href="/static/character-portrait.css?v=20261104-header-pencil-1"><link rel="stylesheet" href="/static/character-wizard.css?v=20261104-equipment-flow-1"><link rel="stylesheet" href="/static/weapon-picker.css?v=20261104-equipment-2">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<div class="pw-root" data-character-wizard data-csrf="';
    echo escaped(($c['csrf'] ?? null));
    echo '">
  <a class="text-button back-link" href="';
    echo escaped(viewAttr(($c['boot'] ?? null), 'return_path'));
    echo '">';
    echo escaped($c['icon']('back'));
    echo escaped((truth(($c['npc_campaign'] ?? null)) ? (viewString(viewAttr(($c['npc_campaign'] ?? null), 'name')) . viewString(' NPCs')) : 'Characters'));
    echo '</a>
  <div class="page-heading pw-heading"><div class="character-name-header">';
    viewFile('character_portrait.html', $c);
    echo '<div><span class="overline">A NEW STORY AT YOUR TABLE</span><h1 id="pw-header-name">';
    echo escaped(((truth($_v = viewAttr(viewAttr(($c['boot'] ?? null), 'data'), 'name'))) ? $_v : (truth(($c['npc_campaign'] ?? null)) ? 'New NPC' : 'New character')));
    echo '</h1><p>A guided Pathfinder First Edition ';
    echo escaped((truth(($c['npc_campaign'] ?? null)) ? 'NPC' : 'character'));
    echo ' sheet.</p></div></div><div class="pw-save-state"><span class="pw-save-dot"></span><span id="pw-save-status" role="status">Draft saved</span></div></div>
  <p id="portrait-status" class="character-portrait-status" role="status" hidden></p>
  <nav class="pw-steps" id="pw-steps" aria-label="Character creation steps"></nav>
  <div class="pw-message" id="pw-message" role="alert" hidden></div>
  <div class="pw-layout">
    <div class="pw-main">
      <section class="card pw-stage-card"><header class="pw-stage-heading"><div><span class="overline" id="pw-step-count"></span><h2 id="pw-step-title"></h2></div><span class="pw-level">LEVEL 1</span></header>
        <form id="pw-form"><div id="pw-stage" class="pw-stage"></div></form>
        <footer class="pw-footer"><button class="button" type="button" id="pw-previous">';
    echo escaped($c['icon']('back'));
    echo 'Back</button><button class="text-button" type="button" id="pw-save-exit">Save & exit</button><button class="button primary" type="button" id="pw-next">Continue ';
    echo escaped($c['icon']('arrow'));
    echo '</button></footer>
      </section>
      <div class="pw-source"><a href="';
    echo escaped(($c['outline'] ?? null));
    echo '" target="_blank" rel="noopener noreferrer">Character creation outline ';
    echo escaped($c['icon']('book'));
    echo '</a>';
    echo escaped($c['source_note'](($c['outline'] ?? null)));
    echo '<span>Core, base, and alternate class choices. Third-party class links are excluded.</span></div>
      <details class="pw-discard"><summary>Discard this draft</summary><p>The unfinished sheet and its draft dice history will be removed. An existing saved character is preserved.</p><button class="button danger small" type="button" id="pw-discard">Discard draft</button></details>
    </div>
    <aside class="pw-aside">
      ';
    viewFile('dice_tray.html', $c);
    echo '
      <section class="card pw-preview"><header><div class="pw-preview-identity"><img data-character-portrait ';
    if (truth(($c['portrait_url'] ?? null))) {
        echo 'src="';
        echo escaped(($c['portrait_url'] ?? null));
        echo '"';
    }
    echo ' alt="Character portrait"';
    if (truth(!truth(($c['portrait_url'] ?? null)))) {
        echo ' hidden';
    }
    echo '><div><span class="overline">';
    echo escaped((truth(($c['npc_campaign'] ?? null)) ? 'YOUR NPC' : 'YOUR CHARACTER'));
    echo '</span><h2 id="pw-preview-name">An unwritten legend</h2><p id="pw-preview-class">Choose a race and class</p></div></div></header><div id="pw-preview-abilities" class="pw-mini-abilities"></div><div id="pw-preview-stats" class="pw-preview-stats"></div></section>
      <details class="card pw-roll-history"><summary>Recent rolls <span id="pw-roll-count">0</span></summary><ol id="pw-roll-history"></ol><p>Results are saved with this draft.';
    if (truth(!truth(($c['npc_campaign'] ?? null)))) {
        echo ' Your GM decides which methods and rerolls to allow.';
    }
    echo '</p></details>
    </aside>
  </div>
  <dialog id="pw-weapon-picker" class="pw-weapon-picker" aria-labelledby="pw-weapon-picker-title" aria-describedby="pw-weapon-picker-description"></dialog>
  <noscript><div class="error">This visual wizard needs JavaScript. Enable JavaScript and reload to continue.</div></noscript>
  <script type="application/json" id="pw-bootstrap">';
    echo escaped(viewFilter('tojson', ($c['boot'] ?? null)));
    echo '</script>
</div>
';
};
$blocks['page_scripts'] ??= function($c) use (&$blocks) {
    echo '<script src="/static/character-portrait.js?v=20261104-header-pencil-1" defer></script><script src="/static/searchable-select.js?v=20261105-feat-index" defer></script><script src="/static/weapon-picker.js?v=aon-weapon-details" defer></script><script src="/static/character-wizard.js?v=favored-classes" defer></script>';
};
viewFile('base.html', $c, $blocks);
