<?php

function trait_rules__racial_skill_bonus($race, $skill) {
    if (truth(((truth($_v = op('Eq', $skill, 'perception'))) ? op('In', $race, new Bag(['elf', 'half-elf', 'gnome', 'halfling'], 'set')) : $_v))) {
        return 2;
    }
    if (truth(((truth($_v = op('Eq', $skill, 'intimidate'))) ? op('Eq', $race, 'half-orc') : $_v))) {
        return 2;
    }
    if (truth(((truth($_v = op('In', $skill, new Bag(['acrobatics', 'climb'], 'set')))) ? op('Eq', $race, 'halfling') : $_v))) {
        return 2;
    }
    return 0;
}

function trait_rules__class_skill_bonus($class_id, $level, $skill) {
    if (truth(((truth($_v = op('In', $class_id, new Bag(['bard', 'skald'], 'set')))) ? method($skill, 'startswith', 'knowledge-') : $_v))) {
        return pk_max(1, op('FloorDiv', $level, 2));
    }
    if (truth(((truth($_v = op('Eq', $class_id, 'inquisitor'))) ? op('In', $skill, new Bag(['intimidate', 'sense-motive'], 'set')) : $_v))) {
        return pk_max(1, op('FloorDiv', $level, 2));
    }
    if (truth(((truth($_v = op('Eq', $class_id, 'mesmerist'))) ? op('Eq', $skill, 'bluff') : $_v))) {
        return pk_max(1, op('FloorDiv', $level, 2));
    }
    if (truth(((truth($_v = op('In', $class_id, new Bag(['rogue', 'rogue-unchained', 'investigator'], 'set')))) ? op('Eq', $skill, 'disable-device') : $_v))) {
        return pk_max(1, op('FloorDiv', $level, 2));
    }
    return 0;
}

function trait_rules__load_category($strength, $size, $weight) {
    if (truth(((truth($_v = ($strength === null))) ? $_v : ((truth($_v = ($weight === null))) ? $_v : ((truth($_v = op('Lt', $strength, 1))) ? $_v : op('GtE', $strength, 100)))))) {
        return 'unknown';
    }
    $strength = pk_floor($strength);
    $tens = pk_max(0, op('FloorDiv', op('Sub', $strength, 20), 10));
    [$light, $medium] = at(setting('trait_rules_LOAD_LIMITS'), op('Sub', $strength, op('Mult', $tens, 10)));
    $scale = op('Mult', method(setting('trait_rules_SIZE_LOAD'), 'get', $size, 1), op('Pow', 4, $tens));
    if (truth(op('LtE', $weight, op('Mult', $light, $scale)))) {
        return 'light';
    }
    return (truth(op('LtE', $weight, op('Mult', $medium, $scale))) ? 'medium' : 'heavy');
}

function trait_rules__armor_training($class_id, $level) {
    return (truth(op('Eq', $class_id, 'fighter')) ? pk_min(4, op('FloorDiv', op('Add', $level, 1), 4)) : 0);
}

function trait_rules__nimble($class_id, $level, $armor, $load) {
    if (truth(((truth($_v = op('NotIn', $armor, new Bag([null, 'light'], 'set')))) ? $_v : op('In', $load, new Bag(['medium', 'heavy'], 'set'))))) {
        return 0;
    }
    if (truth(op('Eq', $class_id, 'gunslinger'))) {
        return op('FloorDiv', op('Add', $level, 2), 4);
    }
    if (truth(op('Eq', $class_id, 'swashbuckler'))) {
        return op('FloorDiv', op('Add', $level, 1), 4);
    }
    if (truth(op('Eq', $class_id, 'brawler'))) {
        return pk_sum((function() use (&$level) { $_out = new Bag([], 'list'); foreach (seq(new Bag([4, 9, 13, 18], 'list')) as $threshold) { $_out[] = op('GtE', $level, $threshold); } return $_out; })());
    }
    return 0;
}

function trait_rules__fighter_weapon_groups() {
    return setting('trait_rules_FIGHTER_WEAPON_GROUPS');
}

function trait_rules__weapon_group_name($name) {
    $key = method(' ', 'join', method(method(method($name, 'casefold'), 'replace', ',', ''), 'split'));
    $aliases = mapping([['heavy blades', 'blades heavy'], ['light blades', 'blades light']]);
    return method(setting('trait_rules_WEAPON_GROUP_NAMES'), 'get', method($aliases, 'get', $key, $key));
}

function trait_rules__trained_weapon_groups($character) {
    if (truth(class_abilities__removed_class_ability($character, 'Weapon Training', 'fighter'))) {
        return mapping([]);
    }
    $groups = mapping([]);
    foreach (seq(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'advancement_history', new Bag([], 'list'))) as $entry) {
        foreach (seq(at($entry, 'choices')) as $choice) {
            if (truth(method(method(at($choice, 'feature'), 'casefold'), 'startswith', 'weapon training'))) {
                $group = trait_rules__weapon_group_name(at($choice, 'choice'));
                if (truth($group)) {
                    method($groups, 'setdefault', $group, method($entry, 'get', 'class_level', at($entry, 'level')));
                }
            }
        }
    }
    return $groups;
}

function trait_rules__fighter_weapon_bonus($groups, $item, $level) {
    $names = (function() use (&$item) { $_out = new Bag([], 'set'); foreach (seq(new Bag([method($item, 'get', 'name', ''), ...seq(method($item, 'get', 'aliases', new Bag([], 'list')))], 'list')) as $name) { $_out[] = method($name, 'casefold'); } return $_out; })();
    return pk_max((function() use (&$groups, &$level, &$names) { $_out = new Bag([], 'list'); foreach (seq(method($groups, 'items')) as [$group, $earned]) { if (!truth(((truth($_v = op('LtE', $earned, $level))) ? op('BitAnd', $names, at(setting('trait_rules_FIGHTER_WEAPON_GROUPS'), $group)) : $_v))) continue; $_out[] = op('Add', 1, op('FloorDiv', op('Sub', $level, $earned), 4)); } return $_out; })(), ...['default' => 0]);
}
