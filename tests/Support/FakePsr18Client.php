<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Support;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Fake PSR-18 HTTP Client per i test.
 * Restituisce risposte pre-configurate senza fare vere richieste HTTP.
 *
 * Utilizzo:
 * ```php
 * $response1 = new Response(200, [], '{"key": "value"}');
 * $response2 = new Response(404, [], '{"error": "not found"}');
 *
 * $fake = new FakePsr18Client([$response1, $response2]);
 *
 * // Primo invio ritorna $response1
 * $res = $fake->sendRequest($request);
 *
 * // Secondo invio ritorna $response2
 * $res = $fake->sendRequest($request);
 *
 * // Accedi all'ultima richiesta inviata
 * $lastReq = $fake->lastRequest;
 * ```
 */
final class FakePsr18Client implements ClientInterface
{
    /** @var ResponseInterface[] coda di risposte pre-configurate */
    private array $responses;

    /** Ultima RequestInterface inviata (per verifiche nei test) */
    public ?RequestInterface $lastRequest = null;

    /**
     * @param ResponseInterface[] $responses array di risposte (FIFO)
     */
    public function __construct(array $responses)
    {
        $this->responses = array_values($responses);
    }

    /**
     * Invia una richiesta e ritorna la prossima risposta dalla coda.
     * Registra la richiesta in $lastRequest per verifiche nei test.
     *
     * @param RequestInterface $request la richiesta (non viene realmente inviata)
     *
     * @throws \RuntimeException se non ci sono più risposte nella coda
     *
     * @return ResponseInterface la prossima risposta della coda
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->lastRequest = $request;

        if (empty($this->responses)) {
            throw new \RuntimeException(
                'FakePsr18Client: no more responses in queue. ' .
                'Add more responses to the constructor or check your test expectations.',
            );
        }

        return array_shift($this->responses);
    }

    /**
     * Ritorna il numero di risposte ancora disponibili nella coda.
     *
     * @return int
     *
     * @internal
     */
    public function remainingResponses(): int
    {
        return count($this->responses);
    }
}
