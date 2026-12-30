<?php
$c['control'] = function($key, $caption = null, $bare = false, $rows = 3, $hidden = false) use (&$c) {
    $before = $c; ob_start();
    $c['key'] = $key;
    $c['caption'] = $caption;
    $c['bare'] = $bare;
    $c['rows'] = $rows;
    $c['hidden'] = $hidden;
    $c['meta'] = viewAttr(($c['sheet_fields'] ?? null), ($c['key'] ?? null));
    echo '
';
    if (truth((op('Eq', viewAttr(($c['meta'] ?? null), 'kind'), 'deity')))) {
        echo '<label class="ds-field"><span>';
        echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
        echo '</span>
<select id="ds-';
        echo escaped(($c['key'] ?? null));
        echo '" name="';
        echo escaped(($c['key'] ?? null));
        echo '" aria-label="Change Deity Or Belief"><option value="">Choose Deity Or Belief</option>';
        $old2 = $c; $items2 = seq(($c['deity_options'] ?? null));
        foreach (array_values($items2) as $i2 => $c['item']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(viewAttr(($c['item'] ?? null), 'id'));
            echo '" data-reference-url="';
            echo escaped(viewAttr(($c['item'] ?? null), 'url'));
            echo '"';
            if (truth((op('Eq', method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null)), viewAttr(($c['item'] ?? null), 'id'))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(viewAttr(($c['item'] ?? null), 'name'));
            echo '</option>';
        }
        $c = $old2;
        echo '</select>
</label>
';
    } elseif (truth(((truth($_v = ((truth($_v = (op('Eq', ($c['key'] ?? null), 'class_name')))) ? ($c['class_url'] ?? null) : $_v))) ? !truth(($c['hidden'] ?? null)) : $_v))) {
        echo '
<div class="ds-field"><span>';
        echo escaped($c['sheet_label'](viewAttr(($c['meta'] ?? null), 'label')));
        echo '</span>
  <a class="ds-class-link" href="';
        echo escaped(($c['class_url'] ?? null));
        echo '" target="_blank" rel="noopener noreferrer">';
        echo escaped(method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null), ''));
        echo '</a>';
        echo escaped($c['source_note'](($c['class_url'] ?? null)));
        echo '
  ';
        echo escaped($c['control'](($c['key'] ?? null), bare: true, hidden: true));
        echo '
</div>
';
    } else {
        echo '
';
        if (truth(!truth(($c['bare'] ?? null)))) {
            echo '<label class="ds-field" for="ds-';
            echo escaped(($c['key'] ?? null));
            echo '"><span>';
            echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
            echo '</span>';
        }
        echo '
';
        if (truth((op('Eq', viewAttr(($c['meta'] ?? null), 'kind'), 'textarea')))) {
            echo '<textarea id="ds-';
            echo escaped(($c['key'] ?? null));
            echo '" name="';
            echo escaped(($c['key'] ?? null));
            echo '" rows="';
            echo escaped(($c['rows'] ?? null));
            echo '" maxlength="';
            echo escaped(viewAttr(($c['meta'] ?? null), 'maximum'));
            echo '"';
            if (truth(($c['bare'] ?? null))) {
                echo ' aria-label="';
                echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
                echo '"';
            }
            echo '>';
            echo escaped(method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null), ''));
            echo '</textarea>
';
        } elseif (truth(viewAttr(($c['meta'] ?? null), 'options'))) {
            echo '
';
            $c['current'] = method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null), '');
            echo '
