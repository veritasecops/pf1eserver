<?php

function monster_links__normalize($text) {
    return method(method(method($text, 'casefold'), 'replace', '’', '\''), 'replace', '–', '-');
}

function monster_links__targets() {
    return dataset('monster_links_targets');
}

function monster_links__field_groups($heading, $label, $value) {
    if (truth(method($heading, 'startswith', 'creatures in "'))) {
        return new Bag([], 'list');
    }
    if (truth(op('In', $label, new Bag(['skills', 'racial modifiers', 'skill'], 'set')))) {
        return new Bag(['skills'], 'list');
    }
    if (truth(op('In', 'feat', $label))) {
        return new Bag(['feats', 'gear', 'skills', 'abilities'], 'list');
    }
    if (truth(op('In', $label, new Bag(['melee', 'ranged'], 'set')))) {
        return new Bag(['gear', 'abilities', 'attacks'], 'list');
    }
    if (truth(op('Eq', $label, 'ac'))) {
        return new Bag(['gear'], 'list');
    }
    if (truth(op('In', $label, new Bag(['treasure', 'gear', 'combat gear', 'other gear'], 'set')))) {
        return new Bag(['gear', 'spells'], 'list');
    }
    if (truth(((truth($_v = op('In', 'spell', $label))) ? $_v : ((truth($_v = !truth($label))) ? op('Eq', $heading, 'offense') : $_v)))) {
        return new Bag(['spells', 'creatures'], 'list');
    }
    if (truth(((truth($_v = !truth($label))) ? pk_re_search('\\b(?:fine|diminutive|tiny|small|medium|large|huge|gargantuan|colossal)\\b', $value, 2) : $_v))) {
        return new Bag(['types'], 'list');
    }
    if (truth(((truth($_v = !truth($label))) ? op('In', ' cr ', $heading) : $_v))) {
        return new Bag(['classes', 'types'], 'list');
    }
    if (truth(op('Eq', $label, 'senses'))) {
        return new Bag(['abilities', 'skills', 'spells'], 'list');
    }
    if (truth(op('In', $label, new Bag(['sq', 'special attacks', 'defensive abilities', 'immune', 'weaknesses', 'aura', 'hp', 'speed', 'cmd', 'resist', 'languages'], 'set')))) {
        return new Bag(['abilities'], 'list');
    }
    return new Bag([], 'list');
}

function monster_links__parts($text, $groups, $links) {
    if (truth(!truth(((truth($_v = $groups)) ? $_v : $links)))) {
        yield new Bag([$text, null], 'list');
        return null;
    }
    $tables = new Bag([$links, ...seq((function() use (&$groups) { $_out = new Bag([], 'list'); foreach (seq($groups) as $group) { $_out[] = at(monster_links__targets(), $group); } return $_out; })())], 'list');
    $words = pk_list(method(setting('monster_links_WORD'), 'finditer', $text));
    $cursor = 0;
    foreach (seq(pk_enumerate($words)) as [$i, $word]) {
        $start = method($word, 'start');
        if (truth(op('Lt', $start, $cursor))) {
            continue;
        }
        foreach (seq(pk_reversed(sliceOf($words, $i, op('Add', $i, 12), null))) as $end_word) {
            $end = method($end_word, 'end');
            if (truth(((truth($_v = op('Eq', sliceOf($text, $end, op('Add', $end, 1), null), ')'))) ? op('In', '(', sliceOf($text, $start, $end, null)) : $_v))) {
                $end = op('Add', $end, 1);
            }
            $key = monster_links__normalize(sliceOf($text, $start, $end, null));
            $url = pk_next((function() use (&$key, &$tables) { $_out = new Bag([], 'list'); foreach (seq($tables) as $table) { if (!truth(op('In', $key, $table))) continue; $_out[] = at($table, $key); } return $_out; })(), null);
            if (truth(((truth($_v = !truth($url))) ? ((truth($_v = op('In', at($text, op('Sub', $end, 1)), 'DBM'))) ? ((truth($_v = op('Gt', op('Sub', $end, $start), 1))) ? method(at($text, op('Sub', $end, 2)), 'islower') : $_v) : $_v) : $_v))) {
                $key = sliceOf($key, null, -(1), null);
                $url = pk_next((function() use (&$key, &$tables) { $_out = new Bag([], 'list'); foreach (seq($tables) as $table) { if (!truth(op('In', $key, $table))) continue; $_out[] = at($table, $key); } return $_out; })(), null);
                $end = op('Sub', $end, 1);
            }
            if (truth(((truth($_v = pk_isinstance($url, 'str'))) ? method($url, 'startswith', new Bag([setting('monster_links_AON'), 'https://aonprd.com/', 'https://legacy.aonprd.com/'], 'list')) : $_v))) {
                if (truth(op('Gt', $start, $cursor))) {
                    yield new Bag([sliceOf($text, $cursor, $start, null), null], 'list');
                }
                yield new Bag([sliceOf($text, $start, $end, null), $url], 'list');
                $cursor = $end;
                break;
            }
        }
    }
    if (truth(op('Lt', $cursor, pk_len($text)))) {
        yield new Bag([sliceOf($text, $cursor, null, null), null], 'list');
    }
}

function monster_links__stat_label($label, $links) {
    if (truth(op('In', method($label, 'casefold'), setting('monster_links_LABELS')))) {
        return new Bag([new Bag([$label, at(at(monster_links__targets(), 'abilities'), at(setting('monster_links_LABELS'), method($label, 'casefold')))], 'list')], 'list');
    }
    return monster_links__parts($label, new Bag(['abilities'], 'list'), $links);
}

function monster_links__monster_fields($section) {
    $heading = method(at($section, 'heading'), 'casefold');
    $links = (function() use (&$section) { $_out = new Bag([], 'map'); foreach (seq(method(method($section, 'get', 'links', mapping([])), 'items')) as [$name, $url]) { $_out[monster_links__normalize($name)] = $url; } return $_out; })();
    foreach (seq(at($section, 'fields')) as [$label, $value]) {
        if (truth(method($heading, 'startswith', 'creatures in "'))) {
            $label_parts = monster_links__parts($label, new Bag(['creatures'], 'list'), $links);
        } else {
            $label_parts = monster_links__stat_label($label, $links);
        }
        $value_parts = monster_links__parts($value, monster_links__field_groups($heading, method($label, 'casefold'), $value), $links);
        yield new Bag([(truth($label) ? $label_parts : new Bag([], 'list')), (truth($value) ? $value_parts : new Bag([], 'list'))], 'list');
    }
}
