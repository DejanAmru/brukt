<?php

namespace App\Controllers;

use App\Models\ItemModel;

class Home extends BaseController
{
    public function index(): string
    {
        $itemModel = new ItemModel();

        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'type'     => (string) $this->request->getGet('type'),
            'category' => (string) $this->request->getGet('category'),
            'sort'     => (string) ($this->request->getGet('sort') ?: 'terbaru'),
        ];

        $items = $itemModel->getCatalog($filters, 10);

        return view('home/index', [
            'title'      => 'Beranda — Brukt',
            'items'      => $items,
            'pager'      => $itemModel->pager,
            'filters'    => $filters,
            'categories' => ItemModel::CATEGORIES,
        ]);
    }
}