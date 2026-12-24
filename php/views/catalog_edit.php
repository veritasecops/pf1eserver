<?php
$c['text'] = function($name, $label, $value = '', $help = '', $type = 'text') use (&$c) {
    $before = $c; ob_start();
    $c['name'] = $name;
    $c['label'] = $label;
    $c['value'] = $value;
    $c['help'] = $help;
    $c['type'] = $type;
    echo '<label class="field"><span>';
    echo escaped(($c['label'] ?? null));
    echo '</span><input name="';
    echo escaped(($c['name'] ?? null));
    echo '" type="';
    echo escaped(($c['type'] ?? null));
    echo '" value="';
    echo escaped((truth(!truth((($c['value'] ?? null) === null))) ? ($c['value'] ?? null) : ''));
    echo '" ';
    if (truth((op('Eq', ($c['type'] ?? null), 'number')))) {
        echo 'step="';
        echo escaped((truth((op('Eq', ($c['name'] ?? null), 'weight'))) ? '0.01' : '1'));
        echo '"';
    }
    echo ' maxlength="';
    echo escaped((truth(((truth($_v = (op('In', ($c['name'] ?? null), pk_list(['hint', 'special', 'url']))))) ? $_v : ((truth($_v = (op('Eq', ($c['kind'] ?? null), 'equipment')))) ? (op('Eq', ($c['name'] ?? null), 'cost_text')) : $_v))) ? 1000 : (truth((op('Eq', ($c['name'] ?? null), 'source'))) ? 2000 : 120)));
    echo '">';
    if (truth(($c['help'] ?? null))) {
        echo '<span class="secondary-text">';
        echo escaped(($c['help'] ?? null));
        echo '</span>';
    }
    echo '</label>';
    $c = $before; return new SafeHtml(ob_get_clean());
};
$c['check'] = function($name, $label) use (&$c) {
    $before = $c; ob_start();
    $c['name'] = $name;
    $c['label'] = $label;
    echo '<label class="checkbox"><input type="checkbox" name="';
    echo escaped(($c['name'] ?? null));
    echo '" ';
    if (truth(method(($c['item'] ?? null), 'get', ($c['name'] ?? null)))) {
        echo 'checked';
    }
    echo '> ';
    echo escaped(($c['label'] ?? null));
    echo '</label>';
    $c = $before; return new SafeHtml(ob_get_clean());
};
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=20261104-weapons-2">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<header class="page-header"><div><h1>';
    echo escaped((truth(($c['new'] ?? null)) ? (viewString('Add ') . viewString((truth((op('Eq', ($c['kind'] ?? null), 'feats'))) ? 'feat' : (truth((op('Eq', ($c['kind'] ?? null), 'skills'))) ? 'skill' : (truth((op('Eq', ($c['kind'] ?? null), 'armor'))) ? 'armor' : (truth((op('Eq', ($c['kind'] ?? null), 'equipment'))) ? 'equipment item' : (truth((op('Eq', ($c['kind'] ?? null), 'deities'))) ? 'deity' : 'weapon'))))))) : method(($c['item'] ?? null), 'get', 'name', ($c['key'] ?? null))));
    echo '</h1><p>';
    echo escaped(viewAttr(($c['kinds'] ?? null), ($c['kind'] ?? null)));
    echo ' · Catalog version ';
    echo escaped(($c['version'] ?? null));
    echo '</p></div><a class="button" href="';
    echo escaped(($c['catalog_back'] ?? null));
    echo '">Back to catalog</a></header>';
    viewFile('admin_tabs.html', $c);
    echo '
';
    if (truth(($c['errors'] ?? null))) {
        echo '<div class="alert error" role="alert">';
        $old2 = $c; $items2 = seq(($c['errors'] ?? null));
        foreach (array_values($items2) as $i2 => $c['error']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<p>';
            echo escaped(($c['error'] ?? null));
            echo '</p>';
        }
        $c = $old2;
        echo '</div>';
    }
    echo '
<form method="post" action="/administration/catalog/';
    echo escaped(($c['kind'] ?? null));
    echo '" class="card form-card catalog-editor">
<input type="hidden" name="csrf" value="';
    echo escaped(($c['csrf'] ?? null));
    echo '"><input type="hidden" name="version" value="';
    echo escaped(($c['version'] ?? null));
    echo '"><input type="hidden" name="new" value="';
    echo escaped((truth(($c['new'] ?? null)) ? '1' : '0'));
    echo '">
