<?php
$c['in_deities'] = (op('Eq', viewFilter('default', ($c['kind'] ?? null), ''), 'deities'));
echo '
';
$c['in_equipment'] = ((truth($_v = (op('Eq', viewFilter('default', ($c['kind'] ?? null), ''), 'equipment')))) ? $_v : viewFilter('default', ($c['equipment_editor'] ?? null), false));
echo '
<nav class="tabs" aria-label="Administration sections">
  ';
$old0 = $c; $items0 = seq(pk_list([pk_list(['Users', '/administration']), pk_list(['Roles & permissions', '/administration/permissions']), pk_list(['Email Configuration', '/administration/email']), pk_list(['Rules catalog', '/administration/catalog']), pk_list(['Equipment', '/administration/equipment']), pk_list(['Magic Items', '/administration/magic-items']), pk_list(['Monsters', '/administration/monsters']), pk_list(['NPC Codex', '/administration/npc-codex']), pk_list(['Deities', '/administration/deities']), pk_list(['Activity log', '/administration/audit'])]));
foreach (array_values($items0) as $i0 => [$c['label'], $c['href']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
  <a href="';
    echo escaped(($c['href'] ?? null));
    echo '" ';
    if (truth(((truth($_v = ((truth($_v = ((truth($_v = (op('Eq', ($c['label'] ?? null), 'Equipment')))) ? ($c['in_equipment'] ?? null) : $_v))) ? $_v : ((truth($_v = (op('Eq', ($c['label'] ?? null), 'Deities')))) ? ($c['in_deities'] ?? null) : $_v)))) ? $_v : ((truth($_v = ((truth($_v = ((truth($_v = (op('Eq', ($c['path'] ?? null), ($c['href'] ?? null))))) ? $_v : ((truth($_v = (op('In', ($c['href'] ?? null), pk_list(['/administration/catalog', '/administration/monsters', '/administration/npc-codex']))))) ? method(($c['path'] ?? null), 'startswith', (viewString(($c['href'] ?? null)) . viewString('/'))) : $_v)))) ? !truth(($c['in_equipment'] ?? null)) : $_v))) ? !truth(($c['in_deities'] ?? null)) : $_v)))) {
        echo 'class="active" aria-current="page"';
    }
    echo '>';
    echo escaped(($c['label'] ?? null));
    echo '</a>
  ';
}
$c = $old0;
echo '
</nav>';
