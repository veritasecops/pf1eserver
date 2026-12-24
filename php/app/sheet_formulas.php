<?php

function sheet_formulas__sheet_formulas($character, $values, $progression_catalog = null) {
    $locked = sheet_calculations__calculated_fields($character, $values, $progression_catalog);
    $race = sheet_calculations__base_speed_race($character);
    $speed_source = (truth($race) ? ('Base speed is ' . fmt(at($race, 'speed'), null) . ' ft. because ' . fmt(at($race, 'name'), null) . ' has a racial land speed of ' . fmt(at($race, 'speed'), null) . ' ft. This is the speed before class bonuses, armor, or other movement adjustments.') : 'The character’s previously recorded base speed is preserved because a supported race could not be identified.');
    $formulas = mapping([['level', 'Character level is the last completed level. XP on the campaign track unlocks the next level-up wizard.'], ['next_level', 'Total XP required for the next level on the campaign advancement track. Blank at level 20.'], ['load.total', 'Add the weights of the gear shown here. The total stays blank while an entry has an unknown weight.'], ['speed.base', $speed_source], ['player', 'The name of the account that owns this character.'], ['class_name', 'The class or combination of classes recorded for this character.'], ['initiative.total', 'Initiative = Dexterity modifier + miscellaneous modifier + Wisdom modifier for Inquisitors with Cunning Initiative.'], ['initiative.dex', 'Use the Dexterity modifier. If a temporary Dexterity score is entered, use its modifier instead.'], ['cmb.total', 'Combat maneuver bonus = base attack bonus + Strength modifier + combat maneuver size modifier + miscellaneous modifier.'], ['cmd.total', 'Combat maneuver defense = 10 + base attack bonus + Strength modifier + Dexterity modifier + combat maneuver size modifier + miscellaneous modifier.'], ['ac.armor', 'Use the Armor Class bonus of the equipped armor. With no armor equipped, use 0.'], ['ac.shield', 'Use the Armor Class bonus of the equipped shield. With no shield equipped, use 0.'], ['ac.dex', 'Use the current Dexterity modifier, including temporary Dexterity when entered. A positive bonus is limited by the lowest applicable cap from armor, shield, or carried load.'], ['ac.total', 'Armor Class = 10 + armor bonus + shield bonus + recorded Dexterity modifier + size modifier + natural armor + deflection + dodge + miscellaneous modifier.'], ['ac.touch', 'Touch Armor Class = 10 + recorded Dexterity modifier + size modifier + deflection + dodge + miscellaneous modifier. Armor, shield, and natural armor bonuses are excluded.'], ['ac.flat', 'Flat-footed Armor Class = 10 + armor bonus + shield bonus + size modifier + natural armor + deflection + miscellaneous modifier. Add the recorded Dexterity modifier only if it is negative; omit dodge bonuses.'], ['ac.size', 'Use the Armor Class size modifier for the entered size: Fine +8, Diminutive +4, Tiny +2, Small +1, Medium 0, Large −1, Huge −2, Gargantuan −4, Colossal −8.'], ['skill_points.total', 'Skill points per level = class base skill points + Intelligence modifier, with a minimum of 1, then add the miscellaneous skill point modifier.'], ['skill_points.int', 'Use the Intelligence modifier, or its temporary modifier when a temporary Intelligence score is entered.'], ['skill_points.base', 'The base skill points per level supplied by the character’s class.'], ['hp.total', 'First-level hit points = the class’s full Hit Die + Constitution modifier (minimum 1), then add the recorded favored-class hit point bonus and supported feat hit point bonuses. A temporary Constitution score uses its temporary modifier.'], ['bab', 'The first-level base attack bonus saved by the character creation wizard for this class.']]);
    if (truth(op('Gt', pk_len(class_catalog__character_classes($character, ((truth($_v = $progression_catalog)) ? $_v : rule_catalog__character_catalog($character)))), 1))) {
        $formulas['bab'] = 'Add the base attack bonus from each class at its recorded class level.';
    }
    foreach (seq(method(setting('pf1_data_ABILITIES'), 'items')) as [$ability, $label]) {
        $formulas[('ability.' . fmt($ability, null) . '.mod')] = (fmt($label, null) . ' modifier = (' . fmt($label, null) . ' score − 10) ÷ 2, rounded down. For example, a score of 9 gives −1.');
        $formulas[('ability.' . fmt($ability, null) . '.temp_mod')] = ('Temporary ' . fmt($label, null) . ' modifier = (temporary ' . fmt($label, null) . ' score − 10) ÷ 2, rounded down. Leave the temporary score blank when no temporary score applies.');
    }
    foreach (seq(new Bag(['cmb', 'cmd'], 'list')) as $kind) {
        $formulas[(fmt($kind, null) . '.bab')] = 'Use the character’s base attack bonus.';
        $formulas[(fmt($kind, null) . '.str')] = 'Use the Strength modifier, or its temporary modifier when a temporary Strength score is entered.';
        $formulas[(fmt($kind, null) . '.size')] = 'Use the combat maneuver size modifier, the opposite of the Armor Class size modifier: Small −1, Medium 0, Large +1, and so on.';
    }
    $formulas['cmb.bab'] = 'Use base attack bonus. Maneuver Training uses the monk’s class level in place of the monk’s share of base attack bonus.';
    $formulas['cmd.dex'] = at($formulas, 'initiative.dex');
    foreach (seq(new Bag([new Bag(['fortitude', 'Constitution'], 'list'), new Bag(['reflex', 'Dexterity'], 'list'), new Bag(['will', 'Wisdom'], 'list')], 'list')) as [$save, $ability]) {
        $formulas[('save.' . fmt($save, null) . '.total')] = (fmt(method($save, 'capitalize'), null) . ' save = class save bonus + ' . fmt($ability, null) . ' modifier + magic modifier + miscellaneous modifier + applicable standing ancestry and class bonuses.');
        $formulas[('save.' . fmt($save, null) . '.ability')] = ('Use the ' . fmt($ability, null) . ' modifier, or its temporary modifier when a temporary ' . fmt($ability, null) . ' score is entered.');
        $formulas[('save.' . fmt($save, null) . '.base')] = ('Add the base ' . fmt(method($save, 'capitalize'), null) . ' save bonus from each class at its recorded class level.');
    }
    foreach (seq(method(at(rule_catalog__character_catalog($character), 'skills'), 'items')) as [$skill, $meta]) {
        $ability = at(setting('pf1_data_ABILITIES'), at($meta, 'ability'));
        foreach (seq((truth(op('In', $skill, new Bag(['craft', 'perform', 'profession'], 'set'))) ? new Bag([$skill, op('Add', $skill, '-2')], 'list') : new Bag([$skill], 'list'))) as $row) {
            $formulas[('skill.' . fmt($row, null) . '.ability')] = ('Use the ' . fmt($ability, null) . ' modifier, or its temporary modifier when a temporary ' . fmt($ability, null) . ' score is entered.');
            $formulas[('skill.' . fmt($row, null) . '.total')] = (fmt(at($meta, 'name'), null) . ' total = ' . fmt($ability, null) . ' modifier + invested ranks + miscellaneous modifier. Add +3 if this is a class skill and at least one rank is invested. Add standing ancestry, class feature, and size bonuses where applicable. The miscellaneous field holds recorded feat, equipment, and other adjustments.');
        }
    }
    foreach (seq(pk_range(56)) as $row) {
        $formulas[('feature.' . fmt($row, null))] = 'Recorded during character creation, level-up, or through Add Feat.';
    }
    foreach (seq(pk_range(10)) as $level) {
        $formulas[('spell.' . fmt($level, null) . '.known')] = 'Count the nonblank lines in this level’s spell list. Each nonblank line counts as one spell.';
    }
    $inventory = character_weapons__inventory($character, $values, rule_catalog__character_catalog($character));
    foreach (seq(pk_range(6)) as $row) {
        $entry = pk_next((function() use (&$inventory, &$row) { $_out = new Bag([], 'list'); foreach (seq($inventory) as $item) { if (!truth(op('Eq', method($item, 'get', 'row'), $row))) continue; $_out[] = $item; } return $_out; })(), null);
        foreach (seq(new Bag(['name', 'quantity', 'attack', 'critical', 'type', 'range', 'ammunition', 'damage'], 'list')) as $part) {
            $formulas[('weapon.' . fmt($row, null) . '.' . fmt($part, null))] = 'Supplied by the weapon inventory or saved character creation sheet; add weapons through Add Equipment.';
        }
        $formulas[('weapon.' . fmt($row, null) . '.base_damage')] = 'Catalog damage dice for Small and Medium weapons, before character modifiers.';
        $formulas[('weapon.' . fmt($row, null) . '.proficiency')] = 'The weapon’s catalog proficiency group.';
        $formulas[('weapon.' . fmt($row, null) . '.weight')] = 'Weight per weapon, halved for a Small character when the catalog lists a numeric weight.';
        $formulas[('weapon.' . fmt($row, null) . '.special')] = 'Special properties listed for this weapon in the catalog.';
        if (truth(((truth($_v = $entry)) ? ((truth($_v = op('NotIn', 'fields', $entry))) ? $_v : ((truth($_v = op('Eq', method($values, 'get', ('weapon.' . fmt($row, null) . '.equipped')), '1'))) ? method(at($entry, 'item'), 'get', 'damage') : $_v)) : $_v))) {
            $item = at($entry, 'item');
            $formulas[('weapon.' . fmt($row, null) . '.quantity')] = 'The total number of copies of this weapon recorded in inventory.';
            $formulas[('weapon.' . fmt($row, null) . '.attack')] = 'Weapon attack bonus = base attack bonus + attack ability modifier + Armor Class size modifier + supported feat and class training bonuses for this weapon. Ranged weapons use Dexterity; melee weapons use Strength, or Dexterity with Weapon Finesse for an eligible weapon. Use temporary ability modifiers when entered. Bows apply −2 if Strength is below the bow’s rating.';
            $formulas[('weapon.' . fmt($row, null) . '.damage')] = 'Weapon damage starts with the saved damage dice for the character’s size and adds applicable class training bonuses. Melee weapons add Strength; two-handed melee weapons multiply a positive Strength bonus by 1.5 and round down. Thrown weapons and slings add Strength. Bows apply negative Strength, or positive Strength up to the composite bow’s rating (ordinary bows allow no positive bonus). Other ranged weapons add no Strength. Temporary Strength is used when entered.';
        } else {
            foreach (seq(new Bag(['attack', 'damage'], 'list')) as $part) {
                $formulas[('weapon.' . fmt($row, null) . '.' . fmt($part, null))] = 'Retained from the saved weapon entry or character creation snapshot. This existing entry is not recalculated from current ability scores.';
            }
        }
        foreach (seq(new Bag(['name', 'quantity', 'type', 'bonus', 'max_dex', 'penalty', 'failure', 'weight'], 'list')) as $part) {
            $formulas[('armor.' . fmt($row, null) . '.' . fmt($part, null))] = 'Supplied by the saved armor inventory or character creation sheet; add armor through Add Equipment.';
        }
        $formulas[('armor.' . fmt($row, null) . '.speed')] = 'The armor’s listed speeds for base land speeds of 30 ft. and 20 ft., respectively.';
        $entry = pk_next((function() use (&$inventory, &$row) { $_out = new Bag([], 'list'); foreach (seq($inventory) as $item) { if (!truth(op('Eq', method($item, 'get', 'armor_row'), $row))) continue; $_out[] = $item; } return $_out; })(), null);
        if (truth(((truth($_v = $entry)) ? op('NotIn', 'armor_fields', $entry) : $_v))) {
            $formulas[('armor.' . fmt($row, null) . '.quantity')] = 'The total number of copies of this armor or shield recorded in inventory.';
            $formulas[('armor.' . fmt($row, null) . '.weight')] = 'Weight per item = the saved Medium-size catalog weight, multiplied by ½ for a Small character. This armor row shows one item’s weight; the gear row records the quantity’s combined weight.';
        }
    }
    foreach (seq(new Bag(['cp', 'sp', 'gp', 'pp'], 'list')) as $coin) {
        $formulas[('money.' . fmt($coin, null))] = 'On-hand balance changes through the treasure chest, purchases, and sales.';
    }
    foreach (seq(pk_range(setting('gear_backpack_GEAR_SLOTS'))) as $row) {
        foreach (seq(new Bag(['name', 'weight'], 'list')) as $part) {
            $formulas[('gear.' . fmt($row, null) . '.' . fmt($part, null))] = 'This information comes from the backpack.';
        }
        $formulas[('gear.' . fmt($row, null) . '.notes')] = 'Add an item to this slot before entering a note.';
    }
    foreach (seq(method(method(((truth($_v = attr($character, 'play_data'))) ? $_v : mapping([])), 'get', 'published_ac_adjustments', mapping([])), 'items')) as [$key, $adjustment]) {
        if (truth(op('In', $key, $formulas))) {
            $formulas[$key] = op('Add', at($formulas, $key), (' The published NPC stat block contributes a ' . fmt($adjustment, ('+d')) . ' adjustment.'));
        }
    }
    return (function() use (&$formulas, &$locked) { $_out = new Bag([], 'map'); foreach (seq($locked) as $key) { $_out[$key] = at($formulas, $key); } return $_out; })();
}
