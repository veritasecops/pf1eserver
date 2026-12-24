<?php

function npc_codex__entries() {
    return dataset('npc_codex_entries');
}

function npc_codex__display_levels($item) {
    if (truth(op('In', 'companion_level', $item))) {
        $limits = method(at($item, 'companion_level'), 'split', '–');
        return pk_range(pk_int(at($limits, 0)), op('Add', pk_int(at($limits, -(1))), 1));
    }
    return new Bag([at($item, 'level')], 'list');
}

function npc_codex__codex_entries($catalog) {
    return mapping([npc_codex__entries(), (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method(method($catalog, 'get', 'npc_codex_overrides', mapping([])), 'items')) as [$key, $edit]) { $_out[$key] = at($edit, 'entry'); } return $_out; })()]);
}

function npc_codex__browse($params, $items = null) {
    $items = (truth(($items === null)) ? npc_codex__entries() : $items);
    $options = mapping([['category', setting('npc_codex_CATEGORIES')], ['ancestry', pk_sorted((function() use (&$items) { $_out = new Bag([], 'set'); foreach (seq(method($items, 'values')) as $item) { $_out[] = at($item, 'ancestry'); } return $_out; })())], ['level', (function() use (&$items) { $_out = new Bag([], 'list'); foreach (seq(pk_sorted((function() use (&$items) { $_out = new Bag([], 'set'); foreach (seq(method($items, 'values')) as $item) { foreach (seq(npc_codex__display_levels($item)) as $level) { $_out[] = $level; } } return $_out; })())) as $level) { $_out[] = pk_str($level); } return $_out; })()], ['cr', new Bag([...seq(pk_sorted((function() use (&$items) { $_out = new Bag([], 'set'); foreach (seq(method($items, 'values')) as $item) { if (!truth(at($item, 'cr'))) continue; $_out[] = at($item, 'cr'); } return $_out; })(), ...['key' => 'pk_Fraction'])), 'none'], 'list')]]);
    $selected = (function() use (&$options, &$params) { $_out = new Bag([], 'map'); foreach (seq($options) as $key) { $_out[$key] = method($params, 'get', $key, ''); } return $_out; })();
    $selected = (function() use (&$options, &$selected) { $_out = new Bag([], 'map'); foreach (seq(method($selected, 'items')) as [$key, $value]) { $_out[$key] = (truth(op('In', $value, at($options, $key))) ? $value : ''); } return $_out; })();
    [$category, $ancestry, $level, $cr] = (function() use (&$options, &$selected) { $_out = new Bag([], 'list'); foreach (seq($options) as $key) { $_out[] = at($selected, $key); } return $_out; })();
    $level = (truth($level) ? pk_int($level) : null);
    $search = sliceOf(method(method($params, 'get', 'q', ''), 'strip'), null, 100, null);
    try {
        $page = pk_int(method($params, 'get', 'page', '1'));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        $page = 1;
    }
    $matches = (function() use (&$ancestry, &$category, &$cr, &$items, &$level, &$search) { $_out = new Bag([], 'list'); foreach (seq(method($items, 'items')) as [$key, $item]) { if (!truth(((truth($_v = ((truth($_v = !truth($category))) ? $_v : op('Eq', at($item, 'category'), $category)))) ? ((truth($_v = ((truth($_v = !truth($ancestry))) ? $_v : op('Eq', at($item, 'ancestry'), $ancestry)))) ? ((truth($_v = ((truth($_v = ($level === null))) ? $_v : op('In', $level, npc_codex__display_levels($item))))) ? ((truth($_v = ((truth($_v = !truth($cr))) ? $_v : op('Eq', ((truth($_v = at($item, 'cr'))) ? $_v : 'none'), $cr)))) ? op('In', method($search, 'casefold'), method(method(' ', 'join', new Bag([at($item, 'name'), at($item, 'ancestry'), npc_codex__class_label($item)], 'list')), 'casefold')) : $_v) : $_v) : $_v) : $_v))) continue; $_out[] = new Bag([$key, $item], 'list'); } return $_out; })();
    method($matches, 'sort', ...['key' => fn($pair) => new Bag([method(at(at($pair, 1), 'name'), 'casefold'), at(at($pair, 1), 'level')], 'list')]);
    $pages = pk_max(1, op('FloorDiv', op('Sub', op('Add', pk_len($matches), setting('npc_codex_PAGE_SIZE')), 1), setting('npc_codex_PAGE_SIZE')));
    $page = pk_min(pk_max(1, $page), $pages);
    return pk_dict(...['items' => sliceOf($matches, op('Mult', op('Sub', $page, 1), setting('npc_codex_PAGE_SIZE')), op('Mult', $page, setting('npc_codex_PAGE_SIZE')), null), 'filter_options' => $options, 'selected' => $selected, 'search' => $search, 'page' => $page, 'pages' => $pages, 'total' => pk_len($matches)]);
}

