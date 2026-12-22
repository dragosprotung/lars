<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

// What a program is told when it connects: how the house wants its tasks written, and how to work with them.
$tasks = <<<'TEXT'
    Lares is the house app of a family, and this server reaches its tasks. Whatever you do here is done as the person whose token you hold: it is written into the task's history under their name.

    Start with `house`: today's date in the house, who you act as, the people and the tags. People and tags are always given by name, and "me" is the person you act as. A task without people is anyone's.

    Days and times are the house's own, as its clocks show them: a day is written 2026-12-24 and a time 18:00. Never convert to or from UTC.

    How tasks are written:
    - A title is short, imperative and in English ("Clean the oven"). Notes say in a line or two what to do, not why.
    - A task without a day is listed under "no date" and reminds nobody. Leave the day out only while it is being found out, and say so.
    - When no time is given: 18:00 for what is done on a weekday, 10:00 on a Saturday for everything else, and 10:00 on a weekday for a call to make.
    - A task that comes back counts from the day it was done when it is upkeep (descaling, filters, cleaning an appliance), and keeps to its schedule when it has a rhythm or a deadline.
    - Spread the first dates of rare tasks so that they do not fall on one day, and keep them off 24 to 26 December, 31 December and 1 January.
    - A job with several parts is one task with steps.
    - A task reminds its people on their devices at the time it is due, unless that is switched off. A deadline gets one ahead too: 14 days to book a garage, 28 for the tax return, 3 for something that has to be bought first.

    How to work:
    - Every tool that changes something answers with the task as it is stored. After a change, report that and not what you sent: a short table with the title, the day and time (written 24.12.2026), whose it is and how it repeats.
    - More than a handful of new tasks or changes: show them as a numbered table first and wait for a yes, unless you were told to go ahead.
    - A task that is no longer wanted is closed, which keeps its history. Delete only what was made by mistake, and only after the person has said yes to deleting that very task, tag or step by its name.
    TEXT;

// The same for training. How an athlete wants to be planned for is theirs, and is not in here but in their planning rules.
$training = <<<'TEXT'
    Lares is the house app of a family, and this server reaches the training of the person whose token you hold: their season, sessions, races, log, and what was copied from their Garmin. Nobody else's can be read or changed.

    Before you plan, review a week or build a workout, read two things: `planning_rules`, the athlete's own rules, which you follow, and `season_get`, which says what day it is and how the season stands. Then read the days you need with `sessions_list`.

    Days are the house's own and written 2026-12-24; a week starts on a Monday. Paces are seconds, for 100 m in the water and for a kilometre on foot.

    How it is kept:
    - A season has phases and a target for each week, which are its macro plan, and batches, the weeks whose sessions are planned in one go.
    - A session is done by a workout in Garmin or in Zwift, named on it. Without one it is a draft.
    - Whether a session was done is seen from Garmin's activities, matched by day and sport. Say it by hand only where Garmin does not know it or is wrong.
    - These tools only copy from Garmin and never write there. `garmin_sync` copies at once; do that before a review.
    - Garmin itself is the server at /mcp/garmin. A workout made there is named on its session with `sessions_save`, and copied with `garmin_sync`.

    How to work:
    - Never change the macro plan by yourself: propose, and wait for a yes. The same goes for the planning rules.
    - Show changes to sessions as a short table first and wait for a yes, unless you were told to go ahead. Then send them in one call: they are saved all or none.
    - Every tool that changes something answers with what is stored. Report that, and not what you sent.
    - Take sessions or a race away only after a yes to these very ones. Their workouts stay in Garmin: say so.
    - After a review or a change that matters, add one entry to the log: what was done, what changed and why, what to watch, what is open.
    TEXT;

return App::config([
    'mcp' => [
        'servers' => [
            'tasks' => [
                'name' => 'Lares Tasks',
                'version' => '1.0.0',
                'description' => 'The house app of a family: its tasks.',
                'instructions' => $tasks,
                'http' => [
                    'path' => '/mcp/tasks',
                    // The check of the Host header is for a server anyone can reach unasked.
                    // Here the web server in front passes on only what is asked of its own name,
                    // and nothing is answered without a token, which no page in a browser holds.
                    'allowed_hosts' => false,
                ],
                // Nothing is kept between two requests, so a deploy cuts no program off.
                // What needs a session (asking the program something, subscriptions) is not used.
                'session' => ['store' => 'none'],
                'registry' => ['Lares\\Tasks\\Mcp\\'],
            ],
            'training' => [
                'name' => 'Lares Training',
                'version' => '1.0.0',
                'description' => 'The house app of a family: the training of whoever asks.',
                'instructions' => $training,
                'http' => [
                    'path' => '/mcp/training',
                    'allowed_hosts' => false,
                ],
                'session' => ['store' => 'none'],
                'registry' => ['Lares\\Training\\Mcp\\'],
            ],
        ],
    ],
]);
