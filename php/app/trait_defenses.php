<?php

function trait_defenses__trait_defenses($character, $values) {
    $catalog = rule_catalog__character_catalog($character);
    $race = method(sheet_calculations__base_speed_race($character), 'get', 'name', '');
    $race_url = ('https://www.aonprd.com/RacesDisplay.aspx?ItemName=' . fmt(pk_quote($race), null));
    $rows = mapping([]);
    $add = function($situation, $checks, $feature, $url, $bonus = null, $result = null, $formula = '', $class_id = null, $dice = 0) use (&$character, &$rows) {
        if (truth(((truth($_v = $class_id)) ? class_abilities__removed_class_ability($character, $feature, $class_id) : $_v))) {
            return null;
        }
        foreach (seq($checks) as $check) {
            $key = new Bag([$situation, $check], 'list');
            $row = method($rows, 'setdefault', $key, mapping([['situation', $situation], ['check', $check], ['sources', new Bag([], 'list')], ['bonus', 0], ['result', ''], ['formula', ''], ['dice', 0]]));
            method(at($row, 'sources'), 'append', mapping([['name', $feature], ['url', $url], ['bonus', $bonus]]));
            if (truth(($bonus !== null))) {
                $row['bonus'] = op('Add', at($row, 'bonus'), $bonus);
            }
            if (truth($result)) {
                $row['result'] = $result;
            }
            if (truth($formula)) {
                $row['formula'] = $formula;
            }
            $row['dice'] = op('Add', at($row, 'dice'), $dice);
        }
    };
    if (truth(op('Eq', $race, 'Dwarf'))) {
        $add('Poison', setting('trait_defenses_SAVES'), 'Hardy', $race_url, 2);
        $add('Spells or spell-like abilities', setting('trait_defenses_SAVES'), 'Hardy', $race_url, 2);
        $add('Bull rush or trip while standing on the ground', new Bag(['CMD'], 'list'), 'Stability', $race_url, 4);
        $add('Attacks from giants', new Bag(['AC', 'Touch AC'], 'list'), 'Defensive Training', $race_url, 4);
        $add('Unusual stonework', new Bag(['Perception'], 'list'), 'Stonecunning', $race_url, 2);
        $add('Nonmagical precious metals or gemstones', new Bag(['Appraise'], 'list'), 'Greed', $race_url, 2);
    }
    if (truth(op('Eq', $race, 'Gnome'))) {
        $add('Attacks from giants', new Bag(['AC', 'Touch AC'], 'list'), 'Defensive Training', $race_url, 4);
        $add('Illusion spells or effects', setting('trait_defenses_SAVES'), 'Illusion Resistance', $race_url, 2);
    }
    if (truth(op('In', $race, new Bag(['Elf', 'Half-Elf'], 'set')))) {
        $add('Enchantment spells or effects', setting('trait_defenses_SAVES'), 'Elven Immunities', $race_url, 2);
        $add('Magical sleep', new Bag(['Immunity'], 'list'), 'Elven Immunities', $race_url, ...['result' => 'Immune']);
        if (truth(op('Eq', $race, 'Elf'))) {
            $add('Identify properties of magic items', new Bag(['Spellcraft'], 'list'), 'Elven Magic', $race_url, 2);
            $add('Overcome spell resistance', new Bag(['Caster level check'], 'list'), 'Elven Magic', $race_url, 2);
        }
    }
    if (truth(op('Eq', $race, 'Halfling'))) {
        $add('Fear', setting('trait_defenses_SAVES'), 'Fearless', $race_url, 2);
    }
    foreach (seq(method(class_catalog__character_classes($character, $catalog), 'items')) as [$class_id, $level]) {
        $class_url = weapons__safe_weapon_url(at(class_catalog__class_profile($catalog, $class_id), 'url'));
        $add_class = function($situation, $checks, $feature, $url, ...$_kw) use (&$add, &$class_id) {
    $kwargs = new Bag(array_filter($_kw, "is_string", ARRAY_FILTER_USE_KEY));
    $args = pk_list(array_filter($_kw, "is_int", ARRAY_FILTER_USE_KEY));
            $add(...[$situation, $checks, $feature, $url, ...seq($args)], ...['class_id' => $class_id, ...pairs($kwargs)]);
        };
        if (truth(((truth($_v = op('Eq', $class_id, 'fighter'))) ? op('GtE', $level, 2) : $_v))) {
            $add_class('Fear', new Bag(['Will'], 'list'), 'Bravery', $class_url, op('Add', 1, op('FloorDiv', op('Sub', $level, 2), 4)));
        }
        if (truth(((truth($_v = op('In', $class_id, new Bag(['barbarian', 'barbarian-unchained', 'rogue', 'rogue-unchained', 'investigator'], 'set')))) ? op('GtE', $level, 3) : $_v))) {
            $danger = method($class_id, 'endswith', '-unchained');
            $name = (truth($danger) ? 'Danger Sense' : 'Trap Sense');
            $add_class('Traps', new Bag(['Reflex', 'AC', 'Touch AC'], 'list'), $name, $class_url, op('FloorDiv', $level, 3));
            if (truth($danger)) {
                $add_class('Avoid being surprised by a foe', new Bag(['Perception'], 'list'), $name, $class_url, op('FloorDiv', $level, 3));
            }
        }
        if (truth(((truth($_v = op('In', $class_id, new Bag(['bard', 'skald'], 'set')))) ? op('GtE', $level, 2) : $_v))) {
            $add_class('Bardic performance, sonic, or language-dependent effects', setting('trait_defenses_SAVES'), 'Well-Versed', $class_url, 4);
        }
        if (truth(((truth($_v = op('In', $class_id, new Bag(['alchemist', 'investigator'], 'set')))) ? op('GtE', $level, 2) : $_v))) {
            if (truth(op('GtE', $level, (truth(op('Eq', $class_id, 'alchemist')) ? 10 : 11)))) {
                $add_class('Poison', new Bag(['Immunity'], 'list'), 'Poison Immunity', $class_url, ...['result' => 'Immune']);
            } else {
                $add_class('Poison', setting('trait_defenses_SAVES'), 'Poison Resistance', $class_url, pk_min(6, op('Add', 2, op('Mult', 2, op('FloorDiv', op('Sub', $level, 2), 3)))));
            }
        }
        if (truth(((truth($_v = op('Eq', $class_id, 'druid'))) ? op('GtE', $level, 9) : $_v))) {
            $add_class('Poison', new Bag(['Immunity'], 'list'), 'Venom Immunity', $class_url, ...['result' => 'Immune']);
        }
        if (truth(op('In', $class_id, new Bag(['monk', 'monk-unchained'], 'set')))) {
            if (truth(op('GtE', $level, (truth(op('Eq', $class_id, 'monk')) ? 3 : 4)))) {
                $add_class('Enchantment spells or effects', setting('trait_defenses_SAVES'), 'Still Mind', $class_url, 2);
            }
            if (truth(op('GtE', $level, 5))) {
                $add_class('Disease', new Bag(['Immunity'], 'list'), 'Purity of Body', $class_url, ...['result' => 'Immune']);
            }
        }
        if (truth(((truth($_v = op('Eq', $class_id, 'monk'))) ? op('GtE', $level, 13) : $_v))) {
            $add_class('Spells subject to spell resistance', new Bag(['Spell resistance'], 'list'), 'Diamond Soul', $class_url, ...['result' => pk_str(op('Add', $level, 10)), 'formula' => 'Monk level + 10']);
        }
        if (truth(((truth($_v = op('Eq', $class_id, 'paladin'))) ? op('GtE', $level, 3) : $_v))) {
            $add_class('Fear while conscious', new Bag(['Immunity'], 'list'), 'Aura of Courage', $class_url, ...['result' => 'Immune']);
            $add_class('Disease', new Bag(['Immunity'], 'list'), 'Divine Health', $class_url, ...['result' => 'Immune']);
            if (truth(op('GtE', $level, 8))) {
                $add_class('Charm spells or spell-like abilities while conscious', new Bag(['Immunity'], 'list'), 'Aura of Resolve', $class_url, ...['result' => 'Immune']);
            }
        }
        if (truth(((truth($_v = op('In', $class_id, new Bag(['barbarian', 'barbarian-unchained', 'bloodrager'], 'set')))) ? op('GtE', $level, 7) : $_v))) {
            $add_class('Damage reduction', new Bag(['DR'], 'list'), 'Damage Reduction', $class_url, ...['result' => (fmt(op('Add', 1, op('FloorDiv', op('Sub', $level, 7), 3)), null) . '/–'), 'formula' => '1 at level 7, plus 1 every 3 levels thereafter']);
        }
        if (truth(op('In', $class_id, new Bag(['ninja', 'rogue', 'rogue-unchained'], 'set')))) {
            $add_class('Qualifying sneak attack', new Bag(['Extra damage'], 'list'), 'Sneak Attack', $class_url, ...['dice' => op('FloorDiv', op('Add', $level, 1), 2), 'formula' => '1d6 at level 1, plus 1d6 every 2 levels']);
        }
        if (truth(((truth($_v = op('Eq', $class_id, 'slayer'))) ? op('GtE', $level, 3) : $_v))) {
            $add_class('Qualifying sneak attack', new Bag(['Extra damage'], 'list'), 'Sneak Attack', $class_url, ...['dice' => op('FloorDiv', $level, 3), 'formula' => '1d6 at level 3, plus 1d6 every 3 levels']);
        }
        if (truth(((truth($_v = op('Eq', $class_id, 'investigator'))) ? op('GtE', $level, 4) : $_v))) {
            $add_class('Studied strike against the studied target', new Bag(['Extra damage'], 'list'), 'Studied Strike', $class_url, ...['result' => ('+' . fmt(op('FloorDiv', op('Sub', $level, 2), 2), null) . 'd6'), 'formula' => '1d6 at level 4, plus 1d6 every 2 levels']);
        }
    }
    $fields = (function() { $_out = new Bag([], 'map'); foreach (seq(setting('trait_defenses_SAVES')) as $save) { $_out[$save] = ('save.' . fmt(method($save, 'lower'), null) . '.total'); } return $_out; })();
    method($fields, 'update', mapping([['AC', 'ac.total'], ['Touch AC', 'ac.touch'], ['CMD', 'cmd.total'], ['Perception', 'skill.perception.total'], ['Appraise', 'skill.appraise.total'], ['Spellcraft', 'skill.spellcraft.total']]));
    foreach (seq(method($rows, 'values')) as $row) {
        $base = method($values, 'get', method($fields, 'get', at($row, 'check'), ''), '');
        if (truth(($dice = method($row, 'pop', 'dice')))) {
            $row['result'] = ('+' . fmt($dice, null) . 'd6');
            if (truth(op('Gt', pk_len(at($row, 'sources')), 1))) {
                $row['formula'] = 'Add sneak attack dice from each class.';
            }
        }
        if (truth(!truth(at($row, 'result')))) {
            $bonus = (fmt(at($row, 'bonus'), ('+')));
            $row['result'] = (truth(op('NotEq', $base, '')) ? (fmt(op('Add', pk_Decimal($base), at($row, 'bonus')), ('+f'))) : $bonus);
            if (truth(op('NotEq', $base, ''))) {
                $row['formula'] = (fmt($base, null) . ' sheet total ' . fmt($bonus, null) . ' situational bonus');
            } else {
                $row['formula'] = (fmt($bonus, null) . ' to the applicable check');
            }
        }
    }
    return pk_list(method($rows, 'values'));
}
