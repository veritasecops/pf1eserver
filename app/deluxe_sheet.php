<?php

function deluxe_sheet__sheet_label($label) {
    return method(setting('deluxe_sheet_LABEL_WORD_START'), 'sub', fn($match) => op('Add', at($match, 1), method(at($match, 2), 'upper')), $label);
}

function deluxe_sheet__register($key, $label, $kind = 'text', $maximum = 200) {
    setting('deluxe_sheet_FIELDS')[$key] = mapping([['label', $label], ['kind', $kind], ['maximum', $maximum]]);
}

function deluxe_sheet__skill_rows($catalog) {
    $rows = pk_sorted(method(at($catalog, 'skills'), 'items'), ...['key' => fn($pair) => at(at($pair, 1), 'name')]);
    foreach (seq(new Bag(['craft', 'perform', 'profession'], 'list')) as $key) {
        if (truth(op('In', $key, at($catalog, 'skills')))) {
            $index = pk_next((function() use (&$key, &$rows) { $_out = new Bag([], 'list'); foreach (seq(pk_enumerate($rows)) as [$i, [$name, $_]]) { if (!truth(op('Eq', $name, $key))) continue; $_out[] = $i; } return $_out; })());
            method($rows, 'insert', op('Add', $index, 1), new Bag([op('Add', $key, '-2'), at(at($catalog, 'skills'), $key)], 'list'));
        }
    }
    return $rows;
}

function deluxe_sheet__fields_for($catalog, $character = null, $progression_catalog = null) {
    $fields = (function() { $_out = new Bag([], 'map'); foreach (seq(method(setting('deluxe_sheet_FIELDS'), 'items')) as [$key, $value]) { if (!truth(!truth(method($key, 'startswith', 'skill.')))) continue; $_out[$key] = $value; } return $_out; })();
    foreach (seq(deluxe_sheet__skill_rows($catalog)) as [$key, $meta]) {
        foreach (seq(new Bag([new Bag(['total', 'Total'], 'list'), new Bag(['ability', 'Ability modifier'], 'list'), new Bag(['ranks', 'Ranks'], 'list'), new Bag(['misc', 'Miscellaneous modifier'], 'list')], 'list')) as [$part, $title]) {
            $fields[('skill.' . fmt($key, null) . '.' . fmt($part, null))] = mapping([['label', op('Add', op('Add', at($meta, 'name'), ': '), $title)], ['kind', 'number'], ['maximum', 200]]);
        }
        if (truth(op('In', method($key, 'removesuffix', '-2'), new Bag(['craft', 'perform', 'profession'], 'set')))) {
            $fields[('skill.' . fmt($key, null) . '.specialty')] = mapping([['label', op('Add', at($meta, 'name'), ' specialty')], ['kind', 'text'], ['maximum', 200]]);
        }
    }
    if (truth(($character !== null))) {
        $classes = ((truth($_v = $progression_catalog)) ? $_v : $catalog);
        $levels = class_catalog__character_classes($character, $classes);
        foreach (psionics__fields($levels) as $key => $meta) $fields[$key] = $meta;
        foreach (seq(sliceOf(class_catalog__casting_class_keys($classes, $levels), 1, null, null)) as $key) {
            foreach (seq(pk_range(10)) as $level) {
                $fields[('spellbook.' . fmt($key, null) . '.' . fmt($level, null) . '.list')] = at(setting('deluxe_sheet_FIELDS'), ('spell.' . fmt($level, null) . '.list'));
                foreach (seq(pk_range((truth(op('Eq', $level, 0)) ? 4 : 8))) as $slot) {
                    $suffix = (fmt($level, null) . '.used.' . fmt($slot, null));
                    $fields[('spellbook.' . fmt($key, null) . '.' . fmt($suffix, null))] = at(setting('deluxe_sheet_FIELDS'), ('spell.' . fmt($suffix, null)));
                }
            }
        }
    }
    return $fields;
}

