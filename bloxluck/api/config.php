<?php
// api/config.php
return [
  'db' => [
    'host'    => 'localhost',
    'dbname'  => 'bloxebiq_rbxdata',
    'user'    => 'bloxebiq_rbxuser',
    'pass'    => '8qMl*L,6Nd.e',
    'charset' => 'utf8mb4',
 ],
  'webhook_secret' => [
    'base' => 'BloxMineLuckR2D2',
    'full' => hash("sha256", "BloxMineLuckR2D2"),
  ]
];