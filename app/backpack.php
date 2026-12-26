<?php

function backpack__add_item($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $character = security__get_character($ctx, $character_id);
    method($db, 'refresh', $character, ...['with_for_update' => true]);
    $character = security__get_character($ctx, $character_id);
    $item_id = pk_str(method($form, 'get', 'item_id', ''));
    if (truth(!truth(method(setting('backpack_ITEM_ID'), 'fullmatch', $item_id)))) {
        throw pk_HTTPException(422, 'Enter a valid backpack item identifier.');
    }
    $data = ((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([]));
    $entries = method($data, 'get', 'backpack', new Bag([], 'list'));
    $previous = pk_next((function() use (&$entries, &$item_id) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { if (!truth(op('Eq', at($entry, 'id'), $item_id))) continue; $_out[] = $entry; } return $_out; })(), null);
    if (truth(op('Eq', method($form, 'get', 'action'), 'note'))) {
        workspace__verify_version($form, $character);
        if (truth(($previous === null))) {
            throw pk_HTTPException(409, 'This backpack item was removed. Reload the sheet.');
        }
        $note = security__field($form, 'notes', 200, ...['required' => false]);
        $character->play_data = mapping([$data, ['backpack', (function() use (&$entries, &$item_id, &$note) { $_out = new Bag([], 'list'); foreach (seq($entries) as $entry) { $_out[] = (truth(op('Eq', at($entry, 'id'), $item_id)) ? mapping([$entry, ['notes', $note]]) : $entry); } return $_out; })()]]);
        pk_commit($db);
        return character_weapons__purchase_response($ctx, $character);
    }
    $name = security__field($form, 'name', 150);
    $quantity = security__integer($form, 'quantity', 1, 1000000);
    $value = method(pk_str(method($form, 'get', 'value', '')), 'strip');
    if (truth(((truth($_v = !truth(pk_re_fullmatch('\\d{1,7}(?:\\.\\d{1,2})?', $value)))) ? $_v : op('Gt', pk_Decimal($value), 1000000)))) {
        throw pk_HTTPException(422, 'Enter a value from 0 to 1,000,000 gp with up to two decimal places.');
    }
    $item = mapping([['id', $item_id], ['name', $name], ['quantity', $quantity], ['unit_cp', pk_int(op('Mult', pk_Decimal($value), 100))]]);
    if (truth($previous)) {
        if (truth(pk_any((function() use (&$item, &$previous) { $_out = new Bag([], 'list'); foreach (seq(method($item, 'items')) as [$key, $value]) { $_out[] = op('NotEq', method($previous, 'get', $key), $value); } return $_out; })()))) {
            throw pk_HTTPException(409, 'This backpack entry changed. Reload the sheet.');
        }
        return character_weapons__purchase_response($ctx, $character);
    }
    workspace__verify_version($form, $character);
    if (truth(op('GtE', pk_len($entries), 200))) {
        throw pk_HTTPException(422, 'The backpack has reached its 200-entry limit.');
    }
    $item['gear_row'] = gear_backpack__available_slot($entries, character_weapons__character_values($ctx, $character));
    $item['gear_weight'] = '0';
    $character->play_data = mapping([$data, ['backpack', new Bag([...seq($entries), $item], 'list')]]);
    security__audit($db, attr($ctx, 'user'), 'character.backpack_added', ('Added ' . fmt($quantity, null) . ' × ' . fmt($name, null) . ' to ' . fmt(attr($character, 'name'), null) . '\'s backpack.'));
    pk_commit($db);
    return character_weapons__purchase_response($ctx, $character);
}
