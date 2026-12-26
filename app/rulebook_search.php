<?php

function rulebook_search__query_terms($query) {
    [$expressions, $highlights] = new Bag([new Bag([], 'list'), new Bag([], 'list')], 'list');
    foreach (seq(pk_re_finditer('"([^"]+)"|(\\w+)', rulebook_indexer__normalize($query))) as $token) {
        $words = pk_re_findall('\\w+', ((truth($_v = at($token, 1))) ? $_v : at($token, 2)), 32);
        if (truth(pk_any((function() use (&$words) { $_out = new Bag([], 'list'); foreach (seq($words) as $word) { $_out[] = !truth(op('LtE', 2, pk_len($word)) && op('LtE', pk_len($word), 84)); } return $_out; })()))) {
            throw pk_ValueError('Search terms must contain 2 to 84 letters or digits.');
        }
        $phrase = method(' ', 'join', $words);
        method($expressions, 'append', (truth(at($token, 1)) ? op('Add', op('Add', '+"', $phrase), '"') : op('Add', '+', $phrase)));
        method($highlights, 'append', $phrase);
    }
    if (truth(((truth($_v = !truth($expressions))) ? $_v : op('Gt', pk_len($expressions), 12)))) {
        throw pk_ValueError('Enter between 1 and 12 search terms. Use quotes around a phrase.');
    }
    return new Bag([method(' ', 'join', $expressions), $highlights], 'list');
}

function rulebook_search__excerpt($text, $terms) {
    $text = method(' ', 'join', method($text, 'split'));
    $pattern = pk_re_compile(method('|', 'join', (function() use (&$terms) { $_out = new Bag([], 'list'); foreach (seq(pk_sorted($terms, ...['key' => 'pk_len', 'reverse' => true])) as $term) { $_out[] = pk_re_escape($term); } return $_out; })()), 2);
    $first = method($pattern, 'search', $text);
    $start = (truth($first) ? pk_max(0, op('Sub', method($first, 'start'), 100)) : 0);
    $snippet = sliceOf($text, $start, op('Add', $start, 360), null);
    [$parts, $previous] = new Bag([new Bag([], 'list'), 0], 'list');
    foreach (seq(method($pattern, 'finditer', $snippet)) as $hit) {
        method($parts, 'extend', new Bag([pk_escape(sliceOf($snippet, $previous, method($hit, 'start'), null)), pk_Markup('<mark>'), pk_escape(at($hit, 0)), pk_Markup('</mark>')], 'list'));
        $previous = method($hit, 'end');
    }
    method($parts, 'append', pk_escape(sliceOf($snippet, $previous, null, null)));
    return op('Add', op('Add', pk_Markup((truth($start) ? '… ' : '')), method(pk_Markup(''), 'join', $parts)), pk_Markup((truth(op('Lt', op('Add', $start, 360), pk_len($text))) ? ' …' : '')));
}

function rulebook_search__search_page($ctx, $categories, $book = null) {
    $params = attr(attr($ctx, 'request'), 'query_params');
    $query = sliceOf(method(method($params, 'get', 'q', ''), 'strip'), null, 200, null);
    $category = method($params, 'get', 'category', '');
    $category = (truth(op('In', $category, $categories)) ? $category : '');
    $allowed = new Bag([op('NotEq', method(attr(model('Rulebook'), 'access_mask'), 'bitwise_and', at(mapping([['admin',4],['player',1],['gm',2]]), attr(attr($ctx, 'user'), 'role'))), 0)], 'list');
    if (truth($category)) {
        method($allowed, 'append', op('Eq', attr(model('Rulebook'), 'category'), $category));
    }
    if (truth($book)) {
        method($allowed, 'append', op('Eq', attr(model('Rulebook'), 'id'), attr($book, 'id')));
    }
    $raw_page = method($params, 'get', 'page', '');
    $page = (truth(pk_re_fullmatch('[1-9][0-9]{0,5}', $raw_page)) ? pk_int($raw_page) : 1);
    [$rows, $titles, $total, $pages, $error] = new Bag([new Bag([], 'list'), new Bag([], 'list'), 0, 1, ''], 'list');
    if (truth($query)) {
        try {
            [$boolean, $terms] = rulebook_search__query_terms($query);
            $title_query = method(pk_select(model('Rulebook')), 'where', ...[...seq($allowed), method(attr(model('Rulebook'), 'title'), 'contains', method($query, 'strip', '"'), ...['autoescape' => true])]);
            $titles = (truth(!truth($book)) ? method(method(attr($ctx, 'db'), 'scalars', method(method($title_query, 'order_by', attr(model('Rulebook'), 'title')), 'limit', 20)), 'all') : new Bag([], 'list'));
            $rank = pk_match(attr(model('RulebookPage'), 'search_text'), ...['against' => method(' ', 'join', $terms)]);
            $found = method(pk_match(attr(model('RulebookPage'), 'search_text'), ...['against' => $boolean]), 'in_boolean_mode');
            $base = method(method(method(pk_select(model('Rulebook'), model('RulebookPage'), method($rank, 'label', 'rank')), 'join', model('RulebookPage'), op('Eq', attr(model('RulebookPage'), 'book_id'), attr(model('Rulebook'), 'id'))), 'join', model('RulebookIndex'), op('BitAnd', op('Eq', attr(model('RulebookIndex'), 'book_id'), attr(model('Rulebook'), 'id')), op('Eq', attr(model('RulebookIndex'), 'active_generation'), attr(model('RulebookPage'), 'generation')))), 'where', ...[...seq($allowed), op('Gt', $found, 0)]);
            $total = method(attr($ctx, 'db'), 'scalar', method(pk_select(pk_func_count()), 'select_from', method($base, 'subquery')));
            $pages = pk_max(1, op('FloorDiv', op('Add', $total, 49), 50));
            $page = pk_min($page, $pages);
            foreach (seq(method(attr($ctx, 'db'), 'execute', method(method(method($base, 'order_by', method($rank, 'desc'), attr(model('Rulebook'), 'id'), attr(model('RulebookPage'), 'page')), 'offset', op('Mult', op('Sub', $page, 1), 50)), 'limit', 50))) as [$result_book, $result_page, $_]) {
                method($rows, 'append', mapping([['book', $result_book], ['page', attr($result_page, 'page')], ['snippet', rulebook_search__excerpt(attr($result_page, 'body'), $terms)], ['ocr', op('Eq', attr($result_page, 'method'), 'ocr')]]));
            }
        } catch (ValueError|TypeError|JsonException|OutOfBoundsException $failure) {
            $error = pk_str($failure);
        }
    }
    $pending = method(attr($ctx, 'db'), 'scalar', method(method(method(pk_select(pk_func_count()), 'select_from', model('Rulebook')), 'outerjoin', model('RulebookIndex')), 'where', ...[...seq($allowed), op('BitOr', method(attr(model('RulebookIndex'), 'book_id'), 'is_', null), op('NotEq', attr(model('RulebookIndex'), 'status'), 'ready'))]));
    $url_query = pk_urlencode(mapping([['q', $query], ['category', $category], ['book', (truth($book) ? attr($book, 'id') : '')]]));
    return ui__render($ctx, 'rulebook_search.html', ...['title' => 'Search rulebooks', 'query' => $query, 'category' => $category, 'categories' => $categories, 'book' => $book, 'results' => $rows, 'title_matches' => $titles, 'total' => $total, 'page' => $page, 'pages' => $pages, 'pagination_query' => $url_query, 'pending' => $pending, 'error' => $error]);
}
