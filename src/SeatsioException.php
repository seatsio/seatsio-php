<?php

namespace Seatsio;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class SeatsioException extends RuntimeException
{

    /**
     * @var ApiError[]
     */
    public $errors;

    /**
     * @var string
     */
    public $requestId;

    public ?string $idempotencyKey = null;

    public bool $outcomeIsUnknown = false;

    public ?int $status = null;

    public static function from(RequestInterface $request, ResponseInterface $response): SeatsioException
    {
        $code = $response->getStatusCode();
        $parsedResponse = self::extractInfo($response);
        $message = self::message($request, $response, $parsedResponse['messages']);
        if ($code == 429) {
            return new RateLimitExceededException($request, $parsedResponse, $message);
        } else if (self::isBestAvailableObjectsNotFound($parsedResponse['errors'])) {
            return new BestAvailableObjectsNotFoundException($request, $parsedResponse, $message);
        }
        return new SeatsioException($request, $parsedResponse, $message);
    }

    public static function fromException($request, \Throwable $exception)
    {
        return new SeatsioException($request, ['errors' => [], 'requestId' => null], $exception->getMessage(), $exception);
    }

    public function __construct(RequestInterface $request, array $parsedResponse, string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->errors = $parsedResponse['errors'];
        $this->requestId = $parsedResponse['requestId'];
    }

    private static function message($request, $response, $messages)
    {

        if ($messages) {
            return implode(', ', $messages);
        } else {
            return sprintf(
                '%s %s resulted in a `%s %s` response. Body: %s',
                $request->getMethod(),
                $request->getUri(),
                $response->getStatusCode(),
                $response->getReasonPhrase(),
                $response->getBody()
            );
        }
    }

    private static function extractInfo($response): array
    {
        $noInfo = ["messages" => [], "errors" => [], "requestId" => null];
        if (!str_contains($response->getHeaderLine("content-type"), 'application/json')) {
            return $noInfo;
        }
        $body = $response->getBody();
        $json = json_decode((string)$body);
        if ($body->isSeekable()) {
            $body->rewind();
        }
        if (!($json instanceof \stdClass)) {
            return $noInfo;
        }
        return [
            "messages" => self::messagesOf($json),
            "errors" => self::errorsOf($json),
            "requestId" => isset($json->requestId) && is_string($json->requestId) ? $json->requestId : null
        ];
    }

    private static function messagesOf(\stdClass $json): array
    {
        if (!isset($json->messages) || !is_array($json->messages)) {
            return [];
        }
        return array_values(array_filter($json->messages, 'is_string'));
    }

    private static function errorsOf(\stdClass $json): array
    {
        if (!isset($json->errors) || !is_array($json->errors)) {
            return [];
        }
        $wellFormedErrors = array_values(array_filter($json->errors, fn($error) => self::isWellFormedError($error)));
        return SeatsioJsonMapper::create()->mapArray($wellFormedErrors, array(), 'Seatsio\ApiError');
    }

    private static function isWellFormedError($error): bool
    {
        return $error instanceof \stdClass
            && self::isAbsentOrScalar($error, 'code')
            && self::isAbsentOrScalar($error, 'message');
    }

    private static function isAbsentOrScalar(\stdClass $error, string $property): bool
    {
        return !property_exists($error, $property) || is_scalar($error->$property);
    }

    private static function isBestAvailableObjectsNotFound($errors): bool
    {
        if (!is_array($errors) || empty($errors)) {
            return false;
        }
        foreach ($errors as $error) {
            if (is_object($error) && property_exists($error, 'code')) {
                if ($error->code === 'BEST_AVAILABLE_OBJECTS_NOT_FOUND') {
                    return true;
                }
            }
        }
        return false;
    }
}
