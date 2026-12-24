<?php
$c['weapon_statistics'] = function($item, $weight) use (&$c) {
    $before = $c; ob_start();
    $c['item'] = $item;
    $c['weight'] = $weight;
    echo '
';
    $c['stats'] = op('Add', pk_list([pk_list(['Damage (Medium)', viewAttr(($c['item'] ?? null), 'damage')]), pk_list(['Damage (Small)', viewAttr(($c['item'] ?? null), 'small_damage')]), pk_list(['Critical', viewAttr(($c['item'] ?? null), 'critical')]), pk_list(['Range', viewAttr(($c['item'] ?? null), 'range')]), pk_list(['Damage type', viewAttr(($c['item'] ?? null), 'damage_type')]), pk_list(['Special', viewAttr(($c['item'] ?? null), 'special')]), pk_list(['Weight', ($c['weight'] ?? null)]), pk_list(['Detail proficiency', (truth((op('NotEq', method(($c['item'] ?? null), 'get', 'detail_proficiency'), method(($c['weapon_groups'] ?? null), 'get', viewAttr(($c['item'] ?? null), 'group'))))) ? method(($c['item'] ?? null), 'get', 'detail_proficiency') : '')]), pk_list(['Weapon groups', viewFilter('join', method(($c['item'] ?? null), 'get', 'weapon_groups', pk_list([])), '; ')])]), viewFilter('list', method(method(($c['item'] ?? null), 'get', 'detail_stats', new Bag([])), 'items')));
    echo '
';
    $c['visible'] = pk_dict(parts: pk_list([]));
    echo '
';
    $old1 = $c; $items1 = seq(($c['stats'] ?? null));
    foreach ($items1 as $i1 => [$c['label'], $c['value']]) { if (!truth(((truth($_v = ($c['value'] ?? null))) ? (op('NotEq', ($c['value'] ?? null), '—')) : $_v))) unset($items1[$i1]); }
    foreach (array_values($items1) as $i1 => [$c['label'], $c['value']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '
  ';
        $c['visible']['parts'] = op('Add', viewAttr(($c['visible'] ?? null), 'parts'), pk_list([(viewString(($c['label'] ?? null)) . viewString(' ') . viewString(($c['value'] ?? null)))]));
        echo '
';
    }
    $c = $old1;
    echo '
';
    if (truth(viewAttr(($c['visible'] ?? null), 'parts'))) {
        echo '<span class="secondary-text">';
        echo escaped(viewFilter('join', viewAttr(($c['visible'] ?? null), 'parts'), ' · '));
        echo '</span>';
    }
    echo '
';
    $c = $before; return new SafeHtml(ob_get_clean());
};
$blocks['extra_head'] ??= function($c) use (&$blocks) {
    echo '<link rel="stylesheet" href="/static/catalog.css?v=contextual-equipment-actions">';
};
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
';
    $c['add_kind'] = (truth((op('Eq', ($c['kind'] ?? null), 'equipment'))) ? method(new Bag(['Weapons' => 'weapons', 'Armor' => 'armor']), 'get', ($c['equipment_group'] ?? null), ($c['kind'] ?? null)) : ($c['kind'] ?? null));
    echo '
';
    $c['add_labels'] = new Bag(['feats' => 'feat', 'skills' => 'skill', 'armor' => 'armor or shield', 'equipment' => (truth((op('Eq', ($c['equipment_group'] ?? null), 'Special Materials'))) ? 'special material' : 'equipment item'), 'deities' => 'deity', 'weapons' => 'weapon']);
    echo '
';
    ob_start();
    echo '
';
    if (truth((op('In', ($c['add_kind'] ?? null), ($c['add_labels'] ?? null))))) {
        echo '
<div class="catalog-add-entry row">
  <a class="button primary" href="/administration/catalog/';
        echo escaped(($c['add_kind'] ?? null));
        echo '/new';
        if (truth(((truth($_v = (op('Eq', ($c['add_kind'] ?? null), 'equipment')))) ? ($c['equipment_group'] ?? null) : $_v))) {
            echo '?equipment_group=';
            echo escaped(viewFilter('urlencode', ($c['equipment_group'] ?? null)));
        }
        echo '">Add ';
        echo escaped(viewAttr(($c['add_labels'] ?? null), ($c['add_kind'] ?? null)));
        echo '</a>
</div>
';
    }
    echo '
';
    $c['add_entry'] = new SafeHtml(ob_get_clean());
    echo '
<header class="page-header"><div><h1>';
    echo escaped(($c['title'] ?? null));
    echo '</h1>';
    if (truth((op('NotIn', ($c['kind'] ?? null), pk_list(['equipment', 'deities']))))) {
        echo '<p>Edit feats, skills, and character classes.</p>';
    }
    echo '</div></header>
';
    viewFile('admin_tabs.html', $c);
    echo '
';
    if (truth((op('NotIn', ($c['kind'] ?? null), pk_list(['equipment', 'deities']))))) {
        viewFile('rule_catalog_tabs.html', $c);
    }
    echo '
<div class="inline-note">';
    if (truth((op('Eq', ($c['kind'] ?? null), 'classes')))) {
        echo 'Class edits apply to character creation and future level-ups. Saved characters keep their existing stats and creation rules.';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
        echo 'Browse and edit the equipment catalog. Open an entry to edit its statistics. Available miscellaneous items and special materials appear in Add Equipment on the character sheet.';
    } else {
        echo 'Changes apply to open drafts after reloading and to newly completed characters. Existing character sheets retain a snapshot of their creation rules. Archive entries to stop offering them; stable identifiers preserve saved selections. Deity names and description links use the current catalog on character sheets.';
    }
    echo '</div>
';
    if (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
        echo '
<nav class="tabs" aria-label="Equipment groups">
  ';
        $old2 = $c; $items2 = seq(($c['equipment_groups'] ?? null));
        foreach (array_values($items2) as $i2 => $c['label']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '
  <a href="?equipment_group=';
            echo escaped(viewFilter('urlencode', ($c['label'] ?? null)));
            echo '&amp;q=';
            echo escaped(viewFilter('urlencode', ($c['search'] ?? null)));
            echo '&amp;equipment_status=';
            echo escaped(($c['equipment_status'] ?? null));
            echo '&amp;group=';
            echo escaped(viewFilter('urlencode', ($c['group_filter'] ?? null)));
            echo '"';
            if (truth((op('Eq', ($c['label'] ?? null), ($c['equipment_group'] ?? null))))) {
                echo ' class="active" aria-current="page"';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo ' <span class="count">';
            echo escaped(viewAttr(($c['equipment_counts'] ?? null), ($c['label'] ?? null)));
            echo '</span></a>
  ';
        }
        $c = $old2;
        echo '
</nav>
';
    }
    echo '
<section class="card"><form method="get" class="filter-bar catalog-toolbar">';
    if (truth((op('NotIn', ($c['kind'] ?? null), pk_list(['equipment', 'deities']))))) {
        echo '<input type="hidden" name="kind" value="';
        echo escaped(($c['kind'] ?? null));
        echo '">';
    }
    echo '<label class="search-input"><input name="q" value="';
    echo escaped(($c['search'] ?? null));
    echo '" aria-label="Search catalog" placeholder="Search ';
    echo escaped(viewFilter('lower', viewAttr(($c['kinds'] ?? null), ($c['kind'] ?? null))));
    echo '"></label>';
    if (truth((op('Eq', ($c['kind'] ?? null), 'weapons')))) {
        echo '<select name="group" aria-label="Filter by proficiency"><option value="">All proficiencies</option>';
        $old2 = $c; $items2 = seq(method(($c['weapon_groups'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['id'] ?? null));
            echo '" ';
            if (truth((op('Eq', ($c['group_filter'] ?? null), ($c['id'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select><select name="category" aria-label="Filter by weapon category"><option value="">All categories</option>';
        $old2 = $c; $items2 = seq(method(($c['weapon_categories'] ?? null), 'items'));
        foreach (array_values($items2) as $i2 => [$c['id'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['id'] ?? null));
            echo '" ';
            if (truth((op('Eq', ($c['category_filter'] ?? null), ($c['id'] ?? null))))) {
                echo 'selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select>';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
        echo '
<input type="hidden" name="equipment_group" value="';
        echo escaped(($c['equipment_group'] ?? null));
        echo '">
<select name="equipment_status" aria-label="Equipment availability"><option value="">Any status</option>';
        $old2 = $c; $items2 = seq(pk_list([pk_list(['available', 'Available']), pk_list(['archived', 'Archived'])]));
        foreach (array_values($items2) as $i2 => [$c['value'], $c['label']]) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['value'] ?? null));
            echo '"';
            if (truth((op('Eq', ($c['value'] ?? null), ($c['equipment_status'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select>
';
        if (truth((op('Eq', ($c['equipment_group'] ?? null), 'Weapons')))) {
            echo '<select name="group" aria-label="Filter by proficiency"><option value="">All proficiencies</option>';
            $old3 = $c; $items3 = seq(method(($c['weapon_groups'] ?? null), 'items'));
            foreach (array_values($items3) as $i3 => [$c['id'], $c['label']]) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo '<option value="';
                echo escaped(($c['id'] ?? null));
                echo '"';
                if (truth((op('Eq', ($c['group_filter'] ?? null), ($c['id'] ?? null))))) {
                    echo ' selected';
                }
                echo '>';
                echo escaped(($c['label'] ?? null));
                echo '</option>';
            }
            $c = $old3;
            echo '</select>';
        }
        echo '
<select name="equipment_category" aria-label="Equipment category"><option value="">All categories</option>';
        $old2 = $c; $items2 = seq(($c['equipment_categories'] ?? null));
        foreach (array_values($items2) as $i2 => $c['label']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['label'] ?? null));
            echo '"';
            if (truth((op('Eq', ($c['label'] ?? null), ($c['equipment_category'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select>
';
    } elseif (truth((op('Eq', ($c['kind'] ?? null), 'feats')))) {
        echo '<select name="feat_category" aria-label="Feat category"><option value="">All categories</option>';
        $old2 = $c; $items2 = seq(($c['feat_categories'] ?? null));
        foreach (array_values($items2) as $i2 => $c['label']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<option value="';
            echo escaped(($c['label'] ?? null));
            echo '"';
            if (truth((op('Eq', ($c['label'] ?? null), ($c['feat_category'] ?? null))))) {
                echo ' selected';
            }
            echo '>';
            echo escaped(($c['label'] ?? null));
            echo '</option>';
        }
        $c = $old2;
        echo '</select>';
    }
    echo '<button class="button">Search</button>';
    echo escaped(($c['add_entry'] ?? null));
    echo '</form>
<div class="table-scroll"><table class="catalog-table"><thead><tr><th>Name</th><th>Rules</th><th>Status</th><th></th></tr></thead><tbody>';
    $old1 = $c; $items1 = seq(($c['items'] ?? null));
    foreach (array_values($items1) as $i1 => [$c['key'], $c['item']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<tr><td>';
        $c['reference'] = $c['weapon_url'](method(($c['item'] ?? null), 'get', 'url', ''));
        echo '<strong>';
        if (truth(($c['reference'] ?? null))) {
            echo '<a class="catalog-source-link" href="';
            echo escaped(($c['reference'] ?? null));
            echo '" target="_blank" rel="noopener noreferrer">';
            echo escaped(method(($c['item'] ?? null), 'get', 'name', ($c['key'] ?? null)));
            echo '</a>';
            echo escaped($c['source_note'](($c['reference'] ?? null)));
        } else {
            echo escaped(method(($c['item'] ?? null), 'get', 'name', ($c['key'] ?? null)));
        }
        echo '</strong>';
        if (truth((op('NotEq', ($c['kind'] ?? null), 'feats')))) {
            echo '<span class="secondary-text">';
            echo escaped(($c['key'] ?? null));
            echo '</span>';
        }
        echo '</td><td>';
        if (truth((op('Eq', ($c['kind'] ?? null), 'feats')))) {
            echo escaped(viewAttr(($c['item'] ?? null), 'hint'));
            $c['categories'] = ((truth($_v = viewFilter('list', viewFilter('reject', method(($c['item'] ?? null), 'get', 'categories', pk_list([])), 'equalto', 'General')))) ? $_v : method(($c['item'] ?? null), 'get', 'categories', pk_list([])));
            if (truth(($c['categories'] ?? null))) {
                echo '<span class="secondary-text">';
                echo escaped(viewFilter('join', ($c['categories'] ?? null), ' · '));
                echo '</span>';
            }
            if (truth(viewAttr(($c['item'] ?? null), 'mastery'))) {
                echo ' · ';
                echo escaped(viewFilter('capitalize', viewAttr(($c['item'] ?? null), 'mastery')));
                echo ' Mastery';
            }
            if (truth(viewAttr(($c['item'] ?? null), 'pfs_marked'))) {
                echo ' · PFS Legal marker';
            }
        } elseif (truth((op('Eq', ($c['kind'] ?? null), 'skills')))) {
            echo escaped(viewFilter('upper', viewAttr(($c['item'] ?? null), 'ability')));
            echo ' · ';
            echo escaped(viewFilter('format', '%+d', viewAttr(($c['item'] ?? null), 'bonus')));
            echo ' catalog bonus · ';
            echo escaped((truth(viewAttr(($c['item'] ?? null), 'armor')) ? 'Armor penalty applies' : 'No armor penalty'));
        } elseif (truth((op('Eq', ($c['kind'] ?? null), 'deities')))) {
            echo escaped(viewFilter('join', method(($c['item'] ?? null), 'get', 'sections', pk_list([])), ' · '));
            if (truth(method(($c['item'] ?? null), 'get', 'regions'))) {
                echo ' · ';
                echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'regions'), ', '));
            }
        } elseif (truth((op('Eq', ($c['kind'] ?? null), 'classes')))) {
            echo escaped(viewAttr(($c['item'] ?? null), 'group'));
            echo ' · d';
            echo escaped(viewAttr(($c['item'] ?? null), 'hd'));
            echo ' Hit Die · ';
            echo escaped(viewAttr(($c['item'] ?? null), 'ranks'));
            echo ' base skill ranks';
        } elseif (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
            echo escaped(viewAttr(($c['item'] ?? null), 'group'));
            if (truth(viewAttr(($c['item'] ?? null), 'categories'))) {
                echo ' · ';
                echo escaped(viewFilter('join', viewAttr(($c['item'] ?? null), 'categories'), ' · '));
            }
            if (truth((op('Eq', viewAttr(($c['item'] ?? null), 'editor_kind'), 'weapons')))) {
                echo '
<span class="secondary-text">Proficiency ';
                $old4 = $c; $items4 = seq(viewAttr(($c['item'] ?? null), 'proficiencies'));
                foreach (array_values($items4) as $i4 => $c['group']) {
                    $c["loop"] = (object)["index0"=>$i4,"index"=>$i4+1,"first"=>$i4===0,"last"=>$i4+1===count($items4)];
                    echo escaped(method(($c['weapon_groups'] ?? null), 'get', ($c['group'] ?? null), ''));
                    if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                        echo ' / ';
                    }
                }
                $c = $old4;
                if (truth(viewAttr(($c['item'] ?? null), 'cost_text'))) {
                    echo ' · ';
                    echo escaped(viewAttr(($c['item'] ?? null), 'cost_text'));
                }
                echo '</span>
';
                echo escaped($c['weapon_statistics'](viewAttr(($c['weapon_items'] ?? null), viewAttr(($c['item'] ?? null), 'editor_key')), viewAttr(($c['item'] ?? null), 'weight_text')));
                echo '
';
            } else {
                echo '
';
                if (truth(((truth($_v = viewAttr(($c['item'] ?? null), 'cost_text'))) ? $_v : viewAttr(($c['item'] ?? null), 'weight_text')))) {
                    echo '<span class="secondary-text">';
                    echo escaped(viewFilter('join', viewFilter('select', pk_list([viewAttr(($c['item'] ?? null), 'cost_text'), viewAttr(($c['item'] ?? null), 'weight_text')])), ' · '));
                    echo '</span>';
                }
                echo '
';
                if (truth(((truth($_v = (op('Eq', viewAttr(($c['item'] ?? null), 'group'), 'Weapons')))) ? viewAttr(($c['item'] ?? null), 'details') : $_v))) {
                    echo '<span class="secondary-text">';
                    echo escaped(viewFilter('join', method(viewAttr(($c['item'] ?? null), 'details'), 'splitlines'), ' · '));
                    echo '</span>';
                }
                echo '
';
            }
        } elseif (truth((op('Eq', ($c['kind'] ?? null), 'armor')))) {
            echo escaped(viewFilter('capitalize', viewAttr(($c['item'] ?? null), 'category')));
            echo ' · +';
            echo escaped((truth((op('Eq', viewAttr(($c['item'] ?? null), 'kind'), 'shield'))) ? viewAttr(($c['item'] ?? null), 'shield') : viewAttr(($c['item'] ?? null), 'armor')));
            echo ' bonus · Check ';
            echo escaped(viewAttr(($c['item'] ?? null), 'acp'));
            echo ' · ';
            echo escaped((truth(!truth((viewAttr(($c['item'] ?? null), 'cost') === null))) ? (viewString(op('Div', viewAttr(($c['item'] ?? null), 'cost'), 100)) . viewString(' gp')) : viewAttr(($c['item'] ?? null), 'cost_text')));
        } else {
            $old3 = $c; $items3 = seq(method(($c['item'] ?? null), 'get', 'proficiencies', pk_list([viewAttr(($c['item'] ?? null), 'group')])));
            foreach (array_values($items3) as $i3 => $c['group']) {
                $c["loop"] = (object)["index0"=>$i3,"index"=>$i3+1,"first"=>$i3===0,"last"=>$i3+1===count($items3)];
                echo escaped(method(($c['weapon_groups'] ?? null), 'get', ($c['group'] ?? null), ''));
                if (truth(!truth(viewAttr(($c['loop'] ?? null), 'last')))) {
                    echo ' / ';
                }
            }
            $c = $old3;
            echo ' · ';
            echo escaped(method(($c['weapon_categories'] ?? null), 'get', viewAttr(($c['item'] ?? null), 'category'), 'Weapon'));
            echo ' · ';
            echo escaped((truth(!truth((viewAttr(($c['item'] ?? null), 'cost') === null))) ? (viewString(op('Div', viewAttr(($c['item'] ?? null), 'cost'), 100)) . viewString(' gp')) : method(($c['item'] ?? null), 'get', 'cost_text', 'Special price')));
            echo '
';
            echo escaped($c['weapon_statistics'](($c['item'] ?? null), (truth(((truth($_v = (viewAttr(($c['item'] ?? null), 'weight') !== null))) ? !truth((viewAttr(($c['item'] ?? null), 'weight') === null)) : $_v)) ? (viewString(viewAttr(($c['item'] ?? null), 'weight')) . viewString(' lb.')) : viewAttr(($c['item'] ?? null), 'weight_text'))));
        }
        echo '</td><td>';
        echo escaped((truth(((truth($_v = (op('Eq', ($c['kind'] ?? null), 'classes')))) ? $_v : method(($c['item'] ?? null), 'get', 'enabled', true))) ? 'Available' : 'Archived'));
        echo '</td><td><a class="button small" href="/administration/catalog/';
        echo escaped(method(($c['item'] ?? null), 'get', 'editor_kind', ($c['kind'] ?? null)));
        echo '/';
        echo escaped(viewFilter('urlencode', method(($c['item'] ?? null), 'get', 'editor_key', ($c['key'] ?? null))));
        echo '" aria-label="Edit ';
        echo escaped(method(($c['item'] ?? null), 'get', 'name', ($c['key'] ?? null)));
        echo '">Edit</a></td></tr>';
    }
    $c = $old1;
    if (!$items1) {
        echo '<tr><td colspan="4">No matching entries.</td></tr>';
    }
    echo '</tbody></table></div><div class="table-footer">';
    echo escaped(($c['total'] ?? null));
    echo ' entries · Catalog version ';
    echo escaped(($c['version'] ?? null));
    echo '
';
    if (truth((op('Gt', ($c['pages'] ?? null), 1)))) {
        echo '<nav class="row" aria-label="Catalog pages">
';
        if (truth((op('Gt', ($c['page'] ?? null), 1)))) {
            echo '<a class="button small" href="?';
            if (truth((op('NotIn', ($c['kind'] ?? null), pk_list(['equipment', 'deities']))))) {
                echo 'kind=';
                echo escaped(($c['kind'] ?? null));
                echo '&amp;';
            }
            echo 'q=';
            echo escaped(viewFilter('urlencode', ($c['search'] ?? null)));
            if (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
                echo '&amp;equipment_group=';
                echo escaped(viewFilter('urlencode', ($c['equipment_group'] ?? null)));
                echo '&amp;equipment_category=';
                echo escaped(viewFilter('urlencode', ($c['equipment_category'] ?? null)));
                echo '&amp;equipment_status=';
                echo escaped(($c['equipment_status'] ?? null));
                echo '&amp;group=';
                echo escaped(viewFilter('urlencode', ($c['group_filter'] ?? null)));
            } else {
                echo '&amp;feat_category=';
                echo escaped(viewFilter('urlencode', ($c['feat_category'] ?? null)));
            }
            echo '&amp;page=';
            echo escaped(op('Sub', ($c['page'] ?? null), 1));
            echo '">Previous</a>';
        }
        echo '
<span>Page ';
        echo escaped(($c['page'] ?? null));
        echo ' of ';
        echo escaped(($c['pages'] ?? null));
        echo '</span>
';
        if (truth((op('Lt', ($c['page'] ?? null), ($c['pages'] ?? null))))) {
            echo '<a class="button small" href="?';
            if (truth((op('NotIn', ($c['kind'] ?? null), pk_list(['equipment', 'deities']))))) {
                echo 'kind=';
                echo escaped(($c['kind'] ?? null));
                echo '&amp;';
            }
            echo 'q=';
            echo escaped(viewFilter('urlencode', ($c['search'] ?? null)));
            if (truth((op('Eq', ($c['kind'] ?? null), 'equipment')))) {
                echo '&amp;equipment_group=';
                echo escaped(viewFilter('urlencode', ($c['equipment_group'] ?? null)));
                echo '&amp;equipment_category=';
                echo escaped(viewFilter('urlencode', ($c['equipment_category'] ?? null)));
                echo '&amp;equipment_status=';
                echo escaped(($c['equipment_status'] ?? null));
                echo '&amp;group=';
                echo escaped(viewFilter('urlencode', ($c['group_filter'] ?? null)));
            } else {
                echo '&amp;feat_category=';
                echo escaped(viewFilter('urlencode', ($c['feat_category'] ?? null)));
            }
            echo '&amp;page=';
            echo escaped(op('Add', ($c['page'] ?? null), 1));
            echo '">Next</a>';
        }
        echo '
</nav>';
    }
    echo '</div></section>
';
};
viewFile('base.html', $c, $blocks);
