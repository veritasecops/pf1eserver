<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">INVITATION CREATED</span><h1>A seat at ';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'name'));
    echo '.</h1><p>';
    echo escaped((truth(($c['emailed'] ?? null)) ? 'An invitation email has been queued for' : 'Share this link privately with'));
    echo ' ';
    echo escaped(viewAttr(($c['invitation'] ?? null), 'email'));
    echo '.</p></div></div><section class="card padded narrow"><span class="large-icon">';
    echo escaped($c['icon']('mail'));
    echo '</span><h2>Your invitation link</h2><p class="hint">You can also copy this link. Create a replacement if you need to send another invitation.</p><label class="field"><span>Invitation link</span><input id="invitation-link" value="';
    echo escaped(($c['invitation_url'] ?? null));
    echo '" ';
    if (truth(!truth(method(($c['invitation_url'] ?? null), 'startswith', 'http')))) {
        echo 'data-origin-path="';
        echo escaped(($c['invitation_path'] ?? null));
        echo '"';
    }
    echo ' data-invitation-path="';
    echo escaped(($c['invitation_path'] ?? null));
    echo '" readonly></label><div class="row wrap section-space"><button type="button" class="button primary" data-copy="invitation-link">';
    echo escaped($c['icon']('copy'));
    echo 'Copy invitation</button><a class="button" href="/campaigns/';
    echo escaped(viewAttr(($c['campaign'] ?? null), 'id'));
    echo '">Back to campaign</a></div><div class="inline-note">Only the signed-in account ';
    echo escaped(viewAttr(($c['invitation'] ?? null), 'email'));
    echo ' can accept. The link expires after seven days and can be used once. ';
    if (truth(($c['emailed'] ?? null))) {
        echo 'An Admin can check delivery status in Email Configuration.';
    } else {
        echo 'Email is unavailable; share the link privately.';
    }
    echo '</div></section>';
};
viewFile('base.html', $c, $blocks);
