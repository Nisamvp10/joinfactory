<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\ClinicLocationModel;
use App\Models\StartingLocationModel;

class LocationsController extends BaseController
{
    protected $clinicModel;
    protected $hubModel;

    public function __construct()
    {
        $this->clinicModel = new ClinicLocationModel();
        $this->hubModel = new StartingLocationModel();
    }

    public function index()
    {
        $clinics = $this->clinicModel->getActiveClinics();
        $hubs = $this->hubModel->getActiveHubs();

        $hubsByCategory = [];
        foreach (array_keys(StartingLocationModel::CATEGORIES) as $catKey) {
            $hubsByCategory[$catKey] = [];
        }
        foreach ($hubs as $hub) {
            $cat = $hub['category'] ?? 'city_town';
            $hubsByCategory[$cat][] = $hub;
        }

        $googleMapsKey = trim((string) env('GOOGLE_MAPS_API_KEY', ''));
        $hasGoogleRoutes = $googleMapsKey !== '' || trim((string) env('GOOGLE_ROUTES_API_KEY', '')) !== '';
        $siteName = function_exists('getappdata') ? trim((string) getappdata('company_name')) : 'Joint Factory';

        $page = 'How to Reach Us';
        $seo = [
            'title'          => 'How to Reach Us – Locations & Directions | ' . ($siteName ?: 'Joint Factory'),
            'description'    => 'Find the nearest Joint Factory consultation clinic in Kerala across Thrissur, Irinjalakuda, Valapad, Cherpu, and Angamaly with interactive road route navigation.',
            'keywords'       => 'Joint Factory locations, Dr Ram Sudhan clinics, Thrissur orthopaedic clinic directions, Irinjalakuda sports injury clinic, Atreya Hospital, MAcare Valapad, Rohini Hospital Cherpu, Apollo Adlux Angamaly',
            'robots'         => 'index, follow',
            'canonical'      => base_url('locations'),
            'og_type'        => 'website',
            'og_title'       => 'How to Reach Us – Joint Factory Locations & Directions',
            'og_description' => 'Plan your visit to Dr. Ram Sudhan Subramaniyan\'s Sports Injury & Joint Preservation Clinics with dynamic road routing across Kerala.',
            'og_url'         => base_url('locations'),
        ];

        $hubCategories = StartingLocationModel::CATEGORIES;

        return view('frontend/locations', compact(
            'page',
            'seo',
            'clinics',
            'hubs',
            'hubsByCategory',
            'hubCategories',
            'googleMapsKey',
            'hasGoogleRoutes'
        ));
    }

