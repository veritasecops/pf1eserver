<?php

function equipment_index__published_equipment() {
    return dataset('equipment_index_published_equipment');
}

function equipment_index__identity($url) {
    $parts = pk_urlsplit($url);
    $names = method(pk_parse_qs(attr($parts, 'query')), 'get', 'ItemName', new Bag([], 'list'));
    if (truth(((truth($_v = op('Eq', attr($parts, 'hostname'), 'www.aonprd.com'))) ? $names : $_v))) {
        return new Bag([method(attr($parts, 'path'), 'casefold'), method(at($names, 0), 'casefold')], 'list');
    }
    return null;
}

function equipment_index__equipment_bindings() {
    return dataset('equipment_index_equipment_bindings');
}

function equipment_index__live_equipment($entry, $kind, $key, $item) {
    [$cost, $weight] = new Bag([method($item, 'get', 'cost'), method($item, 'get', 'weight')], 'list');
    if (truth(op('Eq', $kind, 'weapons'))) {
        $category = method(setting('weapons_WEAPON_CATEGORIES'), 'get', method($item, 'get', 'category'));
        $entry = mapping([$entry, ['categories', (truth($category) ? new Bag([$category], 'list') : new Bag([], 'list'))], ['proficiencies', method($item, 'get', 'proficiencies', new Bag([method($item, 'get', 'group')], 'list'))]]);
    }
    return mapping([$entry, ['name', at($item, 'name')], ['url', method($item, 'get', 'url', '')], ['source', method($item, 'get', 'source', '')], ['enabled', method($item, 'get', 'enabled', true)], ['cost_text', (truth(($cost !== null)) ? (fmt(op('Div', $cost, 100), ('g')) . ' gp') : ((truth($_v = method($item, 'get', 'cost_text'))) ? $_v : at($entry, 'cost_text')))], ['weight_text', (truth(($weight !== null)) ? (fmt($weight, ('g')) . ' lb.') : ((truth($_v = method($item, 'get', 'weight_text'))) ? $_v : at($entry, 'weight_text')))], ['editor_kind', $kind], ['editor_key', $key]]);
}

function equipment_index__equipment_entries($catalog) {
    $overrides = (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method(method($catalog, 'get', 'equipment_index', mapping([])), 'items')) as [$key, $item]) { if (!truth(((truth($_v = !truth(method($key, 'startswith', 'miscellaneous-pathfinder-chronicles-')))) ? !truth(pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'categories')) as $label) { $_out[] = op('Eq', method($label, 'casefold'), 'pathfinder chronicles'); } return $_out; })())) : $_v))) continue; $_out[$key] = $item; } return $_out; })();
    $result = mapping([equipment_index__published_equipment(), $overrides]);
    $bindings = equipment_index__equipment_bindings();
    $live_catalogs = (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(new Bag(['weapons', 'armor'], 'list')) as $kind) { $_out[$kind] = method($catalog, 'get', $kind, mapping([])); } return $_out; })();
    $current_bindings = (function() use (&$live_catalogs, &$reference) { $_out = new Bag([], 'map'); foreach (seq(method($live_catalogs, 'items')) as [$kind, $items]) { foreach (seq(method($items, 'items')) as [$key, $item]) { if (!truth(($reference = equipment_index__identity(method($item, 'get', 'url', ''))))) continue; $_out[$reference] = new Bag([$kind, $key], 'list'); } } return $_out; })();
    $represented = pk_set();
    foreach (seq(method($result, 'items')) as [$key, $entry]) {
        if (truth(op('NotIn', at($entry, 'group'), new Bag(['Weapons', 'Armor'], 'set')))) {
            continue;
        }
        $reference = equipment_index__identity(at($entry, 'url'));
        $binding = ((truth($_v = method($bindings, 'get', $reference))) ? $_v : method($current_bindings, 'get', $reference));
        if (truth(!truth($binding))) {
            continue;
        }
        [$kind, $item_key] = $binding;
        if (truth(($item = method(at($live_catalogs, $kind), 'get', $item_key)))) {
            method($represented, 'add', $binding);
            $result[$key] = equipment_index__live_equipment($entry, $kind, $item_key, $item);
        }
    }
    foreach (seq(method($live_catalogs, 'items')) as [$kind, $items]) {
        foreach (seq(method($items, 'items')) as [$key, $item]) {
            if (truth(op('In', new Bag([$kind, $key], 'list'), $represented))) {
                continue;
            }
            $labels = (truth(op('Eq', $kind, 'weapons')) ? setting('weapons_WEAPON_CATEGORIES') : setting('armor_ARMOR_CATEGORIES'));
            $category = method($labels, 'get', method($item, 'get', 'category'));
            $entry = mapping([['group', (truth(op('Eq', $kind, 'weapons')) ? 'Weapons' : 'Armor')], ['categories', (truth($category) ? new Bag([$category], 'list') : new Bag([], 'list'))], ['cost_text', ''], ['weight_text', ''], ['details', '']]);
            $entry_key = ('live-' . fmt($kind, null) . '-' . fmt($key, null));
            while (truth(op('In', $entry_key, $result))) {
                $entry_key = op('Add', 'live-', $entry_key);
            }
            $result[$entry_key] = equipment_index__live_equipment($entry, $kind, $key, $item);
        }
    }
    return $result;
}

