<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$c['reauth'] = $macros['reauth'];
$c['empty'] = $macros['empty'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '
<div class="page-heading"><div><span class="overline">CONNECTED TO YOUR TABLE</span><h1>Administration</h1><p>Choose how Pathkeeper sends email from this instance.</p></div><a class="button" href="/help/email">';
    echo escaped($c['icon']('help'));
    echo 'Email setup guide</a></div>
';
    viewFile('admin_tabs.html', $c);
    echo '
';
    if (truth(($c['error'] ?? null))) {
        echo '<div class="error" role="alert">';
        echo escaped(($c['error'] ?? null));
        echo '</div>';
    }
    echo '
';
    if (truth(($c['notice'] ?? null))) {
        echo '<div class="email-notice" role="status">';
        echo escaped(($c['notice'] ?? null));
        echo '</div>';
    }
    echo '
<div class="email-layout">
  <section class="card form-card">
    <div class="card-heading"><div><h2>';
    echo escaped($c['icon']('mail'));
    echo 'Email Configuration</h2><p>One active provider. Credentials stay hidden after saving.</p></div><span class="status ';
    echo escaped((truth(viewAttr(($c['config'] ?? null), 'enabled')) ? 'active' : 'disabled'));
    echo '"><i></i>';
    echo escaped((truth(viewAttr(($c['config'] ?? null), 'enabled')) ? 'Enabled' : 'Disabled'));
    echo '</span></div>
    <form action="/administration/email" method="post" class="stack" autocomplete="off" data-email-settings>
      ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<input type="hidden" name="version" value="';
    echo escaped(viewAttr(($c['config'] ?? null), 'version'));
    echo '">
      <label class="check"><input type="checkbox" name="enabled" ';
    if (truth(viewAttr(($c['config'] ?? null), 'enabled'))) {
        echo 'checked';
    }
    echo '>Enable email delivery</label>
      ';
    echo escaped($c['field']('Application Base URL', 'public_base_url', viewAttr(($c['config'] ?? null), 'public_base_url'), 'url', help: 'The address users open, such as https://www.yonkovator.com/pathkeeper. Every emailed link uses this address.', attrs: 'maxlength="300"'));
    echo '
      <label class="field"><span>Delivery provider</span><select name="provider" id="email-provider"><option value="brevo" ';
    if (truth((op('Eq', viewAttr(($c['config'] ?? null), 'provider'), 'brevo')))) {
        echo 'selected';
    }
    echo '>Brevo API</option><option value="smtp" ';
    if (truth((op('Eq', viewAttr(($c['config'] ?? null), 'provider'), 'smtp')))) {
        echo 'selected';
    }
    echo '>SMTP Relay</option></select><span class="secondary-text">Switching providers preserves each provider\'s saved credentials.</span></label>
      <div class="form-divider">Sender identity</div>
      <div class="form-grid">
        ';
    echo escaped($c['field']('Sender name', 'sender_name', viewAttr(($c['config'] ?? null), 'sender_name'), required: true, attrs: 'maxlength="100"'));
    echo '
        ';
    echo escaped($c['field']('Sender email', 'sender_email', viewAttr(($c['config'] ?? null), 'sender_email'), 'email', help: 'Use a sender approved by your provider.', attrs: 'maxlength="190"'));
    echo '
      </div>
      ';
    echo escaped($c['field']('Reply-to email (optional)', 'reply_to', viewAttr(($c['config'] ?? null), 'reply_to'), 'email', help: 'Replies use this address when supplied.', attrs: 'maxlength="190"'));
    echo '
      <fieldset class="provider-panel stack" data-email-provider="brevo">
        <legend>Brevo API</legend><p class="hint">Connect a Brevo transactional email account with an approved sender and API key.</p>
        <div class="credential-state">';
    echo escaped($c['icon']('key'));
    echo escaped((truth(($c['has_brevo_key'] ?? null)) ? 'API key saved' : 'No API key saved'));
    echo '</div>
        ';
    echo escaped($c['field']('Brevo API key', 'brevo_key', type: 'password', autocomplete: 'new-password', help: 'Leave blank to keep the saved key. This is an API key, not an SMTP key.', attrs: 'maxlength="4096"'));
    echo '
        ';
    if (truth(($c['has_brevo_key'] ?? null))) {
        echo '<label class="check"><input type="checkbox" name="clear_brevo_key">Remove saved Brevo API key</label>';
    }
    echo '
      </fieldset>
      <fieldset class="provider-panel stack" data-email-provider="smtp">
        <legend>SMTP Relay</legend><p class="hint">Use your provider\'s SMTP settings or an authorized relay on your network.</p>
        <div class="form-grid">
          ';
    echo escaped($c['field']('SMTP host', 'smtp_host', viewAttr(($c['config'] ?? null), 'smtp_host'), help: 'Hostname or IP only, without a URL or port.', attrs: 'maxlength="253"'));
    echo '
          ';
    echo escaped($c['field']('SMTP port', 'smtp_port', viewAttr(($c['config'] ?? null), 'smtp_port'), 'number', true, help: 'Common ports: 587 for STARTTLS, 465 for TLS.', attrs: 'min="1" max="65535"'));
    echo '
        </div>
        <label class="field"><span>Connection security</span><select name="smtp_security"><option value="starttls" ';
    if (truth((op('Eq', viewAttr(($c['config'] ?? null), 'smtp_security'), 'starttls')))) {
        echo 'selected';
    }
    echo '>STARTTLS (usually 587)</option><option value="ssl" ';
    if (truth((op('Eq', viewAttr(($c['config'] ?? null), 'smtp_security'), 'ssl')))) {
        echo 'selected';
    }
    echo '>TLS from connection (usually 465)</option><option value="none" ';
    if (truth((op('Eq', viewAttr(($c['config'] ?? null), 'smtp_security'), 'none')))) {
        echo 'selected';
    }
    echo '>None, trusted relay without authentication</option></select><span class="secondary-text">TLS checks the relay certificate. Authentication requires STARTTLS or TLS.</span></label>
        ';
    echo escaped($c['field']('SMTP username (optional)', 'smtp_username', viewAttr(($c['config'] ?? null), 'smtp_username'), autocomplete: 'off', help: 'Leave blank for a relay that authorizes this server by IP.', attrs: 'maxlength="254"'));
    echo '
        <div class="credential-state">';
    echo escaped($c['icon']('key'));
    echo escaped((truth(($c['has_smtp_password'] ?? null)) ? 'SMTP password saved' : 'No SMTP password saved'));
    echo '</div>
        ';
    echo escaped($c['field']('SMTP password or relay key', 'smtp_password', type: 'password', autocomplete: 'new-password', help: 'Leave blank to keep the saved password.', attrs: 'maxlength="1024"'));
    echo '
        ';
    if (truth(($c['has_smtp_password'] ?? null))) {
        echo '<label class="check"><input type="checkbox" name="clear_smtp_password">Remove saved SMTP password</label>';
    }
    echo '
      </fieldset>
      ';
    echo escaped($c['reauth'](($c['user'] ?? null)));
    echo '
      <div class="form-actions"><button class="button primary" type="submit">';
    echo escaped($c['icon']('check'));
    echo 'Save email settings</button><a class="text-button" href="/administration/email">Reload saved settings</a></div>
    </form>
  </section>
  <aside class="stack email-aside">
    <section class="card form-card"><div class="card-heading"><div><h2>Send a test</h2><p>Send one fixed test message using saved settings.</p></div></div>
      <form method="post" action="/administration/email/test" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<input type="hidden" name="version" value="';
    echo escaped(viewAttr(($c['config'] ?? null), 'version'));
    echo '">
        ';
    echo escaped($c['field']('Test recipient', 'recipient', type: 'email', required: true, help: 'This action sends a real email to the address you enter.', attrs: 'maxlength="190"'));
    echo '
        <button class="button primary full-button" type="submit" ';
    if (truth(!truth(viewAttr(($c['config'] ?? null), 'enabled')))) {
        echo 'disabled';
    }
    echo '>';
    echo escaped($c['icon']('mail'));
    echo 'Send test email</button>
      </form><p class="hint section-space">Save changes before testing. Up to five tests per Admin every fifteen minutes.</p>
    </section>
    <section class="card form-card"><h2>Delivery status</h2><p>Accepted means the provider received the message. Check the recipient\'s inbox and spam folder to confirm delivery.</p><p>Unknown or pending results may have sent. Check provider activity before sending again.</p><a class="text-button" href="/administration/email">';
    echo escaped($c['icon']('activity'));
    echo 'Refresh results</a></section>
    <div class="inline-note">';
    echo escaped($c['icon']('shield'));
    echo 'API keys and relay passwords are encrypted. Keep the instance encryption key with your backups.</div>
  </aside>
</div>
<section class="card section-space"><div class="card-heading"><div><h2>Recent email activity</h2><p>Latest 25 attempts, including account and invitation emails. All times are UTC. Messages and credentials are never stored in this history.</p></div></div>
  ';
    if (truth(($c['deliveries'] ?? null))) {
        echo '<div class="table-scroll"><table><thead><tr><th>When</th><th>Recipient</th><th>Provider</th><th>Purpose</th><th>Result</th><th>Details</th></tr></thead><tbody>';
        $old2 = $c; $items2 = seq(($c['deliveries'] ?? null));
        foreach (array_values($items2) as $i2 => $c['delivery']) {
            $c["loop"] = (object)["index0"=>$i2,"index"=>$i2+1,"first"=>$i2===0,"last"=>$i2+1===count($items2)];
            echo '<tr><td class="nowrap muted">';
            echo escaped(method(viewAttr(($c['delivery'] ?? null), 'created_at'), 'strftime', '%b %d, %H:%M:%S'));
            echo '</td><td>';
            echo escaped(viewAttr(($c['delivery'] ?? null), 'recipient'));
            echo '</td><td>';
            echo escaped((truth((op('Eq', viewAttr(($c['delivery'] ?? null), 'provider'), 'brevo'))) ? 'Brevo' : 'SMTP'));
            echo '</td><td>';
            echo escaped(viewFilter('capitalize', method(viewAttr(($c['delivery'] ?? null), 'purpose'), 'replace', '_', ' ')));
            echo '</td><td><span class="delivery-status delivery-';
            echo escaped(viewAttr(($c['delivery'] ?? null), 'status'));
            echo '">';
            echo escaped(viewFilter('capitalize', viewAttr(($c['delivery'] ?? null), 'status')));
            echo '</span></td><td class="wrappable">';
            echo escaped(viewAttr(($c['delivery'] ?? null), 'detail'));
            if (truth(viewAttr(($c['delivery'] ?? null), 'message_id'))) {
                echo '<span class="secondary-text message-id">';
                echo escaped(viewAttr(($c['delivery'] ?? null), 'message_id'));
                echo '</span>';
            }
            echo '<span class="secondary-text">Settings version ';
            echo escaped(viewAttr(($c['delivery'] ?? null), 'configuration_version'));
            echo '</span></td></tr>';
        }
        $c = $old2;
        echo '</tbody></table></div>
  ';
    } else {
        echo escaped($c['empty']('No email activity yet.', 'Save your provider settings, then send a test message.', 'mail'));
    }
    echo '
</section>
';
};
viewFile('base.html', $c, $blocks);
