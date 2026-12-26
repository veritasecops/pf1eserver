<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">YOUR ACCOUNT EMAIL</span><h1>';
    echo escaped((truth(($c['verified'] ?? null)) ? 'Email verified' : 'Check your inbox.'));
    echo '</h1><p>';
    echo escaped(viewAttr(($c['user'] ?? null), 'email'));
    echo '</p></div></div>
<section class="card padded narrow stack">
';
    if (truth(($c['verified'] ?? null))) {
        echo '<h2>Your email address is verified.</h2><a class="button primary" href="/">Continue to your workspace ';
        echo escaped($c['icon']('arrow'));
        echo '</a>
';
    } else {
        echo '<h2>Confirm your email address.</h2><p>Open the verification email and select its link. On the confirmation page, select Verify email address. The link expires after 24 hours.</p><p class="hint">Check your spam folder. A new request replaces the previous verification link. If your address is incorrect, contact an Admin.</p>
<form method="post" action="/account/verify-email">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '<button class="button primary" type="submit" ';
        if (truth(!truth(($c['delivery_ready'] ?? null)))) {
            echo 'disabled';
        }
        echo '>';
        echo escaped($c['icon']('mail'));
        echo 'Resend verification email</button></form>
';
        if (truth(!truth(($c['delivery_ready'] ?? null)))) {
            echo '<p class="hint">Email delivery is unavailable. Contact an Admin for help.</p>';
        }
    }
    echo '
</section>';
};
viewFile('base.html', $c, $blocks);
