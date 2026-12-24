<?php

function character_dice__free_roll($form) {
    [$sides, $count, $modifier] = new Bag([security__integer($form, 'sides', 4, 100), security__integer($form, 'count', 1, 20), security__integer($form, 'modifier', -(1000), 1000)], 'list');
    if (truth(op('NotIn', $sides, setting('character_dice_DICE')))) {
        throw pk_HTTPException(422, 'Choose d4, d6, d8, d10, d12, d20, or d100.');
    }
    $values = (function() use (&$count, &$sides) { $_out = new Bag([], 'list'); foreach (seq(pk_range($count)) as $_) { $_out[] = op('Add', pk_secrets_randbelow($sides), 1); } return $_out; })();
    $result = mapping([['dice', $values], ['sides', $sides], ['total', op('Add', pk_sum($values), $modifier)], ['modifier', $modifier]]);
    if (truth(op('Eq', $sides, 100))) {
        $result['percentile'] = (function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq($values) as $value) { $_out[] = mapping([['tens', (truth(op('NotEq', $value, 100)) ? op('Mult', op('FloorDiv', $value, 10), 10) : 0)], ['ones', op('Mod', $value, 10)]]); } return $_out; })();
    }
    return $result;
}

function character_dice__roll_character_dice($character_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__get_character($ctx, $character_id);
    return character_dice__roll_for_user($ctx);
}

function character_dice__roll_workspace_dice($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx, ...['allow_setup' => true]);
    return character_dice__roll_for_user($ctx);
}

function character_dice__roll_for_user($ctx) {
    $form = security__read_form($ctx);
    security__throttle('character-dice', pk_str(attr(attr($ctx, 'user'), 'id')), 120, 15);
    return pk_JSONResponse(mapping([['id', pk_secrets_token_hex(16)], ['purpose', 'free'], ['result', character_dice__free_roll($form)]]), ...['headers' => mapping([['Cache-Control', 'no-store']])]);
}
