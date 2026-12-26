<?php

function catalog_admin__record_for($ctx, $lock = false) {
    if (truth($lock)) {
        method(attr($ctx, 'db'), 'execute', method(method(pk_select(model('Guard')), 'where', op('Eq', attr(model('Guard'), 'id'), 1)), 'with_for_update'));
    }
    $query = method(pk_select(model('RuleCatalog')), 'where', op('Eq', attr(model('RuleCatalog'), 'id'), 1));
    if (truth($lock)) {
        $query = method(method($query, 'with_for_update'), 'execution_options', ...['populate_existing' => true]);
    }
    $record = method(attr($ctx, 'db'), 'scalar', $query);
    if (truth(!truth($record))) {
        $record = recordOf('RuleCatalog', ...['id' => 1, 'data' => rule_catalog__default_catalog()]);
        method(attr($ctx, 'db'), 'add', $record);
        method(attr($ctx, 'db'), 'flush');
    }
    return $record;
}

function catalog_admin__kind_check($kind) {
    if (truth(op('NotIn', $kind, setting('catalog_admin_KINDS')))) {
        throw pk_HTTPException(404, 'Catalog not found.');
    }
}

function catalog_admin__catalog_location($kind, $group = '') {
    if (truth(op('Eq', $kind, 'deities'))) {
        return '/administration/deities';
    }
    $group = method(mapping([['weapons', 'Weapons'], ['armor', 'Armor']]), 'get', $kind, $group);
    if (truth(op('In', $kind, new Bag(['equipment', 'weapons', 'armor'], 'set')))) {
        return op('Add', '/administration/equipment', (truth($group) ? op('Add', '?', pk_urlencode(mapping([['equipment_group', $group]]))) : ''));
    }
    return ('/administration/catalog?kind=' . fmt($kind, null));
}

function catalog_admin__editor($ctx, $record, $kind, $key, $item, $errors = UNSET_ARG, $new = false) {
    if ($errors === UNSET_ARG) $errors = new Bag([], 'list');
    $response = ui__render($ctx, 'catalog_edit.html', ...['title' => (truth($new) ? 'Add catalog entry' : op('Add', 'Edit ', method($item, 'get', 'name', $key))), 'kinds' => setting('catalog_admin_KINDS'), 'kind' => $kind, 'key' => $key, 'item' => $item, 'new' => $new, 'version' => attr($record, 'version'), 'catalog_back' => catalog_admin__catalog_location($kind, (truth(op('Eq', $kind, 'equipment')) ? method($item, 'get', 'group', '') : '')), 'equipment_editor' => op('In', $kind, new Bag(['weapons', 'armor'], 'set')), 'abilities' => setting('pf1_data_ABILITIES'), 'classes' => setting('pf1_data_CLASSES'), 'skills' => at(attr($record, 'data'), 'skills'), 'feats' => at(attr($record, 'data'), 'feats'), 'effects' => setting('rule_catalog_EFFECTS'), 'feat_categories' => setting('feats_FEAT_CATEGORIES'), 'errors' => $errors, 'weapon_url' => 'weapons__safe_weapon_url', 'weapon_categories' => setting('weapons_WEAPON_CATEGORIES'), 'weapon_groups' => setting('weapons_WEAPON_GROUPS'), 'armor_categories' => setting('armor_ARMOR_CATEGORIES'), 'equipment_groups' => setting('equipment_index_GROUPS')]);
    if (truth($errors)) {
        $response->status_code = 422;
    }
    return $response;
}

