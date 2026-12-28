<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\LoggedExceptionCollection;
use App\Events\ChangeEvent;
use Settings;

/**
 * @method TestResponse get($uri, array $headers = [])
 * @method TestResponse getJson($uri, array $headers = [])
 * @method TestResponse post($uri, array $data = [], array $headers = [])
 * @method TestResponse postJson($uri, array $data = [], array $headers = [])
 * @method TestResponse put($uri, array $data = [], array $headers = [])
 * @method TestResponse putJson($uri, array $data = [], array $headers = [])
 * @method TestResponse patch($uri, array $data = [], array $headers = [])
 * @method TestResponse patchJson($uri, array $data = [], array $headers = [])
 * @method TestResponse delete($uri, array $data = [], array $headers = [])
 * @method TestResponse deleteJson($uri, array $data = [], array $headers = [])
 * @method TestResponse json($method, $uri, array $data = [], array $headers = [])
 */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    /** Whether requests of this test count as endpoint coverage. See the route-coverage mise task. */
    protected bool $recordsRouteCoverage = true;

    protected function setUp(): void
    {
        parent::setUp();

        Settings::scope('core')->set('installed', true);

        $this->recordRouteCoverage();

        Event::fake([ChangeEvent::class]);
    }

    public const HTTP_CONTINUE = 100;
    public const HTTP_SWITCHING_PROTOCOLS = 101;
    public const HTTP_PROCESSING = 102;
    public const HTTP_EARLY_HINTS = 103;
    public const HTTP_OK = 200;
    public const HTTP_CREATED = 201;
    public const HTTP_ACCEPTED = 202;
    public const HTTP_NON_AUTHORITATIVE_INFORMATION = 203;
    public const HTTP_NO_CONTENT = 204;
    public const HTTP_RESET_CONTENT = 205;
    public const HTTP_PARTIAL_CONTENT = 206;
    public const HTTP_MULTI_STATUS = 207;
    public const HTTP_ALREADY_REPORTED = 208;
    public const HTTP_IM_USED = 226;
    public const HTTP_MULTIPLE_CHOICES = 300;
    public const HTTP_MOVED_PERMANENTLY = 301;
    public const HTTP_FOUND = 302;
    public const HTTP_SEE_OTHER = 303;
    public const HTTP_NOT_MODIFIED = 304;
    public const HTTP_USE_PROXY = 305;
    public const HTTP_RESERVED = 306;
    public const HTTP_TEMPORARY_REDIRECT = 307;
    public const HTTP_PERMANENTLY_REDIRECT = 308;
    public const HTTP_BAD_REQUEST = 400;
    public const HTTP_UNAUTHORIZED = 401;
    public const HTTP_PAYMENT_REQUIRED = 402;
    public const HTTP_FORBIDDEN = 403;
    public const HTTP_NOT_FOUND = 404;
    public const HTTP_METHOD_NOT_ALLOWED = 405;
    public const HTTP_NOT_ACCEPTABLE = 406;
    public const HTTP_PROXY_AUTHENTICATION_REQUIRED = 407;
    public const HTTP_REQUEST_TIMEOUT = 408;
    public const HTTP_CONFLICT = 409;
    public const HTTP_GONE = 410;
    public const HTTP_LENGTH_REQUIRED = 411;
    public const HTTP_PRECONDITION_FAILED = 412;
    public const HTTP_REQUEST_ENTITY_TOO_LARGE = 413;
    public const HTTP_REQUEST_URI_TOO_LONG = 414;
    public const HTTP_UNSUPPORTED_MEDIA_TYPE = 415;
    public const HTTP_REQUESTED_RANGE_NOT_SATISFIABLE = 416;
    public const HTTP_EXPECTATION_FAILED = 417;
    public const HTTP_I_AM_A_TEAPOT = 418;
    public const HTTP_MISDIRECTED_REQUEST = 421;
    public const HTTP_UNPROCESSABLE_ENTITY = 422;
    public const HTTP_LOCKED = 423;
    public const HTTP_FAILED_DEPENDENCY = 424;
    public const HTTP_TOO_EARLY = 425;
    public const HTTP_UPGRADE_REQUIRED = 426;
    public const HTTP_PRECONDITION_REQUIRED = 428;
    public const HTTP_TOO_MANY_REQUESTS = 429;
    public const HTTP_REQUEST_HEADER_FIELDS_TOO_LARGE = 431;
    public const HTTP_UNAVAILABLE_FOR_LEGAL_REASONS = 451;
    public const HTTP_INTERNAL_SERVER_ERROR = 500;
    public const HTTP_NOT_IMPLEMENTED = 501;
    public const HTTP_BAD_GATEWAY = 502;
    public const HTTP_SERVICE_UNAVAILABLE = 503;
    public const HTTP_GATEWAY_TIMEOUT = 504;
    public const HTTP_VERSION_NOT_SUPPORTED = 505;
    public const HTTP_VARIANT_ALSO_NEGOTIATES_EXPERIMENTAL = 506;
    public const HTTP_INSUFFICIENT_STORAGE = 507;
    public const HTTP_LOOP_DETECTED = 508;
    public const HTTP_NOT_EXTENDED = 510;
    public const HTTP_NETWORK_AUTHENTICATION_REQUIRED = 511;

    /** Append every route matched during the test to the file named by ROUTE_COVERAGE_LOG. */
    private function recordRouteCoverage(): void
    {
        $log = env('ROUTE_COVERAGE_LOG');

        if (!$log || !$this->recordsRouteCoverage) {
            return;
        }

        Event::listen(RouteMatched::class, static function (RouteMatched $event) use ($log): void {
            $route = implode('|', $event->route->methods()) . ' ' . $event->route->uri();
            file_put_contents($log, $route . PHP_EOL, FILE_APPEND | LOCK_EX);
        });
    }

    /** Prefix legacy API paths (relative or absolute) with the API base path. */
    protected function prepareUrlForRequest($uri)
    {
        if (is_string($uri) && $uri !== '' && !str_contains($uri, '://')) {
            $path = ltrim($uri, '/');

            if ($path !== '' && $path !== 'api' && !str_starts_with($path, 'api/')) {
                $uri = '/api/'.$path;
            }
        }

        return parent::prepareUrlForRequest($uri);
    }

    public function actingAs($user, $driver = null, int $tokenOffset = 0): self
    {
        $token = '';

        if (!is_string($user)) {
            $tokens = cache("testing:{$user->id}:tokens");

            if ($tokens && isset($tokens[$tokenOffset])) {
                $token = $tokens[$tokenOffset]['token'];
            }
        } else {
            $token = $user;
        }

        $this->withHeader('Authorization', "Bearer $token");

        return $this;
    }

    protected function createTestResponse($response, $request): TestResponse
    {
        return tap(TestResponse::fromBaseResponse($response, $request), function (TestResponse $testResponse): void {
            $testResponse->withExceptions(
                $this->app->bound(LoggedExceptionCollection::class)
                    ? $this->app->make(LoggedExceptionCollection::class)
                    : new LoggedExceptionCollection()
            );
        });
    }
}
