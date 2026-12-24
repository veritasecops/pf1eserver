<?php

function equipment_effects__number($value, $default = UNSET_ARG) {
    if ($default === UNSET_ARG) $default = pk_Decimal(0);
    try {
        $result = (truth(method(pk_str($value), 'strip')) ? pk_Decimal(pk_str($value)) : $default);
        return (truth(((truth($_v = ($result !== null))) ? method($result, 'is_finite') : $_v)) ? $result : $default);
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        return $default;
    }
}

function equipment_effects__active_armor($character, $values) {
    $slots = mapping([['armor', new Bag([], 'list')], ['shield', new Bag([], 'list')]]);
    foreach (seq(character_weapons__inventory($character, $values, rule_catalog__character_catalog($character))) as $entry) {
        $row = method($entry, 'get', 'armor_row');
        if (truth(((truth($_v = ($row === null))) ? $_v : op('NotEq', method($values, 'get', ('armor.' . fmt($row, null) . '.equipped')), '1')))) {
            continue;
        }
        $item = at($entry, 'item');
        $kind = ((truth($_v = method($item, 'get', 'kind'))) ? $_v : (truth(op('Eq', method($values, 'get', ('armor.' . fmt($row, null) . '.type')), 'shield')) ? 'shield' : 'armor'));
        if (truth(op('In', $kind, $slots))) {
            method(at($slots, $kind), 'append', new Bag([$row, ((truth($_v = $item)) ? $_v : mapping([['kind', $kind], [$kind, equipment_effects__number(method($values, 'get', ('armor.' . fmt($row, null) . '.bonus'), ''))], ['max_dex', equipment_effects__number(method($values, 'get', ('armor.' . fmt($row, null) . '.max_dex'), ''), pk_Decimal(100))], ['acp', equipment_effects__number(method($values, 'get', ('armor.' . fmt($row, null) . '.penalty'), ''))]]))], 'list'));
        }
    }
    return $slots;
}

function equipment_effects__validate_armor($character, $values) {
    foreach (seq(method(equipment_effects__active_armor($character, $values), 'items')) as [$kind, $entries]) {
        if (truth(op('Gt', pk_len($entries), 1))) {
            throw pk_HTTPException(422, 'Equip only one suit of armor and one shield at a time.');
        }
    }
}

function equipment_effects__carried_weight($character, $values) {
    $weights = (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(setting('gear_backpack_GEAR_SLOTS'))) as $row) { if (!truth(method(method($values, 'get', ('gear.' . fmt($row, null) . '.name'), ''), 'strip'))) continue; $_out[] = equipment_effects__number(method($values, 'get', ('gear.' . fmt($row, null) . '.weight'), ''), null); } return $_out; })();
    return (truth(op('In', null, $weights)) ? null : pk_sum($weights, pk_Decimal(0)));
}

