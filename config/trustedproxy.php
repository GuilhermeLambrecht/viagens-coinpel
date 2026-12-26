<?php

// Proxy que recebe o HTTPS na frente do sistema. Sem ele aqui, os links sairiam em http, e todos pareceriam ter o mesmo IP.
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
