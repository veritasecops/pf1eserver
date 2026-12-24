<?php

function pf1_data__class_record($name, $hd, $ranks, $bab, $saves, $wealth, $skills, $caster = '', $group = 'Core', $choices = '', $automatic = UNSET_ARG, $bonus = '') {
    if ($automatic === UNSET_ARG) $automatic = new Bag([], 'list');
    $keys = method($skills, 'split');
    if (truth(op('In', 'knowledge-all', $keys))) {
        method($keys, 'remove', 'knowledge-all');
        $keys = op('Add', $keys, setting('pf1_data_KNOWLEDGE'));
    }
    return mapping([['name', $name], ['hd', $hd], ['ranks', $ranks], ['bab', $bab], ['saves', $saves], ['wealth_dice', $wealth], ['skills', $keys], ['caster', $caster], ['group', $group], ['choices', $choices], ['automatic_feats', pk_list($automatic)], ['bonus_feat', $bonus], ['url', reference_links__class_reference($name)]]);
}
