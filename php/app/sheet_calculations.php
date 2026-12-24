<?php

function sheet_calculations__class_record($character, $catalog) {
    return ((truth($_v = class_catalog__creation_class($catalog, class_catalog__class_key($character, $catalog)))) ? $_v : mapping([]));
}

function sheet_calculations__base_speed_race($character) {
    $selected = method(method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'input', mapping([])), 'get', 'race');
    return ((truth($_v = method(setting('pf1_data_RACES'), 'get', $selected))) ? $_v : pk_next((function() use (&$character) { $_out = new Bag([], 'list'); foreach (seq(method(setting('pf1_data_RACES'), 'values')) as $race) { if (!truth(op('Eq', method(at($race, 'name'), 'casefold'), method(pk_str(((truth($_v = attr($character, 'ancestry'))) ? $_v : '')), 'casefold')))) continue; $_out[] = $race; } return $_out; })(), mapping([])));
}

function sheet_calculations__calculated_fields($character, $values, $progression_catalog = null) {
    $catalog = rule_catalog__character_catalog($character);
    $SKILLS = at($catalog, 'skills');
    $locked = new Bag(['level', 'next_level', 'player', 'class_name', 'speed.base', 'initiative.total', 'initiative.dex', 'cmb.total', 'cmd.total', 'ac.total', 'ac.flat', 'ac.touch', 'skill_points.total', 'skill_points.int', 'load.total'], 'set');
    method($locked, 'update', setting('equipment_effects_EQUIPMENT_AC_FIELDS'));
    method($locked, 'update', (function() { $_out = new Bag([], 'list'); foreach (seq(setting('treasure_COINS')) as $coin) { $_out[] = ('money.' . fmt($coin, null)); } return $_out; })());
    foreach (seq(setting('pf1_data_ABILITIES')) as $ability) {
        method($locked, 'update', new Bag([('ability.' . fmt($ability, null) . '.mod'), ('ability.' . fmt($ability, null) . '.temp_mod')], 'set'));
    }
    foreach (seq(new Bag(['fortitude', 'reflex', 'will'], 'list')) as $save) {
        method($locked, 'update', new Bag([('save.' . fmt($save, null) . '.total'), ('save.' . fmt($save, null) . '.ability')], 'set'));
    }
    if (truth((class_catalog__class_save_bonuses($character, (truth(($progression_catalog !== null)) ? $progression_catalog : $catalog)) !== null))) {
        method($locked, 'update', (function() { $_out = new Bag([], 'list'); foreach (seq(new Bag(['fortitude', 'reflex', 'will'], 'list')) as $save) { $_out[] = ('save.' . fmt($save, null) . '.base'); } return $_out; })());
    }
    if (truth(((truth($_v = !truth(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'manual_class_progression')))) ? op('Gt', pk_len(class_catalog__character_classes($character, ((truth($_v = $progression_catalog)) ? $_v : $catalog))), 1) : $_v))) {
        method($locked, 'add', 'bab');
    }
    foreach (seq(new Bag(['cmb', 'cmd'], 'list')) as $kind) {
        method($locked, 'update', (function() use (&$kind) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['bab', 'str'], 'list')) as $part) { $_out[] = (fmt($kind, null) . '.' . fmt($part, null)); } return $_out; })());
    }
    method($locked, 'add', 'cmd.dex');
    if (truth(op('In', method(pk_str(((truth($_v = method($values, 'get', 'size'))) ? $_v : method(sheet_calculations__base_speed_race($character), 'get', 'size', ''))), 'casefold'), setting('sheet_calculations_SIZE_MODIFIERS')))) {
        method($locked, 'update', new Bag(['ac.size', 'cmb.size', 'cmd.size'], 'set'));
    }
    foreach (seq($SKILLS) as $skill) {
        foreach (seq((truth(op('In', $skill, new Bag(['craft', 'perform', 'profession'], 'set'))) ? new Bag([$skill, op('Add', $skill, '-2')], 'list') : new Bag([$skill], 'list'))) as $key) {
            method($locked, 'update', new Bag([('skill.' . fmt($key, null) . '.total'), ('skill.' . fmt($key, null) . '.ability')], 'set'));
        }
    }
    method($locked, 'update', (function() { $_out = new Bag([], 'list'); foreach (seq(pk_range(6)) as $row) { foreach (seq(new Bag(['name', 'quantity', 'attack', 'critical', 'type', 'range', 'ammunition', 'damage', 'base_damage', 'proficiency', 'weight', 'special'], 'list')) as $part) { $_out[] = ('weapon.' . fmt($row, null) . '.' . fmt($part, null)); } } return $_out; })());
    method($locked, 'update', (function() { $_out = new Bag([], 'list'); foreach (seq(pk_range(6)) as $row) { foreach (seq(new Bag(['name', 'quantity', 'type', 'bonus', 'max_dex', 'penalty', 'failure', 'speed', 'weight'], 'list')) as $part) { $_out[] = ('armor.' . fmt($row, null) . '.' . fmt($part, null)); } } return $_out; })());
    method($locked, 'update', (function() { $_out = new Bag([], 'list'); foreach (seq(pk_range(setting('gear_backpack_GEAR_SLOTS'))) as $row) { foreach (seq(new Bag(['name', 'weight'], 'list')) as $part) { $_out[] = ('gear.' . fmt($row, null) . '.' . fmt($part, null)); } } return $_out; })());
    method($locked, 'update', (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(setting('gear_backpack_GEAR_SLOTS'))) as $row) { if (!truth(!truth(method($values, 'get', ('gear.' . fmt($row, null) . '.name'))))) continue; $_out[] = ('gear.' . fmt($row, null) . '.notes'); } return $_out; })());
    $editable = (function() use (&$catalog, &$character, &$progression_catalog, &$values) { $_out = new Bag([], 'set'); foreach (seq(method(at(feature_links__sheet_ability_blocks($values, $character, ((truth($_v = $progression_catalog)) ? $_v : $catalog)), 'editable'), 'values')) as $item) { $_out[] = at($item, 'row'); } return $_out; })();
    method($locked, 'update', (function() use (&$editable) { $_out = new Bag([], 'list'); foreach (seq(pk_range(56)) as $row) { if (!truth(op('NotIn', $row, $editable))) continue; $_out[] = ('feature.' . fmt($row, null)); } return $_out; })());
    method($locked, 'update', (function() { $_out = new Bag([], 'list'); foreach (seq(pk_range(10)) as $level) { $_out[] = ('spell.' . fmt($level, null) . '.known'); } return $_out; })());
    if (truth(((truth($_v = op('Eq', pk_int(((truth($_v = method($values, 'get', 'level'))) ? $_v : attr($character, 'level'))), 1))) ? method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'computed') : $_v))) {
        method($locked, 'update', (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['hp.total', 'bab', 'skill_points.base'], 'list')) as $key) { if (!truth(op('NotEq', method($values, 'get', $key, ''), ''))) continue; $_out[] = $key; } return $_out; })());
    }
    return $locked;
}