function equipment_effects__contributions($character, $values, $original = false) {
    $catalog = rule_catalog__character_catalog($character);
    $snapshot = ((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([]));
    $source = method($snapshot, 'get', 'input', mapping([]));
    $cls = class_catalog__class_key($character, $catalog);
    $race = sheet_calculations__base_speed_race($character);
    $modifier = function($ability) use (&$original, &$snapshot, &$values) {
        if (truth(((truth($_v = $original)) ? method($snapshot, 'get', 'computed') : $_v))) {
            return equipment_effects__number(method(method(at($snapshot, 'computed'), 'get', 'modifiers', mapping([])), 'get', $ability, 0));
        }
        $key = (truth(method($values, 'get', ('ability.' . fmt($ability, null) . '.temp_score'))) ? ('ability.' . fmt($ability, null) . '.temp_mod') : ('ability.' . fmt($ability, null) . '.mod'));
        return equipment_effects__number(method($values, 'get', $key, ''));
    };
    if (truth($original)) {
        $items = rule_catalog__equipment($catalog);
        [$armor, $shield] = (function() use (&$items, &$source) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['armor', 'shield'], 'list')) as $slot) { $_out[] = method($items, 'get', method($source, 'get', $slot), mapping([])); } return $_out; })();
    } else {
        $slots = equipment_effects__active_armor($character, $values);
        $armor = pk_max((function() use (&$slots) { $_out = new Bag([], 'list'); foreach (seq(at($slots, 'armor')) as [$_, $item]) { $_out[] = $item; } return $_out; })(), ...['key' => fn($item) => method($item, 'get', 'armor', 0), 'default' => mapping([])]);
        $shield = pk_max((function() use (&$slots) { $_out = new Bag([], 'list'); foreach (seq(at($slots, 'shield')) as [$_, $item]) { $_out[] = $item; } return $_out; })(), ...['key' => fn($item) => method($item, 'get', 'shield', 0), 'default' => mapping([])]);
    }
    $base = method($race, 'get', 'speed', equipment_effects__number(method($values, 'get', 'speed.base', '')));
    $category = method($armor, 'get', 'category');
    $speed = op('Add', $base, (truth(((truth($_v = op('Eq', $cls, 'barbarian'))) ? op('NotEq', $category, 'heavy') : $_v)) ? 10 : 0));
    if (truth(((truth($_v = op('In', $category, new Bag(['medium', 'heavy'], 'set')))) ? op('NotEq', method($race, 'get', 'name'), 'Dwarf') : $_v))) {
        $speed = ((truth($_v = method($armor, 'get', op('Add', 'speed_', pk_str(pk_int($speed)))))) ? $_v : method(mapping([[20, 15], [30, 20], [40, 30]]), 'get', $speed, $speed));
    }
    $dex = pk_min($modifier('dex'), equipment_effects__number(method($armor, 'get', 'max_dex', 100)), equipment_effects__number(method($shield, 'get', 'max_dex', 100)));
    $monk = (truth(((truth($_v = op('Eq', $cls, 'monk'))) ? ((truth($_v = !truth($armor))) ? !truth($shield) : $_v) : $_v)) ? $modifier('wis') : 0);
    $penalty = op('Add', equipment_effects__number(method($armor, 'get', 'acp', 0)), equipment_effects__number(method($shield, 'get', 'acp', 0)));
    $dodge = 0;
    if (truth(!truth($original))) {
        $classes = class_catalog__character_classes($character, $catalog);
        $active = function($key, $name) use (&$character, &$classes) {
            return ((truth($_v = op('In', $key, $classes))) ? !truth(class_abilities__removed_class_ability($character, $name, $key)) : $_v);
        };
        $weight = equipment_effects__carried_weight($character, $values);
        $strength = equipment_effects__number(((truth($_v = method($values, 'get', 'ability.str.temp_score'))) ? $_v : method($values, 'get', 'ability.str.score', '')), null);
        $size = method(((truth($_v = method($values, 'get', 'size'))) ? $_v : method($race, 'get', 'size', '')), 'casefold');
        $load = trait_rules__load_category($strength, $size, $weight);
        $training = (truth(((truth($_v = $armor)) ? $active('fighter', 'Armor Training') : $_v)) ? trait_rules__armor_training('fighter', method($classes, 'get', 'fighter', 0)) : 0);
        $armor_cap = equipment_effects__number(method($armor, 'get', 'max_dex', 100));
        $dex = pk_min($modifier('dex'), op('Add', $armor_cap, $training), equipment_effects__number(method($shield, 'get', 'max_dex', 100)));
        $dex = pk_min($dex, method(setting('equipment_effects_LOAD_DEX_CAPS'), 'get', $load, 100));
        $penalty = op('Add', pk_min(0, op('Add', equipment_effects__number(method($armor, 'get', 'acp', 0)), $training)), equipment_effects__number(method($shield, 'get', 'acp', 0)));
        $baked_monk = $baked_speed = 0;
        if (truth(method($snapshot, 'get', 'computed'))) {
            $start_armor = method(rule_catalog__equipment($catalog), 'get', method($source, 'get', 'armor'), mapping([]));
            if (truth(((truth($_v = op('Eq', $cls, 'monk-unchained'))) ? ((truth($_v = !truth($start_armor))) ? !truth(method($source, 'get', 'shield')) : $_v) : $_v))) {
                $baked_monk = equipment_effects__number(method(method(at($snapshot, 'computed'), 'get', 'modifiers', mapping([])), 'get', 'wis', 0));
            }
            if (truth(((truth($_v = op('Eq', $cls, 'barbarian-unchained'))) ? op('NotEq', method($start_armor, 'get', 'category'), 'heavy') : $_v))) {
                $baked_speed = 10;
                if (truth(((truth($_v = op('Eq', method($start_armor, 'get', 'category'), 'medium'))) ? op('NotEq', method($race, 'get', 'name'), 'Dwarf') : $_v))) {
                    $speeds = mapping([[20, 15], [30, 20], [40, 30]]);
                    $baked_speed = op('Sub', ((truth($_v = method($start_armor, 'get', ('speed_' . fmt(op('Add', $base, 10), null))))) ? $_v : method($speeds, 'get', op('Add', $base, 10), op('Add', $base, 10))), ((truth($_v = method($start_armor, 'get', ('speed_' . fmt($base, null))))) ? $_v : method($speeds, 'get', $base, $base)));
                }
            }
        }
        $speed_bonus = (truth(((truth($_v = op('NotEq', $category, 'heavy'))) ? ((truth($_v = op('NotEq', $load, 'heavy'))) ? pk_any((function() use (&$active) { $_out = new Bag([], 'list'); foreach (seq(setting('trait_rules_FAST_MOVEMENT')) as $key) { $_out[] = $active($key, 'Fast Movement'); } return $_out; })()) : $_v) : $_v)) ? 10 : 0);
        $monk = 0;
        $monk_class = pk_next((function() use (&$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as $key) { if (!truth(op('In', $key, setting('trait_rules_MONKS')))) continue; $_out[] = $key; } return $_out; })(), null);
        if (truth(((truth($_v = !truth($armor))) ? ((truth($_v = !truth($shield))) ? op('NotIn', $load, new Bag(['medium', 'heavy'], 'set')) : $_v) : $_v))) {
            if (truth($monk_class)) {
                $level = at($classes, $monk_class);
                if (truth($active($monk_class, 'Fast Movement'))) {
                    $speed_bonus = pk_max($speed_bonus, op('Mult', 10, pk_min(6, op('FloorDiv', $level, 3))));
                }
                if (truth($active($monk_class, 'AC Bonus'))) {
                    $monk = op('Add', pk_max(0, $modifier('wis')), op('FloorDiv', $level, 4));
                }
            }
            if (truth(((truth($_v = op('GtE', method($classes, 'get', 'shifter', 0), 2))) ? $active('shifter', 'Defensive Instinct') : $_v))) {
                $monk = pk_max($monk, op('Add', pk_max(0, $modifier('wis')), op('FloorDiv', at($classes, 'shifter'), 4)));
            }
        } else {
            $monk = 0;
        }
        $monk = op('Sub', $monk, $baked_monk);
        $speed = op('Add', $base, $speed_bonus);
        $armor_slows = ((truth($_v = op('In', $category, new Bag(['medium', 'heavy'], 'set')))) ? !truth(((truth($_v = $active('fighter', 'Armor Training'))) ? op('GtE', at($classes, 'fighter'), (truth(op('Eq', $category, 'medium')) ? 3 : 7)) : $_v)) : $_v);
        if (truth(((truth($_v = $armor_slows)) ? op('NotEq', method($race, 'get', 'name'), 'Dwarf') : $_v))) {
            $speed = ((truth($_v = method($armor, 'get', op('Add', 'speed_', pk_str(pk_int($speed)))))) ? $_v : pk_max((truth(op('GtE', $speed, 10)) ? 10 : 5), op('Mult', 5, op('FloorDiv', op('Add', op('Mult', 2, pk_int($speed)), 14), 15))));
        }
        $speed = op('Sub', $speed, $baked_speed);
        $dodge = pk_max((function() use (&$active, &$category, &$classes, &$load) { $_out = new Bag([], 'list'); foreach (seq(method($classes, 'items')) as [$key, $level]) { if (!truth($active($key, (truth(op('Eq', $key, 'brawler')) ? 'AC Bonus' : 'Nimble')))) continue; $_out[] = trait_rules__nimble($key, $level, $category, $load); } return $_out; })(), ...['default' => 0]);
    }
    $result = mapping([['ac.armor', method($armor, 'get', 'armor', 0)], ['ac.shield', method($shield, 'get', 'shield', 0)], ['ac.dex', $dex], ['ac.misc', $monk], ['cmd.misc', op('Add', $monk, $dodge)], ['ac.dodge', $dodge], ['speed.armor', $speed]]);
    foreach (seq(method(at($catalog, 'skills'), 'items')) as [$key, $meta]) {
        if (truth(method($meta, 'get', 'armor'))) {
            foreach (seq((truth(op('In', $key, new Bag(['craft', 'perform', 'profession'], 'set'))) ? new Bag([$key, op('Add', $key, '-2')], 'list') : new Bag([$key], 'list'))) as $row) {
                $result[('skill.' . fmt($row, null) . '.misc')] = $penalty;
            }
        }
    }
    if (truth(((truth($_v = $original)) ? !truth(method($snapshot, 'get', 'computed')) : $_v))) {
        if (truth(op('Eq', method($values, 'get', 'speed.armor', ''), ''))) {
            $result['speed.armor'] = 0;
        }
        $result['ac.misc'] = $result['cmd.misc'] = 0;
    }
    return (function() use (&$result) { $_out = new Bag([], 'map'); foreach (seq(method($result, 'items')) as [$key, $value]) { $_out[$key] = pk_format(equipment_effects__number($value), 'f'); } return $_out; })();
}