function deluxe_sheet__baseline($character, $owner, $campaign = null, $gm = null, $progression_catalog = null) {
    $catalog = rule_catalog__character_catalog($character);
    $FIELDS = deluxe_sheet__fields_for($catalog, $character, $progression_catalog);
    [$SKILL_ROWS, $EQUIPMENT] = new Bag([deluxe_sheet__skill_rows($catalog), rule_catalog__equipment($catalog)], 'list');
    $data = (function() use (&$FIELDS) { $_out = new Bag([], 'map'); foreach (seq($FIELDS) as $key) { $_out[$key] = ''; } return $_out; })();
    method($data, 'update', ...['name' => attr($character, 'name'), 'ancestry' => attr($character, 'ancestry'), 'class_name' => attr($character, 'class_name'), 'level' => pk_str(attr($character, 'level')), 'notes' => attr($character, 'notes'), 'player' => attr($owner, 'name'), 'campaign' => (truth($campaign) ? attr($campaign, 'name') : ''), 'gm' => (truth($gm) ? attr($gm, 'name') : '')]);
    $sheet = ((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([]));
    [$inputs, $values] = new Bag([method($sheet, 'get', 'input', mapping([])), method($sheet, 'get', 'computed', mapping([]))], 'list');
    foreach (pairs($inputs['psionics'] ?? []) as $key => $choice) {
        if (isset($FIELDS['psi_'.$key])) $data['psi_'.$key] = $choice;
    }
    $cls = sheet_calculations__class_record($character, $catalog);
    $race = sheet_calculations__base_speed_race($character);
    $data['speed.base'] = (truth($race) ? pk_str(at($race, 'speed')) : '');
    if (truth(!truth($values))) {
        return $data;
    }
    foreach (seq(new Bag(['alignment', 'gender', 'age', 'deity', 'appearance', 'personality', 'skill_specialties', 'spell_notes', 'inventory_notes'], 'list')) as $key) {
        $data[$key] = method($inputs, 'get', $key, '');
    }
    $data['size'] = method($race, 'get', 'size', '');
    $data['languages'] = method(', ', 'join', pk_filter(null, new Bag([method($values, 'get', 'automatic_languages', ''), method($inputs, 'get', 'languages', '')], 'list')));
    foreach (seq(setting('pf1_data_ABILITIES')) as $ability) {
        $data[('ability.' . fmt($ability, null) . '.score')] = method(method($values, 'get', 'scores', mapping([])), 'get', $ability, '');
        $data[('ability.' . fmt($ability, null) . '.mod')] = method(method($values, 'get', 'modifiers', mapping([])), 'get', $ability, '');
    }
    foreach (seq(new Bag([new Bag(['hp.total', 'hp'], 'list'), new Bag(['hp.current', 'hp'], 'list'), new Bag(['bab', 'bab'], 'list'), new Bag(['initiative.total', 'initiative'], 'list'), new Bag(['ac.total', 'ac'], 'list'), new Bag(['ac.flat', 'flat_ac'], 'list'), new Bag(['ac.touch', 'touch_ac'], 'list'), new Bag(['cmb.total', 'cmb'], 'list'), new Bag(['cmd.total', 'cmd'], 'list'), new Bag(['speed.armor', 'speed'], 'list'), new Bag(['skill_points.total', 'skill_budget'], 'list'), new Bag(['load.total', 'weight'], 'list')], 'list')) as [$field, $source]) {
        $data[$field] = method($values, 'get', $source, '');
    }
    $mods = method($values, 'get', 'modifiers', mapping([]));
    $data['initiative.dex'] = method($mods, 'get', 'dex', '');
    $data['initiative.misc'] = op('Sub', method($values, 'get', 'initiative', 0), method($mods, 'get', 'dex', 0));
    [$data['skill_points.base'], $data['skill_points.int']] = new Bag([method($cls, 'get', 'ranks', ''), method($mods, 'get', 'int', '')], 'list');
    $data['skill_points.misc'] = op('Sub', op('Sub', method($values, 'get', 'skill_budget', 0), method($cls, 'get', 'ranks', 0)), method($mods, 'get', 'int', 0));
    $data['speed.base'] = method($race, 'get', 'speed', '');
    foreach (seq(pk_enumerate(setting('deluxe_sheet_SAVES'))) as [$i, [$key, $_, $ability]]) {
        $base = at(method($cls, 'get', 'saves', new Bag([0, 0, 0], 'list')), $i);
        $total = method(method($values, 'get', 'saves', mapping([])), 'get', $key, 0);
        method($data, 'update', mapping([[('save.' . fmt($key, null) . '.total'), $total], [('save.' . fmt($key, null) . '.base'), $base], [('save.' . fmt($key, null) . '.ability'), method($mods, 'get', $ability, 0)], [('save.' . fmt($key, null) . '.magic'), 0], [('save.' . fmt($key, null) . '.misc'), op('Sub', op('Sub', $total, $base), method($mods, 'get', $ability, 0))]]));
    }
    $small = op('Eq', method($race, 'get', 'size'), 'Small');
    foreach (seq(new Bag(['cmb', 'cmd'], 'list')) as $kind) {
        foreach (seq(new Bag([new Bag(['bab', method($values, 'get', 'bab', 0)], 'list'), new Bag(['str', method($mods, 'get', 'str', 0)], 'list'), new Bag(['size', -(pk_int($small))], 'list'), new Bag(['misc', 0], 'list')], 'list')) as [$part, $value]) {
            $data[(fmt($kind, null) . '.' . fmt($part, null))] = $value;
        }
    }
    $data['cmd.dex'] = method($mods, 'get', 'dex', 0);
    $data['cmd.misc'] = op('Add', op('Sub', op('Sub', op('Sub', op('Sub', method($values, 'get', 'cmd', 10), 10), method($values, 'get', 'bab', 0)), method($mods, 'get', 'str', 0)), method($mods, 'get', 'dex', 0)), pk_int($small));
    [$armor, $shield] = (function() use (&$EQUIPMENT, &$inputs) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['armor', 'shield'], 'list')) as $key) { $_out[] = method($EQUIPMENT, 'get', method($inputs, 'get', $key), mapping([])); } return $_out; })();
    $dex = pk_min(method($mods, 'get', 'dex', 0), method($armor, 'get', 'max_dex', 100), method($shield, 'get', 'max_dex', 100));
    $dodge = rule_catalog__effect_total(op('Add', method($values, 'get', 'feats', new Bag([], 'list')), (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(method($values, 'get', 'automatic_feats', new Bag([], 'list'))) as $name) { $_out[] = mapping([['name', $name]]); } return $_out; })()), $catalog, 'dodge');
    $data['ac.dodge'] = $dodge;
    foreach (seq(new Bag([new Bag(['armor', method($armor, 'get', 'armor', 0)], 'list'), new Bag(['shield', method($shield, 'get', 'shield', 0)], 'list'), new Bag(['dex', $dex], 'list'), new Bag(['size', pk_int($small)], 'list'), new Bag(['natural', 0], 'list'), new Bag(['deflection', 0], 'list'), new Bag(['misc', op('Sub', op('Sub', op('Sub', op('Sub', op('Sub', op('Sub', method($values, 'get', 'ac', 10), 10), method($armor, 'get', 'armor', 0)), method($shield, 'get', 'shield', 0)), $dex), pk_int($small)), $dodge)], 'list')], 'list')) as [$key, $value]) {
        $data[op('Add', 'ac.', $key)] = $value;
    }
    foreach (seq($SKILL_ROWS) as [$key, $meta]) {
        $second = method($key, 'endswith', '-2');
        $rank = (truth($second) ? 0 : method(method($inputs, 'get', 'skills', mapping([])), 'get', $key, 0));
        $mod = method($mods, 'get', at($meta, 'ability'), 0);
        $total = (truth($second) ? $mod : method(method($values, 'get', 'skill_totals', mapping([])), 'get', $key, $mod));
        method($data, 'update', mapping([[('skill.' . fmt($key, null) . '.total'), $total], [('skill.' . fmt($key, null) . '.ability'), $mod], [('skill.' . fmt($key, null) . '.ranks'), $rank], [('skill.' . fmt($key, null) . '.misc'), op('Sub', op('Sub', op('Sub', $total, $mod), $rank), (truth(((truth($_v = $rank)) ? op('In', $key, rule_catalog__class_skills($catalog, method($inputs, 'get', 'class_id', ''), method($inputs, 'get', 'expert_skills', new Bag([], 'list')))) : $_v)) ? 3 : 0))]]));
    }
    $feats = op('Add', (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(method($values, 'get', 'feats', new Bag([], 'list'))) as $entry) { $_out[] = op('Add', at($entry, 'name'), (truth(method($entry, 'get', 'choice')) ? (' (' . fmt(at($entry, 'choice'), null) . ')') : '')); } return $_out; })(), method($values, 'get', 'automatic_feats', new Bag([], 'list')));
    foreach (seq(pk_enumerate(sliceOf($feats, null, 56, null))) as [$i, $feat]) {
        $data[('feature.' . fmt($i, null))] = $feat;
    }
    $equipment = method($values, 'get', 'equipment', new Bag([], 'list'));
    $equipped = (function() use (&$inputs) { $_out = new Bag([], 'set'); foreach (seq(new Bag(['weapon', 'armor', 'shield'], 'list')) as $slot) { if (!truth(method($inputs, 'get', $slot))) continue; $_out[] = method($inputs, 'get', $slot); } return $_out; })();
    foreach (seq(pk_enumerate(sliceOf($equipment, null, setting('gear_backpack_LEGACY_GEAR_SLOTS'), null))) as [$i, $item]) {
        $data[('gear.' . fmt($i, null) . '.equipped')] = (truth(op('In', at($item, 'id'), $equipped)) ? '1' : '');
        $data[('gear.' . fmt($i, null) . '.name')] = (fmt(at($item, 'name'), null) . ' × ' . fmt(at($item, 'quantity'), null));
        $data[('gear.' . fmt($i, null) . '.weight')] = (truth((method($item, 'get', 'weight') !== null)) ? pk_str(op('Mult', op('Mult', at($item, 'weight'), at($item, 'quantity')), (truth(((truth($_v = $small)) ? op('In', at($item, 'kind'), new Bag(['weapon', 'armor', 'shield'], 'set')) : $_v)) ? 0.5 : 1))) : method($item, 'get', 'weight_text', 'Special'));
    }
    foreach (seq(pk_enumerate(sliceOf((function() use (&$equipment) { $_out = new Bag([], 'list'); foreach (seq($equipment) as $e) { if (!truth(op('Eq', at($e, 'kind'), 'weapon'))) continue; $_out[] = $e; } return $_out; })(), null, 6, null))) as [$i, $item]) {
        $data[('weapon.' . fmt($i, null) . '.name')] = at($item, 'name');
        $data[('weapon.' . fmt($i, null) . '.equipped')] = (truth(op('In', at($item, 'id'), $equipped)) ? '1' : '');
        $data[('weapon.' . fmt($i, null) . '.quantity')] = pk_str(at($item, 'quantity'));
        foreach (seq(new Bag([new Bag(['critical', 'critical'], 'list'), new Bag(['type', 'damage_type'], 'list'), new Bag(['range', 'range'], 'list')], 'list')) as [$part, $source]) {
            $data[('weapon.' . fmt($i, null) . '.' . fmt($part, null))] = method($item, 'get', $source, '');
        }
        $data[('weapon.' . fmt($i, null) . '.notes')] = method('
', 'join', (function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(new Bag([method($item, 'get', 'special', ''), method($item, 'get', 'notes', '')], 'list')) as $value) { if (!truth(((truth($_v = $value)) ? op('NotEq', $value, '—') : $_v))) continue; $_out[] = $value; } return $_out; })());
        $data[('weapon.' . fmt($i, null) . '.damage')] = method($item, 'get', (truth($small) ? 'small_damage' : 'damage'), '');
        if (truth(op('Eq', at($item, 'id'), method($inputs, 'get', 'weapon')))) {
            $data[('weapon.' . fmt($i, null) . '.attack')] = method($values, 'get', 'weapon_attack', '');
            $modifier = method($values, 'get', 'damage_modifier', 0);
            $data[('weapon.' . fmt($i, null) . '.damage')] = op('Add', pk_str(method($values, 'get', 'weapon_damage', '')), (truth($modifier) ? (fmt($modifier, ('+d'))) : ''));
        }
    }
    foreach (seq(pk_enumerate(sliceOf((function() use (&$equipment) { $_out = new Bag([], 'list'); foreach (seq($equipment) as $e) { if (!truth(op('In', at($e, 'kind'), new Bag(['armor', 'shield'], 'set')))) continue; $_out[] = $e; } return $_out; })(), null, 6, null))) as [$i, $item]) {
        $data[('armor.' . fmt($i, null) . '.equipped')] = (truth(op('In', at($item, 'id'), $equipped)) ? '1' : '');
        foreach (seq(method(armor__armor_fields($item, at($item, 'quantity'), method($data, 'get', 'size', '')), 'items')) as [$part, $value]) {
            $data[('armor.' . fmt($i, null) . '.' . fmt($part, null))] = $value;
        }
    }
    $cp = method($values, 'get', 'remaining_cp', 0);
    [$data['money.gp'], $cp] = pk_divmod($cp, 100);
    [$data['money.sp'], $data['money.cp']] = pk_divmod($cp, 10);
    foreach (seq(new Bag([new Bag([0, 'cantrips'], 'list'), new Bag([1, 'spells'], 'list')], 'list')) as [$level, $key]) {
        $data[('spell.' . fmt($level, null) . '.list')] = method('
', 'join', method($inputs, 'get', $key, new Bag([], 'list')));
        $data[('spell.' . fmt($level, null) . '.known')] = pk_len(method($inputs, 'get', $key, new Bag([], 'list')));
    }
    if (truth(method($values, 'get', 'caster'))) {
        $mod = method($mods, 'get', at($values, 'caster'), 0);
        $key = method($inputs, 'get', 'class_id');
        $level = method(class_catalog__character_classes($character, $catalog), 'get', $key, attr($character, 'level'));
        $data['caster_level'] = $level;
        $data['concentration'] = op('Add', $level, $mod);
        foreach (seq(pk_range(10)) as $level) {
            $data[('spell.' . fmt($level, null) . '.dc')] = op('Add', op('Add', 10, $level), $mod);
        }
    }
    return (function() use (&$data) { $_out = new Bag([], 'map'); foreach (seq(method($data, 'items')) as [$key, $value]) { $_out[$key] = pk_str($value); } return $_out; })();
}

function deluxe_sheet__sheet_values($character, $owner, $campaign = null, $gm = null, $progression_catalog = null) {
    $FIELDS = deluxe_sheet__fields_for(rule_catalog__character_catalog($character), $character, $progression_catalog);
    $values = deluxe_sheet__baseline($character, $owner, $campaign, $gm, ...['progression_catalog' => $progression_catalog]);
    $saved = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    method($values, 'update', (function() use (&$FIELDS, &$saved) { $_out = new Bag([], 'map'); foreach (seq(method($saved, 'items')) as [$key, $value]) { if (!truth(op('In', $key, $FIELDS))) continue; $_out[$key] = $value; } return $_out; })());
    foreach (seq(method($saved, 'get', 'backpack', new Bag([], 'list'))) as $item) {
        if (truth((($row = method($item, 'get', 'gear_row')) !== null))) {
            $values[('gear.' . fmt($row, null) . '.notes')] = method($item, 'get', 'notes', '');
        }
    }
    if (truth(((truth($_v = !truth(method($saved, 'get', 'calculation_version')))) ? ((truth($_v = op('In', 'ac.misc', $saved))) ? op('NotIn', 'ac.dodge', $saved) : $_v) : $_v))) {
        try {
            [$old_misc, $dodge] = new Bag([pk_Decimal(pk_str(at($values, 'ac.misc'))), pk_Decimal(pk_str(((truth($_v = at($values, 'ac.dodge'))) ? $_v : 0)))], 'list');
            if (truth(((truth($_v = method($old_misc, 'is_finite'))) ? method($dodge, 'is_finite') : $_v))) {
                $values['ac.misc'] = pk_str(op('Sub', $old_misc, $dodge));
            }
        } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        }
    }
    foreach (seq(pk_range(6)) as $row) {
        if (truth(((truth($_v = method($values, 'get', ('weapon.' . fmt($row, null) . '.name')))) ? !truth(method($values, 'get', ('weapon.' . fmt($row, null) . '.quantity'))) : $_v))) {
            $values[('weapon.' . fmt($row, null) . '.quantity')] = '1';
        }
    }
    foreach (seq(pk_range(6)) as $row) {
        if (truth(((truth($_v = method($values, 'get', ('armor.' . fmt($row, null) . '.name')))) ? !truth(method($values, 'get', ('armor.' . fmt($row, null) . '.quantity'))) : $_v))) {
            $values[('armor.' . fmt($row, null) . '.quantity')] = '1';
        }
    }
    method($values, 'update', ...['name' => attr($character, 'name'), 'ancestry' => attr($character, 'ancestry'), 'class_name' => attr($character, 'class_name'), 'level' => pk_str(attr($character, 'level')), 'notes' => attr($character, 'notes'), 'player' => attr($owner, 'name')]);
    $alignment = at($values, 'alignment');
    $values['alignment'] = pk_next((function() use (&$alignment) { $_out = new Bag([], 'list'); foreach (seq(method(setting('pf1_data_ALIGNMENTS'), 'items')) as [$key, $label]) { if (!truth(op('In', method($alignment, 'casefold'), new Bag([method($key, 'casefold'), method($label, 'casefold')], 'set')))) continue; $_out[] = $key; } return $_out; })(), '');
    $values['experience'] = pk_str(advancement__saved_xp($character, advancement__track($campaign)));
    advancement__apply_advancement($values, advancement__track($campaign));
    return sheet_calculations__recalculate($character, $values, ...['progression_catalog' => $progression_catalog]);
}

