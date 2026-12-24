<?php

function rulebooks__selected_access($roles) {
    if (truth(((truth($_v = !truth($roles))) ? $_v : method($roles, 'difference', mapping([['admin',4],['player',1],['gm',2]]))))) {
        throw pk_HTTPException(422, 'Choose one or more access roles from the list.');
    }
    return pk_sum((function() use (&$roles) { $_out = new Bag([], 'list'); foreach (seq($roles) as $role) { $_out[] = at(mapping([['admin',4],['player',1],['gm',2]]), $role); } return $_out; })());
}

function rulebooks__roles_for($mask) {
    return (function() use (&$mask) { $_out = new Bag([], 'list'); foreach (seq(method(mapping([['admin',4],['player',1],['gm',2]]), 'items')) as [$role, $bit]) { if (!truth(op('BitAnd', $mask, $bit))) continue; $_out[] = $role; } return $_out; })();
}

function rulebooks__selected_category($form, $required) {
    $category = security__field($form, 'category', 16, ...['required' => $required]);
    if (truth(((truth($_v = $category)) ? op('NotIn', $category, setting('rulebooks_CATEGORIES')) : $_v))) {
        throw pk_HTTPException(422, 'Choose a category from the list.');
    }
    return ((truth($_v = $category)) ? $_v : null);
}

function rulebooks__indexes_for($db, $books) {
    return (function() use (&$books, &$db) { $_out = new Bag([], 'map'); foreach (seq(method($db, 'scalars', method(pk_select(model('RulebookIndex')), 'where', method(attr(model('RulebookIndex'), 'book_id'), 'in_', (function() use (&$books) { $_out = new Bag([], 'list'); foreach (seq($books) as $book) { $_out[] = attr($book, 'id'); } return $_out; })())))) as $job) { $_out[attr($job, 'book_id')] = $job; } return $_out; })();
}

function rulebooks__index_status_text($index) {
    if (truth(($index === null))) {
        return 'Search index · Queued';
    }
    $text = op('Add', 'Search index · ', method(setting('rulebook_indexer_STATUS_LABELS'), 'get', attr($index, 'status'), attr($index, 'status')));
    if (truth(attr($index, 'total_pages'))) {
        $text = op('Add', $text, (' · ' . fmt(attr($index, 'completed_pages'), null) . ' / ' . fmt(attr($index, 'total_pages'), null) . ' pages'));
    }
    if (truth(attr($index, 'failed_pages'))) {
        $text = op('Add', $text, (' · ' . fmt(attr($index, 'failed_pages'), null) . ' incomplete'));
    }
    return $text;
}

function rulebooks__library_index_status($request, $db = null) {
    $user = security__authenticated(security__context($request, $db));
    $keys = method(attr($request, 'query_params'), 'getlist', 'book');
    if (truth(((truth($_v = op('Gt', pk_len($keys), 100))) ? $_v : pk_any((function() use (&$keys) { $_out = new Bag([], 'list'); foreach (seq($keys) as $key) { $_out[] = !truth(pk_re_fullmatch('[a-f0-9]{32}', $key)); } return $_out; })())))) {
        throw pk_HTTPException(422, 'Request up to 100 valid rulebook IDs.');
    }
    $books = method(method($db, 'scalars', method(pk_select(model('Rulebook')), 'where', method(attr(model('Rulebook'), 'id'), 'in_', $keys), op('NotEq', method(attr(model('Rulebook'), 'access_mask'), 'bitwise_and', at(mapping([['admin',4],['player',1],['gm',2]]), attr($user, 'role'))), 0))), 'all');
    $indexes = rulebooks__indexes_for($db, $books);
    return (function() use (&$books, &$indexes) { $_out = new Bag([], 'map'); foreach (seq($books) as $book) { $_out[attr($book, 'id')] = mapping([['status', (truth(op('In', attr($book, 'id'), $indexes)) ? attr(at($indexes, attr($book, 'id')), 'status') : 'queued')], ['text', rulebooks__index_status_text(method($indexes, 'get', attr($book, 'id')))]]); } return $_out; })();
}

