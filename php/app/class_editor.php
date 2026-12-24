<?php

function class_editor__editor($ctx, $record, $key, $form = null, $errors = UNSET_ARG, $feature_level = null) {
    if ($errors === UNSET_ARG) $errors = new Bag([], 'list');
    $catalog = attr($record, 'data');
    $profile = class_catalog__class_profile($catalog, $key);
    [$first_swap, $frequency, $lower] = ((truth($_v = at($profile, 'spell_swap'))) ? $_v : new Bag([0, 0, false], 'list'));
    $values = mapping([$profile, ['swap_first', $first_swap], ['swap_frequency', $frequency], ['swap_lower', $lower], ['automatic_feats', method('
', 'join', at($profile, 'automatic_feats'))], ['feature_references', method('
', 'join', (function() use (&$profile) { $_out = new Bag([], 'list'); foreach (seq(method(at($profile, 'feature_references'), 'items')) as [$name, $url]) { $_out[] = (fmt($name, null) . '=' . fmt($url, null)); } return $_out; })())], (function() use (&$profile) { $_out = new Bag([], 'map'); foreach (seq(pk_zip(setting('class_editor_SAVES'), at($profile, 'saves'))) as [$save, $value]) { $_out[$save] = $value; } return $_out; })()]);
    foreach (seq(pk_enumerate(at($profile, 'levels'), 1)) as [$index, $row]) {
        $prefix = ('level.' . fmt($index, null) . '.');
        method($values, 'update', (function() use (&$prefix, &$row) { $_out = new Bag([], 'map'); foreach (seq(pk_zip(setting('class_editor_SAVES'), at($row, 'saves'))) as [$name, $value]) { $_out[op('Add', $prefix, $name)] = $value; } return $_out; })());
        $values[op('Add', $prefix, 'bab')] = at($row, 'bab');
        $values[op('Add', $prefix, 'features')] = at($row, 'features');
        $values[op('Add', $prefix, 'choices')] = (truth(op('Gt', $index, 1)) ? method('
', 'join', level_up__feature_choices($row)) : '');
        $values[op('Add', $prefix, 'statistics')] = method('
', 'join', (function() use (&$row) { $_out = new Bag([], 'list'); foreach (seq(method(method($row, 'get', 'statistics', mapping([])), 'items')) as [$label, $value]) { $_out[] = (fmt($label, null) . '=' . fmt($value, null)); } return $_out; })());
        foreach (seq(setting('class_editor_SPELL_FIELDS')) as $column) {
            $values[op('Add', $prefix, $column)] = method(', ', 'join', (function() use (&$column, &$row) { $_out = new Bag([], 'list'); foreach (seq(method(method($row, 'get', $column, mapping([])), 'items')) as [$level, $count]) { $_out[] = (fmt($level, null) . '=' . fmt($count, null)); } return $_out; })());
        }
    }
    if (truth(($form !== null))) {
        method($values, 'update', $form);
        $values['swap_lower'] = op('Eq', method($form, 'get', 'swap_lower'), 'on');
    }
    $response = ui__render($ctx, 'class_edit.html', ...['title' => op('Add', 'Edit ', at($profile, 'name')), 'key' => $key, 'values' => $values, 'version' => attr($record, 'version'), 'abilities' => setting('pf1_data_ABILITIES'), 'groups' => setting('class_catalog_GROUPS'), 'bonus_feats' => setting('class_catalog_BONUS_FEATS'), 'skills' => pk_sorted(method(at($catalog, 'skills'), 'items'), ...['key' => fn($entry) => at(at($entry, 1), 'name')]), 'selected_skills' => (truth(($form !== null)) ? method($form, 'getlist', 'class_skills') : rule_catalog__class_skills($catalog, $key)), 'saves' => setting('class_editor_SAVES'), 'spell_fields' => setting('class_editor_SPELL_FIELDS'), 'errors' => $errors, 'feature_level' => $feature_level]);
    if (truth($errors)) {
        $response->status_code = 422;
    }
    return $response;
}

function class_editor__lines($form, $key, $limit, $length = 150) {
    $entries = (function() use (&$form, &$key) { $_out = new Bag([], 'list'); foreach (seq(method(security__field($form, $key, 5000, ...['required' => false]), 'splitlines')) as $line) { if (!truth(method($line, 'strip'))) continue; $_out[] = method($line, 'strip'); } return $_out; })();
    if (truth(((truth($_v = op('Gt', pk_len($entries), $limit))) ? $_v : ((truth($_v = pk_any((function() use (&$entries, &$length) { $_out = new Bag([], 'list'); foreach (seq($entries) as $line) { $_out[] = op('Gt', pk_len($line), $length); } return $_out; })()))) ? $_v : op('NotEq', pk_len(pk_set($entries)), pk_len($entries)))))) {
        throw pk_HTTPException(422, ('Enter up to ' . fmt($limit, null) . ' different lines in ' . fmt($key, null) . ', with up to ' . fmt($length, null) . ' characters per line.'));
    }
    return $entries;
}

function class_editor__spell_counts($form, $key) {
    $values = mapping([]);
    $raw = security__field($form, $key, 150, ...['required' => false]);
    if (truth($raw)) {
        foreach (seq(method($raw, 'split', ',')) as $token) {
            $match = pk_re_fullmatch('([0-9])\\s*=\\s*([0-9]{1,2})', method($token, 'strip'));
            if (truth(((truth($_v = !truth($match))) ? $_v : op('In', at($match, 1), $values)))) {
                throw pk_HTTPException(422, ('Use distinct spell levels and counts in ' . fmt($key, null) . ', such as 0=4, 1=2.'));
            }
            $values[at($match, 1)] = pk_int(at($match, 2));
        }
    }
    return $values;
}

function class_editor__parse_feature_references($form) {
    $references = mapping([]);
    $raw = security__field($form, 'feature_references', 20000, ...['required' => false]);
    foreach (seq(method($raw, 'splitlines')) as $line) {
        if (truth(!truth(method($line, 'strip')))) {
            continue;
        }
        [$name, $_, $url] = method($line, 'partition', '=');
        $key = feature_links__ability_name($name);
        $url = weapons__safe_weapon_url(method($url, 'strip'));
        if (truth(((truth($_v = !truth($key))) ? $_v : ((truth($_v = !truth($url))) ? $_v : op('In', $key, $references))))) {
            throw pk_HTTPException(422, 'Enter each feature name once, followed by = and a valid HTTP or HTTPS URL.');
        }
        $references[$key] = $url;
    }
    return $references;
}

function class_editor__parse_class($form, $key, $catalog) {
    $old = class_catalog__class_profile($catalog, $key);
    $item = mapping([['name', security__field($form, 'name', 100)], ['url', security__field($form, 'url', 1000, ...['required' => false])], ['source', security__field(mapping([['source', method($form, 'get', 'source', method($old, 'get', 'source', ''))]]), 'source', 2000, ...['required' => false])], ['choices', security__field($form, 'choices', 1000, ...['required' => false])], ['group', security__field($form, 'group', 20)], ['hd', security__integer($form, 'hd', 1, 20)], ['ranks', security__integer($form, 'ranks', 1, 20)], ['bab', security__integer($form, 'bab', 0, 20)], ['saves', (function() use (&$form) { $_out = new Bag([], 'list'); foreach (seq(setting('class_editor_SAVES')) as $name) { $_out[] = security__integer($form, $name, 0, 20); } return $_out; })()], ['wealth_dice', security__integer($form, 'wealth_dice', 0, 20)], ['casting_ability', security__field($form, 'casting_ability', 3, ...['required' => false])], ['caster_delay', security__integer($form, 'caster_delay', 0, 19)], ['book', security__integer($form, 'book', 0, 20)], ['starting_book', security__integer($form, 'starting_book', 0, 20)], ['bonus_feat', security__field($form, 'bonus_feat', 20, ...['required' => false])], ['automatic_feats', class_editor__lines($form, 'automatic_feats', 15, 100)]]);
    if (truth(((truth($_v = at($item, 'url'))) ? !truth(weapons__safe_weapon_url(at($item, 'url'))) : $_v))) {
        throw pk_HTTPException(422, 'Use a safe HTTP or HTTPS reference link.');
    }
    if (truth(op('In', 'feature_references', $form))) {
        $item['feature_references'] = class_editor__parse_feature_references($form);
    } else {
        if (truth(op('In', 'feature_references', method(method($catalog, 'get', 'classes', mapping([])), 'get', $key, mapping([]))))) {
            $item['feature_references'] = at($old, 'feature_references');
        }
    }
    if (truth(((truth($_v = op('NotIn', at($item, 'group'), setting('class_catalog_GROUPS')))) ? $_v : ((truth($_v = op('NotIn', at($item, 'bonus_feat'), setting('class_catalog_BONUS_FEATS')))) ? $_v : op('NotIn', at($item, 'casting_ability'), new Bag(['', ...seq(setting('pf1_data_ABILITIES'))], 'set')))))) {
        throw pk_HTTPException(422, 'Choose a valid class group, bonus feat type, and spellcasting ability.');
    }
    if (truth(op('NotIn', at($item, 'hd'), new Bag([4, 6, 8, 10, 12, 20], 'set')))) {
        throw pk_HTTPException(422, 'Choose a standard Hit Die.');
    }
    $first_swap = security__integer($form, 'swap_first', 0, 20);
    $frequency = security__integer($form, 'swap_frequency', 0, 20);
    if (truth(((truth($_v = op('NotEq', pk_bool($first_swap), pk_bool($frequency)))) ? $_v : ((truth($_v = op('Eq', $first_swap, 1))) ? $_v : ((truth($_v = $first_swap)) ? !truth(at($item, 'casting_ability')) : $_v))))) {
        throw pk_HTTPException(422, 'Set spell replacement to zero for both fields, or choose a first level of 2 or higher and a frequency for a spellcaster.');
    }
    $item['spell_swap'] = (truth($first_swap) ? new Bag([$first_swap, $frequency, op('Eq', method($form, 'get', 'swap_lower'), 'on')], 'list') : null);
    $aliases = (truth(op('NotEq', at($old, 'name'), at($item, 'name'))) ? pk_list(pk_dict_fromkeys(new Bag([...seq(method($old, 'get', 'aliases', new Bag([], 'list'))), at($old, 'name')], 'list'))) : method($old, 'get', 'aliases', new Bag([], 'list')));
    $item['aliases'] = $aliases;
    foreach (seq(op('Sub', method(setting('pf1_data_CLASSES'), 'keys'), new Bag([$key], 'set'))) as $other) {
        $profile = class_catalog__class_profile($catalog, $other);
        if (truth(op('In', method(at($item, 'name'), 'casefold'), (function() use (&$other, &$profile) { $_out = new Bag([], 'set'); foreach (seq(new Bag([at(at(setting('pf1_data_CLASSES'), $other), 'name'), at($profile, 'name'), ...seq(method($profile, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) { $_out[] = method($name, 'casefold'); } return $_out; })()))) {
            throw pk_HTTPException(422, 'Another class already uses that name.');
        }
    }
    $item['levels'] = new Bag([], 'list');
    foreach (seq(pk_range(1, 21)) as $level) {
        $prefix = ('level.' . fmt($level, null) . '.');
        $row = mapping([['bab', security__integer($form, op('Add', $prefix, 'bab'), 0, 40)], ['saves', (function() use (&$form, &$prefix) { $_out = new Bag([], 'list'); foreach (seq(setting('class_editor_SAVES')) as $save) { $_out[] = security__integer($form, op('Add', $prefix, $save), 0, 40); } return $_out; })()], ['features', security__field($form, op('Add', $prefix, 'features'), 1000, ...['required' => false])], (function() use (&$form, &$prefix) { $_out = new Bag([], 'map'); foreach (seq(setting('class_editor_SPELL_FIELDS')) as $column) { $_out[$column] = class_editor__spell_counts($form, op('Add', $prefix, $column)); } return $_out; })()]);
        $statistics = mapping([]);
        foreach (seq(class_editor__lines($form, op('Add', $prefix, 'statistics'), 20)) as $line) {
            [$label, $sep, $value] = method($line, 'partition', '=');
            if (truth(((truth($_v = !truth($sep))) ? $_v : ((truth($_v = !truth(method($label, 'strip')))) ? $_v : ((truth($_v = !truth(method($value, 'strip')))) ? $_v : op('In', method($label, 'strip'), $statistics)))))) {
                throw pk_HTTPException(422, ('Level ' . fmt($level, null) . ' statistics need distinct labels, one label=value pair per line.'));
            }
            $statistics[method($label, 'strip')] = method($value, 'strip');
        }
        $row['statistics'] = $statistics;
        if (truth(op('Gt', $level, 1))) {
            $row['choices'] = class_editor__lines($form, op('Add', $prefix, 'choices'), 15);
        }
        if (truth(((truth($_v = ((truth($_v = at($row, 'slots'))) ? $_v : ((truth($_v = at($row, 'known'))) ? $_v : at($row, 'prepared'))))) ? !truth(at($item, 'casting_ability')) : $_v))) {
            throw pk_HTTPException(422, 'Choose a spellcasting ability for a class with spell progression.');
        }
        if (truth(at($item, 'levels'))) {
            $previous = at(at($item, 'levels'), -(1));
            foreach (seq(method(setting('class_editor_SPELL_FIELDS'), 'items')) as [$column, $label]) {
                if (truth(pk_any((function() use (&$column, &$previous, &$row) { $_out = new Bag([], 'list'); foreach (seq(method(at($previous, $column), 'items')) as [$spell_level, $count]) { $_out[] = op('Lt', method(at($row, $column), 'get', $spell_level, -(1)), $count); } return $_out; })()))) {
                    throw pk_HTTPException(422, (fmt($label, null) . ' cannot decrease or disappear at level ' . fmt($level, null) . '.'));
                }
            }
        }
        method(at($item, 'levels'), 'append', $row);
    }
    $first = at(at($item, 'levels'), 0);
    if (truth(((truth($_v = at($item, 'book'))) ? pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'levels')) as $row) { $_out[] = at($row, 'known'); } return $_out; })()) : $_v))) {
        throw pk_HTTPException(422, 'Use either spellbook additions or a spells-known table for advancement.');
    }
    if (truth(((truth($_v = $first_swap)) ? !truth(pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'levels')) as $row) { $_out[] = at($row, 'known'); } return $_out; })())) : $_v))) {
        throw pk_HTTPException(422, 'Spell replacement requires a spells-known table.');
    }
    if (truth(((truth($_v = at($item, 'starting_book'))) ? !truth(at($first, 'slots')) : $_v))) {
        throw pk_HTTPException(422, 'Starting spellbook entries require first-level spell slots.');
    }
    if (truth(((truth($_v = at($item, 'book'))) ? !truth(pk_any((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'levels')) as $row) { $_out[] = at($row, 'slots'); } return $_out; })())) : $_v))) {
        throw pk_HTTPException(422, 'Spellbook progression requires spell slots.');
    }
    $item['caster'] = (truth(((truth($_v = at($first, 'slots'))) ? $_v : at($first, 'known'))) ? at($item, 'casting_ability') : '');
    $skills = pk_set(method($form, 'getlist', 'class_skills'));
    if (truth(op('Sub', $skills, method(at($catalog, 'skills'), 'keys')))) {
        throw pk_HTTPException(422, 'Choose skills from the catalog.');
    }
    return new Bag([$item, $skills], 'list');
}
