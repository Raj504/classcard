<?php

namespace App\Http\Controllers;

use App\Models\FormOption;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserSearchController extends Controller
{
    
    public function index(Request $request, int $tenant)
    {
        $keyword = (string) $request->query('keyword', '');
        $pageSize = (int) min(max((int) $request->query('per_page', 50), 1), 200);
        $useCursor = (bool) $request->boolean('cursor', true);

        $cacheKey = sprintf('user_search:%d:%s:%s:%s', $tenant, $keyword, $pageSize, $useCursor ? ($request->query('cursor') ?? 'start') : ($request->query('page') ?? 1));

        $useTags = in_array(config('cache.default'), ['redis', 'memcached'], true) && method_exists(Cache::getStore(), 'tags');
        $cacheRepo = $useTags ? Cache::tags(['tenant:' . $tenant, 'user_search']) : Cache::store();
        return $cacheRepo->remember($cacheKey, now()->addMinutes(5), function () use ($tenant, $keyword, $pageSize, $useCursor, $request) {
            // First, find matching option IDs with a smaller scan set
            // $optionIdsSub = FormOption::query()
            //     ->where('tenant_id', $tenant)
            //     ->when($keyword !== '', function ($q) use ($keyword) {
            //         // LIKE with leading wildcard won't use BTREE, but index on tenant_id still scopes
            //         $q->where('label', 'like', "%{$keyword}%");
            //     })
            //     ->select('id');

            if ($keyword !== '') {
                $searchResults = FormOption::search($keyword)
                    ->where('tenant_id', $tenant)
                    ->take(500) // safety limit to avoid huge scans
                    ->get(['id']);

                $optionIdsSub = $searchResults->pluck('id');
            } else {
                $optionIdsSub = FormOption::query()
                    ->where('tenant_id', $tenant)
                    ->select('id');
            }

            // Semi-join with EXISTS avoids row explosion
            $query = User::query()
                ->where('tenant_id', $tenant)
                ->whereExists(function ($q) use ($tenant, $optionIdsSub) {
                    $q->from('form_data')
                        ->whereColumn('form_data.user_id', 'users.id')
                        ->where('form_data.tenant_id', $tenant)
                        ->whereIn('form_data.option_id', $optionIdsSub);
                })
                ->select(['id', 'name'])
                ->orderBy('id');

            if ($useCursor) {
                $paginator = $query->cursorPaginate(perPage: $pageSize, columns: ['*'], cursorName: 'cursor');
                $items = $paginator->items();
                $userIds = collect($items)->pluck('id');
                $labels = DB::table('form_data')
                    ->join('form_options', 'form_options.id', '=', 'form_data.option_id')
                    ->where('form_data.tenant_id', $tenant)
                    ->whereIn('form_data.user_id', $userIds)
                    ->whereIn('form_data.option_id', $optionIdsSub)
                    ->select('form_data.user_id', 'form_options.label')
                    ->get()
                    ->groupBy('user_id')
                    ->map(fn($rows) => $rows->pluck('label')->unique()->values());

                return response()->json([
                    'data' => collect($items)->map(fn($u) => [
                        'id' => $u->id,
                        'name' => $u->name,
                        'labels' => $labels->get($u->id, collect())->values(),
                    ])->values(),
                    'next_cursor' => $paginator->nextCursor()?->encode(),
                    'prev_cursor' => $paginator->previousCursor()?->encode(),
                ]);
            }

            $paginator = $query->paginate($pageSize);
            $userIds = collect($paginator->items())->pluck('id');
            $labels = DB::table('form_data')
                ->join('form_options', 'form_options.id', '=', 'form_data.option_id')
                ->where('form_data.tenant_id', $tenant)
                ->whereIn('form_data.user_id', $userIds)
                ->whereIn('form_data.option_id', $optionIdsSub)
                ->select('form_data.user_id', 'form_options.label')
                ->get()
                ->groupBy('user_id')
                ->map(fn($rows) => $rows->pluck('label')->unique()->values());

            $data = collect($paginator->items())->map(fn($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'labels' => $labels->get($u->id, collect())->values(),
            ]);

            return response()->json([
                'data' => $data,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ]);
        });
    }
}