function rulebooks__library($request, $db = null) {
    $ctx = security__context($request, $db);
    $user = security__authenticated($ctx);
    if (truth(method(method(attr($request, 'query_params'), 'get', 'q', ''), 'strip'))) {
        return rulebook_search__search_page($ctx, setting('rulebooks_CATEGORIES'));
    }
    $category = method(attr($request, 'query_params'), 'get', 'category', '');
    $query = method(pk_select(model('Rulebook')), 'where', op('NotEq', method(attr(model('Rulebook'), 'access_mask'), 'bitwise_and', at(mapping([['admin',4],['player',1],['gm',2]]), attr($user, 'role'))), 0));
    if (truth(op('In', $category, setting('rulebooks_CATEGORIES')))) {
        $query = method($query, 'where', op('Eq', attr(model('Rulebook'), 'category'), $category));
    }
    $books = method(method($db, 'scalars', method($query, 'order_by', attr(model('Rulebook'), 'title'), attr(model('Rulebook'), 'id'))), 'all');
    return ui__render($ctx, 'rulebooks.html', ...['title' => 'Rulebook library', 'books' => $books, 'can_upload' => op('Eq', attr($user, 'role'), 'admin'), 'categories' => setting('rulebooks_CATEGORIES'), 'access_roles' => setting('security_ROLES'), 'category' => (truth(op('In', $category, setting('rulebooks_CATEGORIES'))) ? $category : ''), 'indexes' => rulebooks__indexes_for($db, $books), 'index_status_text' => 'rulebooks__index_status_text']);
}

function rulebooks__search($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx);
    $key = method(attr($request, 'query_params'), 'get', 'book', '');
    $book = (truth($key) ? rulebooks__visible_book($request, $db, $key) : null);
    return rulebook_search__search_page($ctx, setting('rulebooks_CATEGORIES'), $book);
}

function rulebooks__upload_page($ctx, $title = '', $roles = UNSET_ARG, $category = null, $error = '', $status = 200, $return_to_library = false) {
    if ($roles === UNSET_ARG) $roles = new Bag([], 'list');
    $books = method(method(attr($ctx, 'db'), 'scalars', method(pk_select(model('Rulebook')), 'order_by', attr(model('Rulebook'), 'title'), attr(model('Rulebook'), 'id'))), 'all');
    $response = ui__render($ctx, 'rulebook_upload.html', ...['title' => 'Upload rulebook', 'book_title' => $title, 'selected_roles' => $roles, 'access_roles' => setting('security_ROLES'), 'categories' => setting('rulebooks_CATEGORIES'), 'upload_category' => $category, 'error' => $error, 'return_to_library' => $return_to_library, 'managed_books' => (function() use (&$books) { $_out = new Bag([], 'list'); foreach (seq($books) as $book) { $_out[] = new Bag([$book, rulebooks__roles_for(attr($book, 'access_mask'))], 'list'); } return $_out; })(), 'indexes' => rulebooks__indexes_for(attr($ctx, 'db'), $books), 'index_statuses' => setting('rulebook_indexer_STATUS_LABELS')]);
    $response->status_code = $status;
    return $response;
}

function rulebooks__upload_form($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return rulebooks__upload_page($ctx);
}

function rulebooks__get_book($db, $key, $lock = false) {
    $book = (truth(pk_re_fullmatch('[a-f0-9]{32}', $key)) ? method($db, 'get', model('Rulebook'), $key, ...['with_for_update' => $lock]) : null);
    if (truth(($book === null))) {
        throw pk_HTTPException(404, 'Rulebook not found.');
    }
    return $book;
}

function rulebooks__update_access($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    $actor = security__administrator($ctx);
    $form = security__read_form($ctx, ...['max_fields' => op('Add', 4, pk_len(setting('security_ROLES')))]);
    $book = rulebooks__get_book($db, $key, ...['lock' => true]);
    if (truth(((truth($_v = op('NotEq', security__integer($form, 'previous_mask', 1, pk_sum(method(mapping([['admin',4],['player',1],['gm',2]]), 'values'))), attr($book, 'access_mask')))) ? $_v : op('NotEq', ((truth($_v = method($form, 'get', 'previous_category'))) ? $_v : null), attr($book, 'category'))))) {
        throw pk_HTTPException(409, 'Rulebook settings changed in another window. Reload before saving.');
    }
    $book->access_mask = rulebooks__selected_access(pk_set(method($form, 'getlist', 'access_role')));
    $book->category = rulebooks__selected_category($form, ...['required' => false]);
    $labels = method(', ', 'join', (function() use (&$book) { $_out = new Bag([], 'list'); foreach (seq(rulebooks__roles_for(attr($book, 'access_mask'))) as $role) { $_out[] = at(setting('security_ROLES'), $role); } return $_out; })());
    security__audit($db, $actor, 'rulebook.settings_updated', ('Updated rulebook ' . fmt($key, null) . ' for ' . fmt($labels, null) . '. Category ' . fmt(method(setting('rulebooks_CATEGORIES'), 'get', attr($book, 'category'), 'Uncategorized'), null) . '.'));
    return ui__redirect($ctx, '/rulebooks/upload', 'Rulebook settings updated.');
}

