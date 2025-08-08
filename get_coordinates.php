<?php
function getCoordinatesFromAddress($address) {
    $apiKey = '963e8676cbbc48ae8d881c2af01b2ed8'; // 

    $url = "https://api.opencagedata.com/geocode/v1/json?q=" . urlencode($address) . "&key=$apiKey";

    $response = file_get_contents($url);
    $data = json_decode($response, true);

    if (!empty($data['results'][0]['geometry'])) {
        return [
            'lat' => $data['results'][0]['geometry']['lat'],
            'lng' => $data['results'][0]['geometry']['lng']
        ];
    } else {
        return false;
    }
}
