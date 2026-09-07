<?php
// config/rdconnect.php

return array (
  'api_base_url' => 'http://192.168.2.101:8081/guacamole',
  'use_proxy' => true,
  'api_username' => 'guacadmin',
  'api_password' => '`Z#v;0~CCi2wGG/m',
  'ssl_verify' => true,
  'defaults' => 
  array (
    'rdp' => 
    array (
      'port' => '3389',
      'ignore-cert' => 'true',
      'security' => 'any',
      'enable-wallpaper' => 'false',
      'enable-theming' => 'true',
      'enable-font-smoothing' => 'true',
      'enable-full-window-drag' => 'true',
      'enable-desktop-composition' => 'true',
      'enable-menu-animations' => 'true',
      'enable-drive' => 'false',
      'color-depth' => '16',
      'force-lossless' => 'false',
      'disable-bitmap-caching' => 'false',
      'disable-offscreen-caching' => 'false',
      'disable-glyph-caching' => 'false',
      'resize-method' => 'reconnect',
    ),
    'vnc' => 
    array (
      'port' => '5900',
      'read-only' => 'false',
      'color-depth' => '16',
    ),
    'ssh' => 
    array (
      'port' => '22',
      'color-scheme' => 'gray-black',
      'font-name' => 'monospace',
      'font-size' => '12',
      'backspace' => '127',
      'terminal-type' => 'xterm',
    ),
  ),
);
