<?php

function npc_codex_editor__editor_values($item) {
    $values = (function() use (&$item) { $_out = new Bag([], 'map'); foreach (seq(new Bag(['name', 'ancestry', 'category', 'level', 'alignment', 'size', 'hp', 'cr'], 'list')) as $key) { $_out[$key] = at($item, $key); } return $_out; })();
    method($values, 'update', ...['companion_level' => method($item, 'get', 'companion_level', ''), 'xp_award' => method($item, 'get', 'xp_award', ''), 'classes' => method('
', 'join', (function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'classes')) as [$name, $level]) { $_out[] = (fmt($name, null) . ' ' . fmt($level, null)); } return $_out; })())]);
    method($values, 'update', at($item, 'scores'));
    foreach (seq(setting('npc_codex_editor_SECTIONS')) as $section) {
        $values[$section] = method('
', 'join', (function() use (&$item, &$section) { $_out = new Bag([], 'list'); foreach (seq(method(at($item, 'sections'), 'get', $section, new Bag([], 'list'))) as [$label, $text]) { if (!truth(op('NotIn', new Bag([$section, $label], 'list'), setting('npc_codex_editor_STRUCTURED_FIELDS')))) continue; $_out[] = (fmt($label, null) . ': ' . fmt($text, null)); } return $_out; })());
    }
    return $values;
}

function npc_codex_editor__parse_section($form, $section, $original_rows) {
    $rows = new Bag([], 'list');
    $originals = pk_Counter((function() use (&$original_rows) { $_out = new Bag([], 'list'); foreach (seq($original_rows) as [$label, $_]) { $_out[] = method($label, 'casefold'); } return $_out; })());
    $seen = pk_Counter();
    foreach (seq(method(security__field($form, $section, 7000, ...['required' => false]), 'splitlines')) as $line) {
        if (truth(!truth(method($line, 'strip')))) {
            continue;
        }
        [$label, $separator, $value] = (function() use (&$line) { $_out = new Bag([], 'list'); foreach (seq(method($line, 'partition', ':')) as $part) { $_out[] = method($part, 'strip'); } return $_out; })();
        if (truth(((truth($_v = !truth($separator))) ? $_v : ((truth($_v = !truth($label))) ? $_v : ((truth($_v = !truth($value))) ? $_v : ((truth($_v = op('Gt', pk_len($label), 80))) ? $_v : op('Gt', pk_len($value), 5000))))))) {
            throw pk_HTTPException(422, ('Enter one Label: value per line in ' . fmt($section, null) . '.'));
        }
        $key = method($label, 'casefold');
        $seen[$key] = op('Add', at($seen, $key), 1);
        if (truth(((truth($_v = op('Gt', at($seen, $key), pk_max(1, at($originals, $key))))) ? $_v : op('In', new Bag([$section, $key], 'list'), setting('npc_codex_editor_EDITED_BY_INPUT'))))) {
            throw pk_HTTPException(422, (fmt($label, null) . ' is already recorded in ' . fmt($section, null) . '.'));
        }
        method($rows, 'append', new Bag([$label, $value], 'list'));
    }
    $fields = pk_dict($rows);
    foreach (seq(method(setting('npc_codex_editor_REQUIRED_FIELDS'), 'get', $section, new Bag([], 'list'))) as $label) {
        if (truth(!truth(method($fields, 'get', $label)))) {
            throw pk_HTTPException(422, ('Keep the ' . fmt($label, null) . ' line in ' . fmt($section, null) . '.'));
        }
    }
    return $rows;
}

function npc_codex_editor__parse_entry($form, $original, $catalog) {
    $companion = op('In', 'companion_level', $original);
    $name = security__field($form, 'name', 150);
    $ancestry = security__field($form, 'ancestry', 100);
    $alignment = security__field($form, 'alignment', 2);
    $size = security__field($form, 'size', 12);
    if (truth(((truth($_v = op('NotIn', $alignment, setting('pf1_data_ALIGNMENTS')))) ? $_v : op('NotIn', method($size, 'casefold'), setting('sheet_calculations_SIZE_MODIFIERS'))))) {
        throw pk_HTTPException(422, 'Choose a valid alignment and size.');
    }
    $level = security__integer($form, 'level', 1, 20);
    $hp = security__integer($form, 'hp', 1, 10000);
    $scores = (function() use (&$form) { $_out = new Bag([], 'map'); foreach (seq(setting('pf1_data_ABILITIES')) as $key) { $_out[$key] = security__integer($form, $key, 1, 100); } return $_out; })();
    $item = mapping([$original, ['name', $name], ['ancestry', $ancestry], ['level', $level], ['alignment', $alignment], ['size', method($size, 'capitalize')], ['hp', $hp], ['scores', $scores]]);
    if (truth($companion)) {
        $effective = method(security__field($form, 'companion_level', 8), 'replace', '-', '–');
        if (truth(!truth(pk_re_fullmatch('[1-9][0-9]?(?:–[1-9][0-9]?)?', $effective)))) {
            throw pk_HTTPException(422, 'Enter an effective druid level or range from 1 to 20.');
        }
        $limits = pk_list(pk_map('int', method($effective, 'split', '–')));
        if (truth(!truth(op('LtE', 1, at($limits, 0)) && op('LtE', at($limits, 0), at($limits, -(1))) && op('LtE', at($limits, -(1)), 20)))) {
            throw pk_HTTPException(422, 'Enter an effective druid level or range from 1 to 20.');
        }
        $item['companion_level'] = $effective;
    } else {
        $cr = security__field($form, 'cr', 5);
        $category = security__field($form, 'category', 30);
        if (truth(((truth($_v = !truth(method(setting('npc_codex_editor_CHALLENGE_RATING'), 'fullmatch', $cr)))) ? $_v : op('NotIn', $category, sliceOf(setting('npc_codex_CATEGORIES'), null, -(1), null))))) {
            throw pk_HTTPException(422, 'Enter a valid CR and character category.');
        }
        [$classes, $seen] = new Bag([new Bag([], 'list'), pk_set()], 'list');
        foreach (seq(method(security__field($form, 'classes', 300), 'splitlines')) as $line) {
            $match = method(setting('npc_codex_editor_CLASS_LINE'), 'fullmatch', method($line, 'strip'));
            if (truth(((truth($_v = !truth($match))) ? $_v : op('Gt', pk_len(at($match, 1)), 80)))) {
                throw pk_HTTPException(422, 'Enter a class name followed by its level on each line.');
            }
            $class_name = method(' ', 'join', method(at($match, 1), 'split'));
            $key = ((truth($_v = npc_codex__class_id($class_name, $catalog))) ? $_v : method($class_name, 'casefold'));
            if (truth(op('In', $key, $seen))) {
                throw pk_HTTPException(422, 'Enter each class once.');
            }
            method($seen, 'add', $key);
            method($classes, 'append', new Bag([$class_name, pk_int(at($match, 2))], 'list'));
        }
        if (truth(((truth($_v = op('NotEq', pk_sum((function() use (&$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as [$_, $count]) { $_out[] = $count; } return $_out; })()), $level))) ? $_v : op('Gt', pk_len(method(' / ', 'join', (function() use (&$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as [$key, $count]) { $_out[] = (fmt($key, null) . ' ' . fmt($count, null)); } return $_out; })())), 100)))) {
            throw pk_HTTPException(422, 'Class levels must add up to the NPC’s level. Use up to 100 characters for the class summary.');
        }
        method($item, 'update', ...['category' => $category, 'cr' => $cr, 'xp_award' => security__integer($form, 'xp_award', 0, 1000000000), 'classes' => $classes]);
    }
    $current = npc_codex_editor__editor_values($original);
    $sections = (function() use (&$current, &$form, &$original) { $_out = new Bag([], 'map'); foreach (seq(setting('npc_codex_editor_SECTIONS')) as $section) { $_out[$section] = (truth(op('Eq', method(method(method($form, 'get', $section, ''), 'replace', '
', '
'), 'strip'), method(at($current, $section), 'strip'))) ? pk_list(method(at($original, 'sections'), 'get', $section, new Bag([], 'list'))) : npc_codex_editor__parse_section($form, $section, method(at($original, 'sections'), 'get', $section, new Bag([], 'list')))); } return $_out; })();
    $defense = pk_dict(at($sections, 'Defense'));
    $statistics = pk_dict(at($sections, 'Statistics'));
    $speed = at(pk_dict(at($sections, 'Offense')), 'Speed');
    foreach (seq(new Bag([new Bag([at($defense, 'AC'), new Bag(['', 'touch', 'flat-footed'], 'list'), 'Enter AC, touch AC, and flat-footed AC on the AC line.'], 'list'), new Bag([at($defense, 'Fort'), new Bag(['', '\\bRef', '\\bWill'], 'list'), 'Enter Fortitude, Reflex, and Will totals on the Fort line.'], 'list'), new Bag([at($statistics, 'Base Atk'), new Bag(['', '\\bCMB', '\\bCMD'], 'list'), 'Enter base attack bonus, CMB, and CMD on the Base Atk line.'], 'list'), new Bag([$speed, new Bag([''], 'list'), 'Begin the Speed line with the land speed in feet.'], 'list')], 'list')) as [$text, $labels, $message]) {
        if (truth(((truth($_v = pk_re_search('\\d{7,}', $text))) ? $_v : pk_any((function() use (&$labels, &$text) { $_out = new Bag([], 'list'); foreach (seq($labels) as $label) { $_out[] = (npc_codex__read_number($text, $label) === null); } return $_out; })())))) {
            throw pk_HTTPException(422, $message);
        }
    }
    $hp_text = at(pk_dict(at(at($original, 'sections'), 'Defense')), 'hp');
    $sections['Defense'] = (function() use (&$sections) { $_out = new Bag([], 'list'); foreach (seq(at($sections, 'Defense')) as $row) { if (!truth(op('NotEq', at($row, 0), 'hp'))) continue; $_out[] = $row; } return $_out; })();
    method(at($sections, 'Defense'), 'insert', 1, new Bag(['hp', (truth(op('Eq', $level, at($original, 'level'))) ? pk_re_sub('^\\s*\\d+', pk_str($hp), $hp_text) : pk_str($hp))], 'list'));
    $score_text = method(', ', 'join', (function() use (&$scores) { $_out = new Bag([], 'list'); foreach (seq(method($scores, 'items')) as [$key, $value]) { $_out[] = (fmt(method($key, 'title'), null) . ' ' . fmt($value, null)); } return $_out; })());
    $sections['Statistics'] = (function() use (&$sections) { $_out = new Bag([], 'list'); foreach (seq(at($sections, 'Statistics')) as $row) { if (!truth(op('NotEq', at($row, 0), 'Str'))) continue; $_out[] = $row; } return $_out; })();
    method(at($sections, 'Statistics'), 'insert', 0, new Bag(['Str', method($score_text, 'removeprefix', 'Str ')], 'list'));
    $item['sections'] = (function() use (&$sections) { $_out = new Bag([], 'map'); foreach (seq(method($sections, 'items')) as [$section, $rows]) { if (!truth($rows)) continue; $_out[$section] = $rows; } return $_out; })();
    return $item;
}
