<?php

function npc_codex_links__codex_source($key) {
    $original = method(npc_codex__entries(), 'get', $key);
    if (truth(((truth($_v = !truth($original))) ? $_v : op('Eq', at($original, 'category'), 'Iconic')))) {
        return '';
    }
    if (truth(op('Eq', at($original, 'category'), 'Animal companion'))) {
        return 'https://legacy.aonprd.com/npcCodex/appendix.html#appendix-1-animal-companions';
    }
    $name = method(method(at($original, 'name'), 'replace', ' Of ', ' of '), 'replace', ' of The ', ' of the ');
    return op('Add', op('Add', setting('monster_links_AON'), 'NPCDisplay.aspx?ItemName='), pk_quote($name, ...['safe' => '']));
}

function npc_codex_links__codex_value($heading, $label, $text, $features) {
    if (truth(op('In', $label, new Bag(['domain', 'domains', 'bloodline'], 'list')))) {
        yield from seq(monster_links__parts($text, new Bag([], 'list'), (truth(op('Eq', $label, 'bloodline')) ? setting('npc_codex_links_BLOODLINES') : setting('npc_codex_links_DOMAINS'))));
        return null;
    }
    $groups = monster_links__field_groups($heading, $label, $text);
    if (truth(op('Eq', $label, 'init'))) {
        $groups = new Bag(['skills', 'abilities', 'spells'], 'list');
    } else {
        if (truth(op('In', $label, new Bag(['base statistics', 'raging statistics'], 'set')))) {
            $groups = new Bag(['gear', 'skills', 'feats', 'abilities', 'spells'], 'list');
        }
    }
    $use_features = ((truth($_v = op('In', $label, new Bag(['sq', 'special attacks', 'defensive abilities', 'ac', 'base statistics', 'raging statistics', 'hp', 'fort'], 'set')))) ? $_v : op('In', 'spell-like abilities', $label));
    $domain = (truth(op('In', 'spells', $label)) ? pk_re_search('\\bDomains? (?!spell\\b)', $text) : null);
    yield from seq(monster_links__parts((truth($domain) ? sliceOf($text, null, method($domain, 'end'), null) : $text), $groups, (truth($use_features) ? $features : mapping([]))));
    if (truth($domain)) {
        yield from seq(monster_links__parts(sliceOf($text, method($domain, 'end'), null, null), new Bag([], 'list'), setting('npc_codex_links_DOMAINS')));
    }
}

function npc_codex_links__codex_fields($heading, $fields, $features) {
    foreach (seq($fields) as [$label, $value]) {
        yield new Bag([monster_links__stat_label($label, mapping([])), npc_codex_links__codex_value(method($heading, 'casefold'), method($label, 'casefold'), $value, $features)], 'list');
    }
}

function npc_codex_links__codex_references($key, $entry) {
    $ancestry = monster_links__normalize(at($entry, 'ancestry'));
    $races = (function() { $_out = new Bag([], 'map'); foreach (seq(method(setting('pf1_data_RACES'), 'items')) as [$race, $data]) { $_out[$race] = op('Add', op('Add', setting('monster_links_AON'), 'RacesDisplay.aspx?ItemName='), pk_quote(at($data, 'name'))); } return $_out; })();
    $features = (function() use (&$ancestry, &$races) { $_out = new Bag([], 'map'); foreach (seq(method(setting('feature_links_RACIAL_ABILITIES'), 'get', $ancestry, new Bag([], 'list'))) as $name) { $_out[monster_links__normalize($name)] = at($races, $ancestry); } return $_out; })();
    $classes = (function() { $_out = new Bag([], 'map'); foreach (seq(setting('npc_codex_links_PRESTIGE')) as $name) { $_out[monster_links__normalize($name)] = op('Add', op('Add', setting('monster_links_AON'), 'PrestigeClassesDisplay.aspx?ItemName='), pk_quote($name)); } return $_out; })();
    $deities = at(reference_links__reference_links(), 'deities');
    foreach (seq(at($entry, 'classes')) as [$name, $_]) {
        [$base, $_, $deity] = method(monster_links__normalize($name), 'partition', ' of ');
        $class_id = (truth(op('In', $base, setting('npc_codex_WIZARD_SCHOOLS'))) ? 'wizard' : method($base, 'replace', ' ', '-'));
        if (truth(((truth($_v = $deity)) ? ($url = method($deities, 'get', method($deity, 'replace', ' ', '-'))) : $_v))) {
            $classes[$deity] = $url;
        }
        if (truth(op('NotIn', $class_id, setting('pf1_data_CLASSES')))) {
            continue;
        }
        $profile = at(setting('pf1_data_CLASSES'), $class_id);
        $classes[$base] = at($profile, 'url');
        foreach (seq(method(feature_links__aon_class_feature_headings(), 'get', $class_id, mapping([]))) as $ability) {
            if (truth(($url = feature_links__class_feature_reference($class_id, $profile, $ability)))) {
                $features[$ability] = $url;
            }
        }
    }
    return mapping([['source', npc_codex_links__codex_source($key)], ['ancestry', monster_links__parts(at($entry, 'ancestry'), new Bag(['types'], 'list'), $races)], ['classes', monster_links__parts(npc_codex__class_label($entry), new Bag([], 'list'), $classes)], ['sections', (function() use (&$entry, &$features) { $_out = new Bag([], 'map'); foreach (seq(method(at($entry, 'sections'), 'items')) as [$heading, $fields]) { if (!truth($fields)) continue; $_out[$heading] = npc_codex_links__codex_fields($heading, $fields, $features); } return $_out; })()]]);
}
