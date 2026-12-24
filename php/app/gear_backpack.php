<?php

function gear_backpack__available_slot($items, $values) {
    $used = (function() use (&$items) { $_out = new Bag([], 'set'); foreach (seq($items) as $item) { $_out[] = method($item, 'get', 'gear_row'); } return $_out; })();
    $slot = pk_next((function() use (&$used, &$values) { $_out = new Bag([], 'list'); foreach (seq(pk_range(setting('gear_backpack_GEAR_SLOTS'))) as $row) { if (!truth(((truth($_v = op('NotIn', $row, $used))) ? !truth(method($values, 'get', ('gear.' . fmt($row, null) . '.name'))) : $_v))) continue; $_out[] = $row; } return $_out; })(), null);
    if (truth(($slot === null))) {
        throw pk_HTTPException(422, 'The gear table is full. Remove an item from the backpack first.');
    }
    return $slot;
}

function gear_backpack__gear_label($item) {
    return ((truth($_v = method($item, 'get', 'gear_label'))) ? $_v : (fmt(at($item, 'name'), null) . ' × ' . fmt(at($item, 'quantity'), null)));
}

function gear_backpack__gear_weight($item, $size) {
    if (truth(op('In', 'gear_weight', $item))) {
        return at($item, 'gear_weight');
    }
    $catalog = method($item, 'get', 'catalog', mapping([]));
    if (truth((method($catalog, 'get', 'weight') === null))) {
        return ((truth($_v = method($catalog, 'get', 'weight_text'))) ? $_v : '');
    }
    $scale = (truth(((truth($_v = method($item, 'get', 'combat'))) ? op('Eq', method($size, 'casefold'), 'small') : $_v)) ? pk_Decimal('0.5') : pk_Decimal(1));
    return pk_format(op('Mult', op('Mult', pk_Decimal(pk_str(at($catalog, 'weight'))), at($item, 'quantity')), $scale), 'f');
}

function gear_backpack__project_backpack($character, $values) {
    foreach (seq(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'backpack', new Bag([], 'list'))) as $item) {
        if (truth((($row = method($item, 'get', 'gear_row')) === null))) {
            continue;
        }
        $values[('gear.' . fmt($row, null) . '.name')] = gear_backpack__gear_label($item);
        $values[('gear.' . fmt($row, null) . '.weight')] = gear_backpack__gear_weight($item, method($values, 'get', 'size', ''));
    }
}

function gear_backpack__seed_backpack($character, $values, $catalog) {
    $data = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    $items = (function() use (&$data) { $_out = new Bag([], 'list'); foreach (seq(method($data, 'get', 'backpack', new Bag([], 'list'))) as $item) { $_out[] = pk_dict($item); } return $_out; })();
    $managed = character_weapons__inventory($character, $values, $catalog);
    $starting = (function() use (&$character) { $_out = new Bag([], 'map'); foreach (seq(method(method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'computed', mapping([])), 'get', 'equipment', new Bag([], 'list'))) as $item) { $_out[(fmt(at($item, 'name'), null) . ' × ' . fmt(at($item, 'quantity'), null))] = $item; } return $_out; })();
    foreach (seq(pk_range(setting('gear_backpack_LEGACY_GEAR_SLOTS'))) as $row) {
        $label = method(method($values, 'get', ('gear.' . fmt($row, null) . '.name'), ''), 'strip');
        if (truth(((truth($_v = !truth($label))) ? $_v : pk_any((function() use (&$items, &$row) { $_out = new Bag([], 'list'); foreach (seq($items) as $item) { $_out[] = op('Eq', method($item, 'get', 'gear_row'), $row); } return $_out; })())))) {
            continue;
        }
        $match = pk_re_fullmatch('(.+) × ([1-9][0-9]{0,6})', $label);
        [$name, $quantity] = (truth($match) ? new Bag([at($match, 1), pk_int(at($match, 2))], 'list') : new Bag([$label, 1], 'list'));
        $entry = pk_next((function() use (&$managed, &$row) { $_out = new Bag([], 'list'); foreach (seq($managed) as $entry) { if (!truth(op('Eq', method($entry, 'get', 'gear_row'), $row))) continue; $_out[] = $entry; } return $_out; })(), null);
        $catalog_item = ((truth($_v = method(((truth($_v = $entry)) ? $_v : mapping([])), 'get', 'item'))) ? $_v : method($starting, 'get', $label, mapping([])));
        $link = null;
        if (truth(((truth($_v = $entry)) ? (method($entry, 'get', 'row') !== null) : $_v))) {
            $link = mapping([['kind', 'weapon'], ['row', at($entry, 'row')]]);
        } else {
            if (truth(((truth($_v = $entry)) ? (method($entry, 'get', 'armor_row') !== null) : $_v))) {
                $link = mapping([['kind', 'armor'], ['row', at($entry, 'armor_row')]]);
            }
        }
        $item = pk_next((function() use (&$items, &$name, &$quantity) { $_out = new Bag([], 'list'); foreach (seq($items) as $item) { if (!truth(((truth($_v = (method($item, 'get', 'gear_row') === null))) ? ((truth($_v = op('Eq', method(at($item, 'name'), 'casefold'), method($name, 'casefold')))) ? op('Eq', at($item, 'quantity'), $quantity) : $_v) : $_v))) continue; $_out[] = $item; } return $_out; })(), null);
        if (truth(($item === null))) {
            $item = mapping([['id', pk_secrets_token_hex(16)], ['name', $name], ['quantity', $quantity], ['unit_cp', ((truth($_v = method($catalog_item, 'get', 'cost'))) ? $_v : 0)]]);
            method($items, 'append', $item);
        }
        if (truth(((truth($_v = $entry)) ? ((truth($_v = method($entry, 'get', 'id'))) ? op('NotIn', 'catalog_id', $item) : $_v) : $_v))) {
            $item['catalog_id'] = at($entry, 'id');
            $item['agreed_unit_price'] = method($entry, 'get', 'agreed_unit_price');
        }
        if (truth(((truth($_v = $catalog_item)) ? op('NotIn', 'catalog', $item) : $_v))) {
            $item['catalog'] = $catalog_item;
        }
        if (truth($link)) {
            $item['combat'] = $link;
        }
        method($item, 'update', ...['gear_row' => $row, 'gear_label' => $label, 'gear_weight' => method($values, 'get', ('gear.' . fmt($row, null) . '.weight'), ''), 'notes' => ((truth($_v = method($item, 'get', 'notes'))) ? $_v : method($values, 'get', ('gear.' . fmt($row, null) . '.notes'), ''))]);
    }
    foreach (seq($items) as $item) {
        if (truth((method($item, 'get', 'gear_row') === null))) {
            $item['gear_row'] = gear_backpack__available_slot($items, $values);
            if (truth(op('NotIn', 'catalog', $item))) {
                $item['gear_weight'] = '0';
            }
        }
    }
    $character->play_data = mapping([$data, ['backpack', $items], ['backpack_gear_version', 1], ['weapon_inventory', (function() use (&$managed) { $_out = new Bag([], 'list'); foreach (seq($managed) as $entry) { if (!truth(((truth($_v = (method($entry, 'get', 'row') !== null))) ? $_v : (method($entry, 'get', 'armor_row') !== null)))) continue; $_out[] = $entry; } return $_out; })()]]);
}
