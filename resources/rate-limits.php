<?php

/*
 * This file is generated from the NewsMAN OpenAPI spec by tools/generate.php.
 * Do not edit it by hand: change the generator and run "composer generate".
 */

// 'account' => [calls, seconds] for all methods together;
// 'methods' => operation id => [bucket shared by the listed methods, calls, seconds] (replaces the account limit);
// 'exempt'  => operations that count against no limit
return [
    'account' => [
        1000,
        60,
    ],
    'methods' => [
        'import.csvfile' => [
            'import.csv,import.csvfile,import.jsonl,import.schedulecsv,import.schedulecsvfile,import.schedulejsonl',
            30,
            3600,
        ],
        'import.jsonl' => [
            'import.csv,import.csvfile,import.jsonl,import.schedulecsv,import.schedulecsvfile,import.schedulejsonl',
            30,
            3600,
        ],
        'import.schedulecsvfile' => [
            'import.csv,import.csvfile,import.jsonl,import.schedulecsv,import.schedulecsvfile,import.schedulejsonl',
            30,
            3600,
        ],
        'import.schedulejsonl' => [
            'import.csv,import.csvfile,import.jsonl,import.schedulecsv,import.schedulecsvfile,import.schedulejsonl',
            30,
            3600,
        ],
        'remarketing.saveOrders' => [
            'remarketing.saveOrders,remarketing.saveOrdersFromXML',
            30,
            60,
        ],
        'remarketing.saveOrdersFromXML' => [
            'remarketing.saveOrders,remarketing.saveOrdersFromXML',
            30,
            60,
        ],
        'segment.all' => [
            'segment.all',
            20,
            60,
        ],
        'subscriber.initSubscribe' => [
            'subscriber.initSubscribe',
            100,
            3600,
        ],
    ],
    'exempt' => [
        'remarketing.clearCart',
        'remarketing.getSettings',
        'remarketing.saveOrder',
        'remarketing.setPurchaseStatus',
        'sms.sendone',
    ],
];