function catalog_admin__catalog_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $kind = method(attr($request, 'query_params'), 'get', 'kind', 'feats');
    if (truth(op('Eq', $kind, 'spells'))) {
        return catalog_admin__render_spell_catalog($ctx, $request);
    }
    if (truth(op('Eq', $kind, 'class-abilities'))) {
        return catalog_admin__render_class_abilities($ctx, $request);
    }
    if (truth(op('Eq', $kind, 'monsters'))) {
        return catalog_admin__monster_redirect($request, '/administration/monsters');
    }
    if (truth(op('In', $kind, new Bag(['equipment', 'deities'], 'set')))) {
        $query = pk_urlencode((function() use (&$request) { $_out = new Bag([], 'list'); foreach (seq(method(attr($request, 'query_params'), 'multi_items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'kind'))) continue; $_out[] = new Bag([$key, $value], 'list'); } return $_out; })());
        return pk_RedirectResponse(op('Add', catalog_admin__catalog_location($kind), (truth($query) ? op('Add', '?', $query) : '')), ...['status_code' => 303]);
    }
    return catalog_admin__render_catalog($ctx, $request, $kind);
}

function catalog_admin__equipment_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return catalog_admin__render_catalog($ctx, $request, 'equipment');
}

function catalog_admin__deities_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return catalog_admin__render_catalog($ctx, $request, 'deities');
}

function catalog_admin__magic_items() {
    return dataset('catalog_admin_magic_items');
}

function catalog_admin__spells() {
    return dataset('catalog_admin_spells');
}

function catalog_admin__spell_defaults() {
    return dataset('catalog_admin_spell_defaults');
}

function catalog_admin__character_spell_links($values, $catalog) {
    $names = (function() use (&$values) { $_out = new Bag([], 'set'); foreach (seq(method($values, 'items')) as [$key, $value]) { if (!truth(((truth($_v = method($key, 'startswith', new Bag(['spell.', 'spellbook.'], 'list')))) ? method($key, 'endswith', '.list') : $_v))) continue; foreach (seq(method($value, 'splitlines')) as $line) { if (!truth(method($line, 'strip'))) continue; $_out[] = method($line, 'strip'); } } return $_out; })();
    if (truth(!truth($names))) {
        return mapping([]);
    }
    $overrides = method($catalog, 'get', 'spell_overrides', mapping([]));
    $urls = mapping([]);
    foreach (seq(method(catalog_admin__spell_defaults(), 'items')) as [$key, $original]) {
        $entry = method($overrides, 'get', $key, $original);
        $urls[feature_links__normalized(at($original, 'name'))] = weapons__safe_weapon_url(at($entry, 'url'));
    }
    foreach (seq(method($overrides, 'values')) as $entry) {
        $urls[feature_links__normalized(at($entry, 'name'))] = weapons__safe_weapon_url(at($entry, 'url'));
    }
    $links = mapping([]);
    foreach (seq($names) as $name) {
        $key = feature_links__normalized($name);
        $base = pk_re_sub('\\s+\\((?:domain(?:,\\s*dc\\s+\\d+)?|dc\\s+\\d+)\\)$', '', $key);
        if (truth(($url = method($urls, 'get', $key, method($urls, 'get', $base, ''))))) {
            $links[$name] = $url;
        }
    }
    return $links;
}

function catalog_admin__spell_choices() {
    return dataset('catalog_admin_spell_choices');
}

function catalog_admin__render_spell_catalog($ctx, $request) {
    $params = attr($request, 'query_params');
    $overrides = method(attr(catalog_admin__record_for($ctx), 'data'), 'get', 'spell_overrides', mapping([]));
    $entries = (function() use (&$overrides) { $_out = new Bag([], 'list'); foreach (seq(method(catalog_admin__spell_defaults(), 'items')) as [$key, $spell]) { $_out[] = new Bag([$key, method($overrides, 'get', $key, $spell)], 'list'); } return $_out; })();
    [$schools, $classes] = catalog_admin__spell_choices();
    $search = sliceOf(method(method($params, 'get', 'q', ''), 'strip'), null, 100, null);
    $school = method($params, 'get', 'school', '');
    $school = (truth(op('In', $school, $schools)) ? $school : '');
    $spell_class = method($params, 'get', 'class', '');
    $spell_class = (truth(op('In', $spell_class, $classes)) ? $spell_class : '');
    $raw_level = method($params, 'get', 'level', '');
    $level = (truth(pk_re_fullmatch('[0-9]', $raw_level)) ? pk_int($raw_level) : null);
    $mythic = op('Eq', method($params, 'get', 'mythic'), '1');
    $matches = function($spell) use (&$level, &$mythic, &$school, &$search, &$spell_class) {
        if (truth(((truth($_v = op('NotIn', method($search, 'casefold'), method(at($spell, 'name'), 'casefold')))) ? $_v : ((truth($_v = $school)) ? op('NotIn', $school, at($spell, 'schools')) : $_v)))) {
            return false;
        }
        if (truth(((truth($_v = $mythic)) ? !truth(at($spell, 'mythic')) : $_v))) {
            return false;
        }
        $levels = at($spell, 'levels');
        if (truth($spell_class)) {
            return ((truth($_v = op('In', $spell_class, $levels))) ? ((truth($_v = ($level === null))) ? $_v : op('In', $level, at($levels, $spell_class))) : $_v);
        }
        return ((truth($_v = ($level === null))) ? $_v : pk_any((function() use (&$level, &$levels) { $_out = new Bag([], 'list'); foreach (seq(method($levels, 'values')) as $values) { $_out[] = op('In', $level, $values); } return $_out; })()));
    };
    $items = pk_sorted((function() use (&$entries, &$matches) { $_out = new Bag([], 'list'); foreach (seq($entries) as [$key, $spell]) { if (!truth($matches($spell))) continue; $_out[] = new Bag([$key, $spell], 'list'); } return $_out; })(), ...['key' => fn($entry) => new Bag([method(at(at($entry, 1), 'name'), 'casefold'), at($entry, 0)], 'list')]);
    $total = pk_len($items);
    $pages = pk_max(1, op('FloorDiv', op('Add', $total, 49), 50));
    $raw_page = method($params, 'get', 'page', '');
    $page = (truth(pk_re_fullmatch('[1-9][0-9]{0,5}', $raw_page)) ? pk_min(pk_int($raw_page), $pages) : 1);
    $query = pk_urlencode(mapping([['kind', 'spells'], ['q', $search], ['school', $school], ['class', $spell_class], ['level', (truth(($level === null)) ? '' : $level)], ['mythic', (truth($mythic) ? '1' : '')]]));
    return ui__render($ctx, 'spell_catalog.html', ...['title' => 'Spells', 'kind' => 'spells', 'rule_tabs' => setting('catalog_admin_RULE_TABS'), 'items' => sliceOf($items, op('Mult', op('Sub', $page, 1), 50), op('Mult', $page, 50), null), 'schools' => $schools, 'classes' => $classes, 'search' => $search, 'school' => $school, 'spell_class' => $spell_class, 'level' => $level, 'mythic' => $mythic, 'total' => $total, 'page' => $page, 'pages' => $pages, 'query' => $query, 'marker_labels' => setting('catalog_admin_SPELL_MARKERS')]);
}

function catalog_admin__monster_redirect($request, $path) {
    $query = pk_urlencode((function() use (&$request) { $_out = new Bag([], 'list'); foreach (seq(method(attr($request, 'query_params'), 'multi_items')) as [$key, $value]) { if (!truth(op('NotEq', $key, 'kind'))) continue; $_out[] = new Bag([$key, $value], 'list'); } return $_out; })());
    return pk_RedirectResponse(op('Add', $path, (truth($query) ? op('Add', '?', $query) : '')), ...['status_code' => 303]);
}

function catalog_admin__monsters_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return catalog_admin__render_monster_catalog($ctx, $request);
}

function catalog_admin__render_monster_catalog($ctx, $request) {
    return ui__render($ctx, 'monster_catalog.html', ...['title' => 'Monsters', 'detail_base' => '/administration/monsters', ...pairs(monsters__monster_catalog_context(attr($request, 'query_params')))]);
}

function catalog_admin__legacy_monster_detail($key, $request, $db = null) {
    security__administrator(security__context($request, $db));
    if (truth(!truth(pk_re_fullmatch('[a-f0-9]{64}', $key)))) {
        throw pk_HTTPException(404, 'Monster not found.');
    }
    return catalog_admin__monster_redirect($request, ('/administration/monsters/' . fmt($key, null)));
}

function catalog_admin__monster_detail($key, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $monster = method(monsters__monsters(), 'get', $key);
    if (truth(!truth($monster))) {
        throw pk_HTTPException(404, 'Monster not found.');
    }
    [$letter, $search, $page] = monsters__monster_catalog_filters(attr($request, 'query_params'));
    $entry = pk_next((function() use (&$letter, &$monster) { $_out = new Bag([], 'list'); foreach (seq(at($monster, 'rows')) as $row) { if (!truth(op('Eq', at($row, 'letter'), $letter))) continue; $_out[] = $row; } return $_out; })(), at(at($monster, 'rows'), 0));
    $back_query = pk_urlencode(mapping([['letter', $letter], ['q', $search], ['page', $page]]));
    return ui__render($ctx, 'monster_detail.html', ...['title' => at($entry, 'name'), 'entry' => $entry, 'monster' => $monster, 'back' => ('/administration/monsters?' . fmt($back_query, null))]);
}

function catalog_admin__render_class_abilities($ctx, $request) {
    $params = attr($request, 'query_params');
    [$entries, $classes] = class_abilities__class_abilities(attr(catalog_admin__record_for($ctx), 'data'));
    $search = sliceOf(method(method($params, 'get', 'q', ''), 'strip'), null, 100, null);
    $selected_class = method($params, 'get', 'class', '');
    $selected_class = (truth(op('In', $selected_class, $classes)) ? $selected_class : '');
    $raw_level = method($params, 'get', 'level', '');
    $level = (truth(pk_re_fullmatch('(?:[1-9]|1[0-9]|20)', $raw_level)) ? pk_int($raw_level) : null);
    $items = (function() use (&$entries, &$level, &$search, &$selected_class) { $_out = new Bag([], 'list'); foreach (seq($entries) as $item) { if (!truth(((truth($_v = ((truth($_v = !truth($selected_class))) ? $_v : op('Eq', at($item, 'class_id'), $selected_class)))) ? ((truth($_v = op('In', method($search, 'casefold'), method(method(' ', 'join', new Bag([at($item, 'name'), ...seq((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'gains')) as $gain) { $_out[] = at($gain, 'name'); } return $_out; })())], 'list')), 'casefold')))) ? ((truth($_v = ($level === null))) ? $_v : pk_any((function() use (&$item, &$level) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'gains')) as $gain) { $_out[] = op('Eq', at($gain, 'level'), $level); } return $_out; })())) : $_v) : $_v))) continue; $_out[] = $item; } return $_out; })();
    method($items, 'sort', ...['key' => fn($item) => new Bag([method(at($item, 'class_name'), 'casefold'), at(at(at($item, 'gains'), 0), 'level'), method(at($item, 'name'), 'casefold')], 'list')]);
    $total = pk_len($items);
    $pages = pk_max(1, op('FloorDiv', op('Add', $total, 49), 50));
    $raw_page = method($params, 'get', 'page', '');
    $page = (truth(pk_re_fullmatch('[1-9][0-9]{0,5}', $raw_page)) ? pk_min(pk_int($raw_page), $pages) : 1);
    $query = pk_urlencode(mapping([['kind', 'class-abilities'], ['q', $search], ['class', $selected_class], ['level', (truth(($level === null)) ? '' : $level)]]));
    return ui__render($ctx, 'class_ability_catalog.html', ...['title' => 'Class Abilities', 'kind' => 'class-abilities', 'rule_tabs' => setting('catalog_admin_RULE_TABS'), 'items' => sliceOf($items, op('Mult', op('Sub', $page, 1), 50), op('Mult', $page, 50), null), 'total' => $total, 'classes' => pk_sorted(method($classes, 'items'), ...['key' => fn($item) => method(at(at($item, 1), 'name'), 'casefold')]), 'search' => $search, 'selected_class' => $selected_class, 'level' => $level, 'page' => $page, 'pages' => $pages, 'query' => $query, 'selected_profile' => method($classes, 'get', $selected_class)]);
}

