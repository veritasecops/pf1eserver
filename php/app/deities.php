<?php

function deities__table_deities() {
    return dataset('deities_table_deities');
}

function deities__deity_key($value, $entries) {
    if (truth(op('In', $value, $entries))) {
        return $value;
    }
    $match = method(pk_str($value), 'casefold');
    return pk_next((function() use (&$entries, &$match) { $_out = new Bag([], 'list'); foreach (seq(method($entries, 'items')) as [$key, $item]) { if (!truth(op('In', $match, (function() use (&$item) { $_out = new Bag([], 'set'); foreach (seq(new Bag([at($item, 'name'), ...seq(method($item, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) { $_out[] = method($name, 'casefold'); } return $_out; })()))) continue; $_out[] = $key; } return $_out; })(), null);
}

function deities__choose_deity($value, $entries, $previous = '') {
    if (truth(!truth($value))) {
        return '';
    }
    $key = deities__deity_key($value, $entries);
    $old = deities__deity_key($previous, $entries);
    if (truth(((truth($_v = $key)) ? ((truth($_v = method(at($entries, $key), 'get', 'enabled', true))) ? $_v : op('Eq', $key, $old)) : $_v))) {
        return $key;
    }
    if (truth(((truth($_v = !truth($key))) ? op('Eq', $value, $previous) : $_v))) {
        return $value;
    }
    throw pk_HTTPException(422, 'Choose an available deity or Atheism from the catalog.');
}

function deities__deity_choices($entries, $current = '') {
    $selected = deities__deity_key($current, $entries);
    $choices = (function() use (&$entries, &$selected) { $_out = new Bag([], 'list'); foreach (seq(method($entries, 'items')) as [$key, $item]) { if (!truth(((truth($_v = method($item, 'get', 'enabled', true))) ? $_v : op('Eq', $key, $selected)))) continue; $_out[] = pk_dict(...['id' => $key, 'name' => op('Add', at($item, 'name'), (truth(!truth(method($item, 'get', 'enabled', true))) ? ' (archived)' : '')), 'url' => weapons__safe_weapon_url(method($item, 'get', 'url', ''))]); } return $_out; })();
    if (truth(((truth($_v = $current)) ? !truth($selected) : $_v))) {
        method($choices, 'append', pk_dict(...['id' => $current, 'name' => op('Add', $current, ' (existing selection)'), 'url' => '']));
    }
    return new Bag([pk_sorted($choices, ...['key' => fn($item) => method(at($item, 'name'), 'casefold')]), ((truth($_v = $selected)) ? $_v : $current)], 'list');
}
