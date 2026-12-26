<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['public_content'] ??= function($c) use (&$blocks) {
    echo '
<main class="login-layout">
  <section class="login-story">
    <a class="brand" href="/login"><img src="/static/mark.svg" width="40" height="40" alt=""><span><strong>Pathkeeper</strong><span class="secondary-text">PATHFINDER · FIRST EDITION</span></span></a>
    <div class="login-art" aria-hidden="true">
      <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="orbit orbit-three"></div>
      <svg viewBox="0 0 300 300"><g fill="none" stroke="currentColor"><path d="m150 25 106 61v128l-106 61-106-61V86Zm0 0-48 128 48 122 48-122ZM44 86l58 67-58 61m212-128-58 67 58 61M102 153h96"/><circle cx="150" cy="150" r="141" stroke-dasharray="2 10"/></g><path d="m150 105 17 45-17 43-17-43Z" fill="currentColor"/></svg>
      <span class="star star-a">✧</span><span class="star star-b">✦</span><span class="star star-c">✧</span>
    </div>
    <div class="login-story-copy"><div class="eyebrow">EVERY ADVENTURE NEEDS A KEEPER</div><h1>Your worlds.<br>Your stories.<br>Your table.</h1><p>A home for your characters and the campaigns you share.</p><div class="login-pills"><span>Players</span><span>Game Masters</span><span>Adventures</span></div></div>
    <footer>BUILT FOR PATHFINDER FIRST EDITION</footer>
  </section>
  <section class="login-panel">
    <div class="login-card">
      <span class="overline">YOUR ADVENTURE AWAITS</span>
      <h1>';
    if (isset($blocks['auth_heading'])) { $blocks['auth_heading']($c); } else {
        echo 'Welcome back.';
    }
    echo '</h1>
      <p class="intro">';
    if (isset($blocks['auth_intro'])) { $blocks['auth_intro']($c); } else {
        echo 'Sign in to your Pathkeeper workspace.';
    }
    echo '</p>
      ';
    if (truth(($c['error'] ?? null))) {
        echo '<div class="error" role="alert">';
        echo escaped(($c['error'] ?? null));
        echo '</div>';
    }
    echo '
      ';
    if (isset($blocks['auth_form'])) { $blocks['auth_form']($c); } else {
        echo '
      <form method="post" action="/login" class="stack">
        ';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '
        ';
        echo escaped($c['field']('Email address', 'email', viewFilter('default', ($c['email'] ?? null), ''), 'email', true, autocomplete: 'username'));
        echo '
        <div>';
        echo escaped($c['field']('Password', 'password', type: 'password', required: true, autocomplete: 'current-password'));
        echo '<button type="button" class="text-button reveal-password">';
        echo escaped($c['icon']('eye'));
        echo 'Show password</button></div>
        <button class="button primary full-button" type="submit">Sign in ';
        echo escaped($c['icon']('arrow'));
        echo '</button>
      </form>
      ';
    }
    echo '
      ';
    if (isset($blocks['auth_after'])) { $blocks['auth_after']($c); } else {
        echo '
      <p class="login-switch"><a class="text-button" href="/forgot-password">Forgot your password?</a></p>
      <div class="login-security">';
        echo escaped($c['icon']('shield'));
        echo 'Authenticator verification follows if enabled.</div>
      <div class="login-switch">New to the table? <a class="text-button" href="/signup';
        if (truth((op('NotEq', ($c['next_path'] ?? null), '/')))) {
            echo '?next=';
            echo escaped(viewFilter('urlencode', ($c['next_path'] ?? null)));
        }
        echo '">Create a Player account</a></div>
      <p class="account-note">Need Game Master access or account recovery?<br>Contact an Admin.</p>
      <a class="text-button" href="/help">';
        echo escaped($c['icon']('help'));
        echo 'Help & getting started</a>
      ';
    }
    echo '
      <div class="login-footer">Pathkeeper · Pathfinder First Edition</div>
    </div>
  </section>
</main>
';
};
viewFile('base.html', $c, $blocks);
