<?php

function equipment_disposal__sale_changes($form, $action, $values) {
    try {
        $coins = pk_json_loads(pk_str(method($form, 'get', 'coins', '{}')));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'Enter sale proceeds by coin type.');
    }
    if (truth(((truth($_v = !truth(pk_isinstance($coins, 'dict')))) ? $_v : op('Sub', pk_set($coins), pk_set(setting('treasure_COINS')))))) {
        throw pk_HTTPException(422, 'Use PP, GP, SP, and CP for sale proceeds.');
    }
    if (truth(pk_any((function() use (&$coins) { $_out = new Bag([], 'list'); foreach (seq(method($coins, 'values')) as $amount) { $_out[] = ((truth($_v = (pk_type($amount) !== 'int'))) ? $_v : !truth(op('LtE', 0, $amount) && op('LtE', $amount, 1000000000))); } return $_out; })()))) {
        throw pk_HTTPException(422, 'Sale proceeds must be nonnegative whole coin amounts.');
    }
    if (truth(((truth($_v = op('Eq', $action, 'remove'))) ? pk_any(method($coins, 'values')) : $_v))) {
        throw pk_HTTPException(422, 'Use Sell to receive coins for this item.');
    }
    if (truth(((truth($_v = op('Eq', $action, 'sell'))) ? !truth(pk_any(method($coins, 'values'))) : $_v))) {
        throw pk_HTTPException(422, 'Enter the sale proceeds, or use Remove without payment.');
    }
    if (truth(!truth(pk_any(method($coins, 'values'))))) {
        return new Bag([mapping([]), 0], 'list');
    }
    treasure__treasure($values);
    $changes = (function() use (&$coins, &$values) { $_out = new Bag([], 'map'); foreach (seq(method($coins, 'items')) as [$coin, $amount]) { $_out[op('Add', 'money.', $coin)] = pk_format(op('Add', pk_Decimal(pk_str(((truth($_v = method($values, 'get', op('Add', 'money.', $coin), ''))) ? $_v : '0'))), $amount), 'f'); } return $_out; })();
    treasure__treasure(mapping([$values, $changes]));
    return new Bag([$changes, pk_sum((function() use (&$coins) { $_out = new Bag([], 'list'); foreach (seq(method($coins, 'items')) as [$coin, $amount]) { $_out[] = op('Mult', $amount, at(setting('treasure_COINS'), $coin)); } return $_out; })())], 'list');
}

