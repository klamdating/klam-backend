<?php
return [
	'ADMIN_PAGINATION_LIMIT'  => 10,
	// 'GOOGLE_RECAPTCHA_KEY'    => '6LdwtPIUAAAAAPcsYV0PqWFP8YeE8Uz5aQxe_Fr6',
	// 'GOOGLE_RECAPTCHA_SECRET' => '6LdwtPIUAAAAABjsUCABopyRVp46tujoUZ9-6_m2',
	'GOOGLE_RECAPTCHA_KEY'    => '6LdunggrAAAAAMvmWG5jvoEqVrKMMAoXMij9kwdm',
	'GOOGLE_RECAPTCHA_SECRET' => '6LdunggrAAAAAO1JIYXNLfXZ-cLszwJCRl5RG1Hc',
	//'firebase_api_key'        => 'AAAAA7tajsc:APA91bFD0kspPf9SFDtmowLwvFfjjMzHva8mzeYN6TJ5wDGIuPim8K9F7JfIxSCeoTvZafBLBQ2H9SQvVBNlXifctv8dN04t-23Ol33kz1CqzArG6k7tWU-Thk9ICYKzmw-1jtBkx4XN',
	'firebase_api_key'        => 'AAAAy53dffg:APA91bEpgxQFwPtGzrpeu6sUTGr43e1LO-rtNhQjqsOACkkyxTaEAxiKdMKHno8nx3knpnWjK31GlYldyw4oDNd5aqhyCQZnqc532xme0KcpUDJ5lxG7aDPCwpPJvC6a4Yq5cGYanYEh',
	'IOS_NOTIFICATION_URL'=>'ssl://gateway.sandbox.push.apple.com:2195',
	'arrayNotificationType' => [
		'1' => 'Report Profile',
		'2' => 'New User Registration',
		'3' => 'Packs Purchase',
		'4' => 'Coins Purchase',
		'5' => 'User Support',
		'6' => 'Send From Admin'
    ],
    'PROFILE_LIKE_THRESHOLD_FOR_REWARD' => 30,
    'PROFILE_LIKE_NO_FOR_REWARD' => 20,
    'PROFILE_VIEW_THRESHOLD_FOR_REWARD' => 100,
    'PROFILE_VIEW_NO_FOR_REWARD' => 1,
    'MUTUAL_MATCH_THRESHOLD_FOR_REWARD' => 30,
    'MUTUAL_MATCH_NO_FOR_REWARD' => 5,
    'STREAK_NO_FOR_REWARD' => 7,
    'FREE_SUBSCRIPTION_PROFILE_LIKE_THRESHOLD' => 100, 
    'FREE_SUBSCRIPTION_PROFILE_VIEW' => 15,
    'FREE_SUBSCRIPTION_PROFILE_SUPER_LIKE_LIFE_TIME_THRESHOLD' => 20, 
    'FREE_SUBSCRIPTION_PROFILE_SUPER_LIKE_THRESHOLD' => 1,
    'FREE_SUBSCRIPTION_PROFILE_MAY_BE_LATER_THRESHOLD' => 3,
	'FAQ_CATEGORY' => [
		'faq' => 'FAQ',
		'privacy-policy' => 'Privacy Policy',
    ],
	'height_units' => [
        'feet_inches' => [
            'feet' => ["1", "2", "3", "4", "5", "6", "7"], // Feet range from 1 to 7
            'inches' => ["0","1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11"], // Inches range from 1 to 11
        ],
        'meters_cm' => [
            'meters' => ["0.30 m", "0.40 m", "0.50 m", "0.60 m", "0.70 m", "0.80 m", "0.90 m", "1.00 m", "1.10 m", "1.20 m", "1.30 m", "1.40 m", "1.50 m", "1.60 m", "1.70 m", "1.80 m", "1.90 m", "2.00 m", "2.10 m", "2.13 m"], 
            'cm' => ["2.54 cm", "5 cm", "10 cm", "15 cm", "20 cm", "25 cm", "29.94 cm"], 
        ],
    ],
];