<h2>Catalog entry</h2>
';
    if (truth(($c['new'] ?? null))) {
        echo escaped($c['text']('key', (truth((op('Eq', ($c['kind'] ?? null), 'feats'))) ? 'Feat name' : 'Stable identifier'), ($c['key'] ?? null), 'This identifier cannot be renamed after creation. Use lowercase words separated by hyphens for skills and weapons.'));
    } else {
        echo '<input type="hidden" name="key" value="';
        echo escaped(($c['key'] ?? null));
        echo '"><p>Stable identifier: <strong>';
        echo escaped(($c['key'] ?? null));
        echo '</strong></p>';
    }
    echo '
';
    if (truth((op('NotEq', ($c['kind'] ?? null), 'feats')))) {
        echo escaped($c['text']('name', 'Display name', method(($c['item'] ?? null), 'get', 'name', '')));
    }
    echo '
';
    echo escaped($c['check']('enabled', 'Available for selection'));
    echo '<p class="hint">Archiving preserves saved selections and existing character snapshots. Archived feats cannot be selected when completing a new character.</p>
';
    if (truth((op('In', ($c['kind'] ?? null), pk_list(['feats', 'skills']))))) {
        echo escaped($c['text']('url', 'Reference URL', method(($c['item'] ?? null), 'get', 'url', ''), 'Link to the individual AoN entry, or another reference for a custom entry.', 'url'));
    }
    echo '
';
    if (truth((op('NotIn', ($c['kind'] ?? null), pk_list(['weapons', 'armor']))))) {
        echo '<label class="field"><span>Publication source</span><input name="source" value="';
        echo escaped(method(($c['item'] ?? null), 'get', 'source', ''));
        echo '" maxlength="2000"><span class="secondary-text">Book title and page, as listed under Source on AoN.</span></label>';
    }
    echo '
';
    if (truth(((truth($_v = (op('In', ($c['kind'] ?? null), pk_list(['feats', 'skills', 'deities']))))) ? $c['weapon_url'](method(($c['item'] ?? null), 'get', 'url', '')) : $_v))) {
        echo '<p><a class="text-button" href="';
        echo escaped($c['weapon_url'](viewAttr(($c['item'] ?? null), 'url')));
        echo '" target="_blank" rel="noopener noreferrer">Open reference ↗</a>';
        echo escaped($c['source_note']($c['weapon_url'](viewAttr(($c['item'] ?? null), 'url'))));
        echo '</p>';
    }
    echo '
';
    if (truth((op('Eq', ($c['kind'] ?? null), 'feats')))) {
        echo '
<input type="hidden" name="categories_present" value="1">
<details><summary>Feat categories';
        if (truth(viewAttr(($c['item'] ?? null), 'categories'))) {
            echo ' · ';
            echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'categories'), ', '));
        }
        echo '</summary>
<div class="form-grid">';
        $old2 = $c; $items2 = seq(($c['feat_categories'] ?? null));
        foreach (array_values($items2) as $i2 => $c['label']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<label class="checkbox"><input type="checkbox" name="categories" value="';
            echo escaped(($c['label'] ?? null));
            echo '"';
            if (truth((op('In', ($c['label'] ?? null), method(($c['item'] ?? null), 'get', 'categories', pk_list([])))))) {
                echo ' checked';
            }
            echo '> ';
            echo escaped(($c['label'] ?? null));
            echo '</label>';
        }
        $c = $old2;
        echo '</div>
</details>
';
        echo escaped($c['text']('hint', 'Effect and conditional rules', method(($c['item'] ?? null), 'get', 'hint', ''), 'Describe conditional effects here. This text is shown in the wizard; only the numerical modifiers below are calculated.'));
        echo '
<div class="form-grid">';
        echo escaped($c['check']('combat', 'Combat feat (eligible for fighter bonus slot)'));
        echo escaped($c['check']('monk', 'Eligible for first-level monk bonus slot'));
        echo escaped($c['check']('repeatable', 'Repeatable with different skill or weapon choices'));
        echo escaped($c['check']('finesse', 'Use Dexterity to attack with eligible finesse weapons'));
        echo '</div>
