<?php

function armor__table_armor() {
    return dataset('armor_table_armor');
}

function armor__merge_armor_tables($existing) {
    return mapping([pk_deepcopy(armor__table_armor()), pk_deepcopy($existing)]);
}

function armor__purchasable($item) {
    return ((truth($_v = op('In', method($item, 'get', 'kind'), new Bag(['weapon', 'armor', 'shield'], 'set')))) ? $_v : op('In', method($item, 'get', 'category'), op('BitOr', setting('weapons_WEAPON_GEAR_CATEGORIES'), new Bag(['extra'], 'set'))));
}

function armor__armor_fields($item, $quantity, $size) {
    $small = op('Eq', method(pk_str($size), 'casefold'), 'small');
    return mapping([['name', at($item, 'name')], ['quantity', pk_str($quantity)], ['type', method($item, 'get', 'category', at($item, 'kind'))], ['bonus', pk_str((truth(op('Eq', at($item, 'kind'), 'shield')) ? method($item, 'get', 'shield', 0) : method($item, 'get', 'armor', 0)))], ['max_dex', (truth(op('NotEq', method($item, 'get', 'max_dex', 100), 100)) ? pk_str(method($item, 'get', 'max_dex', 100)) : '—')], ['penalty', pk_str(method($item, 'get', 'acp', 0))], ['failure', (truth((method($item, 'get', 'spell_failure') !== null)) ? op('Add', pk_str(at($item, 'spell_failure')), '%') : method($item, 'get', 'spell_failure_text', ''))], ['weight', (truth((method($item, 'get', 'weight') !== null)) ? pk_str(op('Mult', at($item, 'weight'), (truth($small) ? 0.5 : 1))) : method($item, 'get', 'weight_text', 'Special'))]]);
}

function armor__sheet_armor_links($values, $character, $catalog) {
    $entries = method($catalog, 'get', 'armor', mapping([]));
    $matches = (function() use (&$entries) { $_out = new Bag([], 'map'); foreach (seq(method($entries, 'items')) as [$key, $item]) { foreach (seq(new Bag([at($item, 'name'), ...seq(method($item, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) { $_out[method($name, 'casefold')] = $key; } } return $_out; })();
    foreach (seq(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'weapon_inventory', new Bag([], 'list'))) as $entry) {
        if (truth(((truth($_v = (method($entry, 'get', 'armor_row') !== null))) ? op('In', method($entry, 'get', 'id'), $entries) : $_v))) {
            $matches[method(at(at($entry, 'item'), 'name'), 'casefold')] = at($entry, 'id');
        }
    }
    foreach (seq(method(method(((truth($_v = method(((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([])), 'get', 'catalog'))) ? $_v : mapping([])), 'get', 'armor', mapping([])), 'items')) as [$key, $item]) {
        if (truth(op('In', $key, $entries))) {
            method($matches, 'setdefault', method(at($item, 'name'), 'casefold'), $key);
        }
    }
    $links = mapping([]);
    foreach (seq(pk_range(6)) as $row) {
        $name = method(method($values, 'get', ('armor.' . fmt($row, null) . '.name'), ''), 'strip');
        $url = weapons__safe_weapon_url(method(method($entries, 'get', method($matches, 'get', method($name, 'casefold')), mapping([])), 'get', 'url', ''));
        if (truth($url)) {
            $links[pk_str($row)] = mapping([['url', $url], ['name', $name]]);
        }
    }
    return $links;
}
