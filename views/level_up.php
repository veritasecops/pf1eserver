<?php
$macros = viewFile('components.html', $c, [], true);
$c['csrf_input'] = $macros['csrf_input'];
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/character-wizard.css?v=20261104-equipment-flow-1"><link rel="stylesheet" href="/static/level-up.css">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<a class="text-button back-link" href="/characters/';
    echo escaped(viewAttr(($c['character'] ?? null), 'id'));
    echo '">Back to character sheet</a>
<div class="page-heading pw-heading"><div>
  <h1>Level up ';
    echo escaped(viewAttr(($c['character'] ?? null), 'name'));
    echo '</h1>
  ';
    if (truth(($c['advancement'] ?? null))) {
        echo '<p>';
        echo escaped(viewAttr(($c['character'] ?? null), 'class_name'));
        echo ' · Level ';
        echo escaped(viewAttr(($c['character'] ?? null), 'level'));
        echo ' → ';
        echo escaped(viewAttr(($c['advancement'] ?? null), 'target'));
        echo ' · ';
        echo escaped(viewAttr(($c['advancement'] ?? null), 'threshold'));
        echo ' XP on the ';
        echo escaped(viewFilter('capitalize', viewAttr(($c['advancement'] ?? null), 'speed')));
        echo ' track</p>';
    }
    echo '
  ';
    if (truth(((truth($_v = ($c['advancement'] ?? null))) ? (op('Lt', viewAttr(($c['advancement'] ?? null), 'target'), viewAttr(($c['advancement'] ?? null), 'eligible_level'))) : $_v))) {
        echo '
  <p>Your XP qualifies you for level ';
        echo escaped(viewAttr(($c['advancement'] ?? null), 'eligible_level'));
        echo '. Save your choices for each level to continue.</p>
  ';
    }
    echo '