function deluxe_sheet__parse_sheet($form, $locked = null, $catalog = null, $deity_catalog = null, $current_deity = '', $character = null, $progression_catalog = null) {
    $FIELDS = deluxe_sheet__fields_for(((truth($_v = $catalog)) ? $_v : rule_catalog__default_catalog()), $character, $progression_catalog);
    $locked = ((truth($_v = $locked)) ? $_v : mapping([]));
    $unknown = op('Sub', op('Sub', pk_set($form), new Bag(['csrf', 'version'], 'set')), pk_set($FIELDS));
    $missing = op('Sub', op('Sub', (function() use (&$FIELDS) { $_out = new Bag([], 'set'); foreach (seq(method($FIELDS, 'items')) as [$key, $meta]) { if (!truth(op('NotEq', at($meta, 'kind'), 'checkbox'))) continue; $_out[] = $key; } return $_out; })(), pk_set($form)), pk_set($locked));
    if (truth($missing)) {
        throw pk_HTTPException(422, 'The sheet is incomplete. Reload before saving.');
    }
    if (truth($unknown)) {
        throw pk_HTTPException(422, 'The sheet contains unsupported fields. Reload before saving.');
    }
    [$values, $errors] = new Bag([mapping([]), new Bag([], 'list')], 'list');
    foreach (seq(method($FIELDS, 'items')) as [$key, $meta]) {
        if (truth(op('In', $key, $locked))) {
            $values[$key] = at($locked, $key);
            continue;
        }
        $entries = method($form, 'getlist', $key);
        $value = method($form, 'get', $key, '');
        if (truth(((truth($_v = op('Gt', pk_len($entries), 1))) ? $_v : !truth(pk_isinstance($value, 'str'))))) {
            method($errors, 'append', (fmt(at($meta, 'label'), null) . ': enter one value.'));
            continue;
        }
        $value = method($value, 'strip');
        $values[$key] = $value;
        if (str_starts_with($key, 'psi_') && $meta['kind'] === 'number' && $value !== '' && !ctype_digit($value)) {
            $errors[] = $meta['label'].' requires a whole number of zero or more.';
            continue;
        }
        if (truth(op('Gt', pk_len($value), at($meta, 'maximum')))) {
            method($errors, 'append', (fmt(at($meta, 'label'), null) . ': use ' . fmt(at($meta, 'maximum'), null) . ' characters or fewer.'));
        } else {
            if (truth(((truth($_v = op('Eq', at($meta, 'kind'), 'checkbox'))) ? op('NotIn', $value, new Bag(['', '1'], 'set')) : $_v))) {
                method($errors, 'append', (fmt(at($meta, 'label'), null) . ': invalid checkbox.'));
            } else {
                if (truth(op('Eq', at($meta, 'kind'), 'deity'))) {
                    try {
                        $values[$key] = deities__choose_deity($value, (truth(($deity_catalog !== null)) ? $deity_catalog : method(((truth($_v = $catalog)) ? $_v : rule_catalog__default_catalog()), 'get', 'deities', mapping([]))), $current_deity);
                    } catch (HttpFailure $error) {
                        method($errors, 'append', attr($error, 'detail'));
                    }
                } else {
                    if (truth(((truth($_v = op('Eq', at($meta, 'kind'), 'select'))) ? ((truth($_v = $value)) ? op('NotIn', $value, setting('pf1_data_ALIGNMENTS')) : $_v) : $_v))) {
                        method($errors, 'append', 'Alignment: choose an alignment from the list.');
                    } else {
                        if (truth(((truth($_v = op('Eq', at($meta, 'kind'), 'number'))) ? $value : $_v))) {
                            try {
                                $number = pk_Decimal($value);
                                if (truth(((truth($_v = !truth(method($number, 'is_finite')))) ? $_v : op('Gt', method($number, 'copy_abs'), 1000000000)))) {
                                    throw new ValueError();
                                }
                                if (truth(op('Eq', $key, 'level'))) {
                                    if (truth(((truth($_v = op('NotEq', $number, pk_int($number)))) ? $_v : !truth(op('LtE', 1, $number) && op('LtE', $number, 40))))) {
                                        throw new ValueError();
                                    }
                                    $values[$key] = pk_str(pk_int($number));
                                }
                                if (truth(((truth($_v = ((truth($_v = method($key, 'endswith', '.ranks'))) ? $_v : op('In', $key, new Bag(['hp.total', 'hp.nonlethal', 'experience', 'next_level'], 'set'))))) ? ((truth($_v = op('NotEq', $number, pk_int($number)))) ? $_v : op('Lt', $number, 0)) : $_v))) {
                                    throw new ValueError();
                                }
                            } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
                                method($errors, 'append', op('Add', (fmt(at($meta, 'label'), null) . ': enter a valid number'), (truth(op('Eq', $key, 'level')) ? ' from 1 to 40.' : '.')));
                            }
                        }
                    }
                }
            }
        }
    }
    try {
        treasure__treasure($values);
    } catch (HttpFailure $error) {
        method($errors, 'append', attr($error, 'detail'));
    }
    foreach (seq(new Bag(['name', 'level'], 'list')) as $key) {
        if (truth(!truth(method($values, 'get', $key)))) {
            method($errors, 'append', (fmt(at(at($FIELDS, $key), 'label'), null) . ' is required.'));
        }
    }
    if (truth(op('Gt', pk_len(pk_str($values)), 150000))) {
        method($errors, 'append', 'The sheet is too large. Shorten the notes before saving.');
    }
    return new Bag([$values, $errors], 'list');
}