<label class="field"><span>Additional selection</span><select name="choice">';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['', 'None']), pk_list(['skill', 'Skill']), pk_list(['weapon', 'Weapon'])]));
        foreach (array_values($items2) as $i2 => [$c['value'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped((truth(!truth((($c['value'] ?? null) === null))) ? ($c['value'] ?? null) : ''));
            echo '" ';
            if (truth((op('Eq', method(($c['item'] ?? null), 'get', 'choice', ''), ($c['value'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label>
<div class="form-grid">
<label class="field"><span>Mastery category</span><select name="mastery"><option value="">None</option>';
        $old2 = $c; $items2 = seq(pk_list(['armor', 'shield', 'weapon']));
        foreach (array_values($items2) as $i2 => $c['category']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['category'] ?? null));
            echo '"';
            if (truth((op('Eq', viewAttr(($c['item'] ?? null), 'mastery'), ($c['category'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(viewFilter('capitalize', ($c['category'] ?? null)));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label>
';
        echo escaped($c['check']('pfs_marked', 'Marked PFS Legal by the reference'));
        echo '
</div>
<h2>Prerequisites</h2>
<label class="field"><span>Additional prerequisites for manual review</span><textarea name="prerequisite_notes" maxlength="2000">';
        echo escaped(method(($c['item'] ?? null), 'get', 'prerequisite_notes', ''));
        echo '</textarea></label><p class="hint">First-level monk bonus slots waive ability, base attack, and prerequisite-feat requirements.</p>
<div class="form-grid">';
        $old2 = $c; $items2 = seq(method(($c['abilities'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['ability'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['text'](($c['ability'] ?? null), (viewString(($c['label'] ?? null)) . viewString(' minimum')), method(($c['item'] ?? null), 'get', ($c['ability'] ?? null), 0), '0 means no requirement.', 'number'));
        }
        $c = $old2;
        echo escaped($c['text']('bab', 'Minimum base attack bonus', method(($c['item'] ?? null), 'get', 'bab', 0), '', 'number'));
        echo '<label class="field"><span>Required feat</span><select name="requires"><option value="">None</option>';
        $old2 = $c; $items2 = seq(viewFilter('sort', ($c['feats'] ?? null)));
        foreach (array_values($items2) as $i2 => $c['name']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            if (truth((op('NotEq', ($c['name'] ?? null), ($c['key'] ?? null))))) {
                echo '<option ';
                if (truth((op('Eq', method(($c['item'] ?? null), 'get', 'requires'), ($c['name'] ?? null))))) {
                    echo 'selected';
                }
                echo '>';
                echo escaped(($c['name'] ?? null));
                echo '</option>';
            }
        }
        $c = $old2;
        echo '</select></label></div>
<h2>Calculated modifiers</h2><p class="hint">These values affect first-level creation totals. Bonuses from different feats add together. The same feat and choice never stack with themselves. A zero adds no modifier.</p>
<div class="form-grid">';
        $old2 = $c; $items2 = seq(method(($c['effects'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['target'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['text']((viewString('effect.') . viewString(($c['target'] ?? null))), ($c['label'] ?? null), method(method(($c['item'] ?? null), 'get', 'effects', new Bag([])), 'get', ($c['target'] ?? null), 0), '', 'number'));
        }
        $c = $old2;
        echo '</div>
<details><summary>Bonuses to specific skills</summary><div class="form-grid">';
        $old2 = $c; $items2 = seq(viewFilter('dictsort', ($c['skills'] ?? null)));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['skill']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['text']((viewString('effect.skill:') . viewString(($c['id'] ?? null))), viewAttr(($c['skill'] ?? null), 'name'), method(method(($c['item'] ?? null), 'get', 'effects', new Bag([])), 'get', (viewString('skill:') . viewString(($c['id'] ?? null))), 0), '', 'number'));
        }
        $c = $old2;
        echo '</div></details>
<div class="inline-note">Conditional attacks, damage trades, proximity, attacks of opportunity, proficiency, and temporary effects require manual handling during play. Enter their rules above; adding prose does not create a calculated effect.</div>
';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'skills')))) {
        echo '
<div class="form-grid"><label class="field"><span>Governing ability</span><select name="ability">';
        $old2 = $c; $items2 = seq(method(($c['abilities'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['value'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped((truth(!truth((($c['value'] ?? null) === null))) ? ($c['value'] ?? null) : ''));
            echo '" ';
            if (truth((op('Eq', method(($c['item'] ?? null), 'get', 'ability'), ($c['value'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label>';
        echo escaped($c['text']('bonus', 'Catalog skill modifier', method(($c['item'] ?? null), 'get', 'bonus', 0), 'Adds to the skill total for every class.', 'number'));
        echo '</div>
';
        echo escaped($c['check']('armor', 'Apply equipped armor and shield check penalties'));
        echo escaped($c['check']('trained', 'Mark as trained only on the character sheet'));
        echo '
<h2>Class skill lists</h2><p class="hint">Any class can invest ranks in this skill. The classes selected below receive the fixed +3 class-skill bonus when at least one rank is invested. This edits the class lists, not individual character exceptions.</p>
<div class="form-grid">';
        $old2 = $c; $items2 = seq(method(($c['classes'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['cls']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<label class="checkbox"><input type="checkbox" name="classes" value="';
            echo escaped(($c['id'] ?? null));
            echo '" ';
            if (truth((op('In', ($c['id'] ?? null), method(($c['item'] ?? null), 'get', 'classes', pk_list([])))))) {
                echo 'checked';
            }
            echo '> ';
            echo escaped(viewAttr(($c['cls'] ?? null), 'name'));
            echo '</label>';
        }
        $c = $old2;
        echo '</div>
<div class="inline-note">Racial bonuses and size adjustments remain part of the race rules: keen senses +2 Perception; half-orc +2 Intimidate; halfling +2 Acrobatics/Climb; Small size +4 Stealth and +2 Fly. Feat modifiers are edited in the Feats catalog. The trained-only marker describes usability; the wizard does not simulate individual skill actions.</div>
';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'deities')))) {
        echo '
';
        echo escaped($c['text']('url', 'Description link', method(($c['item'] ?? null), 'get', 'url', ''), 'The individual AoN page when available; other description links are retained.', 'url'));
        echo '
<p class="hint">Atheism represents a belief without a deity. Archiving removes a choice from new selections while retaining it on characters that already selected it.</p>
';
        if (truth(method(($c['item'] ?? null), 'get', 'sections'))) {
            echo '<p>Source sections: ';
            echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'sections'), ' · '));
            echo '</p>';
        }
        echo '
';
        if (truth(method(($c['item'] ?? null), 'get', 'regions'))) {
            echo '<p>Regions: ';
            echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'regions'), ' · '));
            echo '</p>';
        }
        echo '
';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
        echo '
<h2>Equipment details</h2>
<div class="form-grid">
<label class="field"><span>Equipment group</span><select name="group">';
        $old2 = $c; $items2 = seq(($c['equipment_groups'] ?? null));
        foreach (array_values($items2) as $i2 => $c['label']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option';
            if (truth((op('Eq', viewAttr(($c['item'] ?? null), 'group'), ($c['label'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label>
';
        echo escaped($c['text']('url', 'Reference URL', method(($c['item'] ?? null), 'get', 'url', ''), 'The item name opens this link.', 'url'));
        echo '
';
        echo escaped($c['text']('cost_text', 'Published price', method(($c['item'] ?? null), 'get', 'cost_text', ''), 'Enter a fixed price such as 5 gp, or describe the variable price.'));
        echo '
';
        echo escaped($c['text']('weight_text', 'Published weight', method(($c['item'] ?? null), 'get', 'weight_text', '')));
        echo '
</div>
<label class="field"><span>Categories (one per line)</span><textarea name="equipment_categories" maxlength="1000">';
        echo escaped(viewFilter('join', method(($c['item'] ?? null), 'get', 'categories', pk_list([])), '
'));
        echo '</textarea></label>
<label class="field"><span>Published statistics and notes</span><textarea name="details" maxlength="3000">';
        echo escaped(method(($c['item'] ?? null), 'get', 'details', ''));
        echo '</textarea></label>
';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'armor')))) {
        echo '
<label class="field"><span>Armor category</span><select name="category">';
        $old2 = $c; $items2 = seq(method(($c['armor_categories'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['id'] ?? null));
            echo '" ';
            if (truth((op('Eq', method(($c['item'] ?? null), 'get', 'category', 'light'), ($c['id'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label>
';
        echo escaped($c['text']('url', 'Armor reference URL', method(($c['item'] ?? null), 'get', 'url', ''), 'Links on the sheet use the current catalog.', 'url'));
        echo '
<h2>Price and weight</h2><div class="form-grid">';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['cost', 'Cost in copper pieces']), pk_list(['weight', 'Weight in pounds'])]));
        foreach (array_values($items2) as $i2 => [$c['name'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['text'](($c['name'] ?? null), ($c['label'] ?? null), method(($c['item'] ?? null), 'get', ($c['name'] ?? null)), 'Leave blank for special values.', 'number'));
        }
        $c = $old2;
        echo '</div>
<h2>Modifiers</h2><div class="form-grid">';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['armor', 'Armor bonus']), pk_list(['shield', 'Shield bonus']), pk_list(['max_dex', 'Maximum Dexterity bonus (100 = unlimited)']), pk_list(['acp', 'Armor check penalty']), pk_list(['spell_failure', 'Arcane spell failure percent']), pk_list(['speed_30', 'Speed for base 30 ft.']), pk_list(['speed_20', 'Speed for base 20 ft.'])]));
        foreach (array_values($items2) as $i2 => [$c['name'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['text'](($c['name'] ?? null), ($c['label'] ?? null), method(($c['item'] ?? null), 'get', ($c['name'] ?? null)), '', 'number'));
        }
        $c = $old2;
        echo '</div>
<h2>Published values and reference</h2><div class="form-grid">';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['cost_text', 'Published price']), pk_list(['weight_text', 'Published weight']), pk_list(['bonus_text', 'Published armor/shield bonus']), pk_list(['max_dex_text', 'Published maximum Dexterity']), pk_list(['acp_text', 'Published check penalty']), pk_list(['spell_failure_text', 'Published spell failure']), pk_list(['speed_30_text', 'Published 30 ft. speed']), pk_list(['speed_20_text', 'Published 20 ft. speed']), pk_list(['source', 'Source'])]));
        foreach (array_values($items2) as $i2 => [$c['name'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['text'](($c['name'] ?? null), ($c['label'] ?? null), method(($c['item'] ?? null), 'get', ($c['name'] ?? null), '')));
        }
        $c = $old2;
        echo '</div>
<label class="field"><span>Aliases</span><textarea name="aliases" rows="3" maxlength="2000">';
        echo escaped(viewFilter('join', method(($c['item'] ?? null), 'get', 'aliases', pk_list([])), '
'));
        echo '</textarea></label>
<label class="field"><span>Notes and conditional effects</span><textarea name="notes" rows="4" maxlength="3000">';
        echo escaped(method(($c['item'] ?? null), 'get', 'notes', ''));
        echo '</textarea></label>
<p class="hint">Buying armor adds it to inventory. In the wizard, select equipped armor and shield to apply their bonuses. Sheet purchases preserve existing AC modifiers; buying an item does not equip it. Conditional effects require adjudication.</p>
';
    } else {
        echo '
<div class="form-grid"><label class="field"><span>Proficiency</span><select name="group">';
        $old2 = $c; $items2 = seq(method(($c['weapon_groups'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['id'] ?? null));
            echo '" ';
            if (truth((op('Eq', method(($c['item'] ?? null), 'get', 'group', 'simple'), ($c['id'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label><label class="field"><span>Weapon category</span><select name="category">';
        $old2 = $c; $items2 = seq(method(($c['weapon_categories'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['id'] ?? null));
            echo '" ';
            if (truth((op('Eq', method(($c['item'] ?? null), 'get', 'category', 'one-handed'), ($c['id'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select></label></div>
';
        echo escaped($c['text']('url', 'Weapon reference URL', method(($c['item'] ?? null), 'get', 'url', ''), 'Use the individual weapon link from the source table. Links update on existing character sheets too.', 'url'));
        echo '
';
        if (truth($c['weapon_url'](method(($c['item'] ?? null), 'get', 'url', '')))) {
            echo '<p><a class="text-button" href="';
            echo escaped($c['weapon_url'](viewAttr(($c['item'] ?? null), 'url')));
            echo '" target="_blank" rel="noopener noreferrer">Open weapon reference ↗</a>';
            echo escaped($c['source_note']($c['weapon_url'](viewAttr(($c['item'] ?? null), 'url'))));
            echo '</p>';
        }
        echo '
<h2>Table statistics</h2><div class="form-grid">';
        echo escaped($c['text']('cost', 'Cost in copper pieces', method(($c['item'] ?? null), 'get', 'cost', 0), '100 copper = 1 gold. Leave blank for special, additional, or variable prices.', 'number'));
        echo escaped($c['text']('cost_text', 'Published price / qualifier', method(($c['item'] ?? null), 'get', 'cost_text', ''), 'Preserves values such as 3 gp/9 gp, special, or +50 gp.'));
        echo escaped($c['text']('weight', 'Weight in pounds', method(($c['item'] ?? null), 'get', 'weight', 0), 'Small weapons weigh half. Leave blank when the weight needs adjudication.', 'number'));
        echo escaped($c['text']('weight_text', 'Published weight / qualifier', method(($c['item'] ?? null), 'get', 'weight_text', '')));
        echo escaped($c['text']('damage', 'Medium damage', method(($c['item'] ?? null), 'get', 'damage', '1d6'), 'Supports double weapons, flat damage, —, and see text.'));
        echo escaped($c['text']('small_damage', 'Small damage', method(($c['item'] ?? null), 'get', 'small_damage', '1d4')));
        echo escaped($c['text']('critical', 'Critical', method(($c['item'] ?? null), 'get', 'critical', '')));
        echo escaped($c['text']('range', 'Range increment', method(($c['item'] ?? null), 'get', 'range', '')));
        echo escaped($c['text']('damage_type', 'Damage type', method(($c['item'] ?? null), 'get', 'damage_type', ''), 'B, P, S, combinations, or another damage type.'));
        echo escaped($c['text']('special', 'Special qualities', method(($c['item'] ?? null), 'get', 'special', '')));
        echo escaped($c['text']('source', 'Publication source', method(($c['item'] ?? null), 'get', 'source', '')));
        echo '</div>
';
        if (truth(((truth($_v = ((truth($_v = method(($c['item'] ?? null), 'get', 'detail_proficiency'))) ? $_v : method(($c['item'] ?? null), 'get', 'weapon_groups')))) ? $_v : method(($c['item'] ?? null), 'get', 'detail_stats')))) {
            echo '
<h2>Published details</h2>
<dl>
  ';
            if (truth(method(($c['item'] ?? null), 'get', 'detail_proficiency'))) {
                echo '<dt>Detail proficiency</dt><dd>';
                echo escaped(viewAttr(($c['item'] ?? null), 'detail_proficiency'));
                echo '</dd>';
            }
            echo '
  ';
            if (truth(method(($c['item'] ?? null), 'get', 'weapon_groups'))) {
                echo '<dt>Weapon groups</dt><dd>';
                echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'weapon_groups'), '; '));
                echo '</dd>';
            }
            echo '
  ';
            $old3 = $c; $items3 = seq(method(method(($c['item'] ?? null), 'get', 'detail_stats', new Bag([])), 'items'));
            foreach (array_values($items3) as $i3 => [$c['label'], $c['value']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<dt>';
                echo escaped(($c['label'] ?? null));
                echo '</dt><dd>';
                echo escaped(($c['value'] ?? null));
                echo '</dd>';
            }
            $c = $old3;
            echo '
</dl>
';
        }
        echo '
<h2>Calculation settings</h2><div class="form-grid">';
        echo escaped($c['check']('ranged', 'Ranged attack (use Dexterity to hit)'));
        echo escaped($c['check']('thrown', 'Thrown weapon'));
        echo escaped($c['check']('add_strength', 'Add Strength to ranged damage (thrown weapons and slings)'));
        echo escaped($c['check']('bow', 'Bow (apply negative Strength to damage)'));
        echo escaped($c['check']('two_handed', 'Two-handed melee (1.5 × positive Strength to damage)'));
        echo escaped($c['check']('finesse', 'Eligible for Weapon Finesse'));
        echo escaped($c['text']('strength_rating', 'Composite bow Strength rating', method(($c['item'] ?? null), 'get', 'strength_rating'), 'Maximum positive Strength damage bonus. Blank for an ordinary bow; 0 is a composite +0 bow.', 'number'));
        echo '</div>
<label class="field"><span>Aliases</span><textarea name="aliases" rows="3" maxlength="2000">';
        echo escaped(viewFilter('join', method(($c['item'] ?? null), 'get', 'aliases', pk_list([])), '
'));
        echo '</textarea><span class="secondary-text">One name per line. Aliases preserve reference links for older weapon names.</span></label>
<label class="field"><span>Weapon notes</span><textarea name="notes" rows="4" maxlength="3000">';
        echo escaped(method(($c['item'] ?? null), 'get', 'notes', ''));
        echo '</textarea></label>
<div class="inline-note">Table statistics seed new character sheets. Existing combat statistics stay with their creation snapshot; reference links use the current catalog. Conditional qualities, double-weapon fighting, proficiency, range penalties, and ammunition effects need manual adjudication. Unknown prices must be entered under Other equipment cost in the wizard; unknown weights are excluded from its weight total.</div>
';
    }
    echo '
<div class="form-actions"><button class="button primary">Save catalog entry</button><a class="button" href="';
    echo escaped(($c['catalog_back'] ?? null));
    echo '">Cancel</a></div></form>
';
};
viewFile('base.html', $c, $blocks);
