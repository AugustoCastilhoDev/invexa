<?php

/*
|--------------------------------------------------------------------------
| Invexa — Planos pagos e valores (em centavos)
|--------------------------------------------------------------------------
| Estrutura: plans.<chave>.<periodo> => valor em centavos.
| 'plan' é o plano gravado na empresa (pro_launch é o Pro com preço de
| lançamento). Após alterar, execute: php artisan config:clear
*/

return [

    'pro_launch' => [
        'plan'    => 'pro',
        'label'   => 'Pro',
        'monthly' => 3990,
        'annual'  => 38304,
    ],

    'pro' => [
        'plan'    => 'pro',
        'label'   => 'Pro',
        'monthly' => 5990,
        'annual'  => null,
    ],

    'business' => [
        'plan'    => 'business',
        'label'   => 'Business',
        'monthly' => 11990,
        'annual'  => 115104,
    ],

];
