<?php

declare(strict_types = 1);

namespace SineMacula\RouteLinter\Rules;

use SineMacula\RouteLinter\Contracts\Rule;
use SineMacula\RouteLinter\Dto\RuleConfig;
use SineMacula\RouteLinter\Enums\Severity;
use SineMacula\RouteLinter\NormalisedRoute;
use SineMacula\RouteLinter\Rules\Support\CollectionSegments;
use SineMacula\RouteLinter\Violation;

/**
 * Rule R8: route names follow `{resource}.{action}` with a RESTful action, or
 * `destroyAll` for a DELETE on a collection.
 *
 * @author      Ben Carey <bdmc@sinemacula.co.uk>
 * @copyright   2026 Sine Macula Limited.
 */
final readonly class RouteNameRule implements Rule
{
    /** @var array<int, string> The RESTful resource actions. */
    private const array ALLOWED_ACTIONS = ['index', 'show', 'store', 'update', 'destroy', 'create', 'edit'];

    /**
     * Create a new rule instance.
     *
     * @param  \SineMacula\RouteLinter\Rules\Support\CollectionSegments  $collections
     */
    public function __construct(

        /** Locates the segments that name a collection */
        private CollectionSegments $collections = new CollectionSegments,
    ) {}

    /**
     * Return the stable rule identifier.
     *
     * @return string
     */
    #[\Override]
    public function id(): string
    {
        return 'R8';
    }

    /**
     * Return the severity tier for this rule.
     *
     * @return \SineMacula\RouteLinter\Enums\Severity
     */
    #[\Override]
    public function severity(): Severity
    {
        return Severity::WARNING;
    }

    /**
     * Inspect one normalised route and return zero or more violations.
     *
     * @param  \SineMacula\RouteLinter\NormalisedRoute  $route
     * @param  \SineMacula\RouteLinter\Dto\RuleConfig  $config
     * @return array<int, \SineMacula\RouteLinter\Violation>
     */
    #[\Override]
    public function inspect(NormalisedRoute $route, RuleConfig $config): array
    {
        if ($route->name === null) {
            return [];
        }

        return $this->conformsToConvention($route, $route->name, $config)
            ? []
            : [
                new Violation(
                    ruleId: $this->id(),
                    severity: $this->severity(),
                    routeIdentity: $route->identity(),
                    offendingSurface: $route->name,
                    remediationHint: null,
                ),
            ];
    }

    /**
     * Determine whether a route name follows `{resource}.{action}`.
     *
     * @param  \SineMacula\RouteLinter\NormalisedRoute  $route
     * @param  string  $name
     * @param  \SineMacula\RouteLinter\Dto\RuleConfig  $config
     * @return bool
     */
    private function conformsToConvention(NormalisedRoute $route, string $name, RuleConfig $config): bool
    {
        $lastDot = strrpos($name, '.');

        if ($lastDot === false || $lastDot === 0) {
            return false;
        }

        $action = substr($name, $lastDot + 1);

        return in_array($action, self::ALLOWED_ACTIONS, true)
            || ($action === 'destroyAll' && $this->deletesCollection($route, $config));
    }

    /**
     * Determine whether a route is a DELETE on a whole collection.
     *
     * @param  \SineMacula\RouteLinter\NormalisedRoute  $route
     * @param  \SineMacula\RouteLinter\Dto\RuleConfig  $config
     * @return bool
     */
    private function deletesCollection(NormalisedRoute $route, RuleConfig $config): bool
    {
        return $route->methods === ['DELETE']
            && in_array(array_key_last($route->segments), $this->collections->indexes($route, $config), true);
    }
}