function equipment_effects__apply_effects($character, $values, $previous = null, $keep = UNSET_ARG) {
    if ($keep === UNSET_ARG) $keep = new Bag([], 'list');
    $previous = (truth(($previous !== null)) ? $previous : method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'equipment_effects'));
    if (truth(($previous === null))) {
        $previous = equipment_effects__contributions($character, $values, ...['original' => true]);
    }
    $current = equipment_effects__contributions($character, $values);
    method($values, 'update', (function() use (&$current) { $_out = new Bag([], 'map'); foreach (seq(setting('equipment_effects_EQUIPMENT_AC_FIELDS')) as $key) { $_out[$key] = at($current, $key); } return $_out; })());
    foreach (seq(method($current, 'items')) as [$key, $amount]) {
        if (truth(op('In', $key, setting('equipment_effects_EQUIPMENT_AC_FIELDS')))) {
            continue;
        }
        $delta = op('Sub', equipment_effects__number($amount), equipment_effects__number(method($previous, 'get', $key, 0)));
        if (truth(((truth($_v = $delta)) ? op('NotIn', $key, $keep) : $_v))) {
            $updated = op('Add', equipment_effects__number(method($values, 'get', $key, '')), $delta);
            if (truth(op('Gt', pk_abs($updated), 1000000000))) {
                throw pk_HTTPException(422, 'An equipment adjustment exceeds the supported field range.');
            }
            $values[$key] = pk_format($updated, 'f');
        }
    }
    return $current;
}

function equipment_effects__persist_effects($character, $values) {
    $current = equipment_effects__contributions($character, $values);
    return mapping([['equipment_effects', $current], ['speed.base', method($values, 'get', 'speed.base', '')], (function() use (&$current, &$values) { $_out = new Bag([], 'map'); foreach (seq($current) as $key) { $_out[$key] = at($values, $key); } return $_out; })()]);
}
