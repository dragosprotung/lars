<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

/**
 * What a program is told the objects look like that it gives, which the SDK checks before a tool runs.
 * A field that is not in here is refused, so a slip of the pen is not lost without a word.
 */
final readonly class Shapes
{
    public const array SESSION = [
        'type' => 'object',
        'properties' => [
            'id' => [
                'type' => 'string',
                'description' => 'The session\'s id. Left out, it is a new one, which needs a day and a sport.',
            ],
            'day' => [
                'type' => 'string',
                'description' => 'As 2026-12-24. Another day moves the session.',
            ],
            'place' => [
                'type' => 'integer',
                'description' => 'Its place among the sessions of its day, 1 for the first. Garmin\'s activities are matched to the sessions of one sport in this order. Left out, it stays, and one that comes to a day goes last.',
                'minimum' => 1,
            ],
            'sport' => [
                'type' => 'string',
                'enum' => ['swim', 'bike', 'run', 'strength', 'mobility', 'other'],
            ],
            'title' => [
                'type' => 'string',
                'maxLength' => 200,
            ],
            'planned' => [
                'type' => ['object', 'null'],
                'description' => 'How much is planned.',
                'properties' => [
                    'minutes' => [
                        'type' => 'number',
                        'minimum' => 0,
                    ],
                    'km' => [
                        'type' => ['number', 'null'],
                        'minimum' => 0,
                    ],
                ],
                'required' => ['minutes'],
                'additionalProperties' => false,
            ],
            'workout' => [
                'type' => ['object', 'null'],
                'description' => 'What it is done by: one in Garmin or one in Zwift. With null it is a draft again.',
                'properties' => [
                    'garmin' => [
                        'type' => ['integer', 'null'],
                        'description' => 'The id of a workout in Garmin.',
                    ],
                    'zwift' => [
                        'type' => ['string', 'null'],
                        'description' => 'The name of a workout, as Zwift shows it.',
                        'maxLength' => 200,
                    ],
                    'url' => [
                        'type' => ['string', 'null'],
                        'description' => 'The page that describes the workout in Zwift. None for the athlete\'s own.',
                    ],
                ],
                'additionalProperties' => false,
            ],
            'notes' => [
                'type' => ['string', 'null'],
            ],
            'doneByHand' => [
                'type' => ['object', 'null'],
                'description' => 'Only for what Garmin does not know, or matches wrongly. With null Garmin tells again whether it was done.',
                'properties' => [
                    'minutes' => [
                        'type' => 'number',
                        'minimum' => 0,
                    ],
                    'km' => [
                        'type' => ['number', 'null'],
                        'minimum' => 0,
                    ],
                    'heartRate' => [
                        'type' => ['integer', 'null'],
                    ],
                    'activity' => [
                        'type' => ['integer', 'null'],
                        'description' => 'The id of an activity in Garmin that is this session, whatever its day and sport.',
                    ],
                ],
                'required' => ['minutes'],
                'additionalProperties' => false,
            ],
            'skipped' => [
                'type' => 'boolean',
                'description' => 'Left out on purpose. It stays in the plan.',
            ],
        ],
        'additionalProperties' => false,
    ];

    public const array REMOVED_SESSION = [
        'type' => 'object',
        'properties' => [
            'id' => [
                'type' => 'string',
            ],
            'day' => [
                'type' => 'string',
                'description' => 'The day it is on, as 2026-12-24.',
            ],
            'title' => [
                'type' => 'string',
                'description' => 'Its title, as it is stored.',
            ],
        ],
        'required' => ['id', 'day', 'title'],
        'additionalProperties' => false,
    ];

    public const array SEASON = [
        'type' => 'object',
        'properties' => [
            'start' => [
                'type' => 'string',
                'description' => 'As 2026-12-24.',
            ],
            'end' => [
                'type' => ['string', 'null'],
                'description' => 'As 2026-12-24. With null it ends with its last race.',
            ],
            'goals' => [
                'type' => 'array',
                'description' => 'All of them: they take the place of the ones there are.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'goal' => [
                            'type' => 'string',
                            'minLength' => 1,
                        ],
                        'metric' => [
                            'type' => ['string', 'null'],
                            'description' => 'What says that it is reached.',
                        ],
                        'race' => [
                            'type' => ['string', 'null'],
                            'description' => 'The id of the race it is about.',
                        ],
                    ],
                    'required' => ['goal'],
                    'additionalProperties' => false,
                ],
            ],
            'constraints' => [
                'type' => 'object',
                'description' => 'What the plan has to fit into. Each list that is given is the whole list, and one that is left out stays.',
                'properties' => [
                    'hoursPerWeek' => [
                        'type' => ['number', 'null'],
                        'description' => 'What is usually possible.',
                        'minimum' => 0,
                    ],
                    'maxHoursPerWeek' => [
                        'type' => ['number', 'null'],
                        'description' => 'What no week should go over.',
                        'minimum' => 0,
                    ],
                    'fixedDays' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'string',
                        ],
                    ],
                    'limiters' => [
                        'type' => 'array',
                        'description' => 'Injuries and weaknesses.',
                        'items' => [
                            'type' => 'string',
                        ],
                    ],
                    'notes' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'string',
                        ],
                    ],
                ],
                'additionalProperties' => false,
            ],
            'phases' => [
                'type' => 'array',
                'description' => 'All of them: they take the place of the ones there are.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => [
                            'type' => 'string',
                            'minLength' => 1,
                        ],
                        'start' => [
                            'type' => 'string',
                            'description' => 'As 2026-12-24.',
                        ],
                        'end' => [
                            'type' => 'string',
                            'description' => 'Its last day.',
                        ],
                        'focus' => [
                            'type' => ['string', 'null'],
                        ],
                        'split' => [
                            'type' => ['object', 'null'],
                            'description' => 'How its hours are shared among the sports, in percent.',
                            'properties' => [
                                'swim' => [
                                    'type' => ['number', 'null'],
                                    'minimum' => 0,
                                    'maximum' => 100,
                                ],
                                'bike' => [
                                    'type' => ['number', 'null'],
                                    'minimum' => 0,
                                    'maximum' => 100,
                                ],
                                'run' => [
                                    'type' => ['number', 'null'],
                                    'minimum' => 0,
                                    'maximum' => 100,
                                ],
                                'strength' => [
                                    'type' => ['number', 'null'],
                                    'minimum' => 0,
                                    'maximum' => 100,
                                ],
                            ],
                            'additionalProperties' => false,
                        ],
                    ],
                    'required' => ['name', 'start', 'end'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'additionalProperties' => false,
    ];

    public const array WEEK = [
        'type' => 'object',
        'properties' => [
            'start' => [
                'type' => 'string',
                'description' => 'Its Monday, as 2026-12-21, by which it is known.',
            ],
            'type' => [
                'type' => 'string',
                'enum' => ['load', 'recovery', 'test', 'taper', 'race', 'recovery-after-race'],
            ],
            'hours' => [
                'type' => 'number',
                'description' => 'With any race in it.',
                'minimum' => 0,
            ],
            'focus' => [
                'type' => ['string', 'null'],
            ],
        ],
        'required' => ['start'],
        'additionalProperties' => false,
    ];

    public const array BATCH = [
        'type' => 'object',
        'properties' => [
            'name' => [
                'type' => 'string',
                'description' => 'By which it is known. A name no batch has makes a new one, which needs a start and an end.',
                'minLength' => 1,
            ],
            'newName' => [
                'type' => 'string',
                'description' => 'To give it another name.',
                'minLength' => 1,
            ],
            'start' => [
                'type' => 'string',
                'description' => 'Its first day.',
            ],
            'end' => [
                'type' => 'string',
                'description' => 'Its last day.',
            ],
            'status' => [
                'type' => 'string',
                'enum' => ['draft', 'fixed', 'done'],
            ],
            'revised' => [
                'type' => ['string', 'null'],
                'description' => 'When its sessions were last gone through.',
            ],
            'notes' => [
                'type' => ['string', 'null'],
            ],
        ],
        'required' => ['name'],
        'additionalProperties' => false,
    ];

    public const array RACE = [
        'type' => 'object',
        'properties' => [
            'name' => [
                'type' => 'string',
                'maxLength' => 120,
                'minLength' => 1,
            ],
            'day' => [
                'type' => 'string',
                'description' => 'As 2026-12-24.',
            ],
            'sport' => [
                'type' => 'string',
                'enum' => ['tri', 'duathlon', 'aquathlon', 'run', 'bike', 'swim', 'other'],
            ],
            'priority' => [
                'type' => 'string',
                'enum' => ['A', 'B', 'C'],
                'description' => 'A: the plan peaks for it. B: a tune-up. C: raced as training.',
            ],
            'distance' => [
                'type' => ['string', 'null'],
                'description' => 'In the words it is known by: 70.3, OD, 10 km.',
                'maxLength' => 40,
            ],
            'location' => [
                'type' => ['string', 'null'],
                'maxLength' => 200,
            ],
            'start' => [
                'type' => ['string', 'null'],
                'description' => 'As 08:30.',
            ],
            'confirmed' => [
                'type' => 'boolean',
                'description' => 'Whether its day is announced.',
            ],
            'url' => [
                'type' => ['string', 'null'],
            ],
            'goalTime' => [
                'type' => ['string', 'null'],
                'description' => 'As 5:00:00.',
            ],
            'goal' => [
                'type' => ['string', 'null'],
                'description' => 'An aim that is no time.',
            ],
            'course' => [
                'type' => 'array',
                'description' => 'The whole course in the order it is raced: each part is a leg, with sport and km, or a transition, with transition and time.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'sport' => [
                            'type' => 'string',
                            'enum' => ['swim', 'bike', 'run', 'strength', 'mobility', 'other'],
                        ],
                        'km' => [
                            'type' => 'number',
                            'minimum' => 0,
                        ],
                        'transition' => [
                            'type' => 'string',
                            'description' => 'T1 or T2.',
                        ],
                        'time' => [
                            'type' => 'string',
                            'description' => 'How long the transition takes, as 2:30.',
                        ],
                    ],
                    'additionalProperties' => false,
                ],
            ],
            'signedUp' => [
                'type' => 'boolean',
            ],
            'signUpFrom' => [
                'type' => ['string', 'null'],
                'description' => 'From when signing up is brought to mind.',
            ],
            'garminEvent' => [
                'type' => ['string', 'null'],
                'description' => 'The id of the event in Garmin\'s calendar that is this race.',
                'maxLength' => 60,
            ],
            'result' => [
                'type' => ['string', 'null'],
            ],
            'notes' => [
                'type' => ['string', 'null'],
            ],
        ],
        'additionalProperties' => false,
    ];

    public const array ZONES = [
        'type' => 'object',
        'description' => 'Each list that is given is the whole list, and one that is left out stays.',
        'properties' => [
            'swim' => [
                'type' => 'array',
                'description' => 'Seconds for 100 m.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'zone' => [
                            'type' => 'string',
                            'description' => 'Z1 to Z5.',
                            'minLength' => 1,
                        ],
                        'name' => [
                            'type' => ['string', 'null'],
                        ],
                        'min' => [
                            'type' => ['number', 'null'],
                        ],
                        'max' => [
                            'type' => ['number', 'null'],
                        ],
                    ],
                    'required' => ['zone'],
                    'additionalProperties' => false,
                ],
            ],
            'bike' => [
                'type' => 'array',
                'description' => 'Watts.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'zone' => [
                            'type' => 'string',
                            'description' => 'Z1 to Z5.',
                            'minLength' => 1,
                        ],
                        'name' => [
                            'type' => ['string', 'null'],
                        ],
                        'min' => [
                            'type' => ['number', 'null'],
                        ],
                        'max' => [
                            'type' => ['number', 'null'],
                        ],
                    ],
                    'required' => ['zone'],
                    'additionalProperties' => false,
                ],
            ],
            'run' => [
                'type' => 'array',
                'description' => 'Seconds for a kilometre.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'zone' => [
                            'type' => 'string',
                            'description' => 'Z1 to Z5.',
                            'minLength' => 1,
                        ],
                        'name' => [
                            'type' => ['string', 'null'],
                        ],
                        'min' => [
                            'type' => ['number', 'null'],
                        ],
                        'max' => [
                            'type' => ['number', 'null'],
                        ],
                    ],
                    'required' => ['zone'],
                    'additionalProperties' => false,
                ],
            ],
            'heartRateBike' => [
                'type' => 'array',
                'description' => 'Beats a minute.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'zone' => [
                            'type' => 'string',
                            'description' => 'Z1 to Z5.',
                            'minLength' => 1,
                        ],
                        'name' => [
                            'type' => ['string', 'null'],
                        ],
                        'min' => [
                            'type' => ['number', 'null'],
                        ],
                        'max' => [
                            'type' => ['number', 'null'],
                        ],
                    ],
                    'required' => ['zone'],
                    'additionalProperties' => false,
                ],
            ],
            'heartRateRun' => [
                'type' => 'array',
                'description' => 'Beats a minute.',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'zone' => [
                            'type' => 'string',
                            'description' => 'Z1 to Z5.',
                            'minLength' => 1,
                        ],
                        'name' => [
                            'type' => ['string', 'null'],
                        ],
                        'min' => [
                            'type' => ['number', 'null'],
                        ],
                        'max' => [
                            'type' => ['number', 'null'],
                        ],
                    ],
                    'required' => ['zone'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'additionalProperties' => false,
    ];
}
