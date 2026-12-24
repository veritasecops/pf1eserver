<?php
echo '<nav class="tabs" aria-label="Catalog lists">
  ';
$old0 = $c; $items0 = seq(method(($c['rule_tabs'] ?? null), 'items'));
foreach (array_values($items0) as $i0 => [$c['value'], $c['label']]) {
    $c["loop"] = (object)["index0"=>$i0,"index"=>$i0+1,"first"=>$i0===0,"last"=>$i0+1===count($items0)];
    echo '
  <a href="/administration/catalog?kind=';
    echo escaped(($c['value'] ?? null));
    echo '"';
    if (truth((op('Eq', ($c['kind'] ?? null), ($c['value'] ?? null))))) {
        echo ' class="active" aria-current="page"';
    }
    echo '>';
    echo escaped(($c['label'] ?? null));
    echo '</a>
  ';
}
$c = $old0;
echo '
</nav>';
