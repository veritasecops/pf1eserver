<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
echo '
<div class="campaign-cover">
  ';
if (truth(($c['has_banner'] ?? null))) {
    echo '
  <img class="campaign-cover-image" src="/campaigns/';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
    echo '/banner" alt="">
  ';
} else {
    echo '
  <span class="cover-symbol">';
    echo escaped($c['icon']('flag'));
    echo '</span>
  ';
}
echo '
  <span class="badge">';
echo escaped(($c['cover_role'] ?? null));
echo '</span>
</div>';
