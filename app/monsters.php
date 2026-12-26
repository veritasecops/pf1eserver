<?php

function monsters__monsters() {
    return dataset('monsters_monsters');
}

function monsters__monster_snapshot($monster, $letter = '') {
    if (truth(($monster === null))) {
        return mapping([['entry', mapping([['name', 'Unavailable catalog entry'], ['cr', ''], ['type', ''], ['environment', '']])], ['url', ''], ['sections', new Bag([], 'list')], ['notes', '']]);
    }
    $entry = pk_next((function() use (&$letter, &$monster) { $_out = new Bag([], 'list'); foreach (seq(at($monster, 'rows')) as $row) { if (!truth(op('Eq', at($row, 'letter'), $letter))) continue; $_out[] = $row; } return $_out; })(), at(at($monster, 'rows'), 0));
    return mapping([['entry', method($entry, 'copy')], ['url', at($monster, 'url')], ['sections', pk_deepcopy(at($monster, 'sections'))], ['notes', '']]);
}

function monsters__monster_catalog_filters($params) {
    $letter = method(method($params, 'get', 'letter', ''), 'upper');
    $letter = (truth(((truth($_v = op('Eq', pk_len($letter), 1))) ? op('In', $letter, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ') : $_v)) ? $letter : '');
    $search = sliceOf(method(method($params, 'get', 'q', ''), 'strip'), null, 100, null);
    $raw_page = method($params, 'get', 'page', '');
    $page = (truth(pk_re_fullmatch('[1-9][0-9]{0,5}', $raw_page)) ? pk_int($raw_page) : 1);
    return new Bag([$letter, $search, $page], 'list');
}

function monsters__monster_catalog_context($params) {
    [$letter, $search, $page] = monsters__monster_catalog_filters($params);
    $term = method($search, 'casefold');
    $items = new Bag([], 'list');
    foreach (seq(method(monsters__monsters(), 'items')) as [$key, $monster]) {
        $matches = (function() use (&$letter, &$monster, &$term) { $_out = new Bag([], 'list'); foreach (seq(at($monster, 'rows')) as $row) { if (!truth(((truth($_v = ((truth($_v = !truth($letter))) ? $_v : op('Eq', at($row, 'letter'), $letter)))) ? op('In', $term, method(method(' ', 'join', new Bag([at($row, 'name'), at($row, 'type'), at($row, 'environment')], 'list')), 'casefold')) : $_v))) continue; $_out[] = $row; } return $_out; })();
        if (truth($matches)) {
            method($items, 'append', new Bag([$key, at($matches, 0)], 'list'));
        }
    }
    method($items, 'sort', ...['key' => fn($entry) => new Bag([method(at(at($entry, 1), 'name'), 'casefold'), at($entry, 0)], 'list')]);
    $total = pk_len($items);
    $pages = pk_max(1, op('FloorDiv', op('Add', $total, 49), 50));
    $page = pk_min($page, $pages);
    $query = pk_urlencode(mapping([['letter', $letter], ['q', $search]]));
    $letter_links = (function() use (&$search) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['', ...seq('ABCDEFGHIJKLMNOPQRSTUVWXYZ')], 'list')) as $label) { $_out[] = new Bag([((truth($_v = $label)) ? $_v : 'All'), op('Add', '?', pk_urlencode(mapping([['letter', $label], ['q', $search]])))], 'list'); } return $_out; })();
    return mapping([['letter', $letter], ['letter_links', $letter_links], ['selected_letter', ((truth($_v = $letter)) ? $_v : 'All')], ['search', $search], ['items', sliceOf($items, op('Mult', op('Sub', $page, 1), 50), op('Mult', $page, 50), null)], ['total', $total], ['page', $page], ['pages', $pages], ['query', $query], ['back_query', pk_urlencode(mapping([['letter', $letter], ['q', $search], ['page', $page]]))]]);
}
