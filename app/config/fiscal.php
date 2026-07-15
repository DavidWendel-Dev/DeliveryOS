<?php

return [
    'classifier_version' => '2026.06.v1',

    'classes' => [
        'pizza' => [
            'ncm' => '19059090',
            'unidade' => 'UN',
            'keywords' => ['pizza', 'calabresa', 'marguerita', 'margherita', 'portuguesa', 'muzzarella', 'mussarela'],
        ],
        'burger' => [
            'ncm' => '16029000',
            'unidade' => 'UN',
            'keywords' => ['hamburguer', 'burger', 'x-burger', 'xsalada', 'xbacon', 'lanche'],
        ],
        'salgado' => [
            'ncm' => '19059090',
            'unidade' => 'UN',
            'keywords' => ['esfiha', 'coxinha', 'pastel', 'empada', 'salgado', 'kibe'],
        ],
        'refeicao' => [
            'ncm' => '21069090',
            'unidade' => 'UN',
            'keywords' => ['prato', 'marmita', 'almoco', 'jantar', 'parmegiana', 'strogonoff', 'yakisoba', 'massa', 'macarrao'],
        ],
        'sobremesa' => [
            'ncm' => '21069090',
            'unidade' => 'UN',
            'keywords' => ['sobremesa', 'pudim', 'brownie', 'cheesecake', 'mousse', 'bolo', 'torta', 'acai', 'petit'],
        ],
        'sorvete' => [
            'ncm' => '21050010',
            'unidade' => 'UN',
            'keywords' => ['sorvete', 'picole', 'gelato'],
        ],
        'refrigerante' => [
            'ncm' => '22021000',
            'unidade' => 'UN',
            'keywords' => ['refrigerante', 'coca', 'guarana', 'fanta', 'sprite', 'pepsi'],
        ],
        'agua' => [
            'ncm' => '22011000',
            'unidade' => 'UN',
            'keywords' => ['agua', 'mineral', 'h2o'],
        ],
        'suco' => [
            'ncm' => '20099000',
            'unidade' => 'UN',
            'keywords' => ['suco', 'nectar', 'detox'],
        ],
        'cerveja' => [
            'ncm' => '22030000',
            'unidade' => 'UN',
            'keywords' => ['cerveja', 'long neck', 'pilsen', 'ipa', 'lager'],
        ],
        'vinho' => [
            'ncm' => '22042100',
            'unidade' => 'UN',
            'keywords' => ['vinho', 'tinto', 'branco', 'rose'],
        ],
        'destilado' => [
            'ncm' => '22089000',
            'unidade' => 'UN',
            'keywords' => ['vodka', 'whisky', 'gin', 'rum', 'tequila', 'destilado'],
        ],
        'default_food' => [
            'ncm' => '21069090',
            'unidade' => 'UN',
            'keywords' => [],
        ],
    ],

    'state_rules' => [
        'AC' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'AL' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'AM' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'AP' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'BA' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'CE' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'DF' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'ES' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'GO' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'MA' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'MG' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'MS' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'MT' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'PA' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'PB' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'PE' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'PI' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'PR' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'RJ' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'RN' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'RO' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'RR' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'RS' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'SC' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'SE' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'SP' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
        'TO' => ['cfop_interno' => '5102', 'cfop_interestadual' => '6102'],
    ],

    'regime_icms' => [
        '1' => '102',
        '2' => '102',
        '3' => '000',
        '4' => '102',
    ],

    'defaults' => [
        'cfop' => '5102',
        'ncm' => '21069090',
        'unidade' => 'UN',
        'icms_origem' => '0',
        'icms_cst' => '102',
    ],
];
