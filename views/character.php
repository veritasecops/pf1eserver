<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/sheet-formulas.css?v=20261104-1"><link rel="stylesheet" href="/static/character-treasure.css?v=floating-sheet-tools"><link rel="stylesheet" href="/static/weapon-picker.css?v=equipment-catalogs"><link rel="stylesheet" href="/static/character-portrait.css?v=20261104-header-pencil-1"><link rel="stylesheet" href="/static/deluxe-sheet.css?v=print-1"><link rel="stylesheet" media="print" href="/static/sheet-print.css?v=2">';
};
$blocks['floating_sheet_tools'] ??= function($c) use (&$blocks) {
    viewFile('backpack_icon.html', $c);
    viewFile('treasure_chest.html', $c);
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="character-sheet-banner">
<img class="character-sheet-background" data-character-header-background src="';
    echo escaped(($c['header_background_url'] ?? null));
    echo '" alt="">
<div class="character-name-header">';
    viewFile('character_portrait.html', $c);
    echo '<div><h1 class="deluxe-character-title" id="sheet-character-name">';
    echo escaped(viewAttr(($c['character'] ?? null), 'name'));
    echo '</h1></div></div>
';
    if (truth(($c['can_edit_header_background'] ?? null))) {
        echo '<div class="header-background-controls" data-portrait-editor data-image-kind="background" data-status-id="header-background-status" data-maximum-side="1600" data-endpoint="/characters/';
        echo escaped(viewAttr(($c['character'] ?? null), 'id'));
        echo '/header-background" data-csrf="';
        echo escaped(($c['csrf'] ?? null));
        echo '">
<button class="button" type="button" data-portrait-remove';
        if (truth((op('Eq', ($c['header_background_url'] ?? null), ($c['default_header_background'] ?? null))))) {
            echo ' hidden';
        }
        echo '>Use Default Background</button>
<label class="button header-background-picker" title="Change Header Background">';
        echo escaped($c['icon']('edit'));
        echo '<input type="file" accept="image/jpeg,image/png,image/webp" aria-label="Choose Header Background"></label>
</div>';
    }
    echo '
</header>
<p id="header-background-status" class="character-portrait-status" role="status" hidden></p>
<p id="portrait-status" class="character-portrait-status" role="status" hidden></p>
';
    if (truth(($c['sheet_errors'] ?? null))) {
        echo '<div class="error deluxe-errors" role="alert" tabindex="-1"><h2>Check These Fields</h2><ul>';
        $old2 = $c; $items2 = seq(($c['sheet_errors'] ?? null));
        foreach (array_values($items2) as $i2 => $c['error']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<li>';
            echo escaped(($c['error'] ?? null));
            echo '</li>';
        }
        $c = $old2;
        echo '</ul><p>Your entries are still on the sheet below.</p></div>';
    }
    echo '
<form method="post" action="/characters/';
    echo escaped(viewAttr(($c['character'] ?? null), 'id'));
    echo '/play-sheet" id="deluxe-form">
';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<input type="hidden" name="version" value="';
    echo escaped(viewAttr(($c['character'] ?? null), 'version'));
    echo '">
<div class="character-sheet-dock">
  <div class="deluxe-toolbar">
    <div class="deluxe-toolbar-context">';
    if (truth(viewAttr(($c['character'] ?? null), 'is_npc'))) {
        echo '<a class="text-button" href="/campaigns/';
        echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
        echo '#npcs">';
        echo escaped($c['icon']('back'));
        echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
        echo ' NPCs</a>';
    } else {
        echo '<a class="text-button" href="/characters">';
        echo escaped($c['icon']('back'));
        echo 'All Characters</a><span>Owned by ';
        echo escaped(viewAttr(($c['owner'] ?? null), 'name'));
        if (truth(($c['campaign'] ?? null))) {
            echo ' · <a href="/campaigns/';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
            echo '">';
            echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
            echo '</a>';
        }
        echo '</span>';
    }
    echo '</div>
    <div class="row"><span id="sheet-save-status" role="status">All changes saved</span><button class="button" type="button" id="print-sheet">Print or Save PDF</button><button class="button" type="button" id="retry-sheet-save" hidden>Retry Saving</button></div>
    <nav class="sheet-section-nav" aria-label="Character Sheet Sections">
      <a href="#combat">Combat</a>
      <a href="#sheet-trait-defenses-title">Situational Checks and Defenses</a>
      <a href="#weapons-and-attacks">Weapons and Attacks</a>
      <a href="#armor-and-protection">Armor and Protection</a>
      <a href="#abilities-skills">Feats, Class, and Racial Abilities</a>
      <a href="#skills">Skills</a>
      ';
    if (truth($c['psionic_classes'] ?? null)) echo '<a href="#psionics">Psionics</a>';
    echo '<a href="#spells">Spells and Special Abilities</a>
      <a href="#gear">Gear</a>
      <a href="#notes">Notes</a>
    </nav>
  </div>
</div>
<details class="hint deluxe-guidance"><summary>Edits Save Automatically · Sheet Help</summary><p>Changes save automatically as you type. Calculated fields are read-only and update automatically. Record situational bonuses in the editable modifier fields. Class skills come from the character’s class and grant +3 when trained.</p></details>
<div id="sheet-autosave-errors" class="error deluxe-errors" role="alert" hidden></div>
<noscript><p class="error">JavaScript is required to save character sheet edits automatically.</p></noscript>
';
    viewFile('character_sheet.html', $c);
    echo '
<script type="application/json" id="sheet-equipment-effects">';
    echo escaped(viewFilter('tojson', ($c['equipment_effects'] ?? null)));
    echo '</script>
<script type="application/json" id="sheet-equipment-groups">';
    echo escaped(viewFilter('tojson', ($c['equipment_groups'] ?? null)));
    echo '</script>
';
    viewFile('character_treasure.html', $c);
    echo '
</form>
<footer class="deluxe-bottom"><span class="hint">';
    echo escaped((truth(viewAttr(($c['character'] ?? null), 'is_npc')) ? 'NPC' : 'Character'));
    echo ' #';
    echo escaped(viewAttr(($c['character'] ?? null), 'id'));
    echo ' · Created ';
    echo escaped(viewFilter('date', viewAttr(($c['character'] ?? null), 'created_at')));
    echo '</span><div class="row"><a class="button" href="/characters/';
    echo escaped(viewAttr(($c['character'] ?? null), 'id'));
    echo '/edit">';
    echo escaped((truth(viewAttr(($c['character'] ?? null), 'is_npc')) ? 'Manage NPC' : 'Manage Character'));
    echo '</a>';
    if (truth(((truth($_v = viewAttr(($c['character'] ?? null), 'sheet_data'))) ? (op('Eq', viewAttr(($c['character'] ?? null), 'level'), 1)) : $_v))) {
        echo '<a class="button" href="/characters/';
        echo escaped(viewAttr(($c['character'] ?? null), 'id'));
        echo '/sheet/edit">Creation Wizard</a>';
    }
    if (truth(($c['can_delete'] ?? null))) {
        echo '<button class="button danger" type="button" id="open-character-delete" aria-haspopup="dialog" aria-controls="delete-character">';
        echo escaped($c['icon']('trash'));
        echo escaped((truth(viewAttr(($c['character'] ?? null), 'is_npc')) ? 'Delete NPC' : 'Delete Character'));
        echo '</button>';
    }
    echo '</div></footer>
';
    if (truth(($c['can_delete'] ?? null))) {
        echo '<dialog class="character-delete-dialog" id="delete-character" aria-labelledby="delete-character-title" aria-describedby="delete-character-description"><h2 id="delete-character-title">';
        echo escaped((truth(viewAttr(($c['character'] ?? null), 'is_npc')) ? 'Delete NPC' : 'Delete Character'));
        echo '</h2><p id="delete-character-description">Deletion is permanent. Type <strong id="delete-character-name">';
        echo escaped(viewAttr(($c['character'] ?? null), 'name'));
        echo '</strong> to confirm.</p><form method="post" action="/characters/';
        echo escaped(viewAttr(($c['character'] ?? null), 'id'));
        echo '/delete" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '<input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['character'] ?? null), 'version'));
        echo '">';
        echo escaped($c['field']('Character Name To Confirm', 'confirm_name', required: true, attrs: 'autofocus'));
        echo '<div class="row"><button class="button" type="button" id="cancel-character-delete">Cancel</button><button class="button danger" type="submit">';
        echo escaped($c['icon']('trash'));
        echo escaped((truth(viewAttr(($c['character'] ?? null), 'is_npc')) ? 'Delete NPC' : 'Delete Character'));
        echo '</button></div></form></dialog>';
    }
    echo '
