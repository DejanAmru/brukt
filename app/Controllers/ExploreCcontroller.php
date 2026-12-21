<?php

namespace App\Controllers;

use App\Models\ItemModel;

class ExploreController extends BaseController
{
    private const ALLOWED_RADII = [2, 5, 10, 25];

    public function index(): string
    {
        $itemModel = new ItemModel();

        $rawLat  = $this->request->getGet('lat');
        $rawLng  = $this->request->getGet('lng');
        $userLat = null;
        $userLng = null;

        if (
            $rawLat !== null && $rawLat !== ''
            && $rawLng !== null && $rawLng !== ''
            && is_numeric($rawLat) && is_numeric($rawLng)
        ) {
            $latCandidate = (float) $rawLat;
            $lngCandidate = (float) $rawLng;

            if ($latCandidate >= -90 && $latCandidate <= 90 && $lngCandidate >= -180 && $lngCandidate <= 180) {
                $userLat = $latCandidate;
                $userLng = $lngCandidate;
            }
        }

        $hasLocation = $userLat !== null && $userLng !== null;
        $rawRadius   = (int) $this->request->getGet('radius');
        $radiusKm    = ($hasLocation && in_array($rawRadius, self::ALLOWED_RADII, true))
            ? $rawRadius
            : 0;

        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'type'     => (string) $this->request->getGet('type'),
            'category' => (string) $this->request->getGet('category'),
            'radius'   => $radiusKm,
            'lat'      => $hasLocation ? number_format($userLat, 6, '.', '') : '',
            'lng'      => $hasLocation ? number_format($userLng, 6, '.', '') : '',
        ];

        $items = $itemModel->getExploreItems($filters, $userLat, $userLng, $radiusKm);

        $mapItems = [];
        foreach ($items as $item) {
            $hasPhoto = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);

            $mapItems[] = [
                'id'              => (int) $item['id'],
                'title'           => (string) $item['title'],
                'type'            => (string) $item['type'],
                'category'        => (string) $item['category'],
                'condition_label' => (string) $item['condition_label'],
                'area_name'       => (string) $item['area_name'],
                'owner_name'      => (string) ($item['owner_name'] ?? 'Pengguna'),
                'lat'             => (float) $item['latitude'],
                'lng'             => (float) $item['longitude'],
                'distance_km'     => $item['distance_km'] !== null ? round((float) $item['distance_km'], 2) : null,
                'photo_url'       => $hasPhoto ? base_url($item['photo_path']) : null,
                'detail_url'      => base_url('barang/' . $item['id']),
            ];
        }

        return view('explore/index', [
            'title'       => 'Jelajahi Peta — Brukt',
            'items'       => $items,
            'mapItems'    => $mapItems,
            'filters'     => $filters,
            'hasLocation' => $hasLocation,
            'userLat'     => $userLat,
            'userLng'     => $userLng,
            'categories'  => ItemModel::CATEGORIES,
            'radii'       => self::ALLOWED_RADII,
        ]);
    }
}