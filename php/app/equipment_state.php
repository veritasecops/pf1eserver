<?php

function equipment_state__equipment_groups($character, $values) {
    $groups = new Bag([], 'list');
    foreach (seq(character_weapons__inventory($character, $values, rule_catalog__character_catalog($character))) as $entry) {
        $fields = new Bag([], 'list');
        if (truth((method($entry, 'get', 'row') !== null))) {
            method($fields, 'append', ('weapon.' . fmt(at($entry, 'row'), null) . '.equipped'));
        }
        if (truth((method($entry, 'get', 'armor_row') !== null))) {
            method($fields, 'append', ('armor.' . fmt(at($entry, 'armor_row'), null) . '.equipped'));
        }
        $gear = method($entry, 'get', 'gear_row');
        if (truth(((truth($_v = ($gear !== null))) ? op('Eq', method($values, 'get', ('gear.' . fmt($gear, null) . '.name')), method($entry, 'get', 'gear_label')) : $_v))) {
            method($fields, 'append', ('gear.' . fmt($gear, null) . '.equipped'));
        }
        if (truth(op('Gt', pk_len($fields), 1))) {
            method($groups, 'append', mapping([['fields', $fields], ['labels', (function() use (&$fields, &$values) { $_out = new Bag([], 'map'); foreach (seq($fields) as $key) { $_out[$key] = method($values, 'get', op('Add', method($key, 'removesuffix', 'equipped'), 'name'), ''); } return $_out; })()]]));
        }
    }
    return $groups;
}

function equipment_state__equipped_values($values) {
    return (function() use (&$values) { $_out = new Bag([], 'map'); foreach (seq(method($values, 'items')) as [$key, $value]) { if (!truth(method($key, 'endswith', '.equipped'))) continue; $_out[$key] = $value; } return $_out; })();
}

function equipment_state__combat_gear_rows($character, $groups) {
    $backpack_rows = (function() use (&$character) { $_out = new Bag([], 'map'); foreach (seq(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack', new Bag([], 'list'))) as $item) { if (!truth((method($item, 'get', 'gear_row') !== null))) continue; $_out[at($item, 'gear_row')] = $item; } return $_out; })();
    $combat_rows = (function() use (&$backpack_rows) { $_out = new Bag([], 'set'); foreach (seq(method($backpack_rows, 'items')) as [$row, $item]) { if (!truth(((truth($_v = method($item, 'get', 'combat'))) ? $_v : op('In', method(((truth($_v = method($item, 'get', 'catalog'))) ? $_v : mapping([])), 'get', 'kind'), new Bag(['weapon', 'armor', 'shield'], 'set'))))) continue; $_out[] = $row; } return $_out; })();
    $legacy_rows = (function() use (&$groups) { $_out = new Bag([], 'set'); foreach (seq($groups) as $group) { foreach (seq(at($group, 'fields')) as $key) { if (!truth(method($key, 'startswith', 'gear.'))) continue; $_out[] = pk_int(at(method($key, 'split', '.'), 1)); } } return $_out; })();
    return pk_sorted(op('BitOr', $combat_rows, op('Sub', $legacy_rows, method($backpack_rows, 'keys'))));
}

function equipment_state__sync_equipped($character, $values, $previous) {
    foreach (seq(equipment_state__equipment_groups($character, $values)) as $group) {
        $changes = (function() use (&$group, &$previous, &$values) { $_out = new Bag([], 'set'); foreach (seq(at($group, 'fields')) as $key) { if (!truth(op('NotEq', method($values, 'get', $key, ''), method($previous, 'get', $key, '')))) continue; $_out[] = method($values, 'get', $key, ''); } return $_out; })();
        if (truth(op('Gt', pk_len($changes), 1))) {
            throw pk_HTTPException(422, 'Use the same equipped status for an item and its gear entry.');
        }
        $selected = (truth($changes) ? pk_next(pk_iter($changes)) : method($values, 'get', at(at($group, 'fields'), 0), ''));
        foreach (seq(at($group, 'fields')) as $key) {
            $values[$key] = $selected;
        }
    }
    foreach (seq(equipment_state__equipped_values($values)) as $key) {
        if (truth(!truth(method(method($values, 'get', op('Add', method($key, 'removesuffix', 'equipped'), 'name'), ''), 'strip')))) {
            $values[$key] = '';
        }
    }
    foreach (seq(method(equipment_effects__active_armor($character, $values), 'values')) as $entries) {
        if (truth(op('LtE', pk_len($entries), 1))) {
            continue;
        }
        $newly_equipped = (function() use (&$entries, &$previous) { $_out = new Bag([], 'list'); foreach (seq($entries) as [$row, $_]) { if (!truth(op('NotEq', method($previous, 'get', ('armor.' . fmt($row, null) . '.equipped')), '1'))) continue; $_out[] = $row; } return $_out; })();
        if (truth(op('NotEq', pk_len($newly_equipped), 1))) {
            throw pk_HTTPException(422, 'Equip only one suit of armor and one shield at a time.');
        }
        foreach (seq($entries) as [$row, $_]) {
            if (truth(op('Eq', $row, at($newly_equipped, 0)))) {
                continue;
            }
            $key = ('armor.' . fmt($row, null) . '.equipped');
            $values[$key] = '';
            foreach (seq(equipment_state__equipment_groups($character, $values)) as $group) {
                if (truth(op('In', $key, at($group, 'fields')))) {
                    foreach (seq(at($group, 'fields')) as $field) {
                        $values[$field] = '';
                    }
                }
            }
        }
    }
}
