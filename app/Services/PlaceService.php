<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PlaceService
{
    /**
     * Get nearby places between two lat/lng points
     */
    public static function getNearbyPlaces($lat1, $lng1, $lat2, $lng2, $radius = 3000, $pageToken = null)
    {
        // Midpoint between two users
        $midLat = ($lat1 + $lat2) / 2;
        $midLng = ($lng1 + $lng2) / 2;

        $apiKey = env('GOOGLE_MAPS_API_KEY');
        $url = "https://maps.googleapis.com/maps/api/place/nearbysearch/json";

        $params = [
            'location' => "{$midLat},{$midLng}",
            'radius'   => $radius,
            'key'      => $apiKey,
        ];

        if ($pageToken) {
            $params['pagetoken'] = $pageToken;
        }

        $response = Http::get($url, $params);

        return $response->json();
    }

    /**
     * Generate photo URL from Google photo_reference
     */
    public static function getPhotoUrl($photoReference, $maxWidth = 400)
    {
        $apiKey = env('GOOGLE_MAPS_API_KEY');
        return "https://maps.googleapis.com/maps/api/place/photo?maxwidth={$maxWidth}&photoreference={$photoReference}&key={$apiKey}";
    }
}
