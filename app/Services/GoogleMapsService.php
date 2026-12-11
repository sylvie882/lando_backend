<?php

namespace App\Services;

use GoogleMaps\GoogleMaps;
use Illuminate\Support\Facades\Cache;

class GoogleMapsService
{
    protected $maps;

    public function __construct()
    {
        $this->maps = new GoogleMaps(config('services.google.maps_api_key'));
    }

    public function geocodeAddress($address)
    {
        $cacheKey = 'geocode_' . md5($address);
        
        return Cache::remember($cacheKey, 3600, function () use ($address) {
            $response = $this->maps->load('geocoding')
                ->setParam(['address' => $address])
                ->get();
            
            if ($response['status'] == 'OK') {
                $result = $response['results'][0];
                return [
                    'formatted_address' => $result['formatted_address'],
                    'latitude' => $result['geometry']['location']['lat'],
                    'longitude' => $result['geometry']['location']['lng'],
                    'place_id' => $result['place_id']
                ];
            }
            
            return null;
        });
    }

    public function calculateDistance($origin, $destination)
    {
        $cacheKey = 'distance_' . md5($origin . $destination);
        
        return Cache::remember($cacheKey, 300, function () use ($origin, $destination) {
            $response = $this->maps->load('distancematrix')
                ->setParam([
                    'origins' => $origin,
                    'destinations' => $destination,
                    'mode' => 'driving',
                    'units' => 'metric'
                ])
                ->get();
            
            if ($response['status'] == 'OK') {
                $element = $response['rows'][0]['elements'][0];
                
                if ($element['status'] == 'OK') {
                    return [
                        'distance' => $element['distance']['text'],
                        'distance_meters' => $element['distance']['value'],
                        'duration' => $element['duration']['text'],
                        'duration_seconds' => $element['duration']['value']
                    ];
                }
            }
            
            return null;
        });
    }

    public function getDirections($origin, $destination, $waypoints = [])
    {
        $cacheKey = 'directions_' . md5($origin . $destination . implode(',', $waypoints));
        
        return Cache::remember($cacheKey, 300, function () use ($origin, $destination, $waypoints) {
            $params = [
                'origin' => $origin,
                'destination' => $destination,
                'mode' => 'driving',
                'optimize' => true
            ];
            
            if (!empty($waypoints)) {
                $params['waypoints'] = 'optimize:true|' . implode('|', $waypoints);
            }
            
            $response = $this->maps->load('directions')
                ->setParam($params)
                ->get();
            
            if ($response['status'] == 'OK') {
                $route = $response['routes'][0];
                
                $result = [
                    'distance' => $route['legs'][0]['distance']['text'],
                    'duration' => $route['legs'][0]['duration']['text'],
                    'polyline' => $route['overview_polyline']['points'],
                    'bounds' => $route['bounds'],
                    'waypoint_order' => $route['waypoint_order'] ?? [],
                    'legs' => []
                ];
                
                foreach ($route['legs'] as $leg) {
                    $result['legs'][] = [
                        'start_address' => $leg['start_address'],
                        'end_address' => $leg['end_address'],
                        'distance' => $leg['distance'],
                        'duration' => $leg['duration'],
                        'steps' => array_map(function ($step) {
                            return [
                                'instruction' => $step['html_instructions'],
                                'distance' => $step['distance']['text'],
                                'duration' => $step['duration']['text'],
                                'polyline' => $step['polyline']['points']
                            ];
                        }, $leg['steps'])
                    ];
                }
                
                return $result;
            }
            
            return null;
        });
    }

    public function optimizeDeliveryRoute($deliveries)
    {
        // Get coordinates for all delivery addresses
        $addresses = [];
        foreach ($deliveries as $delivery) {
            $geocode = $this->geocodeAddress($delivery->delivery_address);
            if ($geocode) {
                $addresses[] = [
                    'id' => $delivery->id,
                    'address' => $delivery->delivery_address,
                    'coordinates' => "{$geocode['latitude']},{$geocode['longitude']}"
                ];
            }
        }
        
        if (count($addresses) < 2) {
            return $addresses;
        }
        
        $origin = $addresses[0]['coordinates']; // Start from warehouse
        $destination = $addresses[0]['coordinates']; // Return to warehouse
        
        $waypoints = array_slice(array_column($addresses, 'coordinates'), 1);
        
        $directions = $this->getDirections($origin, $destination, $waypoints);
        
        if ($directions && isset($directions['waypoint_order'])) {
            $optimizedAddresses = [];
            $optimizedAddresses[] = $addresses[0]; // Warehouse
            
            foreach ($directions['waypoint_order'] as $index) {
                $optimizedAddresses[] = $addresses[$index + 1];
            }
            
            return [
                'optimized_route' => $optimizedAddresses,
                'directions' => $directions
            ];
        }
        
        return $addresses;
    }

    public function getPlaceDetails($placeId)
    {
        $cacheKey = 'place_' . $placeId;
        
        return Cache::remember($cacheKey, 86400, function () use ($placeId) {
            $response = $this->maps->load('placedetails')
                ->setParam(['place_id' => $placeId])
                ->get();
            
            if ($response['status'] == 'OK') {
                return $response['result'];
            }
            
            return null;
        });
    }
}