<?php

return [
    /*
    | Only platform-owned PDO options belong here. Never hydrate arbitrary PDO
    | attributes from tenant records or request data.
    */
    'database_options' => [
        'mysql' => [],
        'pgsql' => [],
    ],
];