function catalog_admin__spell_editor($ctx, $record, $key, $form = null, $errors = UNSET_ARG) {
    if ($errors === UNSET_ARG) $errors = new Bag([], 'list');
    $spell = method(catalog_admin__spell_defaults(), 'get', $key);
    if (truth(($spell === null))) {
        throw pk_HTTPException(404, 'Spell not found.');
    }
    $spell = method(method(attr($record, 'data'), 'get', 'spell_overrides', mapping([])), 'get', $key, $spell);
    [$schools, $classes] = catalog_admin__spell_choices();
    $values = mapping([$spell, ['class_levels', (function() use (&$spell) { $_out = new Bag([], 'map'); foreach (seq(method(at($spell, 'levels'), 'items')) as [$name, $levels]) { $_out[$name] = method(', ', 'join', pk_map('str', $levels)); } return $_out; })()]]);
    if (truth(($form !== null))) {
        method($values, 'update', ...['name' => method($form, 'get', 'name', ''), 'url' => method($form, 'get', 'url', ''), 'source' => method($form, 'get', 'source', method($values, 'get', 'source', '')), 'schools' => method($form, 'getlist', 'schools'), 'markers' => method($form, 'getlist', 'markers'), 'mythic' => op('Eq', method($form, 'get', 'mythic'), 'on'), 'pfs_marked' => op('Eq', method($form, 'get', 'pfs_marked'), 'on'), 'class_levels' => (function() use (&$classes, &$form) { $_out = new Bag([], 'map'); foreach (seq($classes) as $name) { $_out[$name] = method($form, 'get', ('level.' . fmt($name, null)), ''); } return $_out; })()]);
    }
    $response = ui__render($ctx, 'spell_edit.html', ...['title' => 'Edit spell', 'kind' => 'spells', 'rule_tabs' => setting('catalog_admin_RULE_TABS'), 'key' => $key, 'spell' => $values, 'schools' => $schools, 'classes' => $classes, 'marker_labels' => setting('catalog_admin_SPELL_MARKERS'), 'version' => attr($record, 'version'), 'errors' => $errors]);
    if (truth($errors)) {
        $response->status_code = 422;
    }
    return $response;
}

function catalog_admin__parse_spell($form) {
    [$schools, $classes] = catalog_admin__spell_choices();
    $selected_schools = pk_set(method($form, 'getlist', 'schools'));
    if (truth(((truth($_v = !truth($selected_schools))) ? $_v : method($selected_schools, 'difference', $schools)))) {
        throw pk_HTTPException(422, 'Select at least one spell school from the list.');
    }
    $markers = pk_set(method($form, 'getlist', 'markers'));
    if (truth(method($markers, 'difference', setting('catalog_admin_SPELL_MARKERS')))) {
        throw pk_HTTPException(422, 'Choose source markers from the list.');
    }
    $url = security__field($form, 'url', 1000);
    if (truth(!truth(weapons__safe_weapon_url($url)))) {
        throw pk_HTTPException(422, 'Enter a valid HTTP or HTTPS spell reference URL.');
    }
    $levels = mapping([]);
    foreach (seq($classes) as $name) {
        $raw = security__field($form, ('level.' . fmt($name, null)), 40, ...['required' => false]);
        if (truth($raw)) {
            if (truth(!truth(pk_re_fullmatch('[0-9](?:\\s*,\\s*[0-9])*', $raw)))) {
                throw pk_HTTPException(422, ('Enter levels 0 through 9 for ' . fmt($name, null) . ', separated by commas.'));
            }
            $levels[$name] = pk_sorted((function() use (&$raw) { $_out = new Bag([], 'set'); foreach (seq(method($raw, 'split', ',')) as $value) { $_out[] = pk_int($value); } return $_out; })());
        }
    }
    $mythic = op('Eq', method($form, 'get', 'mythic'), 'on');
    return mapping([['name', security__field($form, 'name')], ['url', $url], ['schools', pk_sorted($selected_schools)], ['source', security__field($form, 'source', 2000, ...['required' => false])], ['levels', $levels], ['mythic', $mythic], ['pfs_marked', op('Eq', method($form, 'get', 'pfs_marked'), 'on')], ['markers', pk_sorted(op('BitOr', $markers, (truth($mythic) ? new Bag(['Y'], 'set') : pk_set())))]]);
}