function npc_codex__class_label($item) {
    return ((truth($_v = method(' / ', 'join', (function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'classes')) as [$name, $level]) { $_out[] = (fmt(method($name, 'replace', ' Of ', ' of '), null) . ' ' . fmt($level, null)); } return $_out; })()))) ? $_v : 'Animal companion');
}

function npc_codex__class_id($name, $catalog) {
    $base = at(pk_re_split(' of ', $name, ...['maxsplit' => 1, 'flags' => 2]), 0);
    return (truth(op('In', method($base, 'casefold'), setting('npc_codex_WIZARD_SCHOOLS'))) ? 'wizard' : class_catalog__class_key_for_name($base, $catalog));
}

function npc_codex__read_number($text, $label = '') {
    $match = (truth($label) ? pk_re_search((fmt($label, null) . '\\s*(' . fmt(setting('npc_codex_SIGN'), null) . ')'), $text) : pk_re_match(('\\s*(' . fmt(setting('npc_codex_SIGN'), null) . ')'), $text));
    if (truth($match)) {
        return pk_int(method(method(method(at($match, 1), 'replace', '–', '-'), 'replace', '−', '-'), 'replace', ' ', ''));
    }
    return null;
}

function npc_codex__equipment_rows($values, $offense, $statistics) {
    foreach (seq(pk_enumerate(pk_re_finditer('(?:^|\\s+or\\s+|,\\s+)([^(),]+?)\\s+([+−–-]\\d+(?:/[+−–-]\\d+)*)\\s*\\(([^()]*(?:\\([^()]*\\)[^()]*)*)\\)', method(' or ', 'join', (function() use (&$offense) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['Melee', 'Ranged'], 'list')) as $label) { $_out[] = method($offense, 'get', $label, ''); } return $_out; })()), 2))) as [$row, $match]) {
        if (truth(op('Eq', $row, 6))) {
            break;
        }
        [$name, $attack, $damage] = method($match, 'groups');
        $name = pk_re_sub('^(?:[A-Z] ){1,4}(?=[a-z])', '', method($name, 'strip'));
        $critical = pk_re_search('/\\s*((?:\\d+[–-]\\d+)?(?:/?×\\d+)?)(?=\\s|$)', $damage);
        $fields = mapping([['name', $name], ['attack', $attack], ['damage', $damage]]);
        if (truth(((truth($_v = $critical)) ? at($critical, 1) : $_v))) {
            $fields['critical'] = at($critical, 1);
            $fields['damage'] = op('Add', sliceOf($damage, null, method($critical, 'start'), null), sliceOf($damage, method($critical, 'end'), null, null));
        }
        foreach (seq(method($fields, 'items')) as [$key, $value]) {
            $values[('weapon.' . fmt($row, null) . '.' . fmt($key, null))] = $value;
        }
    }
    $gear = method(', ', 'join', (function() use (&$statistics) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['Combat Gear', 'Other Gear'], 'list')) as $label) { $_out[] = method($statistics, 'get', $label, ''); } return $_out; })());
    $coins = (function() { $_out = new Bag([], 'map'); foreach (seq(new Bag(['pp', 'gp', 'sp', 'cp'], 'list')) as $coin) { $_out[$coin] = new Bag([], 'list'); } return $_out; })();
    $inventory = new Bag([], 'list');
    foreach (seq(method(setting('npc_codex_COMMA'), 'split', $gear)) as $name) {
        $name = method($name, 'strip', ' .,;');
        if (truth(!truth($name))) {
            continue;
        }
        if (truth(($match = pk_re_fullmatch('([\\d,]+) (pp|gp|sp|cp)', $name)))) {
            method(at($coins, at($match, 2)), 'append', pk_int(method(at($match, 1), 'replace', ',', '')));
        } else {
            method($inventory, 'append', $name);
        }
    }
    foreach (seq(method($coins, 'items')) as [$coin, $amounts]) {
        if (truth($amounts)) {
            $values[('money.' . fmt($coin, null))] = pk_str(pk_sum($amounts));
        }
    }
    foreach (seq(pk_enumerate(sliceOf($inventory, null, setting('gear_backpack_LEGACY_GEAR_SLOTS'), null))) as [$row, $label]) {
        $qty = pk_re_fullmatch('(.+?) \\(([1-9]\\d*)\\)', $label);
        $values[('gear.' . fmt($row, null) . '.name')] = sliceOf((truth($qty) ? (fmt(at($qty, 1), null) . ' × ' . fmt(at($qty, 2), null)) : $label), null, 200, null);
    }
    return $inventory;
}