function equipment_index__equipment_categories($entries, $group) {
    return pk_sorted((function() use (&$entries, &$group) { $_out = new Bag([], 'set'); foreach (seq(method($entries, 'values')) as $item) { if (!truth(op('Eq', at($item, 'group'), $group))) continue; foreach (seq(at($item, 'categories')) as $label) { $_out[] = $label; } } return $_out; })());
}

function equipment_index__sheet_equipment($catalog) {
    $entries = equipment_index__equipment_entries($catalog);
    $items = mapping([at($catalog, 'weapons'), method($catalog, 'get', 'armor', mapping([])), equipment_index__sheet_gear($catalog, $entries)]);
    $categories = mapping([]);
    foreach (seq(method($entries, 'values')) as $entry) {
        if (truth(($key = method($entry, 'get', 'editor_key')))) {
            method(method($categories, 'setdefault', $key, pk_set()), 'update', at($entry, 'categories'));
        }
    }
    foreach (seq(method($categories, 'items')) as [$key, $labels]) {
        $items[$key] = mapping([at($items, $key), ['categories', pk_sorted($labels)]]);
    }
    return new Bag([$items, (function() use (&$entries) { $_out = new Bag([], 'map'); foreach (seq(setting('equipment_index_GROUPS')) as $group) { $_out[$group] = equipment_index__equipment_categories($entries, $group); } return $_out; })()], 'list');
}

function equipment_index__sheet_gear($catalog, $entries = null) {
    $result = mapping([]);
    foreach (seq(method((truth(($entries === null)) ? equipment_index__equipment_entries($catalog) : $entries), 'items')) as [$key, $entry]) {
        if (truth(op('NotIn', at($entry, 'group'), new Bag(['Special Materials', 'Miscellaneous'], 'set')))) {
            continue;
        }
        $material = op('Eq', at($entry, 'group'), 'Special Materials');
        [$cost_text, $weight_text] = new Bag([at($entry, 'cost_text'), at($entry, 'weight_text')], 'list');
        $price = method(setting('equipment_index_COIN_PRICE'), 'fullmatch', method($cost_text, 'strip'));
        $cost = (truth(((truth($_v = $price)) ? !truth($material) : $_v)) ? op('Mult', pk_Decimal(method(at($price, 1), 'replace', ',', '')), at(setting('equipment_index_COIN_VALUES'), method(at($price, 2), 'lower'))) : null);
        $weight = method(setting('equipment_index_POUNDS'), 'fullmatch', method($weight_text, 'strip'));
        $pounds = null;
        if (truth($weight)) {
            [$whole, $numerator, $denominator, $decimal] = method($weight, 'groups');
            $pounds = (truth($decimal) ? pk_float(method($decimal, 'replace', ',', '')) : op('Add', pk_int(method(((truth($_v = $whole)) ? $_v : '0'), 'replace', ',', '')), pk_float(pk_Fraction(pk_int($numerator), pk_int($denominator)))));
        }
        $result[$key] = mapping([$entry, ['kind', (truth($material) ? 'material' : 'misc')], ['cost', (truth(((truth($_v = ($cost !== null))) ? op('Eq', $cost, method($cost, 'to_integral_value')) : $_v)) ? pk_int($cost) : null)], ['weight', $pounds]]);
    }
    return $result;
}