function catalog_admin__magic_items_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $params = attr($request, 'query_params');
    $search = sliceOf(method(method($params, 'get', 'q', ''), 'strip'), null, 100, null);
    $catalog = catalog_admin__magic_items();
    $groups = pk_sorted((function() use (&$catalog) { $_out = new Bag([], 'set'); foreach (seq($catalog) as $item) { $_out[] = at($item, 'group'); } return $_out; })());
    $group = method($params, 'get', 'group', '');
    if (truth(op('NotIn', $group, $groups))) {
        $group = '';
    }
    $group_items = (function() use (&$catalog, &$group) { $_out = new Bag([], 'list'); foreach (seq($catalog) as $item) { if (!truth(((truth($_v = !truth($group))) ? $_v : op('Eq', at($item, 'group'), $group)))) continue; $_out[] = $item; } return $_out; })();
    $categories = pk_sorted((function() use (&$group_items) { $_out = new Bag([], 'set'); foreach (seq($group_items) as $item) { foreach (seq(at($item, 'categories')) as $category) { $_out[] = $category; } } return $_out; })());
    $category = method($params, 'get', 'category', '');
    if (truth(op('NotIn', $category, $categories))) {
        $category = '';
    }
    $items = (function() use (&$category, &$group_items, &$search) { $_out = new Bag([], 'list'); foreach (seq($group_items) as $item) { if (!truth(((truth($_v = op('In', method($search, 'casefold'), method(at($item, 'name'), 'casefold')))) ? ((truth($_v = !truth($category))) ? $_v : op('In', $category, at($item, 'categories'))) : $_v))) continue; $_out[] = $item; } return $_out; })();
    $total = pk_len($items);
    $pages = pk_max(1, op('FloorDiv', op('Add', $total, 99), 100));
    $raw_page = method($params, 'get', 'page', '');
    $page = (truth(pk_re_fullmatch('[1-9][0-9]{0,5}', $raw_page)) ? pk_min(pk_int($raw_page), $pages) : 1);
    $query = pk_urlencode(mapping([['q', $search], ['group', $group], ['category', $category]]));
    return ui__render($ctx, 'magic_items.html', ...['title' => 'Magic Items', 'items' => sliceOf($items, op('Mult', op('Sub', $page, 1), 100), op('Mult', $page, 100), null), 'groups' => $groups, 'group' => $group, 'categories' => $categories, 'category' => $category, 'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages, 'query' => $query]);
}

function catalog_admin__render_catalog($ctx, $request, $kind) {
    catalog_admin__kind_check($kind);
    $record = catalog_admin__record_for($ctx);
    $search = sliceOf(method(method(attr($request, 'query_params'), 'get', 'q', ''), 'strip'), null, 100, null);
    $entries = (truth(op('Eq', $kind, 'classes')) ? (function() use (&$record) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_CLASSES')) as $key) { $_out[$key] = class_catalog__class_profile(attr($record, 'data'), $key); } return $_out; })() : method(attr($record, 'data'), 'get', $kind, mapping([])));
    if (truth(op('Eq', $kind, 'equipment'))) {
        $entries = equipment_index__equipment_entries(attr($record, 'data'));
    }
    $items = (function() use (&$entries, &$search) { $_out = new Bag([], 'list'); foreach (seq(method($entries, 'items')) as [$key, $item]) { if (!truth(op('In', method($search, 'casefold'), method(method($item, 'get', 'name', $key), 'casefold')))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
    $group = (truth(op('In', $kind, new Bag(['weapons', 'equipment'], 'set'))) ? method(attr($request, 'query_params'), 'get', 'group', '') : '');
    $category = (truth(op('Eq', $kind, 'weapons')) ? method(attr($request, 'query_params'), 'get', 'category', '') : '');
    if (truth(((truth($_v = op('Eq', $kind, 'weapons'))) ? op('In', $group, setting('weapons_WEAPON_GROUPS')) : $_v))) {
        $items = (function() use (&$group, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('In', $group, method($item, 'get', 'proficiencies', new Bag([method($item, 'get', 'group')], 'list'))))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
    }
    $feat_category = (truth(op('Eq', $kind, 'feats')) ? method(attr($request, 'query_params'), 'get', 'feat_category', '') : '');
    if (truth(op('In', $feat_category, setting('feats_FEAT_CATEGORIES')))) {
        $items = (function() use (&$feat_category, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('In', $feat_category, method($item, 'get', 'categories', new Bag([], 'list'))))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
    }
    if (truth(op('In', $category, setting('weapons_WEAPON_CATEGORIES')))) {
        $items = (function() use (&$category, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('Eq', method($item, 'get', 'category'), $category))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
    }
    $equipment_group = (truth(op('Eq', $kind, 'equipment')) ? method(attr($request, 'query_params'), 'get', 'equipment_group', '') : '');
    $equipment_category = (truth(op('Eq', $kind, 'equipment')) ? method(attr($request, 'query_params'), 'get', 'equipment_category', '') : '');
    $equipment_categories = new Bag([], 'list');
    $equipment_counts = mapping([]);
    $equipment_status = '';
    if (truth(op('Eq', $kind, 'equipment'))) {
        $equipment_counts = (function() use (&$entries) { $_out = new Bag([], 'map'); foreach (seq(setting('equipment_index_GROUPS')) as $label) { $_out[$label] = pk_sum((function() use (&$entries, &$label) { $_out = new Bag([], 'list'); foreach (seq(method($entries, 'values')) as $item) { $_out[] = op('Eq', at($item, 'group'), $label); } return $_out; })()); } return $_out; })();
        $equipment_status = method(attr($request, 'query_params'), 'get', 'equipment_status', '');
        if (truth(op('In', $equipment_status, new Bag(['available', 'archived'], 'set')))) {
            $items = (function() use (&$equipment_status, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('Eq', method($item, 'get', 'enabled', true), op('Eq', $equipment_status, 'available')))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
        } else {
            $equipment_status = '';
        }
        if (truth(op('NotIn', $equipment_group, setting('equipment_index_GROUPS')))) {
            $matching_groups = (function() use (&$entries, &$equipment_category) { $_out = new Bag([], 'set'); foreach (seq(method($entries, 'values')) as $item) { if (!truth(((truth($_v = $equipment_category)) ? op('In', $equipment_category, at($item, 'categories')) : $_v))) continue; $_out[] = at($item, 'group'); } return $_out; })();
            $equipment_group = (truth(op('Eq', pk_len($matching_groups), 1)) ? pk_next(pk_iter($matching_groups)) : at(setting('equipment_index_GROUPS'), 0));
        }
        $items = (function() use (&$equipment_group, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('Eq', at($item, 'group'), $equipment_group))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
        if (truth(((truth($_v = op('Eq', $equipment_group, 'Weapons'))) ? op('In', $group, setting('weapons_WEAPON_GROUPS')) : $_v))) {
            $items = (function() use (&$group, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('In', $group, method($item, 'get', 'proficiencies', new Bag([], 'list'))))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
        }
        $equipment_categories = equipment_index__equipment_categories($entries, $equipment_group);
        if (truth(op('In', $equipment_category, $equipment_categories))) {
            $items = (function() use (&$equipment_category, &$items) { $_out = new Bag([], 'list'); foreach (seq($items) as [$key, $item]) { if (!truth(op('In', $equipment_category, at($item, 'categories')))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
        }
    }
    method($items, 'sort', ...['key' => fn($pair) => method(method(at($pair, 1), 'get', 'name', at($pair, 0)), 'casefold')]);
    $total = pk_len($items);
    $pages = (truth(op('In', $kind, new Bag(['feats', 'equipment'], 'set'))) ? pk_max(1, op('FloorDiv', op('Add', $total, 99), 100)) : 1);
    $raw_page = method(attr($request, 'query_params'), 'get', 'page', '1');
    $page = (truth(pk_re_fullmatch('[1-9][0-9]{0,5}', $raw_page)) ? pk_min(pk_int($raw_page), $pages) : 1);
    if (truth(op('In', $kind, new Bag(['feats', 'equipment'], 'set')))) {
        $items = sliceOf($items, op('Mult', op('Sub', $page, 1), 100), op('Mult', $page, 100), null);
    }
    $title = (truth(op('In', $kind, new Bag(['equipment', 'deities'], 'set'))) ? at(setting('catalog_admin_KINDS'), $kind) : 'Rules catalog');
    return ui__render($ctx, 'catalog.html', ...['title' => $title, 'kinds' => setting('catalog_admin_KINDS'), 'kind' => $kind, 'items' => $items, 'search' => $search, 'total' => $total, 'page' => $page, 'pages' => $pages, 'version' => attr($record, 'version'), 'weapon_url' => 'weapons__safe_weapon_url', 'weapon_groups' => setting('weapons_WEAPON_GROUPS'), 'weapon_categories' => setting('weapons_WEAPON_CATEGORIES'), 'group_filter' => $group, 'category_filter' => $category, 'feat_category' => $feat_category, 'feat_categories' => setting('feats_FEAT_CATEGORIES'), 'equipment_groups' => setting('equipment_index_GROUPS'), 'equipment_group' => $equipment_group, 'equipment_category' => $equipment_category, 'equipment_categories' => $equipment_categories, 'equipment_counts' => $equipment_counts, 'equipment_status' => $equipment_status, 'weapon_items' => method(attr($record, 'data'), 'get', 'weapons', mapping([])), 'rule_tabs' => setting('catalog_admin_RULE_TABS')]);
}

function catalog_admin__new_entry($kind, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    catalog_admin__kind_check($kind);
    if (truth(op('Eq', $kind, 'classes'))) {
        throw pk_HTTPException(404, 'Select a character class to edit.');
    }
    $item = mapping([['enabled', true], ['ability', 'str'], ['kind', 'weapon']]);
    if (truth(op('Eq', $kind, 'equipment'))) {
        $group = method(attr($request, 'query_params'), 'get', 'equipment_group', 'Miscellaneous');
        $item['group'] = (truth(op('In', $group, new Bag(['Special Materials', 'Miscellaneous'], 'set'))) ? $group : 'Miscellaneous');
    }
    return catalog_admin__editor($ctx, catalog_admin__record_for($ctx), $kind, '', $item, ...['new' => true]);
}

function catalog_admin__edit_entry($kind, $key, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    if (truth(op('Eq', $kind, 'spells'))) {
        return catalog_admin__spell_editor($ctx, catalog_admin__record_for($ctx), $key);
    }
    catalog_admin__kind_check($kind);
    $record = catalog_admin__record_for($ctx);
    if (truth(op('Eq', $kind, 'classes'))) {
        if (truth(op('NotIn', $key, setting('pf1_data_CLASSES')))) {
            throw pk_HTTPException(404, 'Character class not found.');
        }
        return class_editor__editor($ctx, $record, $key, ...['feature_level' => method(attr($request, 'query_params'), 'get', 'feature_level')]);
    }
    if (truth(op('Eq', $kind, 'equipment'))) {
        $item = method(equipment_index__equipment_entries(attr($record, 'data')), 'get', $key);
        if (truth(($item === null))) {
            throw pk_HTTPException(404, 'Equipment entry not found.');
        }
        if (truth(method($item, 'get', 'editor_kind'))) {
            return ui__redirect($ctx, ('/administration/catalog/' . fmt(at($item, 'editor_kind'), null) . '/' . fmt(at($item, 'editor_key'), null)));
        }
        return catalog_admin__editor($ctx, $record, $kind, $key, mapping([['enabled', true], $item]));
    }
    if (truth(op('NotIn', $key, at(attr($record, 'data'), $kind)))) {
        throw pk_HTTPException(404, 'Catalog entry not found.');
    }
    return catalog_admin__editor($ctx, $record, $kind, $key, at(at(attr($record, 'data'), $kind), $key));
}

function catalog_admin__parse_entry($form, $kind, $key, $catalog) {
    $item = mapping([['enabled', op('Eq', method($form, 'get', 'enabled'), 'on')]]);
    $existing = (truth(op('Eq', $kind, 'equipment')) ? method(equipment_index__equipment_entries($catalog), 'get', $key, mapping([])) : method(method($catalog, 'get', $kind, mapping([])), 'get', $key, mapping([])));
    $item['source'] = security__field(mapping([['source', method($form, 'get', 'source', method($existing, 'get', 'source', ''))]]), 'source', 2000, ...['required' => false]);
    $item['name'] = (truth(op('Eq', $kind, 'feats')) ? $key : security__field($form, 'name', 100));
    if (truth(op('Eq', $kind, 'equipment'))) {
        method($item, 'update', ...['group' => security__field($form, 'group', 30), 'url' => security__field($form, 'url', 1000, ...['required' => false]), 'cost_text' => security__field($form, 'cost_text', 1000, ...['required' => false]), 'weight_text' => security__field($form, 'weight_text', 120, ...['required' => false]), 'details' => security__field($form, 'details', 3000, ...['required' => false])]);
        $categories = security__field($form, 'equipment_categories', 1000, ...['required' => false]);
        $item['categories'] = pk_list(pk_dict_fromkeys((function() use (&$categories) { $_out = new Bag([], 'list'); foreach (seq(method($categories, 'splitlines')) as $line) { if (!truth(method($line, 'strip'))) continue; $_out[] = method($line, 'strip'); } return $_out; })()));
        if (truth(op('NotIn', at($item, 'group'), setting('equipment_index_GROUPS')))) {
            throw pk_HTTPException(422, 'Choose an equipment group.');
        }
        if (truth(((truth($_v = at($item, 'url'))) ? !truth(weapons__safe_weapon_url(at($item, 'url'))) : $_v))) {
            throw pk_HTTPException(422, 'Use a safe HTTP or HTTPS reference link.');
        }
        return $item;
    }
    $number = function($name, $low = UNSET_ARG, $high = 100, $decimal = false) use (&$form) {
    if ($low === UNSET_ARG) $low = -(100);
        $raw = ((truth($_v = method(pk_str(method($form, 'get', $name, '0')), 'strip'))) ? $_v : '0');
        if (truth($decimal)) {
            try {
                $value = pk_Decimal($raw);
                if (truth(((truth($_v = !truth(method($value, 'is_finite')))) ? $_v : ((truth($_v = !truth(op('LtE', $low, $value) && op('LtE', $value, $high)))) ? $_v : op('Lt', attr(method($value, 'as_tuple'), 'exponent'), -(2)))))) {
                    throw new ValueError();
                }
                return pk_float($value);
            } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
                throw pk_HTTPException(422, (fmt($name, null) . ': enter a number from ' . fmt($low, null) . ' to ' . fmt($high, null) . ', with at most two decimal places.'));
            }
        }
        return security__integer(mapping([[$name, $raw]]), $name, $low, $high);
    };
    if (truth(op('In', $kind, new Bag(['feats', 'skills'], 'set')))) {
        $existing = method(at($catalog, $kind), 'get', $key, mapping([]));
        $item['url'] = security__field(mapping([['url', method($form, 'get', 'url', method($existing, 'get', 'url', ''))]]), 'url', 1000, ...['required' => false]);
        if (truth(((truth($_v = at($item, 'url'))) ? !truth(weapons__safe_weapon_url(at($item, 'url'))) : $_v))) {
            throw pk_HTTPException(422, 'Reference link must be a safe HTTP or HTTPS URL.');
        }
    }
    if (truth(op('Eq', $kind, 'feats'))) {
        method($item, 'update', ...['hint' => security__field($form, 'hint', 1000, ...['required' => false]), 'combat' => op('Eq', method($form, 'get', 'combat'), 'on'), 'monk' => op('Eq', method($form, 'get', 'monk'), 'on'), 'repeatable' => op('Eq', method($form, 'get', 'repeatable'), 'on'), 'finesse' => op('Eq', method($form, 'get', 'finesse'), 'on'), 'pfs_marked' => op('Eq', method($form, 'get', 'pfs_marked'), 'on'), 'prerequisite_notes' => security__field($form, 'prerequisite_notes', 2000, ...['required' => false]), 'mastery' => security__field($form, 'mastery', 20, ...['required' => false])]);
        $categories = pk_set(method($form, 'getlist', 'categories'));
        if (truth(op('Sub', $categories, pk_set(setting('feats_FEAT_CATEGORIES'))))) {
            throw pk_HTTPException(422, 'Choose categories from the feat category list.');
        }
        if (truth(op('In', 'categories_present', $form))) {
            $item['categories'] = (function() use (&$categories) { $_out = new Bag([], 'list'); foreach (seq(setting('feats_FEAT_CATEGORIES')) as $label) { if (!truth(op('In', $label, $categories))) continue; $_out[] = $label; } return $_out; })();
        } else {
            if (truth(op('In', 'categories', method(at($catalog, $kind), 'get', $key, mapping([]))))) {
                $item['categories'] = at(at(at($catalog, $kind), $key), 'categories');
            }
        }
        if (truth(op('NotIn', at($item, 'mastery'), new Bag(['', 'armor', 'shield', 'weapon'], 'set')))) {
            throw pk_HTTPException(422, 'Choose a valid mastery category.');
        }
        $choice = pk_str(method($form, 'get', 'choice', ''));
        if (truth(op('NotIn', $choice, new Bag(['', 'skill', 'weapon'], 'set')))) {
            throw pk_HTTPException(422, 'Choose a valid selection type.');
        }
        $item['choice'] = $choice;
        $item['bab'] = $number('bab', 0, 40);
        foreach (seq(setting('pf1_data_ABILITIES')) as $ability) {
            $item[$ability] = $number($ability, 0, 40);
        }
        $requires = pk_str(method($form, 'get', 'requires', ''));
        if (truth(((truth($_v = $requires)) ? ((truth($_v = op('NotIn', $requires, at($catalog, 'feats')))) ? $_v : op('Eq', $requires, $key)) : $_v))) {
            throw pk_HTTPException(422, 'Choose another existing prerequisite feat.');
        }
        $visited = new Bag([$key], 'set');
        $dependency = $requires;
        while (truth($dependency)) {
            if (truth(op('In', $dependency, $visited))) {
                throw pk_HTTPException(422, 'Feat prerequisites cannot form a cycle.');
            }
            method($visited, 'add', $dependency);
            $dependency = method(method(at($catalog, 'feats'), 'get', $dependency, mapping([])), 'get', 'requires', '');
        }
        $item['requires'] = $requires;
        $item['effects'] = (function() use (&$catalog, &$number) { $_out = new Bag([], 'map'); foreach (seq(new Bag([...seq(setting('rule_catalog_EFFECTS')), ...seq((function() use (&$catalog) { $_out = new Bag([], 'list'); foreach (seq(at($catalog, 'skills')) as $skill) { $_out[] = op('Add', 'skill:', $skill); } return $_out; })())], 'list')) as $target) { $_out[$target] = $number(op('Add', 'effect.', $target)); } return $_out; })();
        $item['effects'] = (function() use (&$item) { $_out = new Bag([], 'map'); foreach (seq(method(at($item, 'effects'), 'items')) as [$key, $value]) { if (!truth($value)) continue; $_out[$key] = $value; } return $_out; })();
        if (truth(((truth($_v = method(at($item, 'effects'), 'get', 'selected_skill'))) ? op('NotEq', $choice, 'skill') : $_v))) {
            throw pk_HTTPException(422, 'A selected-skill bonus requires a skill selection.');
        }
        if (truth(((truth($_v = method(at($item, 'effects'), 'get', 'selected_weapon'))) ? op('NotEq', $choice, 'weapon') : $_v))) {
            throw pk_HTTPException(422, 'A selected-weapon bonus requires a weapon selection.');
        }
        if (truth(((truth($_v = at($item, 'repeatable'))) ? !truth($choice) : $_v))) {
            throw pk_HTTPException(422, 'Repeatable feats require a skill or weapon choice; copies with the same choice do not stack.');
        }
    } else {
        if (truth(op('Eq', $kind, 'skills'))) {
            $ability = pk_str(method($form, 'get', 'ability', ''));
            if (truth(op('NotIn', $ability, setting('pf1_data_ABILITIES')))) {
                throw pk_HTTPException(422, 'Choose a valid skill ability.');
            }
            $classes = method($form, 'getlist', 'classes');
            if (truth(op('Sub', pk_set($classes), pk_set(setting('pf1_data_CLASSES'))))) {
                throw pk_HTTPException(422, 'Choose valid classes.');
            }
            method($item, 'update', ...['ability' => $ability, 'classes' => pk_sorted(pk_set($classes)), 'armor' => op('Eq', method($form, 'get', 'armor'), 'on'), 'trained' => op('Eq', method($form, 'get', 'trained'), 'on'), 'bonus' => $number('bonus')]);
        } else {
            if (truth(op('Eq', $kind, 'deities'))) {
                $existing = method(method($catalog, 'get', 'deities', mapping([])), 'get', $key, mapping([]));
                $item['url'] = security__field($form, 'url', 1000);
                if (truth(!truth(weapons__safe_weapon_url(at($item, 'url'))))) {
                    throw pk_HTTPException(422, 'Description link must be an HTTP or HTTPS URL without credentials or spaces.');
                }
                $item['aliases'] = pk_list(method($existing, 'get', 'aliases', new Bag([], 'list')));
                if (truth(((truth($_v = $existing)) ? op('NotEq', at($existing, 'name'), at($item, 'name')) : $_v))) {
                    $item['aliases'] = pk_list(pk_dict_fromkeys(new Bag([...seq(at($item, 'aliases')), at($existing, 'name')], 'list')));
                }
                $item['sections'] = method($existing, 'get', 'sections', new Bag([], 'list'));
                $item['regions'] = method($existing, 'get', 'regions', new Bag([], 'list'));
                foreach (seq(method(method($catalog, 'get', 'deities', mapping([])), 'items')) as [$other, $entry]) {
                    if (truth(((truth($_v = op('NotEq', $other, $key))) ? op('In', method(at($item, 'name'), 'casefold'), (function() use (&$entry) { $_out = new Bag([], 'set'); foreach (seq(new Bag([at($entry, 'name'), ...seq(method($entry, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) { $_out[] = method($name, 'casefold'); } return $_out; })()) : $_v))) {
                        throw pk_HTTPException(422, 'A deity with that name or alias already exists.');
                    }
                }
            } else {
                if (truth(op('Eq', $kind, 'armor'))) {
                    $category = pk_str(method($form, 'get', 'category', ''));
                    if (truth(op('NotIn', $category, setting('armor_ARMOR_CATEGORIES')))) {
                        throw pk_HTTPException(422, 'Choose an armor category.');
                    }
                    method($item, 'update', ...['category' => $category, 'kind' => (truth(op('Eq', $category, 'shield')) ? 'shield' : (truth(op('Eq', $category, 'extra')) ? 'gear' : 'armor')), 'cost' => (truth(!truth(method(pk_str(method($form, 'get', 'cost', '')), 'strip'))) ? null : $number('cost', 0, 100000000)), 'weight' => (truth(!truth(method(pk_str(method($form, 'get', 'weight', '')), 'strip'))) ? null : $number('weight', 0, 100000, true)), 'armor' => $number('armor', 0, 100), 'shield' => $number('shield', 0, 100), 'max_dex' => $number('max_dex', 0, 100), 'acp' => $number('acp', -(100), 0)]);
                    foreach (seq(new Bag(['spell_failure', 'speed_30', 'speed_20'], 'list')) as $name) {
                        $item[$name] = (truth(method(pk_str(method($form, 'get', $name, '')), 'strip')) ? $number($name, 0, 100) : null);
                    }
                    foreach (seq(new Bag(['url', 'cost_text', 'weight_text', 'bonus_text', 'max_dex_text', 'acp_text', 'spell_failure_text', 'speed_30_text', 'speed_20_text', 'source', 'notes'], 'list')) as $name) {
                        $item[$name] = (truth(((truth($_v = op('Eq', $name, 'source'))) ? op('NotIn', $name, $form) : $_v)) ? method($existing, 'get', 'source', '') : security__field($form, $name, (truth(op('Eq', $name, 'notes')) ? 3000 : (truth(op('Eq', $name, 'source')) ? 2000 : (truth(op('Eq', $name, 'url')) ? 1000 : 300))), ...['required' => false]));
                    }
                    if (truth(((truth($_v = at($item, 'url'))) ? !truth(weapons__safe_weapon_url(at($item, 'url'))) : $_v))) {
                        throw pk_HTTPException(422, 'Armor link must be a safe HTTP or HTTPS URL.');
                    }
                    $aliases = security__field($form, 'aliases', 2000, ...['required' => false]);
                    $item['aliases'] = pk_list(pk_dict_fromkeys((function() use (&$aliases) { $_out = new Bag([], 'list'); foreach (seq(method($aliases, 'splitlines')) as $name) { if (!truth(method($name, 'strip'))) continue; $_out[] = method($name, 'strip'); } return $_out; })()));
                    if (truth(((truth($_v = op('Gt', pk_len(at($item, 'aliases')), 20))) ? $_v : pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'aliases')) as $name) { $_out[] = op('Gt', pk_len($name), 100); } return $_out; })())))) {
                        throw pk_HTTPException(422, 'Use up to 20 aliases of 100 characters each.');
                    }
                    $old = method(method($catalog, 'get', 'armor', mapping([])), 'get', $key, mapping([]));
                    if (truth(((truth($_v = $old)) ? op('NotEq', at($old, 'name'), at($item, 'name')) : $_v))) {
                        $item['aliases'] = pk_list(pk_dict_fromkeys(new Bag([...seq(at($item, 'aliases')), at($old, 'name')], 'list')));
                    }
                } else {
                    $existing = method(at($catalog, 'weapons'), 'get', $key, mapping([]));
                    $category = pk_str(method($form, 'get', 'category', method($existing, 'get', 'category', (truth(op('Eq', method($form, 'get', 'ranged'), 'on')) ? 'ranged' : 'one-handed'))));
                    $group = security__field($form, 'group', 100);
                    if (truth(((truth($_v = op('NotIn', $category, setting('weapons_WEAPON_CATEGORIES')))) ? $_v : op('NotIn', $group, setting('weapons_WEAPON_GROUPS'))))) {
                        throw pk_HTTPException(422, 'Choose a weapon proficiency and category from the lists.');
                    }
                    method($item, 'update', ...['kind' => (truth(op('In', $category, setting('weapons_WEAPON_GEAR_CATEGORIES'))) ? 'gear' : 'weapon'), 'category' => $category, 'group' => $group, 'proficiencies' => (truth(op('Eq', $group, method($existing, 'get', 'group'))) ? method($existing, 'get', 'proficiencies', new Bag([$group], 'list')) : new Bag([$group], 'list')), 'cost' => (truth(((truth($_v = op('In', 'cost', $form))) ? !truth(method(pk_str(at($form, 'cost')), 'strip')) : $_v)) ? null : $number('cost', 0, 100000000)), 'weight' => (truth(((truth($_v = op('In', 'weight', $form))) ? !truth(method(pk_str(at($form, 'weight')), 'strip')) : $_v)) ? null : $number('weight', 0, 100000, true)), 'damage' => security__field($form, 'damage', 120, ...['required' => false]), 'small_damage' => security__field($form, 'small_damage', 120, ...['required' => false])]);
                    foreach (seq(method(mapping([['critical', 120], ['range', 120], ['damage_type', 120], ['special', 1000], ['source', 300], ['cost_text', 120], ['weight_text', 120], ['notes', 3000], ['url', 1000]]), 'items')) as [$name, $maximum]) {
                        $item[$name] = (truth(op('In', $name, $form)) ? security__field($form, $name, (truth(op('Eq', $name, 'source')) ? 2000 : $maximum), ...['required' => false]) : method($existing, 'get', $name, ''));
                    }
                    if (truth(((truth($_v = at($item, 'url'))) ? !truth(weapons__safe_weapon_url(at($item, 'url'))) : $_v))) {
                        throw pk_HTTPException(422, 'Weapon link must be an HTTP or HTTPS URL without credentials or spaces.');
                    }
                    $aliases = (truth(op('In', 'aliases', $form)) ? security__field($form, 'aliases', 2000, ...['required' => false]) : method('
', 'join', method($existing, 'get', 'aliases', new Bag([], 'list'))));
                    $item['aliases'] = pk_list(pk_dict_fromkeys((function() use (&$aliases) { $_out = new Bag([], 'list'); foreach (seq(method($aliases, 'splitlines')) as $name) { if (!truth(method($name, 'strip'))) continue; $_out[] = method($name, 'strip'); } return $_out; })()));
                    if (truth(((truth($_v = op('Gt', pk_len(at($item, 'aliases')), 20))) ? $_v : pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'aliases')) as $name) { $_out[] = op('Gt', pk_len($name), 100); } return $_out; })())))) {
                        throw pk_HTTPException(422, 'Use up to 20 aliases of 100 characters each.');
                    }
                    if (truth(((truth($_v = $existing)) ? op('NotEq', at($existing, 'name'), at($item, 'name')) : $_v))) {
                        $item['aliases'] = pk_list(pk_dict_fromkeys(new Bag([...seq(at($item, 'aliases')), at($existing, 'name')], 'list')));
                    }
                    foreach (seq(new Bag(['ranged', 'bow', 'two_handed', 'finesse', 'thrown', 'add_strength'], 'list')) as $flag) {
                        $item[$flag] = op('Eq', method($form, 'get', $flag), 'on');
                    }
                    $rating = method(pk_str(method($form, 'get', 'strength_rating', (truth((method($existing, 'get', 'strength_rating') !== null)) ? method($existing, 'get', 'strength_rating') : ''))), 'strip');
                    $item['strength_rating'] = (truth($rating) ? $number('strength_rating', 0, 20) : null);
                    if (truth(((truth($_v = (at($item, 'strength_rating') !== null))) ? op('NotIn', 'strength_rating', $form) : $_v))) {
                        $item['strength_rating'] = method($existing, 'get', 'strength_rating');
                    }
                    if (truth(((truth($_v = at($item, 'bow'))) ? !truth(at($item, 'ranged')) : $_v))) {
                        throw pk_HTTPException(422, 'A bow must be a ranged weapon.');
                    }
                    if (truth(((truth($_v = (at($item, 'strength_rating') !== null))) ? !truth(at($item, 'bow')) : $_v))) {
                        throw pk_HTTPException(422, 'A composite Strength rating requires a bow.');
                    }
                    foreach (seq(new Bag(['detail_proficiency', 'weapon_groups', 'detail_stats'], 'list')) as $name) {
                        if (truth(op('In', $name, $existing))) {
                            $item[$name] = at($existing, $name);
                        }
                    }
                    if (truth(((truth($_v = op('Eq', at($item, 'kind'), 'gear'))) ? pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['ranged', 'bow', 'two_handed', 'thrown', 'add_strength'], 'list')) as $flag) { $_out[] = at($item, $flag); } return $_out; })()) : $_v))) {
                        throw pk_HTTPException(422, 'Weapon accessories are carried as equipment and cannot be equipped as attacks.');
                    }
                }
            }
        }
    }
    return $item;
}

function catalog_admin__save_entry($kind, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    if (truth(op('NotEq', $kind, 'spells'))) {
        catalog_admin__kind_check($kind);
    }
    $form = security__read_form($ctx, ...['max_fields' => (truth(op('Eq', $kind, 'classes')) ? 500 : 200)]);
    $record = catalog_admin__record_for($ctx, true);
    if (truth(op('NotEq', security__integer($form, 'version', 1, op('Sub', op('Pow', 2, 31), 1)), attr($record, 'version')))) {
        throw pk_HTTPException(409, 'The catalog changed in another window. Reload before saving.');
    }
    $new = op('Eq', method($form, 'get', 'new'), '1');
    $key = security__field($form, 'key', (truth(op('In', $kind, new Bag(['feats', 'equipment', 'spells'], 'set'))) ? 100 : 60));
    if (truth(op('Eq', $kind, 'spells'))) {
        $original = method(catalog_admin__spell_defaults(), 'get', $key);
        if (truth(($original === null))) {
            throw pk_HTTPException(404, 'Spell not found.');
        }
        try {
            $spell = catalog_admin__parse_spell($form);
            if (truth(op('NotIn', 'source', $form))) {
                $spell['source'] = method(method(method(attr($record, 'data'), 'get', 'spell_overrides', mapping([])), 'get', $key, $original), 'get', 'source', '');
            }
        } catch (HttpFailure $error) {
            return catalog_admin__spell_editor($ctx, $record, $key, $form, new Bag([attr($error, 'detail')], 'list'));
        }
        $overrides = pk_dict(method(attr($record, 'data'), 'get', 'spell_overrides', mapping([])));
        if (truth(op('Eq', $spell, $original))) {
            method($overrides, 'pop', $key, null);
        } else {
            $overrides[$key] = $spell;
        }
        $record->data = mapping([attr($record, 'data'), ['spell_overrides', $overrides]]);
        [$record->updated_at, $record->updated_by] = new Bag([pk_utcnow(), attr(attr($ctx, 'user'), 'id')], 'list');
        security__audit($db, attr($ctx, 'user'), 'catalog.updated', ('Updated spell: ' . fmt(at($original, 'name'), null) . '.'));
        return ui__redirect($ctx, '/administration/catalog?kind=spells', 'Spell saved.');
    }
    if (truth(op('Eq', $kind, 'classes'))) {
        if (truth(((truth($_v = $new)) ? $_v : op('NotIn', $key, setting('pf1_data_CLASSES'))))) {
            throw pk_HTTPException(404, 'Character class not found.');
        }
        try {
            [$item, $skills] = class_editor__parse_class($form, $key, attr($record, 'data'));
        } catch (HttpFailure $error) {
            if (truth(op('NotEq', attr($error, 'status_code'), 422))) {
                throw $_error;
            }
            return class_editor__editor($ctx, $record, $key, $form, new Bag([attr($error, 'detail')], 'list'));
        }
        $updated = pk_deepcopy(attr($record, 'data'));
        method($updated, 'setdefault', 'classes', mapping([]))[$key] = $item;
        if (truth(op('NotEq', $key, 'expert'))) {
            foreach (seq(method(at($updated, 'skills'), 'items')) as [$skill_key, $skill]) {
                $classes = op('Sub', pk_set(method($skill, 'get', 'classes', new Bag([], 'list'))), new Bag([$key], 'set'));
                if (truth(op('In', $skill_key, $skills))) {
                    method($classes, 'add', $key);
                }
                $skill['classes'] = pk_sorted($classes);
            }
        }
        $record->data = $updated;
        [$record->updated_at, $record->updated_by] = new Bag([pk_utcnow(), attr(attr($ctx, 'user'), 'id')], 'list');
        security__audit($db, attr($ctx, 'user'), 'catalog.updated', ('Updated character class ' . fmt($key, null) . '.'));
        return ui__redirect($ctx, '/administration/catalog?kind=classes', 'Character class saved.');
    }
    if (truth(op('Eq', method($key, 'casefold'), 'new'))) {
        throw pk_HTTPException(422, 'Choose an identifier other than new.');
    }
    if (truth(((truth($_v = op('Eq', $kind, 'feats'))) ? pk_any((function() use (&$key) { $_out = new Bag([], 'list'); foreach (seq('/\\?#') as $char) { $_out[] = op('In', $char, $key); } return $_out; })()) : $_v))) {
        throw pk_HTTPException(422, 'Feat names cannot contain slashes, question marks or hash signs.');
    }
    if (truth(((truth($_v = $new)) ? ((truth($_v = op('NotEq', $kind, 'feats'))) ? ((truth($_v = !truth(pk_re_fullmatch('[a-z][a-z0-9]*(?:-[a-z0-9]+)*', $key)))) ? $_v : method($key, 'endswith', '-2')) : $_v) : $_v))) {
        throw pk_HTTPException(422, 'Use a stable lowercase identifier with letters, numbers and single hyphens, without a -2 ending.');
    }
    $entries = (truth(op('Eq', $kind, 'equipment')) ? equipment_index__equipment_entries(attr($record, 'data')) : at(attr($record, 'data'), $kind));
    if (truth(((truth($_v = $new)) ? pk_any((function() use (&$entries, &$key) { $_out = new Bag([], 'list'); foreach (seq($entries) as $existing) { $_out[] = op('Eq', method($existing, 'casefold'), method($key, 'casefold')); } return $_out; })()) : $_v))) {
        throw pk_HTTPException(409, 'That catalog identifier already exists.');
    }
    if (truth(((truth($_v = !truth($new))) ? op('NotIn', $key, $entries) : $_v))) {
        throw pk_HTTPException(404, 'Catalog entry not found.');
    }
    if (truth(((truth($_v = op('Eq', $kind, 'equipment'))) ? ((truth($_v = !truth($new))) ? method(at($entries, $key), 'get', 'editor_kind') : $_v) : $_v))) {
        throw pk_HTTPException(422, 'Edit this item in its Weapons or Armor catalog.');
    }
    if (truth(((truth($_v = $new)) ? op('GtE', pk_len($entries), method(mapping([['skills', 75], ['feats', 10000], ['equipment', 10000]]), 'get', $kind, 1000)) : $_v))) {
        throw pk_HTTPException(422, 'This catalog has reached its entry limit.');
    }
    if (truth(((truth($_v = $new)) ? op('In', $kind, new Bag(['weapons', 'armor'], 'set')) : $_v))) {
        if (truth(((truth($_v = op('In', $key, setting('pf1_data_EQUIPMENT')))) ? $_v : op('In', $key, method(attr($record, 'data'), 'get', (truth(op('Eq', $kind, 'weapons')) ? 'armor' : 'weapons'), mapping([])))))) {
            throw pk_HTTPException(409, 'That identifier is already used by equipment.');
        }
    }
    try {
        $item = catalog_admin__parse_entry($form, $kind, $key, attr($record, 'data'));
    } catch (HttpFailure $error) {
        if (truth(op('NotEq', attr($error, 'status_code'), 422))) {
            throw $_error;
        }
        $readonly = new Bag(['csrf', 'version', 'detail_proficiency', 'weapon_groups', 'detail_stats'], 'set');
        $item = mapping([method($entries, 'get', $key, mapping([])), (function() use (&$form, &$readonly) { $_out = new Bag([], 'map'); foreach (seq(method($form, 'items')) as [$k, $v]) { if (!truth(op('NotIn', $k, $readonly))) continue; $_out[$k] = pk_str($v); } return $_out; })()]);
        method($item, 'update', ...['enabled' => op('Eq', method($form, 'get', 'enabled'), 'on'), 'effects' => (function() use (&$form, &$record) { $_out = new Bag([], 'map'); foreach (seq(new Bag([...seq(setting('rule_catalog_EFFECTS')), ...seq((function() use (&$record) { $_out = new Bag([], 'list'); foreach (seq(at(attr($record, 'data'), 'skills')) as $s) { $_out[] = op('Add', 'skill:', $s); } return $_out; })())], 'list')) as $target) { $_out[$target] = method($form, 'get', op('Add', 'effect.', $target), 0); } return $_out; })(), 'classes' => method($form, 'getlist', 'classes')]);
        foreach (seq(new Bag(['combat', 'monk', 'repeatable', 'finesse', 'pfs_marked', 'armor', 'trained', 'ranged', 'bow', 'two_handed', 'thrown', 'add_strength'], 'list')) as $flag) {
            $item[$flag] = op('Eq', method($form, 'get', $flag), 'on');
        }
        if (truth(((truth($_v = op('Eq', $kind, 'feats'))) ? op('In', 'categories_present', $form) : $_v))) {
            $item['categories'] = method($form, 'getlist', 'categories');
        }
        if (truth(op('Eq', $kind, 'equipment'))) {
            $item['categories'] = method(pk_str(method($form, 'get', 'equipment_categories', '')), 'splitlines');
        }
        return catalog_admin__editor($ctx, $record, $kind, $key, $item, new Bag([attr($error, 'detail')], 'list'), $new);
    }
    $updated = pk_deepcopy(attr($record, 'data'));
    method($updated, 'setdefault', (truth(op('Eq', $kind, 'equipment')) ? 'equipment_index' : $kind), mapping([]))[$key] = $item;
    $record->data = $updated;
    [$record->updated_at, $record->updated_by] = new Bag([pk_utcnow(), attr(attr($ctx, 'user'), 'id')], 'list');
    security__audit($db, attr($ctx, 'user'), (truth($new) ? 'catalog.created' : 'catalog.updated'), (fmt((truth($new) ? 'Added' : 'Updated'), null) . ' ' . fmt($kind, null) . ': ' . fmt($key, null) . '.'));
    $location = catalog_admin__catalog_location($kind, (truth(op('Eq', $kind, 'equipment')) ? method($item, 'get', 'group', '') : ''));
    return ui__redirect($ctx, $location, 'Catalog saved. Reload open wizards to use the updated rules. Existing character snapshots retain their rules.');
}
