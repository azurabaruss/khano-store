<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    /** Kelompok status untuk tab di halaman Riwayat */
    private const GROUPS = [
        'success'   => ['paid', 'sending', 'delivered'],
        'pending'   => ['pending'],
        'cancelled' => ['expired', 'failed'],
    ];

    /** GET /api/me */
    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->toProfile()]);
    }

    /** PATCH /api/me — ubah nama */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:64',
        ]);

        $user = $request->user();
        $user->update(['name' => trim($data['name'])]);

        return response()->json(['user' => $user->toProfile()]);
    }

    /** GET /api/my/orders?status=all&q=&days=30&page=1 */
    public function orders(Request $request)
    {
        $data = $request->validate([
            'status' => 'nullable|in:all,success,pending,cancelled',
            'q'      => 'nullable|string|max:40',
            'days'   => 'nullable|integer|in:0,7,30,90',
            'page'   => 'nullable|integer|min:1',
        ]);

        $user   = $request->user();
        $status = $data['status'] ?? 'all';
        $q      = trim($data['q'] ?? '');
        $days   = (int) ($data['days'] ?? 30);

        // Pesanan pending yang waktunya habis -> tandai expired dulu
        Order::where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        // Query dasar: milik user ini + filter pencarian & periode
        $base = Order::where('user_id', $user->id)
            ->when($q !== '', function ($query) use ($q) {
                $invoice = ltrim($q, '#');
                $nominal = preg_replace('/\D/', '', $q);   // "Rp 72.500" -> "72500"
                $query->where(function ($w) use ($invoice, $nominal) {
                                        $w->whereRaw('UPPER(invoice) LIKE ?', ['%' . strtoupper($invoice) . '%']);
                    if ($nominal !== '') {
                        $w->orWhere('amount', (int) $nominal);
                    }
                });
            })
            ->when($days > 0, fn ($query) => $query->where('created_at', '>=', now()->subDays($days)));

        // Jumlah per tab
        $perStatus = (clone $base)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $counts = ['all' => (int) $perStatus->sum()];
        foreach (self::GROUPS as $key => $list) {
            $counts[$key] = (int) $perStatus->only($list)->sum();
        }

        // Daftar pesanan (10 per halaman)
        $page = (clone $base)
            ->when($status !== 'all', fn ($query) => $query->whereIn('status', self::GROUPS[$status]))
            ->latest()
            ->paginate(10);

        // Statistik sepanjang waktu (tanpa filter)
        $mine  = Order::where('user_id', $user->id);
        $lunas = (clone $mine)->whereIn('status', self::GROUPS['success']);
        $stats = [
            'totalOrders' => (clone $mine)->count(),
            'totalStars'  => (int) (clone $mine)->where('status', 'delivered')->sum('stars'),
            'totalSpent'  => (int) (clone $lunas)->sum('amount'),
            'paidCount'   => (clone $lunas)->count(),
        ];

        return response()->json([
            'data'   => collect($page->items())->map->toHistory()->values(),
            'meta'   => [
                'page'     => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'total'    => $page->total(),
                'from'     => $page->firstItem() ?? 0,
                'to'       => $page->lastItem() ?? 0,
            ],
            'counts' => $counts,
            'stats'  => $stats,
        ]);
    }
}