';
    viewFile('treasure_dialog.html', $c);
    echo '
';
    viewFile('character_backpack.html', $c);
    echo '
';
    viewFile('equipment_disposal.html', $c);
    echo '
';
    viewFile('feature_picker.html', $c);
    echo '
';
    viewFile('class_ability_picker.html', $c);
    echo '
';
    viewFile('spell_picker.html', $c);
    echo '
<dialog id="sheet-weapon-picker" class="pw-weapon-picker" aria-labelledby="pw-weapon-picker-title" aria-describedby="pw-weapon-picker-description"></dialog>
';
};
$blocks['page_scripts'] ??= function($c) use (&$blocks) {
    if (isset($c['psionic_classes']['kineticist'])) echo '<script src="/static/kineticist.js?v=1" defer></script>';
    echo '<script src="/static/equipment-disposal.js?v=title-case-labels" defer></script><script src="/static/equipment-state.js?v=20261104-effects-1" defer></script><script src="/static/sheet-formulas.js?v=20261104-1" defer></script><script src="/static/character-portrait.js?v=20261104-header-pencil-1" defer></script><script src="/static/weapon-picker.js?v=title-case-labels" defer></script><script src="/static/deluxe-sheet.js?v=psionics-1" defer></script><script src="/static/character-spells.js?v=multiclass" defer></script><script src="/static/class-abilities.js?v=psionic-groups" defer></script><script src="/static/character-features.js?v=catalog-class-abilities" defer></script><script src="/static/character-actions.js?v=20261104-treasure-1" defer></script><script src="/static/character-treasure.js?v=title-case-labels" defer></script><script src="/static/character-backpack.js?v=title-case-labels" defer></script><script src="/static/character-weapons.js?v=backpack-purchases" defer></script>';
};
viewFile('base.html', $c, $blocks);
