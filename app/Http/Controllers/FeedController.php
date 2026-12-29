<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedController extends Controller
{
    /**
     * Display the main feed.
     */
    public function index(Request $request): Response
    {
        $tab = $request->query('tab') === 'following' ? 'following' : 'foryou';

        return Inertia::render('Feed', [
            'tab' => $tab,
            'posts' => [],
        ]);
    }
}
