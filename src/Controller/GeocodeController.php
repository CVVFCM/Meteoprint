<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\SpotType;
use App\Geocoding\LocationLabel;
use App\PlaceSearch\PlaceSelection;
use App\Repository\SpotRepository;
use Geocoder\Exception\Exception as GeocoderException;
use Geocoder\ProviderAggregator;
use Geocoder\Query\GeocodeQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Geocoding endpoint feeding the homepage UX Autocomplete.
 *
 * Returns the grouped shape UX Autocomplete expects:
 * `{ "results": { "options": [ { value, text, group_by } ], "optgroups": [ { value, label } ] } }`.
 * Saved spots are listed first (clubs, then cities), then geocoded places. `value` is either
 * a `spot:{slug}` token for saved spots or a `"latitude,longitude"` pair for geocoded places.
 */
final readonly class GeocodeController
{
    private const int MIN_QUERY_LENGTH = 2;
    private const int MAX_RESULTS = 8;
    private const int SPOT_LIMIT = 3;

    /**
     * AROME HD coverage area — geocoding is constrained to these countries.
     *
     * @var list<string>
     */
    private const array COUNTRIES = ['fr', 'be', 'lu'];

    public function __construct(
        private ProviderAggregator $geocoder,
        private SpotRepository $spots,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route('/geocode', name: 'geocode_search', methods: [Request::METHOD_GET])]
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim($request->query->getString('query'));

        if (mb_strlen($query) < self::MIN_QUERY_LENGTH) {
            return new JsonResponse(['results' => ['options' => [], 'optgroups' => []]]);
        }

        // Group keys are the (translated) labels, and optgroups use value === label, exactly like
        // Symfony UX Autocomplete's own EntityAutocomplete output — TomSelect groups options by
        // matching their `group_by` against the optgroup `value`.
        $clubsLabel = $this->translator->trans('homepage.search.group.spots');
        $citiesLabel = $this->translator->trans('homepage.search.group.cities');
        $placesLabel = $this->translator->trans('homepage.search.group.places');

        $clubOptions = $this->spotOptions($query, SpotType::FFV_CLUB, $clubsLabel);
        $cityOptions = $this->spotOptions($query, SpotType::CITY, $citiesLabel);
        $placeOptions = \array_slice(
            $this->placeOptions($query, $request->getLocale(), $placesLabel),
            0,
            max(0, self::MAX_RESULTS - \count($clubOptions) - \count($cityOptions)),
        );

        $optgroups = [];
        foreach ([[$clubOptions, $clubsLabel], [$cityOptions, $citiesLabel], [$placeOptions, $placesLabel]] as [$options, $label]) {
            if ([] !== $options) {
                $optgroups[] = ['value' => $label, 'label' => $label];
            }
        }

        return new JsonResponse([
            'results' => [
                'options' => array_merge($clubOptions, $cityOptions, $placeOptions),
                'optgroups' => $optgroups,
            ],
        ]);
    }

    /**
     * @return list<array{value: string, text: string, group_by: list<string>}>
     */
    private function spotOptions(string $query, SpotType $type, string $group): array
    {
        $options = [];
        foreach ($this->spots->search($query, self::SPOT_LIMIT, $type) as $spot) {
            // Cities carry their postcode: homonym communes are common and the postcode
            // is what disambiguates them (it is also part of the slug/URL).
            $text = SpotType::CITY === $type && null !== $spot->postcode
                ? \sprintf('%s (%s)', $spot->name, $spot->postcode)
                : $spot->name;

            $options[] = [
                'value' => PlaceSelection::forSpot($spot->slug),
                'text' => $text,
                'group_by' => [$group],
            ];
        }

        return $options;
    }

    /**
     * @return list<array{value: string, text: string, group_by: list<string>}>
     */
    private function placeOptions(string $query, string $locale, string $group): array
    {
        try {
            $locations = $this->geocoder->geocodeQuery(
                GeocodeQuery::create($query)
                    ->withLocale($locale)
                    ->withLimit(self::MAX_RESULTS)
                    ->withData('countrycodes', self::COUNTRIES),
            );
        } catch (GeocoderException) {
            // Never break the autocomplete UI on a provider/network failure.
            return [];
        }

        $options = [];
        foreach ($locations as $location) {
            $coordinates = $location->getCoordinates();
            if (null === $coordinates) {
                continue;
            }

            $options[] = [
                'value' => \sprintf('%.2f,%.2f', $coordinates->getLatitude(), $coordinates->getLongitude()),
                'text' => LocationLabel::format($location),
                'group_by' => [$group],
            ];
        }

        return $options;
    }
}