<select id="ds-';
            echo escaped(($c['key'] ?? null));
            echo '" name="';
            echo escaped(($c['key'] ?? null));
            echo '" aria-label="';
            echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
            echo '">
  <option value=""></option>
  ';
            $old3 = $c; $items3 = seq(viewAttr(($c['meta'] ?? null), 'options'));
            foreach (array_values($items3) as $i3 => $c['option']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '
  <option value="';
                echo escaped(($c['option'] ?? null));
                echo '"';
                if (truth((op('Eq', ($c['current'] ?? null), ($c['option'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped(($c['option'] ?? null));
                echo '</option>
  ';
            }
            $c = $old3;
            echo '
  ';
            if (truth(((truth($_v = ($c['current'] ?? null))) ? (op('NotIn', ($c['current'] ?? null), viewAttr(($c['meta'] ?? null), 'options'))) : $_v))) {
                echo '<option value="';
                echo escaped(($c['current'] ?? null));
                echo '" selected>';
                echo escaped(($c['current'] ?? null));
                echo '</option>';
            }
            echo '
</select>
';
        } elseif (truth((op('Eq', viewAttr(($c['meta'] ?? null), 'kind'), 'select')))) {
            echo '<select id="ds-';
            echo escaped(($c['key'] ?? null));
            echo '" name="';
            echo escaped(($c['key'] ?? null));
            echo '" aria-label="';
            echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
            echo '"><option value="">Choose Alignment</option>';
            $old3 = $c; $items3 = seq(method(($c['alignments'] ?? null), 'items'));
            foreach (array_values($items3) as $i3 => [$c['value'], $c['label']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(($c['value'] ?? null));
                echo '"';
                if (truth((op('Eq', method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null)), ($c['value'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped($c['sheet_label'](($c['label'] ?? null)));
                echo '</option>';
            }
            $c = $old3;
            echo '</select>
';
        } elseif (truth((op('Eq', viewAttr(($c['meta'] ?? null), 'kind'), 'checkbox')))) {
            echo '<input id="ds-';
            echo escaped(($c['key'] ?? null));
            echo '" name="';
            echo escaped(($c['key'] ?? null));
            echo '" type="checkbox" value="1"';
            if (truth((op('Eq', method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null)), '1')))) {
                echo ' checked';
            }
            echo ' aria-label="';
            echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
            echo '"';
            if (truth(method(($c['key'] ?? null), 'endswith', '.equipped'))) {
                echo ' data-equipment-equipped';
                if (truth(!truth(method(($c['deluxe'] ?? null), 'get', (viewString(method(($c['key'] ?? null), 'removesuffix', 'equipped')) . viewString('name')), '')))) {
                    echo ' disabled';
                }
            }
            echo '>
';
        } else {
            echo '<input id="ds-';
            echo escaped(($c['key'] ?? null));
            echo '" name="';
            echo escaped(($c['key'] ?? null));
            echo '" type="';
            echo escaped((truth((op('Eq', viewAttr(($c['meta'] ?? null), 'kind'), 'number'))) ? 'number' : 'text'));
            echo '" value="';
            echo escaped(method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null), ''));
            echo '"';
            if (truth(($c['hidden'] ?? null))) {
                echo ' hidden';
            }
            if (truth((op('Eq', viewAttr(($c['meta'] ?? null), 'kind'), 'number')))) {
                if (str_starts_with($key, 'psi_')) echo ' min="0" max="999999"';
                echo ' step="';
                echo str_starts_with($key, 'psi_') ? '1' : escaped((truth(((truth($_v = ((truth($_v = (op('Eq', ($c['key'] ?? null), 'level')))) ? $_v : method(($c['key'] ?? null), 'endswith', '.ranks')))) ? $_v : (op('Eq', ($c['key'] ?? null), 'experience')))) ? '1' : 'any'));
                echo '"';
                if (truth((op('Eq', ($c['key'] ?? null), 'level')))) {
                    echo ' min="1" max="20"';
                } elseif (truth((op('Eq', ($c['key'] ?? null), 'experience')))) {
                    echo ' min="0" max="1000000000"';
                }
            } else {
                echo ' maxlength="';
                echo escaped(viewAttr(($c['meta'] ?? null), 'maximum'));
                echo '"';
            }
            if (truth((op('In', ($c['key'] ?? null), ($c['readonly_fields'] ?? null))))) {
                echo ' readonly';
            }
            if (truth(method(($c['sheet_formulas'] ?? null), 'get', ($c['key'] ?? null)))) {
                echo ' data-sheet-formula="';
                echo escaped(viewAttr(($c['sheet_formulas'] ?? null), ($c['key'] ?? null)));
                echo '" title="';
                echo escaped(viewAttr(($c['sheet_formulas'] ?? null), ($c['key'] ?? null)));
                echo '"';
            }
            if (truth((op('In', ($c['key'] ?? null), pk_list(['name', 'level']))))) {
                echo ' required';
            }
            if (truth(($c['bare'] ?? null))) {
                echo ' aria-label="';
                echo escaped($c['sheet_label'](((truth($_v = ($c['caption'] ?? null))) ? $_v : viewAttr(($c['meta'] ?? null), 'label'))));
                echo '"';
            }
            echo '>';
        }
        echo '
';
        if (truth(!truth(($c['bare'] ?? null)))) {
            echo '</label>';
        }
        echo '
';
    }
    $c = $before; return new SafeHtml(ob_get_clean());
};
echo '
';
$c['table'] = function($prefix, $columns, $count) use (&$c) {
    $before = $c; ob_start();
    $c['prefix'] = $prefix;
    $c['columns'] = $columns;
    $c['count'] = $count;
    $c['short_headers'] = (truth((op('Eq', ($c['prefix'] ?? null), 'weapon'))) ? new Bag(['ammunition' => 'Ammo', 'proficiency' => 'Prof.']) : new Bag([]));
    echo '
<div class="ds-table-scroll" tabindex="0" role="region" aria-label="';
    echo escaped(viewFilter('capitalize', ($c['prefix'] ?? null)));
    echo ' Entries"><table class="ds-table ds-';
    echo escaped(($c['prefix'] ?? null));
    echo '"><thead><tr>';
    $old1 = $c; $items1 = seq(($c['columns'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<th scope="col"';
        if (truth(((truth($_v = (op('Eq', ($c['key'] ?? null), 'notes')))) ? (op('In', ($c['prefix'] ?? null), pk_list(['weapon', 'armor']))) : $_v))) {
            echo ' class="ds-inventory-notes"';
        }
        echo '>';
        echo escaped($c['sheet_label'](method(($c['short_headers'] ?? null), 'get', ($c['key'] ?? null), ($c['label'] ?? null))));
        echo '</th>';
    }
    $c = $old1;
    if (truth((op('In', ($c['prefix'] ?? null), pk_list(['weapon', 'armor']))))) {
        echo '<th scope="col" class="ds-inventory-actions">Actions</th>';
    }
    echo '</tr></thead><tbody>';
    $old1 = $c; $items1 = seq(pk_range(($c['count'] ?? null)));
    foreach (array_values($items1) as $i1 => $c['row']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<tr>';
        $old2 = $c; $items2 = seq(($c['columns'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<td';
            if (truth(((truth($_v = (op('Eq', ($c['key'] ?? null), 'notes')))) ? (op('In', ($c['prefix'] ?? null), pk_list(['weapon', 'armor']))) : $_v))) {
                echo ' class="ds-inventory-notes"';
            }
            echo '>';
            if (truth(((truth($_v = (op('In', ($c['prefix'] ?? null), pk_list(['weapon', 'armor']))))) ? (op('Eq', ($c['key'] ?? null), 'name')) : $_v))) {
                $c['reference'] = method((truth((op('Eq', ($c['prefix'] ?? null), 'weapon'))) ? ($c['weapon_links'] ?? null) : ($c['armor_links'] ?? null)), 'get', viewFilter('string', ($c['row'] ?? null)));
                echo escaped($c['control']((viewString(($c['prefix'] ?? null)) . viewString('.') . viewString(($c['row'] ?? null)) . viewString('.name')), bare: true, hidden: !truth((($c['reference'] ?? null) === null))));
                echo '<a class="ds-equipment-name" data-';
                echo escaped(($c['prefix'] ?? null));
                echo '-reference="';
                echo escaped(($c['row'] ?? null));
                echo '" ';
                if (truth(($c['reference'] ?? null))) {
                    echo 'href="';
                    echo escaped(viewAttr(($c['reference'] ?? null), 'url'));
                    echo '"';
                } else {
                    echo 'hidden';
                }
                echo ' target="_blank" rel="noopener noreferrer">';
                echo escaped((truth(($c['reference'] ?? null)) ? viewAttr(($c['reference'] ?? null), 'name') : ''));
                echo '</a>';
                echo escaped($c['source_note'](viewAttr(($c['reference'] ?? null), 'url')));
            } else {
                echo escaped($c['control']((viewString(($c['prefix'] ?? null)) . viewString('.') . viewString(($c['row'] ?? null)) . viewString('.') . viewString(($c['key'] ?? null))), bare: true));
            }
            echo '</td>';
        }
        $c = $old2;
        if (truth((op('In', ($c['prefix'] ?? null), pk_list(['weapon', 'armor']))))) {
            echo '<td class="ds-inventory-actions"><div class="ds-item-actions">';
            $old3 = $c; $items3 = seq(pk_list([pk_list(['remove', '−', 'Remove']), pk_list(['sell', '$', 'Sell'])]));
            foreach (array_values($items3) as $i3 => [$c['action'], $c['symbol'], $c['label']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<button type="button" class="button ds-item-action" data-dispose-equipment="';
                echo escaped(($c['action'] ?? null));
                echo '" data-kind="';
                echo escaped(($c['prefix'] ?? null));
                echo '" data-row="';
                echo escaped(($c['row'] ?? null));
                echo '" aria-label="';
                echo escaped(($c['label'] ?? null));
                echo ' ';
                echo escaped(((truth($_v = method(($c['deluxe'] ?? null), 'get', (viewString(($c['prefix'] ?? null)) . viewString('.') . viewString(($c['row'] ?? null)) . viewString('.name')), ''))) ? $_v : ($c['prefix'] ?? null)));
                echo '" title="';
                echo escaped(($c['label'] ?? null));
                echo '"';
                if (truth(!truth(method(($c['deluxe'] ?? null), 'get', (viewString(($c['prefix'] ?? null)) . viewString('.') . viewString(($c['row'] ?? null)) . viewString('.name')), '')))) {
                    echo ' hidden';
                }
                echo '>';
                echo escaped(($c['symbol'] ?? null));
                echo '</button>';
            }
            $c = $old3;
            echo '</div></td>';
        }
        echo '</tr>';
    }
    $c = $old1;
    echo '</tbody></table></div>';
    $c = $before; return new SafeHtml(ob_get_clean());
};
echo '
<div class="deluxe-sheet">
<section class="ds-page" id="combat" aria-label="Combat And Identity">
<header class="ds-identity"><div class="ds-sheet-masthead"><div class="ds-brand"><img src="/static/mark.svg" alt="" width="64" height="64"><div><span>PATHKEEPER</span><p>PATHFINDER · FIRST EDITION</p></div></div></div><div class="ds-identity-fields"><div class="ds-fields ds-three">';
echo escaped($c['control']('name'));
echo escaped($c['control']('alignment'));
echo escaped($c['control']('player'));
echo '</div><div class="ds-fields ds-four">';
echo escaped($c['control']('class_name'));
echo escaped($c['control']('level'));
echo escaped($c['control']('deity'));
echo escaped($c['control']('homeland'));
echo '</div></div></header>
';
if (truth(($c['class_rows'] ?? null))) {
    echo '
<section class="ds-class-progression" aria-labelledby="class-progression-title">
  <h3 id="class-progression-title" tabindex="-1">Class Levels</h3>
  <div class="ds-table-scroll"><table class="ds-table">
    <thead><tr>';
    $old1 = $c; $items1 = seq(pk_list(['Class', 'Level', 'BAB', 'Fort', 'Ref', 'Will', 'Favored']));
    foreach (array_values($items1) as $i1 => $c['label']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<th scope="col">';
        echo escaped(($c['label'] ?? null));
        echo '</th>';
    }
    $c = $old1;
    echo '</tr></thead>
    <tbody>';
    $old1 = $c; $items1 = seq(($c['class_rows'] ?? null));
    foreach (array_values($items1) as $i1 => $c['row']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<tr>
      <th scope="row">';
        if (truth(viewAttr(($c['row'] ?? null), 'url'))) {
            echo '<a href="';
            echo escaped(viewAttr(($c['row'] ?? null), 'url'));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped(viewAttr(($c['row'] ?? null), 'name'));
            echo '</a>';
        } else {
            echo escaped(viewAttr(($c['row'] ?? null), 'name'));
        }
        echo '</th>
      <td>';
        echo escaped(viewAttr(($c['row'] ?? null), 'level'));
        echo '</td><td>';
        echo escaped(viewFilter('format', '%+d', viewAttr(($c['row'] ?? null), 'bab')));
        echo '</td>';
        $old2 = $c; $items2 = seq(viewAttr(($c['row'] ?? null), 'saves'));
        foreach (array_values($items2) as $i2 => $c['save']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<td>';
            echo escaped(viewFilter('format', '%+d', ($c['save'] ?? null)));
            echo '</td>';
        }
        $c = $old2;
        echo '
      <td>';
        echo escaped((truth(viewAttr(($c['row'] ?? null), 'favored')) ? 'Yes' : '—'));
        echo '</td>
    </tr>';
    }
    $c = $old1;
    echo '</tbody>
  </table></div>
  ';
    if (truth(($c['can_manage_class_levels'] ?? null))) {
        echo '<div class="row ds-class-actions"><a class="button small" id="character-manage-classes" href="/characters/';
        echo escaped(viewAttr(($c['character'] ?? null), 'id'));
        echo '/classes">Manage Class Levels</a></div>';
    }
    echo '
</section>
';
} elseif (truth(($c['can_manage_class_levels'] ?? null))) {
    echo '
<p id="class-progression-title" tabindex="-1"><a class="button small" id="character-manage-classes" href="/characters/';
    echo escaped(viewAttr(($c['character'] ?? null), 'id'));
    echo '/classes">Manage Class Levels</a></p>
';
}
echo '
<div class="ds-fields ds-eight ds-physical">';
$old0 = $c; $items0 = seq(pk_list(['ancestry', 'size', 'gender', 'age', 'height', 'weight', 'hair', 'eyes']));
foreach (array_values($items0) as $i0 => $c['key']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo escaped($c['control'](($c['key'] ?? null)));
}
$c = $old0;
echo '</div>
<div class="ds-combat-grid"><div>
<div class="ds-vitals"><div class="ds-table-scroll"><table class="ds-table ds-ability" aria-label="Ability Scores"><thead><tr><th scope="col">Ability</th><th scope="col">Score</th><th scope="col">Mod</th><th scope="col">Temp</th><th scope="col">Temp Mod</th></tr></thead><tbody>';
$old0 = $c; $items0 = seq(method(($c['abilities'] ?? null), 'items'));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<tr><th scope="row" title="';
    echo escaped(($c['label'] ?? null));
    echo '">';
    echo escaped(viewFilter('upper', ($c['key'] ?? null)));
    echo '</th>';
    $old1 = $c; $items1 = seq(pk_list(['score', 'mod', 'temp_score', 'temp_mod']));
    foreach (array_values($items1) as $i1 => $c['part']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<td class="';
        echo escaped((truth(method(($c['part'] ?? null), 'startswith', 'temp')) ? 'ds-temp' : null));
        echo '">';
        echo escaped($c['control']((viewString('ability.') . viewString(($c['key'] ?? null)) . viewString('.') . viewString(($c['part'] ?? null))), bare: true));
        echo '</td>';
    }
    $c = $old1;
    echo '</tr>';
}
$c = $old0;
echo '</tbody></table></div><div class="ds-hp"><h3 id="hit-points" tabindex="-1">HP <span>Hit Points</span></h3>';
echo escaped($c['control']('hp.total', 'Total'));
echo escaped($c['control']('hp.current', 'Current HP / Wounds'));
echo escaped($c['control']('hp.nonlethal', 'Nonlethal Damage'));
echo '</div></div>
<section class="ds-xp" aria-labelledby="xp-title">
<h3 id="xp-title" tabindex="-1">XP</h3>
<div class="ds-xp-body">
<div class="ds-fields ds-two ds-xp-fields">';
echo escaped($c['control']('experience', 'Total XP'));
echo '
';
echo escaped($c['control']('next_level', 'Next Level XP'));
echo '
</div>
<p class="ds-record-note">';
echo escaped(viewFilter('capitalize', ($c['xp_speed'] ?? null)));
echo ' track';
if (truth(!truth(viewAttr(($c['character'] ?? null), 'campaign_id')))) {
    echo ' (no campaign)';
}
echo ' · <a href="';
echo escaped(($c['xp_source'] ?? null));
echo '" target="_blank" rel="noopener noreferrer">Thresholds ↗</a>';
echo escaped($c['source_note'](($c['xp_source'] ?? null)));
echo '</p><a class="button primary" id="character-level-up" href="/characters/';
echo escaped(viewAttr(($c['character'] ?? null), 'id'));
echo '/level-up"';
if (truth(!truth(($c['can_level_up'] ?? null)))) {
    echo ' hidden';
}
echo '>Level Up</a>
';
if (truth(($c['advancement_history'] ?? null))) {
    echo '<details><summary>Advancement History</summary>';
    $old1 = $c; $items1 = seq(viewFilter('reverse', ($c['advancement_history'] ?? null)));
    foreach (array_values($items1) as $i1 => $c['entry']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<section><h4>Level ';
        echo escaped(viewAttr(($c['entry'] ?? null), 'level'));
        echo ' · ';
        echo escaped(viewAttr(($c['entry'] ?? null), 'class'));
        if (truth(viewAttr(($c['entry'] ?? null), 'class_level'))) {
            echo ' ';
            echo escaped(viewAttr(($c['entry'] ?? null), 'class_level'));
        }
        echo '</h4><p>+';
        echo escaped(viewAttr(($c['entry'] ?? null), 'hp'));
        echo ' HP';
        if (truth(viewAttr(($c['entry'] ?? null), 'ability'))) {
            echo ' · +1 ';
            echo escaped(viewAttr(($c['abilities'] ?? null), viewAttr(($c['entry'] ?? null), 'ability')));
        }
        echo '</p>';
        if (truth(viewAttr(($c['entry'] ?? null), 'features'))) {
            echo '<p>';
            echo escaped(viewFilter('join', viewAttr(($c['entry'] ?? null), 'features'), ' · '));
            echo '</p>';
        }
        $old2 = $c; $items2 = seq(viewAttr(($c['entry'] ?? null), 'choices'));
        foreach (array_values($items2) as $i2 => $c['choice']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<p>';
            echo escaped(viewAttr(($c['choice'] ?? null), 'feature'));
            echo ' · ';
            echo escaped(viewAttr(($c['choice'] ?? null), 'choice'));
            echo '</p>';
        }
        $c = $old2;
        if (truth(viewAttr(($c['entry'] ?? null), 'spell_swap'))) {
            echo '<p>Replaced ';
            echo escaped(viewAttr(viewAttr(($c['entry'] ?? null), 'spell_swap'), 'old'));
            echo ' with ';
            echo escaped(viewAttr(viewAttr(($c['entry'] ?? null), 'spell_swap'), 'new'));
            echo '.</p>';
        }
        echo '</section>';
    }
    $c = $old1;
    echo '</details>';
}
echo '</div>
</section>
<div class="ds-fields ds-four ds-block">';
echo escaped($c['control']('bab'));
echo escaped($c['control']('initiative.total', 'Initiative'));
echo escaped($c['control']('initiative.dex', 'DEX Modifier'));
echo escaped($c['control']('initiative.misc', 'Misc Modifier'));
echo '</div>
<h3 id="combat-maneuvers" tabindex="-1">Combat Maneuvers</h3><div class="ds-table-scroll"><table class="ds-table"><thead><tr><th></th>';
$old0 = $c; $items0 = seq(pk_list(['Total', 'BAB', 'STR', 'DEX', 'Size', 'Misc']));
foreach (array_values($items0) as $i0 => $c['label']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<th scope="col">';
    echo escaped(($c['label'] ?? null));
    echo '</th>';
}
$c = $old0;
echo '</tr></thead><tbody>';
$old0 = $c; $items0 = seq(pk_list(['cmb', 'cmd']));
foreach (array_values($items0) as $i0 => $c['kind']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<tr><th scope="row">';
    echo escaped(viewFilter('upper', ($c['kind'] ?? null)));
    echo '</th>';
    $old1 = $c; $items1 = seq(pk_list(['total', 'bab', 'str', 'dex', 'size', 'misc']));
    foreach (array_values($items1) as $i1 => $c['part']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<td>';
        if (truth(((truth($_v = (op('Eq', ($c['kind'] ?? null), 'cmb')))) ? (op('Eq', ($c['part'] ?? null), 'dex')) : $_v))) {
            echo '<span aria-label="Not Applicable">×</span>';
        } else {
            echo escaped($c['control']((viewString(($c['kind'] ?? null)) . viewString('.') . viewString(($c['part'] ?? null))), bare: true));
        }
        echo '</td>';
    }
    $c = $old1;
    echo '</tr>';
}
$c = $old0;
echo '</tbody></table></div><p class="ds-equation">CMB = BAB + STR + size + misc. CMD adds DEX and 10.</p>';
echo escaped($c['control']('combat_modifiers', rows: 2));
echo '
<h3 id="armor-class" tabindex="-1">Armor Class</h3><div class="ds-fields ds-four">';
$old0 = $c; $items0 = seq(pk_list([pk_list(['total', 'AC Total']), pk_list(['armor', 'Armor']), pk_list(['shield', 'Shield']), pk_list(['dex', 'DEX']), pk_list(['size', 'Size']), pk_list(['natural', 'Natural Armor']), pk_list(['deflection', 'Deflection']), pk_list(['dodge', 'Dodge']), pk_list(['misc', 'Misc'])]));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo escaped($c['control']((viewString('ac.') . viewString(($c['key'] ?? null))), ($c['label'] ?? null)));
}
$c = $old0;
echo '</div><div class="ds-fields ds-two">';
echo escaped($c['control']('ac.flat', 'Flat-Footed AC'));
echo escaped($c['control']('ac.touch', 'Touch AC'));
echo '</div><p class="ds-equation">AC = 10 + armor + shield + DEX + size + natural + deflection + dodge + misc.</p>
</div><div>
<h3 class="ds-speed-title" id="speed" tabindex="-1">Speed</h3><div class="ds-fields ds-three">';
$old0 = $c; $items0 = seq(pk_list([pk_list(['base', 'Base (ft.)']), pk_list(['armor', 'With Armor (ft.)']), pk_list(['fly', 'Fly (ft.)']), pk_list(['climb', 'Climb (ft.)']), pk_list(['swim', 'Swim (ft.)']), pk_list(['burrow', 'Burrow (ft.)']), pk_list(['maneuverability', 'Maneuverability'])]));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo escaped($c['control']((viewString('speed.') . viewString(($c['key'] ?? null))), ($c['label'] ?? null)));
}
$c = $old0;
echo '</div>';
echo escaped($c['control']('temporary_modifiers', rows: 2));
echo '
<h3 id="saving-throws" tabindex="-1">Saving Throws</h3><div class="ds-table-scroll"><table class="ds-table ds-saves"><thead><tr><th scope="col">Save</th>';
$old0 = $c; $items0 = seq(pk_list(['Total', 'Class', 'Ability', 'Magic', 'Misc']));
foreach (array_values($items0) as $i0 => $c['label']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<th scope="col">';
    echo escaped(($c['label'] ?? null));
    echo '</th>';
}
$c = $old0;
echo '</tr></thead><tbody>';
$old0 = $c; $items0 = seq(($c['save_rows'] ?? null));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label'], $c['ability']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<tr><th scope="row">';
    echo escaped(($c['label'] ?? null));
    echo ' <span>(';
    echo escaped(viewFilter('upper', ($c['ability'] ?? null)));
    echo ')</span></th>';
    $old1 = $c; $items1 = seq(pk_list(['total', 'base', 'ability', 'magic', 'misc']));
    foreach (array_values($items1) as $i1 => $c['part']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<td>';
        echo escaped($c['control']((viewString('save.') . viewString(($c['key'] ?? null)) . viewString('.') . viewString(($c['part'] ?? null))), bare: true));
        echo '</td>';
    }
    $c = $old1;
    echo '</tr>';
}
$c = $old0;
echo '</tbody></table></div>';
echo escaped($c['control']('save_modifiers', rows: 2));
echo '
<h3 id="resistances" tabindex="-1">Resistances</h3>
';
echo escaped($c['control']('resistance.spell'));
echo '
';
$old0 = $c; $items0 = seq(pk_list([pk_list(['physical', 'Physical', pk_list([pk_list(['damage', 'Damage Reduction']), pk_list(['bypass', 'Bypassed By'])])]), pk_list(['energy', 'Energy', pk_list([pk_list(['energy', 'Energy Resistance']), pk_list(['type', 'Energy Type'])])])]));
foreach (array_values($items0) as $i0 => [$c['id'], $c['title'], $c['columns']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
<section class="ds-block" aria-labelledby="resistance-';
    echo escaped(($c['id'] ?? null));
    echo '-title">
  <h4 id="resistance-';
    echo escaped(($c['id'] ?? null));
    echo '-title">';
    echo escaped(($c['title'] ?? null));
    echo '</h4>
  <div class="ds-table-scroll">
    <table class="ds-table">
      <thead><tr>';
    $old1 = $c; $items1 = seq(($c['columns'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<th scope="col">';
        echo escaped(($c['label'] ?? null));
        echo '</th>';
    }
    $c = $old1;
    echo '</tr></thead>
      <tbody>
        ';
    $old1 = $c; $items1 = seq(pk_range(3));
    foreach (array_values($items1) as $i1 => $c['row']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
        <tr>';
        $old2 = $c; $items2 = seq(($c['columns'] ?? null));
        foreach (array_values($items2) as $i2 => [$c['key'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<td>';
            echo escaped($c['control']((viewString('resistance.') . viewString(($c['row'] ?? null)) . viewString('.') . viewString(($c['key'] ?? null))), bare: true));
            echo '</td>';
        }
        $c = $old2;
        echo '</tr>
        ';
    }
    $c = $old1;
    echo '
      </tbody>
    </table>
  </div>
</section>
';
}
$c = $old0;
echo '
</div></div>
<section aria-labelledby="sheet-trait-defenses-title">
  <h3 id="sheet-trait-defenses-title" tabindex="-1">Situational Checks And Defenses</h3>
  <p class="ds-record-note" id="sheet-trait-defenses-empty"';
if (truth(($c['trait_defenses'] ?? null))) {
    echo ' hidden';
}
echo '>No situational checks or defenses apply.</p>
  <p class="ds-record-note">Each row applies to the named situation. When several situations apply, count each trait bonus only once.</p>
  <div id="sheet-trait-defenses-table" class="ds-table-scroll"';
if (truth(!truth(($c['trait_defenses'] ?? null)))) {
    echo ' hidden';
}
echo ' tabindex="0" role="region" aria-label="Situational Checks And Defenses">
    <table class="ds-table">
      <thead><tr><th scope="col">Situation</th><th scope="col">Check</th><th scope="col">Result</th><th scope="col">Traits</th></tr></thead>
      <tbody id="sheet-trait-defense-rows">
        ';
$old0 = $c; $items0 = seq(($c['trait_defenses'] ?? null));
foreach (array_values($items0) as $i0 => $c['row']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
        <tr><th scope="row">';
    echo escaped(viewAttr(($c['row'] ?? null), 'situation'));
    echo '</th><td>';
    echo escaped(viewAttr(($c['row'] ?? null), 'check'));
    echo '</td><td';
    if (truth(viewAttr(($c['row'] ?? null), 'formula'))) {
        echo ' title="';
        echo escaped(viewAttr(($c['row'] ?? null), 'formula'));
        echo '"';
    }
    echo '>';
    echo escaped(viewAttr(($c['row'] ?? null), 'result'));
    echo '</td>
          <td>';
    $old1 = $c; $items1 = seq(viewAttr(($c['row'] ?? null), 'sources'));
    foreach (array_values($items1) as $i1 => $c['source']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        if (truth(!truth(viewAttr(($c['loop'] ?? null), 'first')))) {
            echo ', ';
        }
        if (truth(viewAttr(($c['source'] ?? null), 'url'))) {
            echo '<a href="';
            echo escaped(viewAttr(($c['source'] ?? null), 'url'));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped(viewAttr(($c['source'] ?? null), 'name'));
            echo '</a>';
            echo escaped($c['source_note'](viewAttr(($c['source'] ?? null), 'url')));
        } else {
            echo escaped(viewAttr(($c['source'] ?? null), 'name'));
        }
    }
    $c = $old1;
    echo '</td></tr>
        ';
}
$c = $old0;
echo '
      </tbody>
    </table>
  </div>
</section>
<div class="ds-weapon-heading"><h3 id="weapons-and-attacks" tabindex="-1">Weapons And Attacks</h3><button class="button primary" type="button" id="add-sheet-weapons">Add Equipment</button></div><p class="ds-equation">Purchases use on-hand PP, GP, SP, and CP. Weapon and armor statistics are read-only; Notes remain editable. Equipped items apply supported combat, skill, and speed modifiers. Equip one suit of armor and one shield; manual modifier adjustments are retained.</p>';
echo escaped($c['table']('weapon', ($c['weapon_columns'] ?? null), 6));
echo '
<h3 id="armor-and-protection" tabindex="-1">Armor And Protection</h3>';
echo escaped($c['table']('armor', ($c['armor_columns'] ?? null), 6));
echo '
<div class="ds-columns ds-campaign">
  <div><h3 id="languages" tabindex="-1">Languages</h3>';
echo escaped($c['control']('languages', bare: true, rows: 5));
echo '</div>
  <div>
    <h3 id="campaign-information" tabindex="-1">Campaign</h3>
    ';
if (truth(($c['campaign'] ?? null))) {
    echo '
    <div class="ds-campaign-banner">
      <img src="';
    echo escaped(($c['campaign_banner'] ?? null));
    echo '" alt="">
      <div>
        <a href="/campaigns/';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
    echo '">';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
    echo '</a>
        <p>World: ';
    echo escaped(((truth($_v = viewAttr(($c['campaign'] ?? null), 'setting'))) ? $_v : 'Setting to be discovered'));
    echo '</p>
        ';
    if (truth(($c['campaign_gm'] ?? null))) {
        echo '<p>Game Master: ';
        echo escaped(viewAttr(($c['campaign_gm'] ?? null), 'name'));
        echo '</p>';
    }
    echo '
        <p>';
    echo escaped(viewFilter('capitalize', ($c['xp_speed'] ?? null)));
    echo ' XP advancement</p>
      </div>
    </div>
    ';
} else {
    echo '
    <p class="ds-record-note">No campaign assigned.</p>
    ';
}
echo '
    <div hidden>';
echo escaped($c['control']('campaign'));
echo escaped($c['control']('gm'));
echo '</div>
    ';
echo escaped($c['control']('campaign_traits', rows: 3));
echo '
  </div>
</div>
<footer class="ds-footer">PATHKEEPER <span>Combat & Identity · 1 / 4</span></footer>
</section>
<section class="ds-page" id="abilities-skills" aria-labelledby="skills-title">
<h2 id="skills-title" class="ds-bar">Feats, Class, And Racial Abilities</h2>
<div class="ds-ability-blocks">
  <section class="ds-ability-block" aria-labelledby="class-abilities-title">
    ';
$c['editors'] = method(($c['ability_blocks'] ?? null), 'get', 'editable', new Bag([]));
echo '
    ';
$c['catalog_entries'] = method(($c['ability_blocks'] ?? null), 'get', 'catalog_entries', new Bag([]));
echo '
    ';
$c['has_choices'] = viewFilter('list', viewFilter('selectattr', viewAttr(($c['ability_blocks'] ?? null), 'class'), '0', 'in', ($c['editors'] ?? null)));
echo '
    <div class="ds-class-ability-heading">
      <h3 id="class-abilities-title" tabindex="-1">Class Abilities</h3>
      ';
if (truth((op('In', 'catalog_entries', ($c['ability_blocks'] ?? null))))) {
    echo '<button class="button small" type="button" id="add-class-ability" aria-haspopup="dialog" aria-controls="sheet-class-ability-picker">Add Class Ability</button>';
}
echo '
    </div>
    ';
if (truth((op('In', 'catalog_entries', ($c['ability_blocks'] ?? null))))) {
    echo '<p id="class-ability-error" class="error" role="alert" hidden></p>';
}
echo '
    ';
if (truth(viewAttr(($c['ability_blocks'] ?? null), 'class'))) {
    echo '
    <div class="ds-table-scroll" tabindex="0" role="region" aria-labelledby="class-abilities-title">
      <table class="ds-table ds-ability-table ds-class-abilities" aria-labelledby="class-abilities-title">
        <thead>
          <tr><th scope="col">Ability</th>';
    if (truth(($c['has_choices'] ?? null))) {
        echo '<th scope="col">Choice</th>';
    }
    if (truth(($c['catalog_entries'] ?? null))) {
        echo '<th scope="col" class="ds-ability-actions">Actions</th>';
    }
    echo '</tr>
        </thead>
        <tbody>
          ';
    $old1 = $c; $items1 = seq(viewAttr(($c['ability_blocks'] ?? null), 'class'));
    foreach (array_values($items1) as $i1 => [$c['name'], $c['url']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
          ';
        $c['editor'] = method(($c['editors'] ?? null), 'get', ($c['name'] ?? null));
        echo '
          ';
        $c['label'] = $c['sheet_label']((truth(($c['editor'] ?? null)) ? viewAttr(($c['editor'] ?? null), 'label') : ($c['name'] ?? null)));
        echo '
          <tr>
            <th scope="row">';
        if (truth(($c['url'] ?? null))) {
            echo '<a class="ds-feature-link" href="';
            echo escaped(($c['url'] ?? null));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped(($c['label'] ?? null));
            echo '</a>';
            echo escaped($c['source_note'](($c['url'] ?? null)));
        } else {
            echo escaped(($c['label'] ?? null));
        }
        echo '</th>
            ';
        if (truth(($c['has_choices'] ?? null))) {
            echo '<td>';
            if (truth(($c['editor'] ?? null))) {
                echo '<textarea rows="2" maxlength="150" aria-label="';
                echo escaped(($c['label'] ?? null));
                echo ' Choice" data-class-ability-input="';
                echo escaped(viewAttr(($c['editor'] ?? null), 'row'));
                echo '" data-ability-label="';
                echo escaped(viewAttr(($c['editor'] ?? null), 'label'));
                echo '">';
                echo escaped(viewAttr(($c['editor'] ?? null), 'choice'));
                echo '</textarea>';
            }
            echo '</td>';
        }
        echo '
            ';
        if (truth(($c['catalog_entries'] ?? null))) {
            echo '<td class="ds-ability-actions">';
            if (truth((op('In', ($c['name'] ?? null), ($c['catalog_entries'] ?? null))))) {
                echo '<button class="button small" type="button" data-remove-class-ability="';
                echo escaped(viewAttr(viewAttr(($c['catalog_entries'] ?? null), ($c['name'] ?? null)), 'id'));
                echo '" aria-label="Remove ';
                echo escaped(($c['label'] ?? null));
                echo '">Remove</button>';
            }
            echo '</td>';
        }
        echo '
          </tr>
          ';
    }
    $c = $old1;
    echo '
        </tbody>
      </table>
    </div>
    ';
} else {
    echo '<p class="ds-record-note">No class abilities recorded.</p>';
}
echo '
  </section>
  <section class="ds-ability-block" aria-labelledby="racial-abilities-title">
    <h3 id="racial-abilities-title" tabindex="-1">Racial Abilities</h3>
    ';
if (truth(viewAttr(($c['ability_blocks'] ?? null), 'racial'))) {
    echo '
    <div class="ds-table-scroll" tabindex="0" role="region" aria-labelledby="racial-abilities-title">
      <table class="ds-table ds-ability-table" aria-labelledby="racial-abilities-title">
        <thead><tr><th scope="col">Ability</th></tr></thead>
        <tbody>
          ';
    $old1 = $c; $items1 = seq(viewAttr(($c['ability_blocks'] ?? null), 'racial'));
    foreach (array_values($items1) as $i1 => [$c['name'], $c['url']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
          <tr><td>';
        if (truth(($c['url'] ?? null))) {
            echo '<a class="ds-feature-link" href="';
            echo escaped(($c['url'] ?? null));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped($c['sheet_label'](($c['name'] ?? null)));
            echo '</a>';
            echo escaped($c['source_note'](($c['url'] ?? null)));
        } else {
            echo escaped($c['sheet_label'](($c['name'] ?? null)));
        }
        echo '</td></tr>
          ';
    }
    $c = $old1;
    echo '
        </tbody>
      </table>
    </div>
    ';
} else {
    echo '<p class="ds-record-note">No racial abilities recorded.</p>';
}
echo '
  </section>
</div>
<section aria-labelledby="feats-title">
  <div class="ds-weapon-heading"><h3 id="feats-title" tabindex="-1">Feats</h3><button class="button primary" type="button" id="add-sheet-feature" aria-haspopup="dialog" aria-controls="sheet-feature-picker">Add Feat</button></div>
  <p class="error" id="sheet-feat-remove-error" role="alert" hidden></p>
  <div class="ds-table-scroll" tabindex="0" role="region" aria-labelledby="feats-title">
    <table class="ds-table ds-ability-table" aria-labelledby="feats-title">
      <thead><tr><th scope="col">Feat</th>';
if (truth(($c['removable_feats'] ?? null))) {
    echo '<th scope="col" class="ds-ability-actions">Actions</th>';
}
echo '</tr></thead>
      <tbody>
        ';
$c['feats'] = pk_dict(recorded: false);
echo '
        ';
$old0 = $c; $items0 = seq(pk_range(56));
foreach (array_values($items0) as $i0 => $c['i']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
        ';
    $c['key'] = (viewString('feature.') . viewString(($c['i'] ?? null)));
    echo '
        ';
    $c['name'] = method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null), '');
    echo '
        ';
    $c['visible'] = ((truth($_v = viewFilter('trim', ($c['name'] ?? null)))) ? (op('NotIn', ($c['i'] ?? null), viewAttr(($c['ability_blocks'] ?? null), 'slots'))) : $_v);
    echo '
        ';
    if (truth(($c['visible'] ?? null))) {
        $c['feats']['recorded'] = true;
    }
    echo '
        <tr data-feature-row="';
    echo escaped(($c['i'] ?? null));
    echo '"';
    if (truth(!truth(($c['visible'] ?? null)))) {
        echo ' hidden';
    }
    echo '>
          <td>
            ';
    echo escaped($c['control'](($c['key'] ?? null), bare: true, hidden: true));
    echo '
            ';
    if (truth(($c['visible'] ?? null))) {
        echo '
            ';
        $c['reference'] = method(($c['feature_links'] ?? null), 'get', viewFilter('string', ($c['i'] ?? null)));
        echo '
            <span class="ds-feature-name"';
        if (truth(($c['reference'] ?? null))) {
            echo ' hidden';
        }
        echo '>';
        echo escaped(($c['name'] ?? null));
        echo '</span>
            <a class="ds-feature-link" target="_blank" rel="noopener noreferrer"';
        if (truth(($c['reference'] ?? null))) {
            echo ' href="';
            echo escaped(viewAttr(($c['reference'] ?? null), 'url'));
            echo '"';
        } else {
            echo ' hidden';
        }
        echo '>';
        echo escaped((truth(($c['reference'] ?? null)) ? viewAttr(($c['reference'] ?? null), 'name') : ''));
        echo '</a>';
        echo escaped($c['source_note'](viewAttr(($c['reference'] ?? null), 'url')));
        echo '
            ';
    }
    echo '
          </td>
          ';
    if (truth(($c['removable_feats'] ?? null))) {
        echo '<td class="ds-ability-actions">';
        if (truth((op('In', ($c['i'] ?? null), ($c['removable_feats'] ?? null))))) {
            echo '<button class="button small" type="button" data-remove-feat="';
            echo escaped(($c['i'] ?? null));
            echo '" aria-label="Remove ';
            echo escaped(($c['name'] ?? null));
            echo '">Remove</button>';
        }
        echo '</td>';
    }
    echo '
        </tr>
        ';
}
$c = $old0;
echo '
        ';
if (truth(!truth(viewAttr(($c['feats'] ?? null), 'recorded')))) {
    echo '<tr><td>No feats recorded.</td></tr>';
}
echo '
      </tbody>
    </table>
  </div>
</section>
<h3 id="skills" tabindex="-1">Skills</h3><div class="ds-fields ds-four">';
echo escaped($c['control']('skill_points.total', 'Skill Points / Level'));
echo escaped($c['control']('skill_points.base', 'Base'));
echo escaped($c['control']('skill_points.int', 'INT Modifier'));
echo escaped($c['control']('skill_points.misc', 'Misc'));
echo '</div><p class="ds-equation">◆ Class Skill · * Trained Only · Any class can invest ranks in any skill. Class skills with ranks receive +3.</p>
<div class="ds-skill-columns">';
$old0 = $c; $items0 = seq(viewFilter('batch', ($c['skill_rows'] ?? null), op('FloorDiv', op('Add', viewFilter('length', ($c['skill_rows'] ?? null)), 1), 2)));
foreach (array_values($items0) as $i0 => $c['half']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<div class="ds-table-scroll"><table class="ds-table ds-skills"><thead><tr><th scope="col">Skill</th>';
    $old1 = $c; $items1 = seq(pk_list(['Total', 'Ability', 'Ranks', 'Misc']));
    foreach (array_values($items1) as $i1 => $c['label']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<th scope="col">';
        echo escaped(($c['label'] ?? null));
        echo '</th>';
    }
    $c = $old1;
    echo '</tr></thead><tbody>';
    $old1 = $c; $items1 = seq(($c['half'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['meta']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        $c['base'] = method(($c['key'] ?? null), 'removesuffix', '-2');
        echo '<tr><th scope="row"><span class="ds-skill-name">';
        if (truth((op('In', ($c['base'] ?? null), ($c['class_skills'] ?? null))))) {
            echo '<span class="ds-class-skill" title="Class Skill" aria-label="Class Skill">◆</span>';
        }
        $c['skill_url'] = method(($c['skill_links'] ?? null), 'get', ($c['base'] ?? null));
        if (truth(($c['skill_url'] ?? null))) {
            echo '<a href="';
            echo escaped(($c['skill_url'] ?? null));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped($c['sheet_label'](viewAttr(($c['meta'] ?? null), 'name')));
            echo '</a>';
        } else {
            echo escaped($c['sheet_label'](viewAttr(($c['meta'] ?? null), 'name')));
        }
        echo escaped((truth((op('In', ($c['base'] ?? null), ($c['trained_only'] ?? null)))) ? '*' : null));
        echo ' <span class="ds-skill-ability">';
        echo escaped(viewFilter('upper', viewAttr(($c['meta'] ?? null), 'ability')));
        echo '</span></span>';
        echo escaped($c['source_note'](($c['skill_url'] ?? null)));
        if (truth((op('In', ($c['base'] ?? null), pk_list(['craft', 'perform', 'profession']))))) {
            echo escaped($c['control']((viewString('skill.') . viewString(($c['key'] ?? null)) . viewString('.specialty')), bare: true));
        }
        echo '</th>';
        $old2 = $c; $items2 = seq(pk_list(['total', 'ability', 'ranks', 'misc']));
        foreach (array_values($items2) as $i2 => $c['part']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<td>';
            echo escaped($c['control']((viewString('skill.') . viewString(($c['key'] ?? null)) . viewString('.') . viewString(($c['part'] ?? null))), bare: true));
            echo '</td>';
        }
        $c = $old2;
        echo '</tr>';
    }
    $c = $old1;
    echo '</tbody></table></div>';
}
$c = $old0;
echo '</div>';
echo escaped($c['control']('skill_specialties', rows: 2));
echo '<footer class="ds-footer">PATHKEEPER <span>Abilities & Skills · 2 / 4</span></footer>
</section>
';
if (truth($c['psionic_classes'] ?? null)) viewFile('psionics.html', $c);
echo '<section class="ds-page" id="spells" aria-labelledby="spells-title"><h2 id="spells-title" class="ds-bar">Spells And Special Abilities</h2>
';
if (truth((op('Gt', viewFilter('length', ($c['casters'] ?? null)), 1)))) {
    echo '<h3>';
    echo escaped(viewAttr(viewAttr(($c['casters'] ?? null), 0), 'name'));
    echo ' Spells</h3>';
}
echo '
<div class="ds-spell-layout"><div class="ds-spell-summary"><div class="ds-fields ds-two">';
echo escaped($c['control']('concentration'));
echo escaped($c['control']('caster_level'));
echo '</div><div class="ds-table-scroll"><table class="ds-table"><thead><tr>';
$old0 = $c; $items0 = seq(pk_list(['Level', 'Known', 'Save DC', 'Per Day', 'Bonus']));
foreach (array_values($items0) as $i0 => $c['label']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<th scope="col">';
    echo escaped(($c['label'] ?? null));
    echo '</th>';
}
$c = $old0;
echo '</tr></thead><tbody>';
$old0 = $c; $items0 = seq(pk_range(10));
foreach (array_values($items0) as $i0 => $c['level']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<tr><th scope="row">';
    echo escaped((truth((op('Eq', ($c['level'] ?? null), 0))) ? '0' : ($c['level'] ?? null)));
    echo '</th>';
    $old1 = $c; $items1 = seq(pk_list(['known', 'dc', 'daily', 'bonus']));
    foreach (array_values($items1) as $i1 => $c['part']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<td>';
        echo escaped($c['control']((viewString('spell.') . viewString(($c['level'] ?? null)) . viewString('.') . viewString(($c['part'] ?? null))), bare: true));
        echo '</td>';
    }
    $c = $old1;
    echo '</tr>';
}
$c = $old0;
echo '</tbody></table></div><h3 id="domain-school-special" tabindex="-1">Domain / School / Special</h3>';
echo escaped($c['control']('domain', bare: true, rows: 5));
echo escaped($c['control']('spell_notes', rows: 8));
echo '</div>
<div class="ds-spell-lists">';
$old0 = $c; $items0 = seq(pk_range(10));
foreach (array_values($items0) as $i0 => $c['level']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<section class="ds-spell-level"><div class="ds-spell-heading"><h3 id="spell-level-';
    echo escaped(($c['level'] ?? null));
    echo '" tabindex="-1">';
    echo escaped((truth((op('Eq', ($c['level'] ?? null), 0))) ? 'Cantrips / Orisons' : (viewString('Level ') . viewString(($c['level'] ?? null)))));
    echo '</h3><button type="button" class="button small" data-add-spells="';
    echo escaped(($c['level'] ?? null));
    echo '"';
    if (truth(($c['casters'] ?? null))) {
        echo ' data-casting-class="';
        echo escaped(viewAttr(viewAttr(($c['casters'] ?? null), 0), 'name'));
        echo '"';
    }
    echo ' aria-haspopup="dialog" aria-controls="sheet-spell-picker">Add Spells</button></div><fieldset class="ds-slots"><legend>Used Slots</legend>';
    $old1 = $c; $items1 = seq(pk_range((truth((op('Eq', ($c['level'] ?? null), 0))) ? 4 : 8)));
    foreach (array_values($items1) as $i1 => $c['slot']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo escaped($c['control']((viewString('spell.') . viewString(($c['level'] ?? null)) . viewString('.used.') . viewString(($c['slot'] ?? null))), bare: true));
    }
    $c = $old1;
    echo '</fieldset><div hidden>';
    echo escaped($c['control']((viewString('spell.') . viewString(($c['level'] ?? null)) . viewString('.list')), bare: true, rows: 8));
    echo '</div><ul class="ds-spell-entries" data-spell-entries="';
    echo escaped(($c['level'] ?? null));
    echo '">';
    $old1 = $c; $items1 = seq(method(method(($c['deluxe'] ?? null), 'get', (viewString('spell.') . viewString(($c['level'] ?? null)) . viewString('.list')), ''), 'splitlines'));
    foreach ($items1 as $i1 => $c['spell']) { if (!truth(method(($c['spell'] ?? null), 'strip'))) unset($items1[$i1]); }
    foreach (array_values($items1) as $i1 => $c['spell']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
  ';
        $c['name'] = method(($c['spell'] ?? null), 'strip');
        $c['url'] = method(($c['spell_links'] ?? null), 'get', ($c['name'] ?? null));
        echo '
  <li>';
        if (truth(($c['url'] ?? null))) {
            echo '<a href="';
            echo escaped(($c['url'] ?? null));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped(($c['name'] ?? null));
            echo '</a>';
        } else {
            echo escaped(($c['name'] ?? null));
        }
        echo '</li>
';
    }
    $c = $old1;
    if (!$items1) {
        echo '<li>No spells added.</li>';
    }
    echo '</ul></section>';
}
$c = $old0;
echo '</div></div>
';
$old0 = $c; $items0 = seq(sliceOf(($c['casters'] ?? null), 1, null));
foreach (array_values($items0) as $i0 => $c['caster']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
<section class="ds-additional-spellbook" aria-labelledby="spellbook-';
    echo escaped(viewAttr(($c['caster'] ?? null), 'id'));
    echo '">
  <h3 id="spellbook-';
    echo escaped(viewAttr(($c['caster'] ?? null), 'id'));
    echo '">';
    echo escaped(viewAttr(($c['caster'] ?? null), 'name'));
    echo ' Spells</h3>
  ';
    if (truth(viewAttr(($c['caster'] ?? null), 'caster_level'))) {
        echo '
  <p class="ds-record-note">Caster level ';
        echo escaped(viewAttr(($c['caster'] ?? null), 'caster_level'));
        echo ' · ';
        echo escaped(viewAttr(($c['abilities'] ?? null), viewAttr(($c['caster'] ?? null), 'casting')));
        echo ' casting';
        if (truth(!truth((viewAttr(($c['caster'] ?? null), 'concentration') === null)))) {
            echo ' · Concentration ';
            echo escaped(viewFilter('format', '%+d', viewAttr(($c['caster'] ?? null), 'concentration')));
        }
        echo '</p>
  ';
    }
    echo '
  <div class="ds-spell-lists">
  ';
    $old1 = $c; $items1 = seq(pk_range(10));
    foreach (array_values($items1) as $i1 => $c['level']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
    ';
        $c['prefix'] = (viewString('spellbook.') . viewString(viewAttr(($c['caster'] ?? null), 'id')) . viewString('.') . viewString(($c['level'] ?? null)));
        echo '
    ';
        $c['key'] = (viewString(($c['prefix'] ?? null)) . viewString('.list'));
        echo '
    <section class="ds-spell-level">
      <div class="ds-spell-heading">
        <h4>';
        echo escaped((truth((op('Eq', ($c['level'] ?? null), 0))) ? 'Cantrips / Orisons' : (viewString('Level ') . viewString(($c['level'] ?? null)))));
        echo '</h4>
        <button type="button" class="button small" data-add-spells="';
        echo escaped(($c['level'] ?? null));
        echo '" data-spellbook="';
        echo escaped(viewAttr(($c['caster'] ?? null), 'id'));
        echo '" data-casting-class="';
        echo escaped(viewAttr(($c['caster'] ?? null), 'name'));
        echo '" aria-haspopup="dialog" aria-controls="sheet-spell-picker">Add Spells</button>
      </div>
      ';
        if (truth(((truth($_v = (op('In', viewFilter('string', ($c['level'] ?? null)), viewAttr(($c['caster'] ?? null), 'slots'))))) ? $_v : (op('In', viewFilter('string', ($c['level'] ?? null)), viewAttr(($c['caster'] ?? null), 'known')))))) {
            echo '
      <p class="ds-record-note">';
            echo escaped(method(viewAttr(($c['caster'] ?? null), 'slots'), 'get', viewFilter('string', ($c['level'] ?? null)), 0));
            echo ' base slots';
            if (truth((op('In', viewFilter('string', ($c['level'] ?? null)), viewAttr(($c['caster'] ?? null), 'known'))))) {
                echo ' · ';
                echo escaped(viewAttr(viewAttr(($c['caster'] ?? null), 'known'), viewFilter('string', ($c['level'] ?? null))));
                echo ' spells known';
            }
            if (truth(!truth((viewAttr(($c['caster'] ?? null), 'casting_modifier') === null)))) {
                echo ' · Save DC ';
                echo escaped(op('Add', op('Add', 10, ($c['level'] ?? null)), viewAttr(($c['caster'] ?? null), 'casting_modifier')));
                if (truth(((truth($_v = ($c['level'] ?? null))) ? (op('In', viewFilter('string', ($c['level'] ?? null)), viewAttr(($c['caster'] ?? null), 'slots'))) : $_v))) {
                    echo ' · ';
                    echo escaped(viewFilter('max', pk_list([0, op('Add', op('FloorDiv', op('Sub', viewAttr(($c['caster'] ?? null), 'casting_modifier'), ($c['level'] ?? null)), 4), 1)])));
                    echo ' bonus slots';
                }
            }
            echo '</p>
      ';
        }
        echo '
      <fieldset class="ds-slots"><legend>Used Slots</legend>';
        $old2 = $c; $items2 = seq(pk_range((truth((op('Eq', ($c['level'] ?? null), 0))) ? 4 : 8)));
        foreach (array_values($items2) as $i2 => $c['slot']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo escaped($c['control']((viewString(($c['prefix'] ?? null)) . viewString('.used.') . viewString(($c['slot'] ?? null))), bare: true));
        }
        $c = $old2;
        echo '</fieldset>
      <div hidden>';
        echo escaped($c['control'](($c['key'] ?? null), bare: true, rows: 8));
        echo '</div>
      <ul class="ds-spell-entries" data-spell-entries="';
        echo escaped((viewString(viewAttr(($c['caster'] ?? null), 'id')) . viewString('-') . viewString(($c['level'] ?? null))));
        echo '">';
        $old2 = $c; $items2 = seq(method(method(($c['deluxe'] ?? null), 'get', ($c['key'] ?? null), ''), 'splitlines'));
        foreach ($items2 as $i2 => $c['spell']) { if (!truth(method(($c['spell'] ?? null), 'strip'))) unset($items2[$i2]); }
        foreach (array_values($items2) as $i2 => $c['spell']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
        ';
            $c['name'] = method(($c['spell'] ?? null), 'strip');
            $c['url'] = method(($c['spell_links'] ?? null), 'get', ($c['name'] ?? null));
            echo '
        <li>';
            if (truth(($c['url'] ?? null))) {
                echo '<a href="';
                echo escaped(($c['url'] ?? null));
                echo '" target="_blank" rel="noopener noreferrer">';
                echo escaped(($c['name'] ?? null));
                echo '</a>';
            } else {
                echo escaped(($c['name'] ?? null));
            }
            echo '</li>
      ';
        }
        $c = $old2;
        if (!$items2) {
            echo '<li>No spells added.</li>';
        }
        echo '</ul>
    </section>
  ';
    }
    $c = $old1;
    echo '
  </div>
</section>
';
}
$c = $old0;
echo '
<footer class="ds-footer">PATHKEEPER <span>Spells & Special Abilities · 3 / 4</span></footer>
</section>
<section class="ds-page" id="gear" aria-labelledby="gear-title"><h2 id="gear-title" class="ds-bar">Gear</h2><p class="ds-record-note"><button type="button" class="treasure-text-trigger" data-open-backpack>Open Backpack</button> to add or remove gear.</p>
<div class="ds-table-scroll"><table class="ds-table ds-gear">
<thead><tr>';
$old0 = $c; $items0 = seq(($c['gear_columns'] ?? null));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<th scope="col">';
    echo escaped(($c['label'] ?? null));
    echo '</th>';
}
$c = $old0;
echo '</tr></thead>
<tbody>';
$old0 = $c; $items0 = seq(pk_range(($c['gear_slots'] ?? null)));
foreach (array_values($items0) as $i0 => $c['i']) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<tr data-gear-row="';
    echo escaped(($c['i'] ?? null));
    echo '"';
    if (truth(((truth($_v = !truth(method(($c['deluxe'] ?? null), 'get', (viewString('gear.') . viewString(($c['i'] ?? null)) . viewString('.name')))))) ? $_v : (op('In', ($c['i'] ?? null), ($c['combat_gear_rows'] ?? null)))))) {
        echo ' hidden';
    }
    echo '>
';
    $old1 = $c; $items1 = seq(($c['gear_columns'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<td>';
        echo escaped($c['control']((viewString('gear.') . viewString(($c['i'] ?? null)) . viewString('.') . viewString(($c['key'] ?? null))), bare: true));
        echo '</td>';
    }
    $c = $old1;
    echo '
</tr>';
}
$c = $old0;
echo '</tbody></table></div>
<div class="ds-logistics"><section><h3 id="carrying-capacity" tabindex="-1">Carrying Capacity / Lift</h3>';
echo escaped($c['control']('load.total'));
echo '<div class="ds-fields ds-two">';
$old0 = $c; $items0 = seq(pk_list([pk_list(['light', 'Light Load']), pk_list(['overhead', 'Lift Overhead']), pk_list(['medium', 'Medium Load']), pk_list(['ground', 'Lift Off Ground']), pk_list(['heavy', 'Heavy Load']), pk_list(['push', 'Push Or Pull'])]));
foreach (array_values($items0) as $i0 => [$c['key'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo escaped($c['control']((viewString('load.') . viewString(($c['key'] ?? null))), ($c['label'] ?? null)));
}
$c = $old0;
echo '</div></section><section><h3 id="money" tabindex="-1">Money</h3><div class="treasure-print-coins" aria-hidden="true">';
$old0 = $c; $items0 = seq(($c['coin_types'] ?? null));
foreach (array_values($items0) as $i0 => [$c['coin'], $c['label'], $c['gp']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '<div><span>';
    echo escaped($c['sheet_label'](($c['label'] ?? null)));
    echo ' (';
    echo escaped(($c['coin'] ?? null));
    echo ')</span><strong data-print-coin="';
    echo escaped(($c['coin'] ?? null));
    echo '">';
    echo escaped(((truth($_v = method(($c['deluxe'] ?? null), 'get', (viewString('money.') . viewString(($c['coin'] ?? null))), ''))) ? $_v : '0'));
    echo '</strong></div>';
}
$c = $old0;
echo '</div>';
echo escaped($c['control']('money.stored', 'Gold Stored'));
echo '<p class="ds-record-note treasure-location-note">Edit on-hand coins in the <button type="button" class="treasure-text-trigger" data-open-treasure>Treasure Chest</button> at the bottom right.</p></section><section><h3 id="faction-points" tabindex="-1">Faction / Fame / Other Points</h3>';
echo escaped($c['table']('faction', ($c['faction_columns'] ?? null), 4));
echo '</section></div>
<h3 id="notes" tabindex="-1">Notes</h3>';
echo escaped($c['control']('notes', bare: true, rows: 12));
echo '<div class="ds-fields ds-two">';
echo escaped($c['control']('appearance', rows: 5));
echo escaped($c['control']('personality', rows: 5));
echo '</div>';
echo escaped($c['control']('inventory_notes', rows: 3));
echo '<footer class="ds-footer">PATHKEEPER <span>Gear & Notes · 4 / 4</span></footer>
</section>
</div>';
