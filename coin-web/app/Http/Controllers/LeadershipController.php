<?php

namespace App\Http\Controllers;

use App\Support\Leadership;

class LeadershipController extends Controller
{
    public function index()
    {
        $members = Leadership::all();

        return view('leadership.index', [
            'members' => $members,
            'teamTranslations' => Leadership::translations($members),
        ]);
    }

    public function show(string $slug)
    {
        $member = Leadership::find($slug);
        abort_if($member === null, 404);

        $members = Leadership::all();
        $number = array_search($slug, array_column($members, 'slug'), true) + 1;
        $others = array_values(array_filter($members, fn ($m) => $m['slug'] !== $slug));

        return view('leadership.show', [
            'member' => $member,
            'number' => $number,
            'others' => $others,
            'teamTranslations' => Leadership::translations($members),
        ]);
    }
}