function equipment_disposal__dispose_equipment($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $character = security__get_character($ctx, $character_id);
    $form = security__read_form($ctx);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    $character = security__get_character($ctx, $character_id);
    $request_id = pk_str(method($form, 'get', 'request_id', ''));
    if (truth(!truth(pk_re_fullmatch('[a-f0-9]{32}', $request_id)))) {
        throw pk_HTTPException(422, 'Enter a valid inventory operation identifier.');
    }
    $fingerprint = security__digest(pk_json_dumps(pk_sorted((function() use (&$form) { $_out = new Bag([], 'list'); foreach (seq(method($form, 'multi_items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'csrf'))) continue; $_out[] = new Bag([$key, $value], 'list'); } return $_out; })())));
    $previous = method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'equipment_disposal', mapping([]));
    if (truth(((truth($_v = op('Eq', method($previous, 'get', 'id'), $request_id))) ? op('Eq', method($previous, 'get', 'actor'), attr(attr($ctx, 'user'), 'id')) : $_v))) {
        if (truth(((truth($_v = op('NotEq', method($previous, 'get', 'fingerprint'), $fingerprint))) ? $_v : op('NotEq', method($previous, 'get', 'version'), attr($character, 'version'))))) {
            throw pk_HTTPException(409, 'The character changed after this inventory operation. Reload the sheet.');
        }
        return character_weapons__purchase_response($ctx, $character, method($previous, 'get', 'changed_fields', new Bag([], 'list')));
    }
    workspace__verify_version($form, $character);
    [$kind, $action] = new Bag([pk_str(method($form, 'get', 'kind', '')), pk_str(method($form, 'get', 'action', ''))], 'list');
    if (truth(((truth($_v = op('NotIn', $kind, new Bag(['weapon', 'armor', 'backpack'], 'set')))) ? $_v : op('NotIn', $action, new Bag(['remove', 'sell'], 'set'))))) {
        throw pk_HTTPException(422, 'Choose an inventory entry to remove or sell.');
    }
    $catalog = rule_catalog__load_catalog($db);
    $values = character_weapons__character_values($ctx, $character);
    [$coin_changes, $proceeds] = equipment_disposal__sale_changes($form, $action, $values);
    $operation = mapping([['id', $request_id], ['actor', attr(attr($ctx, 'user'), 'id')], ['fingerprint', $fingerprint], ['version', op('Add', attr($character, 'version'), 1)]]);
    $data = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    $items = method($data, 'get', 'backpack', new Bag([], 'list'));
    $bag_entry = null;
    if (truth(op('Eq', $kind, 'backpack'))) {
        $item_id = pk_str(method($form, 'get', 'row', ''));
        if (truth(!truth(method(setting('backpack_ITEM_ID'), 'fullmatch', $item_id)))) {
            throw pk_HTTPException(422, 'Choose a valid backpack entry.');
        }
        $bag_entry = pk_next((function() use (&$item_id, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as $item) { if (!truth(op('Eq', at($item, 'id'), $item_id))) continue; $_out[] = $item; } return $_out; })(), null);
        if (truth(($bag_entry === null))) {
            throw pk_HTTPException(409, 'This backpack entry was already removed. Reload the sheet.');
        }
    }
    if (truth(((truth($_v = ($bag_entry !== null))) ? !truth(method($bag_entry, 'get', 'combat')) : $_v))) {
        $before = equipment_effects__contributions($character, $values);
        $gear = method($bag_entry, 'get', 'gear_row');
        $changes = mapping([$coin_changes, (function() use (&$gear, &$values) { $_out = new Bag([], 'map'); foreach (seq($values) as $key) { if (!truth(method($key, 'startswith', ('gear.' . fmt($gear, null) . '.')))) continue; $_out[$key] = ''; } return $_out; })()]);
        $character->play_data = mapping([$data, $changes, ['backpack', (function() use (&$bag_entry, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as $item) { if (!truth(($item !== $bag_entry))) continue; $_out[] = $item; } return $_out; })()], ['equipment_disposal', $operation]]);
        $updated = sheet_calculations__recalculate($character, mapping([$values, $changes]), ...['equipment_previous' => $before, 'progression_catalog' => $catalog]);
        $character->play_data = mapping([attr($character, 'play_data'), equipment_effects__persist_effects($character, $updated)]);
        if (truth(op('Eq', $action, 'sell'))) {
            treasure__record_coin_change($db, $character, attr($ctx, 'user'), 'backpack_sale', $values, $updated);
        }
        security__audit($db, attr($ctx, 'user'), op('Add', 'character.backpack_', (truth(op('Eq', $action, 'sell')) ? 'sold' : 'removed')), (fmt(method($action, 'capitalize'), null) . ' ' . fmt(at($bag_entry, 'quantity'), null) . ' × ' . fmt(at($bag_entry, 'name'), null) . ' on ' . fmt(attr($character, 'name'), null) . '; proceeds ' . fmt($proceeds, null) . ' copper pieces.'));
        pk_commit($db);
        return character_weapons__purchase_response($ctx, $character);
    }
    if (truth($bag_entry)) {
        [$kind, $row] = new Bag([at(at($bag_entry, 'combat'), 'kind'), at(at($bag_entry, 'combat'), 'row')], 'list');
    } else {
        $row = security__integer($form, 'row', 0, 5);
    }
    $entries = character_weapons__inventory($character, $values, $catalog);
    $row_key = (truth(op('Eq', $kind, 'weapon')) ? 'row' : 'armor_row');
    $matches = (function() use (&$entries, &$row, &$row_key) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { if (!truth(op('Eq', method($entry, 'get', $row_key), $row))) continue; $_out[] = $entry; } return $_out; })();
    if (truth(((truth($_v = op('NotEq', pk_len($matches), 1))) ? $_v : !truth(method(method($values, 'get', (fmt($kind, null) . '.' . fmt($row, null) . '.name'), ''), 'strip'))))) {
        throw pk_HTTPException(409, 'This inventory entry changed or was already removed. Reload the sheet.');
    }
    $entry = at($matches, 0);
    $changes = (function() use (&$kind, &$row, &$values) { $_out = new Bag([], 'map'); foreach (seq($values) as $field) { if (!truth(method($field, 'startswith', (fmt($kind, null) . '.' . fmt($row, null) . '.')))) continue; $_out[$field] = ''; } return $_out; })();
    $gear = method($entry, 'get', 'gear_row');
    if (truth(((truth($_v = ($gear !== null))) ? op('Eq', method($values, 'get', ('gear.' . fmt($gear, null) . '.name')), method($entry, 'get', 'gear_label')) : $_v))) {
        method($changes, 'update', (function() use (&$gear, &$values) { $_out = new Bag([], 'map'); foreach (seq($values) as $field) { if (!truth(method($field, 'startswith', ('gear.' . fmt($gear, null) . '.')))) continue; $_out[$field] = ''; } return $_out; })());
    }
    method($changes, 'update', $coin_changes);
    method($entries, 'remove', $entry);
    $before = equipment_effects__contributions($character, $values);
    $remaining = (function() use (&$items, &$kind, &$row) { $_out = new Bag([], 'list'); foreach (seq($items) as $item) { if (!truth(op('NotEq', method($item, 'get', 'combat'), mapping([['kind', $kind], ['row', $row]])))) continue; $_out[] = $item; } return $_out; })();
    $character->play_data = mapping([$data, ['weapon_inventory', $entries], ['backpack', $remaining]]);
    $updated = sheet_calculations__recalculate($character, mapping([$values, $changes]), ...['equipment_previous' => $before, 'progression_catalog' => $catalog]);
    method($changes, 'update', (function() use (&$character, &$updated) { $_out = new Bag([], 'map'); foreach (seq(equipment_effects__contributions($character, $updated)) as $key) { $_out[$key] = at($updated, $key); } return $_out; })());
    $character->play_data = mapping([((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), $changes, equipment_effects__persist_effects($character, $updated), ['weapon_inventory', $entries], ['equipment_disposal', mapping([$operation, ['changed_fields', pk_list($changes)]])]]);
    if (truth(op('Eq', $action, 'sell'))) {
        treasure__record_coin_change($db, $character, attr($ctx, 'user'), 'equipment_sale', $values, $updated);
    }
    security__audit($db, attr($ctx, 'user'), op('Add', 'character.equipment_', (truth(op('Eq', $action, 'sell')) ? 'sold' : 'removed')), (fmt(method($action, 'capitalize'), null) . ' ' . fmt(at($entry, 'quantity'), null) . ' inventory units on ' . fmt(attr($character, 'name'), null) . '; proceeds ' . fmt($proceeds, null) . ' copper pieces.'));
    pk_commit($db);
    return character_weapons__purchase_response($ctx, $character, $changes);
}
