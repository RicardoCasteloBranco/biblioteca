<?php

namespace App\Http\Controllers;

use App\Services\OwnCloudService;
use Illuminate\Http\Request;

class ResearchWorksController extends Controller
{
    public function index(Request $request, OwnCloudService $service)
    {
        $query = trim((string) $request->get('q', ''));
        $folder = (string) $request->get('folder', 'Documents');

        $results = $service->search($query, $folder);

        return view('research.works', [
            'query' => $query,
            'folder' => $folder,
            'results' => $results,
        ]);
    }
}
