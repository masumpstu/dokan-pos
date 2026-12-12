<?php

return [
    // Permission modules => allowed actions. Permission name = "{module}.{action}".
    'modules' => [
        'dashboard' => ['view'],
        'sales' => ['view', 'add', 'edit', 'delete'],
        'purchases' => ['view', 'add', 'edit', 'delete'],
        'expenses' => ['view', 'add', 'edit', 'delete'],
        'incomes' => ['view', 'add', 'edit', 'delete'],
        'duebook' => ['view', 'add', 'edit', 'delete'],
        'cashbox' => ['view', 'add', 'edit', 'delete'],
        'contacts' => ['view', 'add', 'edit', 'delete'],
        'products' => ['view', 'add', 'edit', 'delete'],
        'stock' => ['view', 'add', 'edit'],
        'reports' => ['view'],
        'sms' => ['view', 'add'],
        'topup' => ['view', 'add'],
        'online_shop' => ['view', 'add', 'edit', 'delete'],
        'recycle_bin' => ['view', 'edit', 'delete'],
        'settings' => ['view', 'edit'],
        'users' => ['view', 'add', 'edit', 'delete'],
    ],

    'module_labels' => [
        'dashboard' => 'ড্যাশবোর্ড', 'sales' => 'বিক্রি', 'purchases' => 'কেনা', 'expenses' => 'খরচ', 'incomes' => 'অন্যান্য আয়',
        'duebook' => 'বাকির খাতা', 'cashbox' => 'ক্যাশবক্স', 'contacts' => 'কন্টাক্ট', 'products' => 'পণ্য', 'stock' => 'স্টক',
        'reports' => 'রিপোর্ট', 'sms' => 'এসএমএস', 'topup' => 'টপ-আপ', 'online_shop' => 'অনলাইন শপ',
        'recycle_bin' => 'রিসাইকেল বিন', 'settings' => 'সেটিংস', 'users' => 'ইউজার ও রোল',
    ],

    'action_labels' => ['view' => 'দেখা', 'add' => 'যোগ', 'edit' => 'এডিট', 'delete' => 'ডিলিট'],

    // Default role templates created for every new shop
    'roles' => [
        'Owner' => '*',
        'Manager' => ['dashboard.*', 'sales.*', 'purchases.*', 'expenses.*', 'incomes.*', 'duebook.*', 'cashbox.*', 'contacts.*',
            'products.*', 'stock.*', 'reports.view', 'sms.*', 'online_shop.*', 'recycle_bin.view'],
        'Salesman' => ['dashboard.view', 'sales.view', 'sales.add', 'contacts.view', 'contacts.add', 'products.view', 'stock.view',
            'duebook.view', 'duebook.add'],
    ],

    'otp' => ['length' => 6, 'ttl_minutes' => 5, 'max_attempts' => 5],

    'units' => ['পিস', 'কেজি', 'গ্রাম', 'লিটার', 'মিলি', 'ডজন', 'বক্স', 'প্যাকেট', 'গজ', 'মিটার', 'ফুট', 'জোড়া', 'সেট', 'বস্তা', 'কার্টন'],
];
