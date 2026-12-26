<?php
if (truth(($c['index'] ?? null))) {
    echo '
<p class="secondary-text">Search index · ';
    echo escaped(method(($c['index_statuses'] ?? null), 'get', viewAttr(($c['index'] ?? null), 'status'), viewAttr(($c['index'] ?? null), 'status')));
    if (truth(viewAttr(($c['index'] ?? null), 'total_pages'))) {
        echo ' · ';
        echo escaped(viewAttr(($c['index'] ?? null), 'completed_pages'));
        echo ' / ';
        echo escaped(viewAttr(($c['index'] ?? null), 'total_pages'));
        echo ' pages';
    }
    if (truth(viewAttr(($c['index'] ?? null), 'failed_pages'))) {
        echo ' · ';
        echo escaped(viewAttr(($c['index'] ?? null), 'failed_pages'));
        echo ' incomplete';
    }
    echo '</p>
';
} else {
    echo '<p class="secondary-text">Search index · Queued</p>';
}