    /**
     * Calculate real road routes between an origin coordinate and a clinic destination.
     */
    public function calculateRoute()
    {
        $originLat = $this->request->getPost('origin_lat');
        $originLng = $this->request->getPost('origin_lng');
        $clinicId = (int) $this->request->getPost('clinic_id');
        $travelMode = strtoupper(trim((string) ($this->request->getPost('travel_mode') ?: 'DRIVE')));

        if (!in_array($travelMode, ['DRIVE', 'TRANSIT', 'WALK'], true)) {
            $travelMode = 'DRIVE';
        }

        if (!$this->isValidCoord($originLat, -90, 90) || !$this->isValidCoord($originLng, -180, 180)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please select a valid starting location or enable GPS location access.',
            ]);
        }

        $this->clinicModel->ensureTableAndSeed();
        $clinic = $this->clinicModel->where(['id' => $clinicId, 'is_active' => 1])->first();
        if (!$clinic) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Selected clinic destination was not found.',
            ]);
        }

        $oLat = (float) $originLat;
        $oLng = (float) $originLng;
        $dLat = (float) $clinic['latitude'];
        $dLng = (float) $clinic['longitude'];

        $cacheKey = 'jf_route_' . md5(sprintf('%.4f,%.4f|%.4f,%.4f|%s', $oLat, $oLng, $dLat, $dLng, $travelMode));
        $cache = cache();
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $this->response->setJSON($cached);
        }

        $googleKey = trim((string) (env('GOOGLE_ROUTES_API_KEY', '') ?: env('GOOGLE_MAPS_API_KEY', '')));

        if ($googleKey !== '') {
            $result = $this->fetchGoogleRoutes($oLat, $oLng, $dLat, $dLng, $travelMode, $googleKey);
        } else {
            if ($travelMode === 'TRANSIT') {
                return $this->response->setJSON([
                    'success'                 => false,
                    'transit_requires_google' => true,
                    'message'                 => 'Public transit routing requires a Google Routes API key. Please switch to Car or Walk, or click "Open in Google Maps" for transit directions.',
                ]);
            }
            $result = $this->fetchOsrmRoutes($oLat, $oLng, $dLat, $dLng, $travelMode);
        }

        if ($result['success']) {
            $result['clinic'] = [
                'id'              => (int) $clinic['id'],
                'name'            => $clinic['name'],
                'city_label'      => $clinic['city_label'],
                'address'         => $clinic['address'],
                'phone'           => $clinic['phone'],
                'latitude'        => $dLat,
                'longitude'       => $dLng,
                'google_maps_url' => $clinic['google_maps_url'] ?: 'https://www.google.com/maps/dir/?api=1&destination=' . $dLat . ',' . $dLng,
            ];
            $result['travel_mode'] = $travelMode;
            $cache->save($cacheKey, $result, 600);
        }

        return $this->response->setJSON($result);
    }

    /**
     * Calculate real road distance & duration matrix from one origin to all active clinics.
     */
    public function compareClinics()
    {
        $originLat = $this->request->getPost('origin_lat');
        $originLng = $this->request->getPost('origin_lng');
        $travelMode = strtoupper(trim((string) ($this->request->getPost('travel_mode') ?: 'DRIVE')));
        if (!in_array($travelMode, ['DRIVE', 'WALK'], true)) {
            $travelMode = 'DRIVE';
        }

        if (!$this->isValidCoord($originLat, -90, 90) || !$this->isValidCoord($originLng, -180, 180)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid origin coordinates.']);
        }

        $clinics = $this->clinicModel->getActiveClinics();
        if (empty($clinics)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No active clinics available.']);
        }

        $oLat = (float) $originLat;
        $oLng = (float) $originLng;

        $cacheKey = 'jf_matrix_' . md5(sprintf('%.4f,%.4f|%s|%d', $oLat, $oLng, $travelMode, count($clinics)));
        $cache = cache();
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $this->response->setJSON($cached);
        }

        $googleKey = trim((string) (env('GOOGLE_ROUTES_API_KEY', '') ?: env('GOOGLE_MAPS_API_KEY', '')));
        $metrics = [];

        if ($googleKey !== '') {
            $metrics = $this->fetchGoogleMatrix($oLat, $oLng, $clinics, $travelMode, $googleKey);
        } else {
            $metrics = $this->fetchOsrmMatrix($oLat, $oLng, $clinics, $travelMode);
        }

        if (empty($metrics)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to compute real road distances at the moment.',
            ]);
        }

        $response = [
            'success' => true,
            'metrics' => $metrics,
        ];
        $cache->save($cacheKey, $response, 600);

        return $this->response->setJSON($response);
    }

    /**
     * Search starting locations from DB + OpenStreetMap Nominatim (when Google Places is not active).
     */
    public function searchOrigin()
    {
        $query = trim((string) $this->request->getGet('q'));
        if (mb_strlen($query) < 2) {
            return $this->response->setJSON(['success' => true, 'results' => []]);
        }

        $this->hubModel->ensureTableAndSeed();
        $localRows = $this->hubModel->where('is_active', 1)
            ->groupStart()
                ->like('name', $query)
                ->orLike('district', $query)
                ->orLike('highway_corridor', $query)
            ->groupEnd()
            ->orderBy('sort_order', 'ASC')
            ->limit(8)
            ->findAll();

        $results = [];
        foreach ($localRows as $row) {
            $results[] = [
                'source'   => 'hub',
                'id'       => (int) $row['id'],
                'name'     => $row['name'],
                'subtitle' => trim(($row['district'] ?? '') . (!empty($row['highway_corridor']) ? ' • ' . $row['highway_corridor'] : '')),
                'category' => $row['category'],
                'lat'      => (float) $row['latitude'],
                'lng'      => (float) $row['longitude'],
            ];
        }

        // Supplement with Nominatim geocoding for arbitrary Kerala towns/landmarks when < 5 local matches
        if (count($results) < 5 && mb_strlen($query) >= 3) {
            $cacheKey = 'jf_geo_' . md5(strtolower($query));
            $cache = cache();
            $geoRows = $cache->get($cacheKey);

            if ($geoRows === null) {
                $geoRows = $this->fetchNominatimPlaces($query);
                $cache->save($cacheKey, $geoRows, 3600);
            }

            foreach ($geoRows as $g) {
                $results[] = $g;
            }
        }

        return $this->response->setJSON(['success' => true, 'results' => $results]);
    }

    private function fetchGoogleRoutes(float $oLat, float $oLng, float $dLat, float $dLng, string $mode, string $apiKey): array
    {
        $client = \Config\Services::curlrequest(['timeout' => 12]);
        $body = [
            'origin' => [
                'location' => [
                    'latLng' => ['latitude' => $oLat, 'longitude' => $oLng],
                ],
            ],
            'destination' => [
                'location' => [
                    'latLng' => ['latitude' => $dLat, 'longitude' => $dLng],
                ],
            ],
            'travelMode'               => $mode,
            'computeAlternativeRoutes' => true,
            'units'                    => 'METRIC',
            'languageCode'             => 'en-IN',
        ];
        if ($mode === 'DRIVE') {
            $body['routingPreference'] = 'TRAFFIC_AWARE';
        }

        try {
            $res = $client->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
                'headers' => [
                    'Content-Type'     => 'application/json',
                    'X-Goog-Api-Key'   => $apiKey,
                    'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.description,routes.polyline.encodedPolyline,routes.legs.steps.navigationInstruction,routes.legs.steps.distanceMeters,routes.legs.steps.staticDuration',
                ],
                'json'        => $body,
                'http_errors' => false,
            ]);

            if ($res->getStatusCode() !== 200) {
                return [
                    'success' => false,
                    'message' => 'Google Routes API returned HTTP ' . $res->getStatusCode() . '. Please verify your API key and enabled APIs.',
                ];
            }

            $data = json_decode((string) $res->getBody(), true);
            $routes = $data['routes'] ?? [];
            if (empty($routes)) {
                return [
                    'success' => false,
                    'message' => 'No road route could be found between these locations.',
                ];
            }

            $formatted = [];
            foreach ($routes as $idx => $rt) {
                $meters = (float) ($rt['distanceMeters'] ?? 0);
                $durationSec = (int) rtrim((string) ($rt['duration'] ?? '0s'), 's');
                $encoded = (string) ($rt['polyline']['encodedPolyline'] ?? '');
                $coords = $encoded !== '' ? $this->decodePolyline($encoded) : [];

                $steps = [];
                foreach (($rt['legs'][0]['steps'] ?? []) as $st) {
                    $instr = trim((string) ($st['navigationInstruction']['instructions'] ?? ''));
                    if ($instr === '') {
                        continue;
                    }
                    $stMeters = (float) ($st['distanceMeters'] ?? 0);
                    $steps[] = [
                        'instruction'   => $instr,
                        'distance_text' => $this->formatDistance($stMeters),
                    ];
                }

                $formatted[] = [
                    'index'            => $idx,
                    'summary'          => !empty($rt['description']) ? $rt['description'] : ('Route ' . ($idx + 1)),
                    'distance_meters'  => $meters,
                    'distance_km'      => round($meters / 1000, 1),
                    'distance_text'    => $this->formatDistance($meters),
                    'duration_seconds' => $durationSec,
                    'duration_text'    => $this->formatDuration($durationSec),
                    'coordinates'      => $coords,
                    'steps'            => $steps,
                ];
            }

            return [
                'success'  => true,
                'provider' => 'google_routes',
                'routes'   => $formatted,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Unable to reach Google Routes service. Please try again.',
            ];
        }
    }

    private function fetchOsrmRoutes(float $oLat, float $oLng, float $dLat, float $dLng, string $mode): array
    {
        $profile = ($mode === 'WALK') ? 'foot' : 'driving';
        $url = sprintf(
            'https://router.project-osrm.org/route/v1/%s/%.6f,%.6f;%.6f,%.6f?overview=full&geometries=geojson&steps=true&alternatives=true',
            $profile,
            $oLng,
            $oLat,
            $dLng,
            $dLat
        );

        $client = \Config\Services::curlrequest(['timeout' => 12]);
        try {
            $res = $client->get($url, [
                'headers'     => ['User-Agent' => 'JointFactoryClinicNavigator/1.0'],
                'http_errors' => false,
            ]);
            if ($res->getStatusCode() !== 200) {
                return [
                    'success' => false,
                    'message' => 'Road routing service is temporarily unavailable. Please try again or open in Google Maps.',
                ];
            }

            $data = json_decode((string) $res->getBody(), true);
            if (($data['code'] ?? '') !== 'Ok' || empty($data['routes'])) {
                return [
                    'success' => false,
                    'message' => 'No drivable road route was found between the selected points.',
                ];
            }

            $formatted = [];
            foreach ($data['routes'] as $idx => $rt) {
                $meters = (float) ($rt['distance'] ?? 0);
                $durationSec = (int) round((float) ($rt['duration'] ?? 0));

                $coords = [];
                foreach (($rt['geometry']['coordinates'] ?? []) as $pt) {
                    if (isset($pt[0], $pt[1])) {
                        $coords[] = [(float) $pt[1], (float) $pt[0]];
                    }
                }

                $steps = [];
                $roadNames = [];
                foreach (($rt['legs'][0]['steps'] ?? []) as $st) {
                    $name = trim((string) ($st['name'] ?? ''));
                    $ref = trim((string) ($st['ref'] ?? ''));
                    $roadLabel = $ref !== '' && $name !== '' ? "{$ref} ({$name})" : ($ref !== '' ? $ref : $name);
                    if ($roadLabel !== '' && !in_array($roadLabel, $roadNames, true) && count($roadNames) < 3) {
                        $roadNames[] = $roadLabel;
                    }

                    $maneuver = $st['maneuver'] ?? [];
                    $instruction = $this->buildOsrmInstruction($maneuver, $roadLabel);
                    $stDist = (float) ($st['distance'] ?? 0);
                    if ($instruction !== '' && ($stDist > 0 || ($maneuver['type'] ?? '') === 'arrive')) {
                        $steps[] = [
                            'instruction'   => $instruction,
                            'distance_text' => $this->formatDistance($stDist),
                        ];
                    }
                }

                $summary = !empty($rt['legs'][0]['summary'])
                    ? (string) $rt['legs'][0]['summary']
                    : (!empty($roadNames) ? implode(' → ', $roadNames) : ('Road Route ' . ($idx + 1)));

                $formatted[] = [
                    'index'            => $idx,
                    'summary'          => $summary,
                    'distance_meters'  => $meters,
                    'distance_km'      => round($meters / 1000, 1),
                    'distance_text'    => $this->formatDistance($meters),
                    'duration_seconds' => $durationSec,
                    'duration_text'    => $this->formatDuration($durationSec),
                    'coordinates'      => $coords,
                    'steps'            => $steps,
                ];
            }

            return [
                'success'  => true,
                'provider' => 'osrm',
                'routes'   => $formatted,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Could not connect to road routing service. Please check internet connectivity or open in Google Maps.',
            ];
        }
    }

    private function fetchGoogleMatrix(float $oLat, float $oLng, array $clinics, string $mode, string $apiKey): array
    {
        $client = \Config\Services::curlrequest(['timeout' => 12]);
        $destinations = [];
        foreach ($clinics as $c) {
            $destinations[] = [
                'waypoint' => [
                    'location' => [
                        'latLng' => ['latitude' => (float) $c['latitude'], 'longitude' => (float) $c['longitude']],
                    ],
                ],
            ];
        }

        $body = [
            'origins' => [[
                'waypoint' => [
                    'location' => [
                        'latLng' => ['latitude' => $oLat, 'longitude' => $oLng],
                    ],
                ],
            ]],
            'destinations' => $destinations,
            'travelMode'   => $mode,
        ];
        if ($mode === 'DRIVE') {
            $body['routingPreference'] = 'TRAFFIC_AWARE';
        }

        try {
            $res = $client->post('https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix', [
                'headers' => [
                    'Content-Type'     => 'application/json',
                    'X-Goog-Api-Key'   => $apiKey,
                    'X-Goog-FieldMask' => 'originIndex,destinationIndex,duration,distanceMeters,condition',
                ],
                'json'        => $body,
                'http_errors' => false,
            ]);
            if ($res->getStatusCode() !== 200) {
                return [];
            }

            $rows = json_decode((string) $res->getBody(), true);
            if (!is_array($rows)) {
                return [];
            }

            $out = [];
            foreach ($rows as $row) {
                $dIdx = (int) ($row['destinationIndex'] ?? -1);
                if (!isset($clinics[$dIdx]) || ($row['condition'] ?? '') !== 'ROUTE_EXISTS') {
                    continue;
                }
                $meters = (float) ($row['distanceMeters'] ?? 0);
                $sec = (int) rtrim((string) ($row['duration'] ?? '0s'), 's');
                $out[(int) $clinics[$dIdx]['id']] = [
                    'distance_km'      => round($meters / 1000, 1),
                    'distance_text'    => $this->formatDistance($meters),
                    'duration_seconds' => $sec,
                    'duration_text'    => $this->formatDuration($sec),
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function fetchOsrmMatrix(float $oLat, float $oLng, array $clinics, string $mode): array
    {
        $profile = ($mode === 'WALK') ? 'foot' : 'driving';
        $coords = [sprintf('%.6f,%.6f', $oLng, $oLat)];
        $destIndexes = [];
        foreach ($clinics as $i => $c) {
            $coords[] = sprintf('%.6f,%.6f', (float) $c['longitude'], (float) $c['latitude']);
            $destIndexes[] = $i + 1;
        }

        $url = sprintf(
            'https://router.project-osrm.org/table/v1/%s/%s?sources=0&destinations=%s&annotations=distance,duration',
            $profile,
            implode(';', $coords),
            implode(';', $destIndexes)
        );

        $client = \Config\Services::curlrequest(['timeout' => 10]);
        try {
            $res = $client->get($url, [
                'headers'     => ['User-Agent' => 'JointFactoryClinicNavigator/1.0'],
                'http_errors' => false,
            ]);
            if ($res->getStatusCode() !== 200) {
                return [];
            }

            $data = json_decode((string) $res->getBody(), true);
            $distances = $data['distances'][0] ?? [];
            $durations = $data['durations'][0] ?? [];
            if (empty($distances) || empty($durations)) {
                return [];
            }

            $out = [];
            foreach ($clinics as $i => $c) {
                if (!isset($distances[$i], $durations[$i]) || $distances[$i] === null || $durations[$i] === null) {
                    continue;
                }
                $meters = (float) $distances[$i];
                $sec = (int) round((float) $durations[$i]);
                $out[(int) $c['id']] = [
                    'distance_km'      => round($meters / 1000, 1),
                    'distance_text'    => $this->formatDistance($meters),
                    'duration_seconds' => $sec,
                    'duration_text'    => $this->formatDuration($sec),
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function fetchNominatimPlaces(string $query): array
    {
        $client = \Config\Services::curlrequest(['timeout' => 6]);
        $url = 'https://nominatim.openstreetmap.org/search?format=json&countrycodes=in&limit=5&q=' . rawurlencode($query . ', Kerala');
        try {
            $res = $client->get($url, [
                'headers'     => ['User-Agent' => 'JointFactoryClinicNavigator/1.0 (https://jointfactory.org)'],
                'http_errors' => false,
            ]);
            if ($res->getStatusCode() !== 200) {
                return [];
            }

            $rows = json_decode((string) $res->getBody(), true);
            if (!is_array($rows)) {
                return [];
            }

            $out = [];
            foreach ($rows as $r) {
                if (empty($r['lat']) || empty($r['lon']) || empty($r['display_name'])) {
                    continue;
                }
                $parts = array_map('trim', explode(',', (string) $r['display_name']));
                $title = $parts[0] ?? $r['display_name'];
                $subtitle = implode(', ', array_slice($parts, 1, 2));
                $out[] = [
                    'source'   => 'nominatim',
                    'id'       => null,
                    'name'     => $title,
                    'subtitle' => $subtitle,
                    'category' => 'place',
                    'lat'      => (float) $r['lat'],
                    'lng'      => (float) $r['lon'],
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function buildOsrmInstruction(array $maneuver, string $roadLabel): string
    {
        $type = $maneuver['type'] ?? '';
        $mod = trim((string) ($maneuver['modifier'] ?? ''));
        $roadSuffix = $roadLabel !== '' ? ' onto ' . $roadLabel : '';

        switch ($type) {
            case 'depart':
                return 'Head ' . ($mod !== '' ? $mod : 'forward') . ($roadLabel !== '' ? ' on ' . $roadLabel : '');
            case 'arrive':
                return 'Arrive at your destination clinic';
            case 'roundabout':
            case 'rotary':
                $exit = (int) ($maneuver['exit'] ?? 1);
                return 'At the roundabout, take exit ' . $exit . $roadSuffix;
            case 'turn':
            case 'end of road':
                return 'Turn ' . ($mod !== '' ? $mod : '') . $roadSuffix;
            case 'merge':
                return 'Merge ' . ($mod !== '' ? $mod : '') . $roadSuffix;
            case 'fork':
                return 'Keep ' . ($mod !== '' ? $mod : 'straight') . ' at the fork' . $roadSuffix;
            case 'continue':
            case 'new name':
                return 'Continue' . ($mod !== '' && $mod !== 'straight' ? ' ' . $mod : '') . $roadSuffix;
            default:
                return ucfirst($type !== '' ? $type : 'Proceed') . ($mod !== '' ? ' ' . $mod : '') . $roadSuffix;
        }
    }

    private function decodePolyline(string $encoded): array
    {
        $points = [];
        $index = 0;
        $len = strlen($encoded);
        $lat = 0;
        $lng = 0;

        while ($index < $len) {
            $b = 0;
            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlat = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lat += $dlat;

            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlng = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lng += $dlng;

            $points[] = [$lat * 1e-5, $lng * 1e-5];
        }

        return $points;
    }

    private function formatDistance(float $meters): string
    {
        if ($meters < 1000) {
            return round($meters) . ' m';
        }
        return number_format($meters / 1000, 1) . ' km';
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return '1 min';
        }
        $totalMins = (int) round($seconds / 60);
        $hours = intdiv($totalMins, 60);
        $mins = $totalMins % 60;
        if ($hours === 0) {
            return $mins . ' min';
        }
        return $hours . ' h ' . $mins . ' min';
    }

    private function isValidCoord($val, float $min, float $max): bool
    {
        if ($val === null || $val === '' || !is_numeric($val)) {
            return false;
        }
        $num = (float) $val;
        return $num >= $min && $num <= $max;
    }
}