</div></div>
';
    if (truth(!truth(($c['advancement'] ?? null)))) {
        echo '
<section class="card padded narrow"><p>This character needs the next XP threshold and a class from the <a href="';
        echo escaped(($c['class_index'] ?? null));
        echo '">Archives of Nethys class index</a> to advance. Level 20 is the maximum.</p></section>
';
    } elseif (truth(viewAttr(($c['advancement'] ?? null), 'missing'))) {
        echo '
<section class="card padded narrow"><p>Fill in and save these values on the character sheet first: ';
        echo escaped(viewFilter('join', viewAttr(($c['advancement'] ?? null), 'missing'), ', '));
        echo '.</p></section>
';
    } else {
        echo '
';
        $c['profile'] = viewAttr(($c['advancement'] ?? null), 'profile');
        echo '
';
        $c['target'] = viewAttr(($c['advancement'] ?? null), 'target');
        echo '
<form method="get" class="card padded narrow">
  <label class="field"><span>Class to advance</span><select name="class_id">
  ';
        $old2 = $c; $items2 = seq(viewAttr(($c['advancement'] ?? null), 'class_options'));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['name'], $c['level']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <option value="';
            echo escaped(($c['key'] ?? null));
            echo '"';
            if (truth((op('Eq', ($c['key'] ?? null), viewAttr(($c['advancement'] ?? null), 'class_id'))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['name'] ?? null));
            echo ' (';
            echo escaped((truth(($c['level'] ?? null)) ? (viewString('level ') . viewString(($c['level'] ?? null)) . viewString(' → ') . viewString(op('Add', ($c['level'] ?? null), 1))) : 'new class, level 1'));
            echo ')</option>
  ';
        }
        $c = $old2;
        echo '
  </select></label>
  ';
        if (truth(viewAttr(($c['advancement'] ?? null), 'specialization'))) {
            echo '
  <label class="field"><span>Vigilante specialization</span><select name="specialization">
    ';
            $old3 = $c; $items3 = seq(pk_list([pk_list(['stalker', 'Stalker']), pk_list(['avenger', 'Avenger'])]));
            foreach (array_values($items3) as $i3 => [$c['value'], $c['label']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '
    <option value="';
                echo escaped(($c['value'] ?? null));
                echo '"';
                if (truth((op('Eq', viewAttr(($c['advancement'] ?? null), 'specialization'), ($c['value'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped(($c['label'] ?? null));
                echo '</option>
    ';
            }
            $c = $old3;
            echo '
  </select></label>
  ';
        }
        echo '
  <button type="submit" class="button">Load class</button>
</form>
';
        if (truth(($c['errors'] ?? null))) {
            echo '<div class="card padded narrow" role="alert"><h2>Review these entries</h2><ul>';
            $old3 = $c; $items3 = seq(($c['errors'] ?? null));
            foreach (array_values($items3) as $i3 => $c['error']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<li>';
                echo escaped(($c['error'] ?? null));
                echo '</li>';
            }
            $c = $old3;
            echo '</ul></div>';
        }
        echo '
<nav class="pw-steps" aria-label="Level-up steps" hidden>
  ';
        $old2 = $c; $items2 = seq(pk_list(['Hit points and abilities', 'Skill ranks', 'Class features and feats']));
        foreach (array_values($items2) as $i2 => $c['label']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <button type="button" data-level-nav="';
            echo escaped(viewAttr(($c['loop'] ?? null), 'index0'));
            echo '"><span>';
            echo escaped(viewAttr(($c['loop'] ?? null), 'index'));
            echo '</span><span class="secondary-text">';
            echo escaped(($c['label'] ?? null));
            echo '</span></button>
  ';
        }
        $c = $old2;
        echo '
</nav>
<form method="post" class="card pw-stage-card" id="level-up-form"
      data-ranks="';
        echo escaped(viewAttr(($c['profile'] ?? null), 'ranks'));
        echo '" data-int="';
        echo escaped(viewAttr(viewAttr(($c['advancement'] ?? null), 'values'), 'ability.int.score'));
        echo '" data-rank-bases="';
        echo escaped(viewFilter('join', viewAttr(($c['advancement'] ?? null), 'rank_bases'), ','));
        echo '" data-human="';
        echo escaped((truth(viewAttr(($c['advancement'] ?? null), 'human')) ? 1 : 0));
        echo '">
  ';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '
  <input type="hidden" name="version" value="';
        echo escaped(viewAttr(($c['character'] ?? null), 'version'));
        echo '">
  <input type="hidden" name="target" value="';
        echo escaped(($c['target'] ?? null));
        echo '">
  <input type="hidden" name="class_id" value="';
        echo escaped(viewAttr(($c['advancement'] ?? null), 'class_id'));
        echo '">
  ';
        if (truth(viewAttr(($c['advancement'] ?? null), 'specialization'))) {
            echo '<input type="hidden" name="specialization" value="';
            echo escaped(viewAttr(($c['advancement'] ?? null), 'specialization'));
            echo '">';
        }
        echo '
  <header class="pw-stage-heading"><div><span class="overline" data-level-position aria-live="polite"></span><a href="';
        echo escaped(viewAttr(($c['profile'] ?? null), 'url'));
        echo '" target="_blank" rel="noopener noreferrer">';
        echo escaped(viewAttr(($c['profile'] ?? null), 'name'));
        echo ' ';
        echo escaped(viewAttr(($c['advancement'] ?? null), 'class_level'));
        echo ' ↗</a>';
        echo escaped($c['source_note'](viewAttr(($c['profile'] ?? null), 'url')));
        echo '</div><span class="pw-level">CHARACTER LEVEL ';
        echo escaped(($c['target'] ?? null));
        echo '</span></header>
  <div class="pw-stage stack">
  <section data-level-step>
    <h2>1. Hit points and abilities</h2>
    <div class="form-grid">
      <label class="field"><span>Hit Die result (d';
        echo escaped(viewAttr(($c['profile'] ?? null), 'hd'));
        echo ')</span><input name="hit_die" type="number" min="1" max="';
        echo escaped(viewAttr(($c['profile'] ?? null), 'hd'));
        echo '" required value="';
        echo escaped(method(($c['submitted'] ?? null), 'get', 'hit_die', ''));
        echo '"></label>
      ';
        if (truth(viewAttr(($c['advancement'] ?? null), 'favored_options'))) {
            echo '
      <label class="field"><span>Second favored class (Half-Elf)</span><select name="second_favored">
        <option value="">Choose later</option>
        ';
            $old3 = $c; $items3 = seq(viewAttr(($c['advancement'] ?? null), 'favored_options'));
            foreach (array_values($items3) as $i3 => [$c['key'], $c['name']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(($c['key'] ?? null));
                echo '"';
                if (truth((op('Eq', method(($c['submitted'] ?? null), 'get', 'second_favored'), ($c['key'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped(($c['name'] ?? null));
                echo '</option>';
            }
            $c = $old3;
            echo '
      </select></label>
      ';
        }
        echo '
      <label class="field"><span>Favored class reward</span><select name="favored">
        ';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['hp', '+1 hit point']), pk_list(['skill', '+1 skill rank']), pk_list(['none', 'None / other reward'])]));
        foreach (array_values($items2) as $i2 => [$c['value'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
        <option value="';
            echo escaped(($c['value'] ?? null));
            echo '"';
            if (truth(((truth($_v = (op('NotEq', ($c['value'] ?? null), 'none')))) ? !truth(viewAttr(($c['advancement'] ?? null), 'is_favored')) : $_v))) {
                echo ' data-requires-favored';
                if (truth((op('NotEq', method(($c['submitted'] ?? null), 'get', 'second_favored'), viewAttr(($c['advancement'] ?? null), 'class_id'))))) {
                    echo ' disabled';
                }
            }
            if (truth((op('Eq', method(($c['submitted'] ?? null), 'get', 'favored', (truth(viewAttr(($c['advancement'] ?? null), 'is_favored')) ? 'hp' : 'none')), ($c['value'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>
        ';
        }
        $c = $old2;
        echo '
      </select></label>
      ';
        if (truth((op('Eq', op('Mod', ($c['target'] ?? null), 4), 0)))) {
            echo '
      <label class="field"><span>Permanent ability increase (+1)</span><select name="ability" required><option value="">Choose an ability</option>
        ';
            $old3 = $c; $items3 = seq(method(($c['abilities'] ?? null), 'items'));
            foreach ($items3 as $i3 => [$c['key'], $c['label']]) { if (!truth(viewAttr(viewAttr(($c['advancement'] ?? null), 'values'), (viewString('ability.') . viewString(($c['key'] ?? null)) . viewString('.score'))))) unset($items3[$i3]); }
            foreach (array_values($items3) as $i3 => [$c['key'], $c['label']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(($c['key'] ?? null));
                echo '"';
                if (truth((op('Eq', method(($c['submitted'] ?? null), 'get', 'ability'), ($c['key'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped(($c['label'] ?? null));
                echo '</option>';
            }
            $c = $old3;
            echo '
      </select></label>
      ';
        }
        echo '
    </div>
    <p>Roll the class Hit Die or enter the value agreed with your GM. The wizard adds your permanent Constitution modifier and the selected reward.</p>
  </section>
  <section data-level-step>
    <h2>2. Skill ranks</h2>
    <p data-rank-budget aria-live="polite">Allocate ';
        echo escaped(viewAttr(($c['profile'] ?? null), 'ranks'));
        echo ' + Intelligence modifier ranks (at least 1), plus any ancestry or favored class rank. An increased Intelligence modifier can grant ranks for earlier levels.</p>
    <p>Any skill can receive ranks, up to ';
        echo escaped(($c['target'] ?? null));
        echo ' ranks per skill. Class skills receive +3 once trained.</p>
    <div class="pw-skill-table"><table><thead><tr><th scope="col">Skill</th><th scope="col">Class skill</th><th scope="col">Current ranks</th><th scope="col">Add ranks</th><th scope="col">New total</th></tr></thead>
    <tbody>';
        $old2 = $c; $items2 = seq(viewAttr(($c['advancement'] ?? null), 'rows'));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['label'], $c['trained'], $c['ranks'], $c['url'], $c['enabled']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
      <tr><th scope="row">';
            if (truth(($c['url'] ?? null))) {
                echo '<a class="level-reference" href="';
                echo escaped(($c['url'] ?? null));
                echo '" target="_blank" rel="noopener noreferrer">';
                echo escaped(($c['label'] ?? null));
                echo '</a>';
                echo escaped($c['source_note'](($c['url'] ?? null)));
            } else {
                echo escaped(($c['label'] ?? null));
            }
            echo '</th>
      <td>';
            echo escaped((truth(($c['trained'] ?? null)) ? 'Yes' : '—'));
            echo '</td><td data-current-ranks>';
            echo escaped(($c['ranks'] ?? null));
            echo '</td>
      <td>';
            if (truth(!truth(($c['enabled'] ?? null)))) {
                echo 'Archived';
            } elseif (truth((op('GtE', ($c['ranks'] ?? null), ($c['target'] ?? null))))) {
                echo 'At limit';
            } else {
                echo '<input type="number" name="rank_';
                echo escaped(($c['key'] ?? null));
                echo '" min="0" max="';
                echo escaped(op('Sub', ($c['target'] ?? null), ($c['ranks'] ?? null)));
                echo '" data-rank-limit="';
                echo escaped(op('Sub', ($c['target'] ?? null), ($c['ranks'] ?? null)));
                echo '" value="';
                echo escaped(method(($c['submitted'] ?? null), 'get', (viewString('rank_') . viewString(($c['key'] ?? null))), ''));
                echo '" aria-label="Ranks to add to ';
                echo escaped(($c['label'] ?? null));
                echo '">';
            }
            echo '</td>
      <td data-new-ranks>';
            echo escaped(($c['ranks'] ?? null));
            echo '</td></tr>
    ';
        }
        $c = $old2;
        echo '</tbody></table></div>
  </section>
  <section data-level-step>
    <h2>3. Class features and feats</h2>
    ';
        if (truth(viewAttr(($c['advancement'] ?? null), 'features'))) {
            echo '<ul>';
            $old3 = $c; $items3 = seq(viewAttr(($c['advancement'] ?? null), 'features'));
            foreach (array_values($items3) as $i3 => $c['feature']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<li>';
                echo escaped(($c['feature'] ?? null));
                echo '</li>';
            }
            $c = $old3;
            echo '</ul>';
        } else {
            echo '<p>No new features appear in this class’s level ';
            echo escaped(viewAttr(($c['advancement'] ?? null), 'class_level'));
            echo ' table.</p>';
        }
        echo '
    ';
        if (truth(((truth($_v = (op('Eq', viewAttr(($c['advancement'] ?? null), 'class_level'), 1)))) ? viewAttr(($c['profile'] ?? null), 'choices') : $_v))) {
            echo '<p>';
            echo escaped(viewAttr(($c['profile'] ?? null), 'choices'));
            echo '</p>';
        }
        echo '
    ';
        $old2 = $c; $items2 = seq(method(method(viewAttr(($c['advancement'] ?? null), 'current'), 'get', 'statistics', new Bag([])), 'items'));
        foreach (array_values($items2) as $i2 => [$c['label'], $c['stat']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<p>';
            echo escaped(($c['label'] ?? null));
            echo ' · ';
            echo escaped(($c['stat'] ?? null));
            echo '</p>';
        }
        $c = $old2;
        echo '
    ';
        if (truth(viewAttr(($c['advancement'] ?? null), 'feat_slots'))) {
            echo '<p>Feat choices are filtered by the prerequisites recorded in the catalog. Open the feat name for any additional rules.</p>';
        }
        echo '
    ';
        if (truth(viewAttr(($c['advancement'] ?? null), 'choices'))) {
            echo '
      ';
            $old3 = $c; $items3 = seq(viewAttr(($c['advancement'] ?? null), 'choices'));
            foreach (array_values($items3) as $i3 => $c['choice']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '
        ';
                $c['index'] = viewAttr(($c['loop'] ?? null), 'index0');
                echo '
        ';
                if (truth((op('In', ($c['index'] ?? null), viewAttr(($c['advancement'] ?? null), 'feat_slots'))))) {
                    echo '
        <fieldset class="level-feat stack" data-feat-slot="';
                    echo escaped(($c['index'] ?? null));
                    echo '" data-feat-kind="';
                    echo escaped(viewAttr(viewAttr(($c['advancement'] ?? null), 'feat_slots'), ($c['index'] ?? null)));
                    echo '">
          <legend>';
                    echo escaped(viewFilter('capitalize', ($c['choice'] ?? null)));
                    echo '</legend>
          <p data-feat-selection aria-live="polite"></p>
          <input type="hidden" name="choice_';
                    echo escaped(($c['index'] ?? null));
                    echo '" value="';
                    echo escaped(method(($c['submitted'] ?? null), 'get', (viewString('choice_') . viewString(($c['index'] ?? null))), ''));
                    echo '">
          <label class="field" data-feat-target hidden><span>Feat choice</span><select name="target_';
                    echo escaped(($c['index'] ?? null));
                    echo '" data-saved="';
                    echo escaped(method(($c['submitted'] ?? null), 'get', (viewString('target_') . viewString(($c['index'] ?? null))), ''));
                    echo '" aria-label="Feat choice"></select></label>
          <label class="field"><span>Search available feats</span><input type="search" data-feat-search autocomplete="off"></label>
          <div class="pw-skill-table"><table><thead><tr><th scope="col">Feat and reference</th><th scope="col">Select</th></tr></thead><tbody data-feat-results></tbody></table></div>
          <button type="button" class="button" data-more-feats hidden>Show more feats</button>
        </fieldset>
        ';
                } elseif (truth((op('In', ($c['index'] ?? null), viewAttr(($c['advancement'] ?? null), 'fighter_weapon_slots'))))) {
                    echo '
        <label class="field"><span>';
                    echo escaped(viewFilter('capitalize', ($c['choice'] ?? null)));
                    echo '</span><select name="choice_';
                    echo escaped(($c['index'] ?? null));
                    echo '" required>
          <option value="">Choose a weapon group</option>
          ';
                    $old5 = $c; $items5 = seq(viewAttr(($c['advancement'] ?? null), 'fighter_weapon_choices'));
                    foreach (array_values($items5) as $i5 => $c['group']) {
                        $c["loop"] = (object)["index0"=>$i5,"index"=>$i5+1,"first"=>$i5===0,"last"=>$i5+1===count($items5)];
                        echo '<option';
                        if (truth((op('Eq', method(($c['submitted'] ?? null), 'get', (viewString('choice_') . viewString(($c['index'] ?? null)))), ($c['group'] ?? null))))) {
                            echo ' selected';
                        }
                        echo '>';
                        echo escaped(($c['group'] ?? null));
                        echo '</option>';
                    }
                    $c = $old5;
                    echo '
        </select></label>
        ';
                } else {
                    echo '
        <label class="field"><span>';
                    echo escaped(viewFilter('capitalize', ($c['choice'] ?? null)));
                    echo '</span><input name="choice_';
                    echo escaped(($c['index'] ?? null));
                    echo '" value="';
                    echo escaped(method(($c['submitted'] ?? null), 'get', (viewString('choice_') . viewString(($c['index'] ?? null))), ''));
                    echo '" maxlength="150" required></label>
        ';
                }
                echo '
      ';
            }
            $c = $old3;
            echo '
    ';
        }
        echo '
  ';
        if (truth(((truth($_v = method(viewAttr(($c['advancement'] ?? null), 'current'), 'get', 'slots'))) ? $_v : method(viewAttr(($c['advancement'] ?? null), 'current'), 'get', 'known')))) {
            echo '
  <section class="stack">
    <h3>Spells and formulae</h3>
    ';
            if (truth(method(viewAttr(($c['advancement'] ?? null), 'current'), 'get', 'slots'))) {
                echo '
    <p>Base slots at ';
                echo escaped(viewAttr(($c['profile'] ?? null), 'name'));
                echo ' ';
                echo escaped(viewAttr(($c['advancement'] ?? null), 'class_level'));
                echo ' · ';
                $old4 = $c; $items4 = seq(viewFilter('dictsort', viewAttr(viewAttr(($c['advancement'] ?? null), 'current'), 'slots')));
                foreach (array_values($items4) as $i4 => [$c['level'], $c['slots']]) {
                    $c["loop"] = (object)["index0"=>$i4,"index"=>$i4+1,"first"=>$i4===0,"last"=>$i4+1===count($items4)];
                    echo escaped(($c['level'] ?? null));
                    echo ': ';
                    echo escaped(($c['slots'] ?? null));
                    if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                        echo ' · ';
                    }
                }
                $c = $old4;
                echo '</p>
    ';
            }
            echo '
    ';
            if (truth(method(viewAttr(($c['advancement'] ?? null), 'current'), 'get', 'prepared'))) {
                echo '
    <p>Spells prepared · ';
                $old4 = $c; $items4 = seq(viewFilter('dictsort', viewAttr(viewAttr(($c['advancement'] ?? null), 'current'), 'prepared')));
                foreach (array_values($items4) as $i4 => [$c['level'], $c['count']]) {
                    $c["loop"] = (object)["index0"=>$i4,"index"=>$i4+1,"first"=>$i4===0,"last"=>$i4+1===count($items4)];
                    echo escaped(($c['level'] ?? null));
                    echo ': ';
                    echo escaped(($c['count'] ?? null));
                    if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                        echo ' · ';
                    }
                }
                $c = $old4;
                echo '</p>
    ';
            }
            echo '
    <p>Add or remove spells from the character sheet after leveling up.</p>
  </section>
  ';
        }
        echo '
    <p>Base attack bonus ';
        echo escaped(viewFilter('format', '%+d', viewAttr(($c['advancement'] ?? null), 'bab')));
        echo ' · Fortitude ';
        echo escaped(viewFilter('format', '%+d', viewAttr(viewAttr(($c['advancement'] ?? null), 'saves'), 0)));
        echo ' · Reflex ';
        echo escaped(viewFilter('format', '%+d', viewAttr(viewAttr(($c['advancement'] ?? null), 'saves'), 1)));
        echo ' · Will ';
        echo escaped(viewFilter('format', '%+d', viewAttr(viewAttr(($c['advancement'] ?? null), 'saves'), 2)));
        echo '</p>
    <p data-level-error role="alert" hidden></p>
  </section>
  </div>
  <footer class="pw-footer">
    <button class="button" type="button" data-level-back hidden>Previous</button>
    <button class="button primary" type="button" data-level-next hidden>Continue</button>
    <button class="button primary" type="submit" data-level-submit>Advance to level ';
        echo escaped(($c['target'] ?? null));
        if (truth((op('Lt', ($c['target'] ?? null), viewAttr(($c['advancement'] ?? null), 'eligible_level'))))) {
            echo ' and continue';
        }
        echo '</button>
  </footer>
</form>
<script type="application/json" id="level-up-feats">';
        echo escaped(viewFilter('tojson', new Bag(['options' => (truth(viewAttr(($c['advancement'] ?? null), 'feat_slots')) ? ($c['feat_options'] ?? null) : new Bag([])), 'owned' => viewAttr(($c['advancement'] ?? null), 'owned_feats'), 'targets' => (truth(viewAttr(($c['advancement'] ?? null), 'feat_slots')) ? viewAttr(($c['advancement'] ?? null), 'feat_targets') : new Bag([])), 'scores' => viewAttr(($c['advancement'] ?? null), 'feat_scores'), 'bab' => viewAttr(($c['advancement'] ?? null), 'feat_bab')])));
        echo '</script>
';
    }
    echo '
';
};
$blocks['page_scripts'] ??= function($c) use (&$blocks) {
    echo '<script src="/static/level-up.js?v=multiclass" defer></script>';
};
viewFile('base.html', $c, $blocks);
