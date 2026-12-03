<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ApiServer;

use ArrayObject;
use Dotclear\App;
use Throwable;

/**
 * @brief       ApiServer core.
 * @ingroup     ApiServer
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class ApiServer
{
    /**
     * Endpoint API current version.
     *
     * @var     string  VERSION
     */
    public const VERSION = 'v1';

    /**
     * The requested URI arguments.
     *
     * @var     array<int, string>  $get
     */
    private array $get = [];

    /**
     * The sanitized requested POST parameters.
     *
     * @var    array<string, string>    $post
     */
    private array $post = [];

    /**
     * The raw request body.
     */
    private ?string $body = null;

    /**
     * The registred endpoints.
     *
     * @var    array<string, class-string>    $endpoints
     */
    private array $endpoints = [];

    /**
     * The requested endpoint.
     */
    private string $endpoint = '';

    /**
     * The requested API version.
     */
    private string $version = '';

    /**
     * The endpoint to count in statistics, once known.
     */
    private static string $stat_endpoint = '';

    /**
     * Create a new API server instance.
     *
     * @param   string  $args   The URI arguments
     */
    public function __construct(string $args)
    {
        try {
            // Cleanup URI arguments
            if (str_starts_with($args, '/')) {
                $args = substr($args, 1);
            }

            if (str_ends_with($args, '/')) {
                $args = substr($args, 0, -1);
            }

            $args = explode('/', $args);

            // Set properties
            $this->endpoint = array_shift($args) ?: '';
            $this->get      = $args;
            $this->version  = $this->getVersionFromHeaders();

            // Check API activation
            if (!My::settings()->getBool('active', false)) {
                throw new ApiServerException(101);
            }

            // Check API version
            if (!in_array($this->version, ApiServerEndpoint::VERSIONS, true)) {
                throw new ApiServerException(103);
            }

            // Register all endpoints (endpoints list is sent on authentication)
            $this->addDefaultEndpoints();
            $this->addEndpoints();

            // Check if called endpoint exists
            if (!isset($this->endpoints[$this->endpoint])) {
                throw new ApiServerException(102);
            }

            // From here, the call is counted when its response is sent
            self::$stat_endpoint = $this->endpoint;

            $class = $this->endpoints[$this->endpoint];

            /**
             * @var array<string, bool>
             */
            $fields = $class::FIELDS;

            // Check POST params. If an argument is present it MUST not be empty !!!
            foreach ($fields as $field => $required) {
                if (($required || isset($_POST[$field])) && empty($_POST[$field])) {
                    throw new ApiServerException(104);
                }

                if (!empty($_POST[$field]) && (is_int($_POST[$field]) || is_string($_POST[$field]))) {
                    $this->post[$field] = (string) $_POST[$field];
                }
            }

            // Load API endpoint
            new $class($this);

            // Should not be here
            throw new ApiServerException(105);
        } catch (Throwable $throwable) {
            throw new ApiServerException((int) $throwable->getCode(), $throwable->getMessage());
        }
    }

    /**
     * Add default endpoints.
     */
    private function addDefaultEndpoints(): void
    {
        $this->endpoints = [
            Endpoint\AuthEndpoint::ID      => Endpoint\AuthEndpoint::class,
            Endpoint\UserEndpoint::ID      => Endpoint\UserEndpoint::class,
            Endpoint\EndpointsEndpoint::ID => Endpoint\EndpointsEndpoint::class,
            Endpoint\CodesEndpoint::ID     => Endpoint\CodesEndpoint::class,
            Endpoint\BlogEndpoint::ID      => Endpoint\BlogEndpoint::class,
        ];
    }

    /**
     * Register endpoints.
     *
     * First come, first serv, an endpoint is not registered if its ID is already taken.
     */
    private function addEndpoints(): void
    {
        /**
         * @var        ArrayObject<int|string, string>
         */
        $endpoints = new ArrayObject();

        # --BEHAVIOR-- ApiServerAddEndpoint -- ArrayObject
        App::behavior()->callBehavior(My::id() . 'AddEndpoint', $endpoints);

        foreach ($endpoints as $endpoint) {
            if (is_subclass_of($endpoint, ApiServerEndpoint::class)
                && in_array($this->version, $endpoint::VERSIONS, true)
                && !isset($this->endpoints[$endpoint::ID])
            ) {
                $this->endpoints[$endpoint::ID] = $endpoint;
            }
        }
    }

    /**
     * Start an output buffer if the request looks like an API request.
     *
     * Called as soon as possible (module prepend): any output written later
     * by another module (PHP notice, Xdebug message, blank line...) stays in
     * the buffer and is discarded by cleanOutput() before the response.
     * A wrong guess is harmless: the buffer is flushed at the end of the script.
     */
    public static function startOutput(): void
    {
        $uri = implode(' ', [
            is_string($_SERVER['QUERY_STRING'] ?? null) ? $_SERVER['QUERY_STRING'] : '',
            is_string($_SERVER['PATH_INFO'] ?? null) ? $_SERVER['PATH_INFO'] : '',
            is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '',
        ]);

        if (preg_match('#(^|[\s/?])api/\w#', $uri) === 1) {
            ob_start();
        }
    }

    /**
     * Discard any output written before the response.
     *
     * An API response must contain only its own content,
     * a parasitic output breaks its format (JSON, MCP...).
     */
    public static function cleanOutput(): void
    {
        while (ob_get_level() > 0) {
            $flags = ob_get_status()['flags'] ?? null;
            $flags = is_int($flags) ? $flags : 0;
            if (($flags & PHP_OUTPUT_HANDLER_REMOVABLE) === 0) {
                if (($flags & PHP_OUTPUT_HANDLER_CLEANABLE) !== 0) {
                    ob_clean();
                }

                break;
            }
            ob_end_clean();
        }
    }

    /**
     * Count the called endpoint in statistics, once.
     *
     * Called just before a response is sent: the database
     * is no more available when the script ends.
     *
     * @param   int     $code   The HTTP status code of the response
     */
    public static function countCall(int $code): void
    {
        if (self::$stat_endpoint !== '') {
            ApiServerStats::addCall(self::$stat_endpoint, $code >= 200 && $code < 400);
            self::$stat_endpoint = '';
        }
    }

    /**
     * Get called endpoint ID.
     */
    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    /**
     * Get registered endpoints.
     *
     * @return  array<string, class-string>   The endpoint ID/class name
     */
    public function getEndpoints(): array
    {
        return $this->endpoints;
    }

    /**
     * Get a API called URI arg.
     *
     * @param   int     $arg    The arg number
     */
    public function getArg(int $arg): string
    {
        return $this->get[$arg] ?? '';
    }

    /**
     * Get API called URI args.
     *
     * @return  array<int, string>
     */
    public function getArgs(): array
    {
        return $this->get;
    }

    /**
     * Get a API called POST parameter.
     *
     * Returns an empty string if key is not found.
     *
     * @param   string  $key    The search key
     */
    public function getParam(string $key): string
    {
        return $this->post[$key] ?? '';
    }

    /**
     * Get API called POST parameters.
     *
     * @return  array<string, string>
     */
    public function getParams(): array
    {
        return $this->post;
    }

    /**
     * Get API called raw request body.
     *
     * Used by endpoints that do not receive POST form parameters,
     * for example a JSON body sent with application/json content type.
     */
    public function getBody(): string
    {
        if ($this->body === null) {
            $body       = file_get_contents('php://input');
            $this->body = $body === false ? '' : $body;
        }

        return $this->body;
    }

    /**
     * Get API called request body as decoded JSON.
     *
     * Returns an empty array if body is not a JSON object or array.
     *
     * @return  array<int|string, mixed>
     */
    public function getJson(): array
    {
        $json = json_decode($this->getBody(), true);

        return is_array($json) ? $json : [];
    }

    /**
     * Get used API version.
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * Send API related HTTP headers.
     */
    public static function sendHeaders(): void
    {
        header('User-Agent: ' . My::id() . '/' . self::VERSION);
        header('Content-type: application/json');
    }

    /**
     * Get called API version from HTTP headers.
     *
     * If no version are requested, use current one.
     */
    private function getVersionFromHeaders(): string
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } else {
            $headers = [];
            foreach ($_SERVER as $name => $value) {
                $name = (string) $name;
                if (str_starts_with($name, 'HTTP_') && is_string($value)) {
                    $headers[str_replace(' ', '-', str_replace('_', ' ', substr($name, 5)))] = $value;
                }
            }
        }

        $headers = array_change_key_case($headers, CASE_LOWER);

        return isset($headers['x-api-version']) && is_string($api_version = $headers['x-api-version']) ? $api_version : self::VERSION;
    }
}
