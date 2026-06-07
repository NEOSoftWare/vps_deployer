<?php

return [
    'servers' => [1, 2, 3, 4, 5, 6, 7, 8],
    'vps_host' => env('DEPLOYER_VPS_HOST', 'deployer@deployer.vps.evolutrix.ru'),
    'git_lab' => [
        'user' => env('DEPLOYER_GIT_LAB_USER', 'deployer'),
        'token' => env('DEPLOYER_GIT_LAB_TOKEN', ''),
        'url' => env('DEPLOYER_GIT_LAB_URL', 'gitlab.develop.evolutrix.ru'),
        'repositories' => [
            'core' => env('DEPLOYER_GIT_LAB_CORE_REPO', 'evolutrix/ant-crm-core'),
            'modules' => array_filter(array_map('trim', explode(',', env('DEPLOYER_GIT_LAB_MODULES', 'evolutrix/modules/automation,evolutrix/modules/commerce,evolutrix/modules/communication,evolutrix/modules/onlineregistration,evolutrix/modules/storage,evolutrix/modules/tasks,evolutrix/modules/telegrambot,evolutrix/modules/deals,evolutrix/modules/doctemplates')))),
        ],
    ],
];
