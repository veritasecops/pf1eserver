<?php

function weapons__table_weapons() {
    return dataset('weapons_table_weapons');
}

function weapons__safe_weapon_url($value) {
    if (truth(((truth($_v = !truth(pk_isinstance($value, 'str')))) ? $_v : ((truth($_v = op('Gt', pk_len($value), 1000))) ? $_v : pk_any((function() use (&$value) { $_out = new Bag([], 'list'); foreach (seq($value) as $char) { $_out[] = ((truth($_v = method($char, 'isspace'))) ? $_v : op('Lt', pk_ord($char), 32)); } return $_out; })()))))) {
        return '';
    }
    try {
        $url = pk_urlsplit($value);
        if (truth(((truth($_v = op('NotIn', attr($url, 'scheme'), new Bag(['http', 'https'], 'set')))) ? $_v : ((truth($_v = !truth(attr($url, 'hostname')))) ? $_v : ((truth($_v = attr($url, 'username'))) ? $_v : ((truth($_v = attr($url, 'password'))) ? $_v : op('In', '\\', $value))))))) {
            return '';
        }
        attr($url, 'port');
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        return '';
    }
    return $value;
}

function weapons__merge_weapon_tables($existing) {
    $result = pk_deepcopy($existing);
    foreach (seq(method(weapons__table_weapons(), 'items')) as [$key, $entry]) {
        $merged = pk_deepcopy($entry);
        $old = method($existing, 'get', $key);
        if (truth($old)) {
            $original = method(setting('pf1_data_EQUIPMENT'), 'get', $key, mapping([]));
            foreach (seq(method($old, 'items')) as [$field, $value]) {
                if (truth(((truth($_v = op('NotIn', $field, $original))) ? $_v : op('NotEq', $value, at($original, $field))))) {
                    $merged[$field] = pk_deepcopy($value);
                }
            }
            $merged['enabled'] = method($old, 'get', 'enabled', true);
            $merged['aliases'] = pk_list(pk_dict_fromkeys(new Bag([...seq(method($entry, 'get', 'aliases', new Bag([], 'list'))), ...seq(method($old, 'get', 'aliases', new Bag([], 'list'))), at($old, 'name')], 'list')));
        }
        $result[$key] = $merged;
    }
    return $result;
}

function weapons__sheet_weapon_links($values, $character, $catalog) {
    $weapons = at($catalog, 'weapons');
    $matches = mapping([]);
    foreach (seq(method($weapons, 'items')) as [$key, $item]) {
        foreach (seq(new Bag([at($item, 'name'), ...seq(method($item, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) {
            method($matches, 'setdefault', method($name, 'casefold'), $key);
        }
    }
    $snapshot = ((truth($_v = attr($character, 'sheet_data'))) ? $_v : mapping([]));
    $saved = method(((truth($_v = method($snapshot, 'get', 'catalog'))) ? $_v : mapping([])), 'get', 'weapons', mapping([]));
    foreach (seq(method(method($snapshot, 'get', 'computed', mapping([])), 'get', 'equipment', new Bag([], 'list'))) as $item) {
        if (truth(((truth($_v = op('Eq', method($item, 'get', 'kind'), 'weapon'))) ? op('In', method($item, 'get', 'id'), $weapons) : $_v))) {
            method($matches, 'setdefault', method(at($item, 'name'), 'casefold'), at($item, 'id'));
        }
    }
    foreach (seq(method($saved, 'items')) as [$key, $item]) {
        if (truth(op('In', $key, $weapons))) {
            method($matches, 'setdefault', method(at($item, 'name'), 'casefold'), $key);
        }
    }
    $links = mapping([]);
    foreach (seq(pk_range(6)) as $row) {
        $name = method(method($values, 'get', ('weapon.' . fmt($row, null) . '.name'), ''), 'strip');
        $key = method($matches, 'get', method($name, 'casefold'));
        $item = method($weapons, 'get', $key, mapping([]));
        $url = weapons__safe_weapon_url(method($item, 'get', 'url', ''));
        if (truth($url)) {
            $links[pk_str($row)] = mapping([['url', $url], ['name', $name]]);
        }
    }
    return $links;
}
