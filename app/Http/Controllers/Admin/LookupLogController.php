<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LookupLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LookupLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $found = $request->query('found', '');

        $logs = LookupLog::query()
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('ip', 'like', $like)->orWhere('address', 'like', $like);
            })
            ->when($found === '1' || $found === '0', function ($q) use ($found) {
                $q->where('found', $found === '1');
            })
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin.lookup-logs', compact('logs', 'search', 'found'));
    }
}

