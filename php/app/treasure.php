<?php

function treasure__treasure($values) {
    $total = pk_Decimal(0);
    foreach (seq(method(setting('treasure_COINS'), 'items')) as [$coin, $factor]) {
        try {
            $amount = pk_Decimal(pk_str(((truth($_v = method($values, 'get', op('Add', 'money.', $coin), ''))) ? $_v : '0')));
        } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
            throw pk_HTTPException(422, 'Enter valid on-hand coin amounts.');
        }
        if (truth(((truth($_v = !truth(method($amount, 'is_finite')))) ? $_v : ((truth($_v = op('Lt', $amount, 0))) ? $_v : op('Gt', $amount, 1000000000))))) {
            throw pk_HTTPException(422, 'Enter nonnegative on-hand coin amounts.');
        }
        $total = op('Add', $total, op('Mult', $amount, $factor));
    }
    if (truth(op('NotEq', $total, method($total, 'to_integral_value')))) {
        throw pk_HTTPException(422, 'Treasure must total a whole number of copper pieces.');
    }
    return pk_int($total);
}

function treasure__deduct_coins($values, $cost) {
    $remaining = op('Sub', treasure__treasure($values), $cost);
    if (truth(op('Lt', $remaining, 0))) {
        throw pk_HTTPException(422, 'These weapons exceed the character’s on-hand treasure.');
    }
    $counts = mapping([]);
    foreach (seq(method(setting('treasure_COINS'), 'items')) as [$coin, $factor]) {
        $original = pk_int(pk_Decimal(pk_str(((truth($_v = method($values, 'get', op('Add', 'money.', $coin), ''))) ? $_v : '0'))));
        $counts[$coin] = pk_min($original, op('FloorDiv', $remaining, $factor));
        $remaining = op('Sub', $remaining, op('Mult', at($counts, $coin), $factor));
    }
    foreach (seq(method(setting('treasure_COINS'), 'items')) as [$coin, $factor]) {
        [$change, $remaining] = pk_divmod($remaining, $factor);
        $counts[$coin] = op('Add', at($counts, $coin), $change);
    }
    return (function() use (&$counts) { $_out = new Bag([], 'map'); foreach (seq(method($counts, 'items')) as [$coin, $count]) { $_out[op('Add', 'money.', $coin)] = pk_str($count); } return $_out; })();
}

function treasure__record_coin_change($db, $character, $actor, $source, $before, $after) {
    $net = op('Sub', treasure__treasure($after), treasure__treasure($before));
    $old = (function() use (&$before) { $_out = new Bag([], 'map'); foreach (seq(setting('treasure_COINS')) as $coin) { $_out[$coin] = pk_Decimal(((truth($_v = method($before, 'get', ('money.' . fmt($coin, null))))) ? $_v : '0')); } return $_out; })();
    $new = (function() use (&$after) { $_out = new Bag([], 'map'); foreach (seq(setting('treasure_COINS')) as $coin) { $_out[$coin] = pk_Decimal(((truth($_v = method($after, 'get', ('money.' . fmt($coin, null))))) ? $_v : '0')); } return $_out; })();
    if (truth(op('NotEq', $old, $new))) {
        method($db, 'add', recordOf('CoinTransaction', ...['character_id' => attr($character, 'id'), 'actor_id' => attr($actor, 'id'), 'source' => $source, 'net_cp' => $net, 'before' => (function() use (&$old) { $_out = new Bag([], 'map'); foreach (seq(method($old, 'items')) as [$coin, $amount]) { $_out[$coin] = pk_format($amount, 'f'); } return $_out; })(), 'after' => (function() use (&$new) { $_out = new Bag([], 'map'); foreach (seq(method($new, 'items')) as [$coin, $amount]) { $_out[$coin] = pk_format($amount, 'f'); } return $_out; })(), 'delta' => (function() use (&$new, &$old) { $_out = new Bag([], 'map'); foreach (seq(method($old, 'items')) as [$coin, $amount]) { $_out[$coin] = pk_format(op('Sub', at($new, $coin), $amount), 'f'); } return $_out; })()]));
    }
}