function rulebooks__visible_book($request, $db, $key) {
    $ctx = security__context($request, $db);
    $user = security__authenticated($ctx);
    $book = rulebooks__get_book($db, $key);
    if (truth(!truth(op('BitAnd', attr($book, 'access_mask'), at(mapping([['admin',4],['player',1],['gm',2]]), attr($user, 'role')))))) {
        throw pk_HTTPException(404, 'Rulebook not found.');
    }
    return $book;
}

function rulebooks__reindex($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    $actor = security__administrator($ctx);
    $form = security__read_form($ctx, ...['max_fields' => 3]);
    $reader_return_page = (truth(op('In', 'reader_page', $form)) ? security__integer($form, 'reader_page', 1, op('Sub', op('Pow', 2, 31), 1)) : null);
    $book = rulebooks__get_book($db, $key, ...['lock' => true]);
    $job = method($db, 'get', model('RulebookIndex'), $key, ...['with_for_update' => true]);
    if (truth(((truth($_v = $job)) ? op('Eq', attr($job, 'status'), 'indexing') : $_v))) {
        throw pk_HTTPException(409, 'This rulebook is being indexed. Wait for it to finish before reindexing.');
    }
    rulebook_indexer__enqueue($db, attr($book, 'id'), ...['force_ocr' => op('Eq', method($form, 'get', 'force_ocr'), 'on')]);
    security__audit($db, $actor, 'rulebook.reindex_queued', ('Queued rulebook ' . fmt($key, null) . ' for indexing.'));
    $destination = (truth($reader_return_page) ? ('/rulebooks/' . fmt(attr($book, 'id'), null) . '/read?page=' . fmt($reader_return_page, null)) : '/rulebooks/upload');
    return ui__redirect($ctx, $destination, 'Rulebook indexing queued.');
}

function rulebooks__delete_confirmation($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return ui__render($ctx, 'rulebook_delete.html', ...['title' => 'Delete rulebook', 'book' => rulebooks__get_book($db, $key)]);
}

function rulebooks__delete_book($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    $actor = security__administrator($ctx);
    $form = security__read_form($ctx, ...['max_fields' => 2]);
    if (truth(op('NotEq', method($form, 'get', 'confirm'), 'delete'))) {
        throw pk_HTTPException(422, 'Confirm deletion before continuing.');
    }
    $book = rulebooks__get_book($db, $key, ...['lock' => true]);
    method($db, 'add', recordOf('RulebookDeletion', ...['book_id' => attr($book, 'id')]));
    method($db, 'delete', $book);
    security__audit($db, $actor, 'rulebook.deleted', ('Deleted rulebook ' . fmt($key, null) . ' and its search index.'));
    pk_commit($db);
    $cleaned = rulebook_indexer__cleanup_one($key);
    null;
    $message = (truth($cleaned) ? 'Rulebook, files, and search index deleted.' : 'Rulebook and search index deleted. Server file cleanup is queued.');
    return ui__redirect($ctx, '/rulebooks', $message);
}

function rulebooks__cover($key, $request, $db = null) {
    $book = rulebooks__visible_book($request, $db, $key);
    return pk_FileResponse(rulebooks__book_file(attr($book, 'id'), 'cover.png'), ...['media_type' => 'image/png']);
}

function rulebooks__legacy_pdf_link($key, $request, $db = null) {
    $book = rulebooks__visible_book($request, $db, $key);
    return pk_RedirectResponse(('/rulebooks/' . fmt(attr($book, 'id'), null) . '/read'), ...['status_code' => 303]);
}

function rulebooks__reader_page($book, $page) {
    $pdf = rulebooks__book_file(attr($book, 'id'), 'book.pdf');
    $pages = rulebooks__page_count($pdf);
    if (truth(!truth(op('LtE', 1, $page) && op('LtE', $page, $pages)))) {
        throw pk_HTTPException(404, 'Rulebook page not found.');
    }
    return new Bag([$pdf, $pages], 'list');
}

function rulebooks__read_book($key, $request, $page = 1, $db = null) {
    $book = rulebooks__visible_book($request, $db, $key);
    [$_, $pages] = rulebooks__reader_page($book, $page);
    return ui__render(security__context($request, $db), 'rulebook_reader.html', ...['title' => attr($book, 'title'), 'book' => $book, 'page' => $page, 'pages' => $pages, 'index' => method($db, 'get', model('RulebookIndex'), attr($book, 'id')), 'index_statuses' => setting('rulebook_indexer_STATUS_LABELS'), 'categories' => setting('rulebooks_CATEGORIES')]);
}