function deluxe_sheet__view_context($character, $owner, $campaign = null, $gm = null, $values = null, $errors = UNSET_ARG, $deity_catalog = null, $progression_catalog = null) {
    if ($errors === UNSET_ARG) $errors = new Bag([], 'list');
    $catalog = rule_catalog__character_catalog($character);
    $values = (truth(($values !== null)) ? $values : deluxe_sheet__sheet_values($character, $owner, $campaign, $gm, ...['progression_catalog' => $progression_catalog]));
    [$choices, $selected] = deities__deity_choices((truth(($deity_catalog !== null)) ? $deity_catalog : method($catalog, 'get', 'deities', mapping([]))), method($values, 'get', 'deity', ''));
    $values = mapping([$values, ['deity', $selected]]);
    try {
        $treasure_gp = method(method(pk_format(op('Div', pk_Decimal(treasure__treasure($values)), 100), '.2f'), 'rstrip', '0'), 'rstrip', '.');
    } catch (HttpFailure $_error) {
        $treasure_gp = null;
    }
    $groups = equipment_state__equipment_groups($character, $values);
    $live_skills = at((truth(($progression_catalog !== null)) ? $progression_catalog : $catalog), 'skills');
    $live_catalog = ((truth($_v = $progression_catalog)) ? $_v : $catalog);
    $levels = class_catalog__character_classes($character, $live_catalog);
    $favored = class_catalog__favored_class_keys($character, $levels);
    $class_rows = new Bag([], 'list');
    foreach (seq(method($levels, 'items')) as [$key, $level]) {
        $profile = class_catalog__class_profile($live_catalog, $key);
        $row = class_catalog__class_progression_row($character, $live_catalog, $key, $level);
        $ability = at($profile, 'casting_ability');
        $modifier = method($values, 'get', ('ability.' . fmt($ability, null) . '.mod'));
        $caster_level = (truth(((truth($_v = method($row, 'get', 'slots'))) ? $_v : method($row, 'get', 'known'))) ? pk_max(1, op('Sub', $level, at($profile, 'caster_delay'))) : null);
        $published = method(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'published_caster_levels', mapping([])), 'get', $key, mapping([]));
        $caster_level = method($published, 'get', 'caster_level', $caster_level);
        $modifier = (truth($modifier) ? pk_int($modifier) : null);
        $concentration = (truth(((truth($_v = ($caster_level !== null))) ? ($modifier !== null) : $_v)) ? op('Add', $caster_level, $modifier) : null);
        method($class_rows, 'append', pk_dict(...['id' => $key, 'name' => at($profile, 'name'), 'url' => weapons__safe_weapon_url(at($profile, 'url')), 'level' => $level, 'favored' => op('In', $key, $favored), 'bab' => at($row, 'bab'), 'saves' => at($row, 'saves'), 'casting' => $ability, 'slots' => method($row, 'get', 'slots', mapping([])), 'known' => method($row, 'get', 'known', mapping([])), 'caster_level' => $caster_level, 'casting_modifier' => $modifier, 'concentration' => method($published, 'get', 'concentration', $concentration)]));
    }
    $skill_links = (function() use (&$catalog, &$live_skills) { $_out = new Bag([], 'map'); foreach (seq(method(at($catalog, 'skills'), 'items')) as [$key, $meta]) { $_out[$key] = weapons__safe_weapon_url(method(method($live_skills, 'get', $key, $meta), 'get', 'url', '')); } return $_out; })();
    $casters = (function() use (&$class_rows) { $_out = new Bag([], 'list'); foreach (seq($class_rows) as $row) { if (!truth(at($row, 'casting'))) continue; $_out[] = $row; } return $_out; })();
    return pk_dict(...['psionic_classes' => new Bag(psionics__classes($levels)), 'xp_speed' => advancement__track($campaign), 'xp_source' => setting('advancement_XP_SOURCE'), 'equipment_effects' => equipment_effects__contributions($character, $values), 'equipment_groups' => $groups, 'combat_gear_rows' => equipment_state__combat_gear_rows($character, $groups), 'deity_options' => $choices, 'sheet_formulas' => sheet_formulas__sheet_formulas($character, $values, $progression_catalog), 'coin_types' => setting('treasure_COIN_TYPES'), 'treasure_gp' => $treasure_gp, 'deluxe' => $values, 'sheet_fields' => deluxe_sheet__fields_for($catalog, $character, $progression_catalog), 'sheet_label' => 'deluxe_sheet__sheet_label', 'readonly_fields' => sheet_calculations__calculated_fields($character, $values, $progression_catalog), 'abilities' => setting('pf1_data_ABILITIES'), 'alignments' => setting('pf1_data_ALIGNMENTS'), 'save_rows' => setting('deluxe_sheet_SAVES'), 'skill_rows' => deluxe_sheet__skill_rows($catalog), 'skill_links' => $skill_links, 'class_skills' => class_catalog__combined_class_skills($character, $catalog, $levels), 'trained_only' => (function() use (&$catalog) { $_out = new Bag([], 'set'); foreach (seq(method(at($catalog, 'skills'), 'items')) as [$key, $meta]) { if (!truth(method($meta, 'get', 'trained'))) continue; $_out[] = $key; } return $_out; })(), 'class_url' => (truth(op('Eq', pk_len($class_rows), 1)) ? at(at($class_rows, 0), 'url') : ''), 'class_rows' => $class_rows, 'casters' => $casters, 'weapon_columns' => setting('deluxe_sheet_WEAPON_COLUMNS'), 'armor_columns' => setting('deluxe_sheet_ARMOR_COLUMNS'), 'gear_columns' => setting('deluxe_sheet_GEAR_COLUMNS'), 'gear_slots' => setting('gear_backpack_GEAR_SLOTS'), 'faction_columns' => setting('deluxe_sheet_FACTION_COLUMNS'), 'sheet_errors' => $errors]);
}
