<?php

declare(strict_types=1);

namespace Lares\Training\Controller\Garmin;

use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Greeting;
use Lares\Training\Garmin\Question;
use Lares\Training\Garmin\Reason;
use Lares\Training\Garmin\Service;
use Lares\Training\Garmin\Trouble;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * The Garmin server of whoever the token acts as, for a program. What it asks and what it is answered goes through
 * as it is, but for the first answer, which says how to work (`Greeting`).
 */
#[AsController]
final readonly class ProgramController
{
    // What the protocol leaves to a server for its own errors.
    private const int TROUBLE = -32_000;

    public function __construct(
        private Service $garmin,
        private Account $account,
    ) {}

    // No GET, which would ask for a stream of what the server says by itself: it says nothing.
    #[Route('/mcp/garmin', name: 'training_garmin_program', methods: ['POST'])]
    public function __invoke(Request $request, #[CurrentUser] SignedIn $signedIn): Response
    {
        if (!$this->garmin->isSetUp()) {
            throw new NotFoundHttpException();
        }

        $question = Question::of(
            $request->getContent(),
            $request->headers->get('Accept') ?? '',
            $request->headers->get('MCP-Protocol-Version') ?? '',
        );

        try {
            $passed = $this->account->pass($signedIn->person(), $question);
        } catch (Trouble $trouble) {
            return self::troubled($question, $trouble->reason);
        }

        $answer = $question->greets() ? Greeting::with($passed) : $passed;

        return new Response(
            $answer->body,
            $answer->status,
            $answer->type === '' ? [] : ['Content-Type' => $answer->type],
        );
    }

    // Said in the protocol's own way, since a program shows its person little of any other answer.
    private static function troubled(Question $question, Reason $reason): Response
    {
        if ($question->id === null) {
            return new Response(status: Response::HTTP_ACCEPTED);
        }

        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $question->id,
            'error' => [
                'code' => self::TROUBLE,
                'message' => match ($reason) {
                    Reason::NotConnected
                        => 'Garmin is not connected. Its person connects it in Lares, in their settings under Garmin.',
                    Reason::LoginEnded
                        => 'Garmin takes the login no more. Its person has to connect Garmin again in Lares, in their settings.',
                    Reason::Busy => 'Garmin has been asked too much and lets nobody in for a while. Try again later.',
                    default => 'Garmin could not be reached. Whether a write was done is not known: look before you repeat it.',
                },
            ],
        ]);
    }
}