function sheet_calculations__recalculate($character, $values, $equipment_previous = null, $equipment_keep = UNSET_ARG, $progression_catalog = null) {
    if ($equipment_keep === UNSET_ARG) $equipment_keep = new Bag([], 'list');
    gear_backpack__project_backpack($character, $values);
    foreach (seq(setting('treasure_COINS')) as $coin) {
        $key = ('money.' . fmt($coin, null));
        $values[$key] = ((truth($_v = method($values, 'get', $key))) ? $_v : '0');
    }
    $race = sheet_calculations__base_speed_race($character);
    if (truth($race)) {
        $values['speed.base'] = pk_str(at($race, 'speed'));
    }
    $catalog = rule_catalog__character_catalog($character);
    $SKILLS = at($catalog, 'skills');
    $number = function($key, $default = null) use (&$values) {
        $value = method($values, 'get', $key, '');
        if (truth(op('Eq', $value, ''))) {
            return $default;
        }
        try {
            $value = pk_Decimal(pk_str($value));
            return (truth(((truth($_v = method($value, 'is_finite'))) ? op('LtE', method($value, 'copy_abs'), 1000000000) : $_v)) ? $value : null);
        } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
            return null;
        }
    };
    $write = function($key, $value) use (&$values) {
        if (truth(($value === null))) {
            $values[$key] = '';
        } else {
            if (truth(((truth($_v = pk_isinstance($value, 'Decimal'))) ? op('NotEq', $value, method($value, 'to_integral_value')) : $_v))) {
                $values[$key] = method(method(pk_format($value, 'f'), 'rstrip', '0'), 'rstrip', '.');
            } else {
                $values[$key] = pk_str(pk_int($value));
            }
        }
    };
    $total = function($key, $required, $optional = UNSET_ARG, $constant = 0) use (&$number, &$write) {
    if ($optional === UNSET_ARG) $optional = new Bag([], 'list');
        $parts = op('Add', (function() use (&$number, &$required) { $_out = new Bag([], 'list'); foreach (seq($required) as $part) { $_out[] = $number($part); } return $_out; })(), (function() use (&$number, &$optional) { $_out = new Bag([], 'list'); foreach (seq($optional) as $part) { $_out[] = $number($part, pk_Decimal(0)); } return $_out; })());
        $write($key, (truth(pk_any((function() use (&$parts) { $_out = new Bag([], 'list'); foreach (seq($parts) as $part) { $_out[] = ($part === null); } return $_out; })())) ? null : pk_sum($parts, pk_Decimal($constant))));
    };
    $modifier = function($ability) use (&$number, &$values) {
        return (truth(op('NotEq', method($values, 'get', ('ability.' . fmt($ability, null) . '.temp_score'), ''), '')) ? $number(('ability.' . fmt($ability, null) . '.temp_mod')) : $number(('ability.' . fmt($ability, null) . '.mod')));
    };
    foreach (seq(setting('pf1_data_ABILITIES')) as $ability) {
        foreach (seq(new Bag([new Bag(['score', 'mod'], 'list'), new Bag(['temp_score', 'temp_mod'], 'list')], 'list')) as [$score, $mod]) {
            $value = $number(('ability.' . fmt($ability, null) . '.' . fmt($score, null)));
            $write(('ability.' . fmt($ability, null) . '.' . fmt($mod, null)), (truth(($value === null)) ? null : pk_floor(op('Div', op('Sub', $value, 10), 2))));
        }
    }
    $cls = sheet_calculations__class_record($character, $catalog);
    $progression = ((truth($_v = $progression_catalog)) ? $_v : $catalog);
    $classes = class_catalog__character_classes($character, $progression);
    $snapshot = ((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([]));
    $race_id = method(method($race, 'get', 'name', ''), 'casefold');
    $starting_race = (truth(method($snapshot, 'get', 'computed')) ? method(method($snapshot, 'get', 'input', mapping([])), 'get', 'race') : null);
    if (truth(((truth($_v = op('Eq', pk_int(((truth($_v = method($values, 'get', 'level'))) ? $_v : attr($character, 'level'))), 1))) ? ((truth($_v = method($snapshot, 'get', 'computed'))) ? $cls : $_v) : $_v))) {
        $con = $modifier('con');
        $inputs = method($snapshot, 'get', 'input', mapping([]));
        $feats = method(at($snapshot, 'computed'), 'get', 'feats', new Bag([], 'list'));
        $extra_hp = op('Add', pk_int(op('Eq', class_catalog__first_level_favored_bonus($inputs), 'hp')), rule_catalog__effect_total(op('Add', $feats, (function() use (&$snapshot) { $_out = new Bag([], 'list'); foreach (seq(method(at($snapshot, 'computed'), 'get', 'automatic_feats', new Bag([], 'list'))) as $name) { $_out[] = mapping([['name', $name]]); } return $_out; })()), $catalog, 'hp'));
        $write('hp.total', (truth(($con === null)) ? null : op('Add', pk_max(pk_Decimal(1), op('Add', pk_Decimal(at($cls, 'hd')), $con)), $extra_hp)));
        $write('bab', method(at($snapshot, 'computed'), 'get', 'bab', at($cls, 'bab')));
        $write('skill_points.base', at($cls, 'ranks'));
    }
    if (truth(((truth($_v = op('Gt', pk_len($classes), 1))) ? !truth(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'manual_class_progression')) : $_v))) {
        $write('bab', pk_sum((function() use (&$character, &$classes, &$progression) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$key, $level]) { $_out[] = at(class_catalog__class_progression_row($character, $progression, $key, $level), 'bab'); } return $_out; })()));
    }
    $save_bonuses = class_catalog__class_save_bonuses($character, $progression);
    if (truth(($save_bonuses !== null))) {
        foreach (seq(pk_zip(new Bag(['fortitude', 'reflex', 'will'], 'list'), $save_bonuses)) as [$save, $bonus]) {
            $write(('save.' . fmt($save, null) . '.base'), $bonus);
        }
    }
    [$dex, $strength, $intelligence] = new Bag([$modifier('dex'), $modifier('str'), $modifier('int')], 'list');
    $write('initiative.dex', $dex);
    $active = function($key, $name, $minimum = 1) use (&$character, &$classes) {
        return ((truth($_v = op('GtE', method($classes, 'get', $key, 0), $minimum))) ? !truth(class_abilities__removed_class_ability($character, $name, $key)) : $_v);
    };
    $initiative_bonus = (truth($active('inquisitor', 'Cunning Initiative', 2)) ? ((truth($_v = $modifier('wis'))) ? $_v : 0) : 0);
    $total('initiative.total', new Bag(['initiative.dex'], 'list'), new Bag(['initiative.misc'], 'list'), $initiative_bonus);
    foreach (seq(new Bag([new Bag(['fortitude', 'con'], 'list'), new Bag(['reflex', 'dex'], 'list'), new Bag(['will', 'wis'], 'list')], 'list')) as [$save, $ability]) {
        $write(('save.' . fmt($save, null) . '.ability'), $modifier($ability));
        $bonus = op('Sub', pk_int(op('Eq', $race_id, 'halfling')), pk_int(op('Eq', $starting_race, 'halfling')));
        if (truth(((truth($_v = $active('paladin', 'Divine Grace', 2))) ? $_v : ((truth($_v = $active('antipaladin', 'Unholy Resilience', 2))) ? $_v : ((truth($_v = op('Eq', $save, 'will'))) ? $active('mesmerist', 'Towering Ego', 2) : $_v))))) {
            $bonus = op('Add', $bonus, pk_max(0, ((truth($_v = $modifier('cha'))) ? $_v : 0)));
        }
        $total(('save.' . fmt($save, null) . '.total'), new Bag([('save.' . fmt($save, null) . '.base'), ('save.' . fmt($save, null) . '.ability')], 'list'), new Bag([('save.' . fmt($save, null) . '.magic'), ('save.' . fmt($save, null) . '.misc')], 'list'), $bonus);
    }
    foreach (seq(new Bag(['cmb', 'cmd'], 'list')) as $kind) {
        $bab = $number('bab');
        if (truth(((truth($_v = op('Eq', $kind, 'cmb'))) ? $active('monk', 'Maneuver Training', 3) : $_v))) {
            $monk_level = at($classes, 'monk');
            $monk_bab = at(class_catalog__class_progression_row($character, $progression, 'monk', $monk_level), 'bab');
            $bab = op('Add', op('Sub', (truth(($bab === null)) ? $monk_bab : $bab), $monk_bab), $monk_level);
        }
        $write((fmt($kind, null) . '.bab'), $bab);
        $write((fmt($kind, null) . '.str'), $strength);
    }
    $write('cmd.dex', $dex);
    $size = method(setting('sheet_calculations_SIZE_MODIFIERS'), 'get', method(pk_str(((truth($_v = method($values, 'get', 'size'))) ? $_v : method($race, 'get', 'size', ''))), 'casefold'));
    if (truth(($size !== null))) {
        $write('ac.size', $size);
        $write('cmb.size', -($size));
        $write('cmd.size', -($size));
    }
    $total('cmb.total', new Bag(['cmb.bab', 'cmb.str', 'cmb.size'], 'list'), new Bag(['cmb.misc'], 'list'));
    $total('cmd.total', new Bag(['cmd.bab', 'cmd.str', 'cmd.dex', 'cmd.size'], 'list'), new Bag(['cmd.misc'], 'list'), 10);
    equipment_effects__apply_effects($character, $values, $equipment_previous, $equipment_keep);
    $ac_parts = new Bag(['ac.armor', 'ac.shield', 'ac.dex', 'ac.size', 'ac.natural', 'ac.deflection', 'ac.dodge', 'ac.misc'], 'list');
    $total('cmd.total', new Bag(['cmd.bab', 'cmd.str', 'cmd.dex', 'cmd.size'], 'list'), new Bag(['cmd.misc'], 'list'), 10);
    $total('ac.total', new Bag([], 'list'), $ac_parts, 10);
    $total('ac.touch', new Bag([], 'list'), new Bag(['ac.dex', 'ac.size', 'ac.deflection', 'ac.dodge', 'ac.misc'], 'list'), 10);
    $parts = (function() use (&$ac_parts, &$number) { $_out = new Bag([], 'list'); foreach (seq($ac_parts) as $part) { if (!truth(op('NotIn', $part, new Bag(['ac.dex', 'ac.dodge'], 'set')))) continue; $_out[] = $number($part, pk_Decimal(0)); } return $_out; })();
    $ac_dex = $number('ac.dex', pk_Decimal(0));
    $write('ac.flat', (truth(((truth($_v = ($ac_dex === null))) ? $_v : pk_any((function() use (&$parts) { $_out = new Bag([], 'list'); foreach (seq($parts) as $p) { $_out[] = ($p === null); } return $_out; })()))) ? null : op('Add', op('Add', pk_Decimal(10), pk_sum($parts)), pk_min(pk_Decimal(0), $ac_dex))));
    foreach (seq(method(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'published_ac_adjustments', mapping([])), 'items')) as [$field, $adjustment]) {
        if (truth(((truth($_v = op('In', $field, new Bag(['ac.touch', 'ac.flat'], 'set')))) ? (($current = $number($field)) !== null) : $_v))) {
            $write($field, op('Add', $current, $adjustment));
        }
    }
    $class_skills = class_catalog__combined_class_skills($character, $catalog, $classes);
    foreach (seq(method($SKILLS, 'items')) as [$key, $meta]) {
        foreach (seq((truth(op('In', $key, new Bag(['craft', 'perform', 'profession'], 'set'))) ? new Bag([$key, op('Add', $key, '-2')], 'list') : new Bag([$key], 'list'))) as $row) {
            $write(('skill.' . fmt($row, null) . '.ability'), $modifier(at($meta, 'ability')));
            $ranks = $number(('skill.' . fmt($row, null) . '.ranks'), pk_Decimal(0));
            $bonus = (truth(((truth($_v = ($ranks !== null))) ? ((truth($_v = op('Gt', $ranks, 0))) ? op('In', $key, $class_skills) : $_v) : $_v)) ? 3 : 0);
            $bonus = op('Add', $bonus, trait_rules__racial_skill_bonus($race_id, $key));
            if (truth(!truth(method($row, 'endswith', '-2')))) {
                $bonus = op('Sub', $bonus, trait_rules__racial_skill_bonus($starting_race, $key));
            }
            $features = mapping([['bard', 'Bardic Knowledge'], ['skald', 'Bardic Knowledge'], ['inquisitor', 'Stern Gaze'], ['mesmerist', 'Consummate Liar'], ['rogue', 'Trapfinding'], ['rogue-unchained', 'Trapfinding'], ['investigator', 'Trapfinding']]);
            $bonus = op('Add', $bonus, pk_max((function() use (&$active, &$classes, &$features, &$key) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$class_id, $level]) { if (!truth($active($class_id, method($features, 'get', $class_id, '')))) continue; $_out[] = trait_rules__class_skill_bonus($class_id, $level, $key); } return $_out; })(), ...['default' => 0]));
            if (truth(((truth($_v = op('Eq', $key, 'stealth'))) ? ($size !== null) : $_v))) {
                $bonus = op('Add', $bonus, op('Mult', 4, $size));
            }
            $total(('skill.' . fmt($row, null) . '.total'), new Bag([('skill.' . fmt($row, null) . '.ability')], 'list'), new Bag([('skill.' . fmt($row, null) . '.ranks'), ('skill.' . fmt($row, null) . '.misc')], 'list'), $bonus);
        }
    }
    $write('skill_points.int', $intelligence);
    $base = $number('skill_points.base');
    $misc = $number('skill_points.misc', pk_Decimal(0));
    $human_bonus = op('Sub', pk_int(op('Eq', $race_id, 'human')), pk_int(op('Eq', $starting_race, 'human')));
    $write('skill_points.total', (truth(((truth($_v = ($base === null))) ? $_v : ((truth($_v = ($intelligence === null))) ? $_v : ($misc === null)))) ? null : op('Add', op('Add', pk_max(pk_Decimal(1), op('Add', $base, $intelligence)), $misc), $human_bonus)));
    foreach (seq(pk_range(10)) as $level) {
        $write(('spell.' . fmt($level, null) . '.known'), pk_len((function() use (&$level, &$values) { $_out = new Bag([], 'list'); foreach (seq(method(method($values, 'get', ('spell.' . fmt($level, null) . '.list'), ''), 'splitlines')) as $line) { if (!truth(method($line, 'strip'))) continue; $_out[] = $line; } return $_out; })()));
    }
    $write('load.total', equipment_effects__carried_weight($character, $values));
    return character_weapons__apply_inventory($character, $values, $progression_catalog);
}