function npc_codex__spells($item, $values, $casters, $catalog) {
    $spell_notes = new Bag([], 'list');
    foreach (seq(method(at($item, 'sections'), 'get', 'Offense', new Bag([], 'list'))) as [$label, $text]) {
        if (truth(op('NotIn', 'Spell', $label))) {
            continue;
        }
        method($spell_notes, 'append', (fmt($label, null) . ' ' . fmt($text, null)));
        if (truth(!truth(method($label, 'endswith', new Bag(['Spells Prepared', 'Spells Known'], 'list'))))) {
            continue;
        }
        $base = at(method($label, 'split', ' Spells ', 1), 0);
        $key = npc_codex__class_id($base, $catalog);
        $prefix = 'spell';
        if (truth(op('In', $key, sliceOf($casters, 1, null, null)))) {
            $prefix = ('spellbook.' . fmt($key, null));
        }
        foreach (seq(new Bag([new Bag(['CL', 'caster_level'], 'list'), new Bag(['concentration', 'concentration'], 'list')], 'list')) as [$label, $field]) {
            if (truth((($number = npc_codex__read_number($text, $label)) !== null))) {
                if (truth(op('Eq', $prefix, 'spell'))) {
                    $values[$field] = pk_str($number);
                } else {
                    method(method($values, 'setdefault', 'published_caster_levels', mapping([])), 'setdefault', $key, mapping([]))[$field] = $number;
                }
            }
        }
        $splits = pk_list(method(setting('npc_codex_SPELL_LEVEL'), 'finditer', $text));
        foreach (seq(pk_enumerate($splits)) as [$index, $match]) {
            $end = (truth(op('Lt', op('Add', $index, 1), pk_len($splits))) ? method(at($splits, op('Add', $index, 1)), 'start') : pk_len($text));
            $names = method(pk_re_sub('(?<=[a-z])D\\b', '', sliceOf($text, method($match, 'end'), $end, null)), 'strip', ' ,;');
            $values[(fmt($prefix, null) . '.' . fmt(at($match, 1), null) . '.list')] = method('
', 'join', method(setting('npc_codex_COMMA'), 'split', $names));
            if (truth(op('Eq', $prefix, 'spell'))) {
                if (truth(($daily = pk_re_search('(\\d+)\\s*/\\s*day', ((truth($_v = at($match, 2))) ? $_v : ''))))) {
                    $values[('spell.' . fmt(at($match, 1), null) . '.daily')] = at($daily, 1);
                }
                $dc_values = pk_set(pk_re_findall('\\bDC\\s*(\\d+)', $names));
                if (truth(op('Eq', pk_len($dc_values), 1))) {
                    $values[('spell.' . fmt(at($match, 1), null) . '.dc')] = method($dc_values, 'pop');
                }
            }
        }
    }
    if (truth($spell_notes)) {
        $values['spell_notes'] = sliceOf(method('
', 'join', $spell_notes), null, 5000, null);
    }
}

function npc_codex__published_skills($text, $values, $targets, $catalog) {
    $names = (function() use (&$catalog) { $_out = new Bag([], 'map'); foreach (seq(method(at($catalog, 'skills'), 'items')) as [$key, $entry]) { $_out[method(at($entry, 'name'), 'casefold')] = $key; } return $_out; })();
    $used_specialties = pk_set();
    foreach (seq(method(setting('npc_codex_COMMA'), 'split', $text)) as $piece) {
        $match = pk_re_match(('([A-Za-z ]+?)\\s*(?:\\(([^()]*)\\))?\\s+(' . fmt(setting('npc_codex_SIGN'), null) . ')\\b'), method($piece, 'strip'));
        if (truth(!truth($match))) {
            continue;
        }
        [$name, $detail, $bonus] = method($match, 'groups');
        if (truth(((truth($_v = op('Eq', method($name, 'casefold'), 'knowledge'))) ? $detail : $_v))) {
            $keys = (function() use (&$detail, &$names) { $_out = new Bag([], 'list'); foreach (seq(method($detail, 'split', ',')) as $topic) { $_out[] = method($names, 'get', ('knowledge (' . fmt(method(method($topic, 'strip'), 'casefold'), null) . ')')); } return $_out; })();
        } else {
            $key = method($names, 'get', method($name, 'casefold'));
            if (truth(((truth($_v = op('In', $key, new Bag(['craft', 'perform', 'profession'], 'set')))) ? $detail : $_v))) {
                if (truth(op('In', $key, $used_specialties))) {
                    $key = op('Add', $key, '-2');
                }
                method($used_specialties, 'add', $key);
                $values[('skill.' . fmt($key, null) . '.specialty')] = sliceOf($detail, null, 200, null);
            }
            $keys = new Bag([$key], 'list');
        }
        foreach (seq(pk_filter(null, $keys)) as $key) {
            $targets[('skill.' . fmt($key, null) . '.total')] = npc_codex__read_number($bonus);
        }
    }
}

function npc_codex__make_character($item, $campaign, $catalog) {
    $classes = (function() use (&$catalog, &$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'classes')) as [$name, $level]) { $_out[] = new Bag([npc_codex__class_id($name, $catalog), $level], 'list'); } return $_out; })();
    $known = ((truth($_v = pk_bool($classes))) ? pk_all((function() use (&$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as [$key, $_]) { $_out[] = $key; } return $_out; })()) : $_v);
    $section_text = (function() use (&$item, &$label) { $_out = new Bag([], 'list'); foreach (seq(method(at($item, 'sections'), 'items')) as [$section, $fields]) { $_out[] = op('Add', op('Add', $section, '
'), method('
', 'join', (function() use (&$fields) { $_out = new Bag([], 'list'); foreach (seq($fields) as [$label, $text]) { $_out[] = (fmt($label, null) . ' ' . fmt($text, null)); } return $_out; })())); } return $_out; })();
    $source = ('Pathfinder RPG NPC Codex, p. ' . fmt(at($item, 'page'), null));
    $identity = (truth(at($item, 'cr')) ? ('CR ' . fmt(at($item, 'cr'), null) . ' · XP award ' . fmt(at($item, 'xp_award'), (','))) : ('Effective druid level ' . fmt(at($item, 'companion_level'), null)));
    if (truth(method($item, 'get', 'druid_only'))) {
        $identity = op('Add', $identity, ' (druid only)');
    }
    $notes = method('

', 'join', new Bag([(fmt($source, null) . '
' . fmt($identity, null) . '
' . fmt(npc_codex__class_label($item), null)), ...seq($section_text)], 'list'));
    $character = recordOf('Character', ...['name' => at($item, 'name'), 'ancestry' => at($item, 'ancestry'), 'class_name' => npc_codex__class_label($item), 'level' => at($item, 'level'), 'campaign_id' => attr($campaign, 'id'), 'owner_id' => attr($campaign, 'owner_id'), 'is_npc' => true, 'notes' => sliceOf($notes, null, 10000, null)]);
    $data = mapping([['calculation_version', 1], ['alignment', at($item, 'alignment')], ['size', at($item, 'size')], ['hp.total', pk_str(at($item, 'hp'))], ['hp.current', pk_str(at($item, 'hp'))]]);
    if (truth(pk_any((function() use (&$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as [$key, $_]) { $_out[] = $key; } return $_out; })()))) {
        $data['class_levels'] = (function() use (&$classes) { $_out = new Bag([], 'list'); foreach (seq($classes) as [$key, $level]) { if (!truth($key)) continue; $_out[] = new Bag([$key, $level], 'list'); } return $_out; })();
    }
    if (truth(!truth($known))) {
        $data['manual_class_progression'] = true;
    }
    foreach (seq(method(at($item, 'scores'), 'items')) as [$ability, $score]) {
        $data[('ability.' . fmt($ability, null) . '.score')] = pk_str($score);
    }
    $defense = pk_dict(at(at($item, 'sections'), 'Defense'));
    $offense = pk_dict(at(at($item, 'sections'), 'Offense'));
    $statistics = pk_dict(at(at($item, 'sections'), 'Statistics'));
    $header = pk_dict(method(at($item, 'sections'), 'get', 'Identity', new Bag([], 'list')));
    if (truth(($deity = pk_next((function() use (&$item) { $_out = new Bag([], 'list'); foreach (seq(at($item, 'classes')) as [$name, $_]) { if (!truth(pk_re_match('(?i)^(?:cleric|paladin) of ', $name))) continue; $_out[] = at(method($name, 'split', ' ', 2), 2); } return $_out; })(), '')))) {
        $data['deity'] = ((truth($_v = deities__deity_key($deity, method($catalog, 'get', 'deities', mapping([]))))) ? $_v : $deity);
    }
    if (truth(($languages = method($statistics, 'get', 'Languages')))) {
        $data['languages'] = sliceOf($languages, null, 5000, null);
    }
    $speed = npc_codex__read_number(method($offense, 'get', 'Speed', ''));
    if (truth(($speed !== null))) {
        $data['speed.armor'] = pk_str($speed);
        $data['speed.base'] = pk_str($speed);
    }
    foreach (seq(new Bag(['fly', 'burrow', 'climb', 'swim'], 'list')) as $movement) {
        if (truth((($movement_speed = npc_codex__read_number(method($offense, 'get', 'Speed', ''), ('\\b' . fmt($movement, null)))) !== null))) {
            $data[('speed.' . fmt($movement, null))] = pk_str($movement_speed);
        }
    }
    if (truth((($sr = npc_codex__read_number(method(' ', 'join', method($defense, 'values')), '\\bSR')) !== null))) {
        $data['resistance.spell'] = pk_str($sr);
    }
    if (truth(($damage_reduction = pk_re_search('\\bDR\\s+(\\d+)\\s*/\\s*([^;,]+)', method(' ', 'join', method($defense, 'values')))))) {
        [$data['resistance.0.damage'], $data['resistance.0.bypass']] = method($damage_reduction, 'groups');
    }
    $attacks = at($statistics, 'Base Atk');
    $data['bab'] = pk_str(npc_codex__read_number($attacks));
    $saves = at($defense, 'Fort');
    $targets = mapping([['initiative.total', npc_codex__read_number(method($header, 'get', 'Init', ''))], ['save.fortitude.total', npc_codex__read_number($saves)], ['save.reflex.total', npc_codex__read_number($saves, '\\bRef')], ['save.will.total', npc_codex__read_number($saves, '\\bWill')], ['cmb.total', npc_codex__read_number($attacks, '\\bCMB')], ['cmd.total', npc_codex__read_number($attacks, '\\bCMD')]]);
    if (truth(!truth($known))) {
        foreach (seq(new Bag([new Bag(['fortitude', 'con'], 'list'), new Bag(['reflex', 'dex'], 'list'), new Bag(['will', 'wis'], 'list')], 'list')) as [$name, $ability]) {
            $score = at(at($item, 'scores'), $ability);
            $data[('save.' . fmt($name, null) . '.base')] = pk_str(op('Sub', ((truth($_v = at($targets, ('save.' . fmt($name, null) . '.total')))) ? $_v : 0), op('FloorDiv', op('Sub', $score, 10), 2)));
        }
    }
    $armor = pk_re_search('\\s*\\((.*)\\)', at($defense, 'AC'));
    $components = (function() use (&$armor) { $_out = new Bag([], 'map'); foreach (seq(pk_re_findall('([+–−-]\\s*\\d+)\\s+(armor|shield|natural|deflection|dodge)\\b', (truth($armor) ? at($armor, 1) : ''), 2)) as [$amount, $name]) { $_out[method($name, 'casefold')] = npc_codex__read_number($amount); } return $_out; })();
    foreach (seq(new Bag(['natural', 'deflection', 'dodge'], 'list')) as $label) {
        if (truth(op('In', $label, $components))) {
            $data[('ac.' . fmt($label, null))] = pk_str(at($components, $label));
        }
    }
    $inventory = npc_codex__equipment_rows($data, $offense, $statistics);
    foreach (seq(pk_enumerate(new Bag(['armor', 'shield'], 'list'))) as [$row, $label]) {
        if (truth(!truth(method($components, 'get', $label)))) {
            continue;
        }
        $pattern = (truth(op('Eq', $label, 'armor')) ? setting('npc_codex_ARMOR_NAME') : setting('npc_codex_SHIELD_NAME'));
        $name = pk_next((function() use (&$inventory, &$pattern) { $_out = new Bag([], 'list'); foreach (seq($inventory) as $name) { if (!truth(((truth($_v = method($pattern, 'search', $name))) ? !truth(pk_re_match('(?i)(?:wands?|scrolls?|potions?|oils?) of\\b', $name)) : $_v))) continue; $_out[] = $name; } return $_out; })(), '');
        if (truth(!truth($name))) {
            continue;
        }
        $data[('armor.' . fmt($row, null) . '.name')] = sliceOf($name, null, 200, null);
        $data[('armor.' . fmt($row, null) . '.type')] = $label;
        $data[('armor.' . fmt($row, null) . '.bonus')] = pk_str(at($components, $label));
        $data[('armor.' . fmt($row, null) . '.equipped')] = '1';
    }
    $targets['ac.total'] = npc_codex__read_number(at($defense, 'AC'));
    $casters = class_catalog__casting_class_keys($catalog, (function() use (&$classes) { $_out = new Bag([], 'map'); foreach (seq($classes) as [$key, $level]) { if (!truth($key)) continue; $_out[$key] = $level; } return $_out; })());
    npc_codex__spells($item, $data, $casters, $catalog);
    $feats = method(setting('npc_codex_COMMA'), 'split', method($statistics, 'get', 'Feats', ''));
    foreach (seq(pk_enumerate(pk_filter(null, sliceOf($feats, null, 56, null)))) as [$row, $feat]) {
        $data[('feature.' . fmt($row, null))] = sliceOf(method($feat, 'strip'), null, 500, null);
    }
    npc_codex__published_skills(method($statistics, 'get', 'Skills', ''), $data, $targets, $catalog);
    $character->play_data = $data;
    $owner = pk_SimpleNamespace(...['name' => '']);
    $initial = deluxe_sheet__sheet_values($character, $owner, ...['progression_catalog' => $catalog]);
    gear_backpack__seed_backpack($character, $initial, rule_catalog__character_catalog($character));
    $initial = deluxe_sheet__sheet_values($character, $owner, ...['progression_catalog' => $catalog]);
    if (truth(($speed !== null))) {
        $initial['speed.armor'] = pk_str($speed);
    }
    $ac_delta = op('Sub', at($targets, 'ac.total'), pk_int(at($initial, 'ac.total')));
    foreach (seq(method($targets, 'items')) as [$key, $target]) {
        if (truth(($target === null))) {
            continue;
        }
        $base = pk_Decimal(((truth($_v = at($initial, $key))) ? $_v : '0'));
        $misc = op('Add', method($key, 'removesuffix', '.total'), '.misc');
        $initial[$misc] = pk_str(op('Sub', op('Add', pk_Decimal(((truth($_v = at($initial, $misc))) ? $_v : '0')), $target), $base));
        attr($character, 'play_data')[$misc] = at($initial, $misc);
    }
    method(attr($character, 'play_data'), 'update', equipment_effects__persist_effects($character, $initial));
    foreach (seq(new Bag([new Bag(['ac.touch', 'touch'], 'list'), new Bag(['ac.flat', 'flat-footed'], 'list')], 'list')) as [$field, $label]) {
        $target = npc_codex__read_number(at($defense, 'AC'), $label);
        if (truth(($target !== null))) {
            $offset = op('Sub', op('Sub', $target, pk_int(at($initial, $field))), $ac_delta);
            if (truth($offset)) {
                method(attr($character, 'play_data'), 'setdefault', 'published_ac_adjustments', mapping([]))[$field] = $offset;
            }
        }
    }
    return $character;
}
