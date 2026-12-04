<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Coupons;
use App\Album\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CouponController extends ApiController
{
    public function index(Coupons $coupons): JsonResponse
    {
        return response()->json($coupons->forUser($this->me()['id']));
    }

    public function store(Request $request, Coupons $coupons): JsonResponse
    {
        $other = $this->other();

        abort_if($other === null, 422, 'There is nobody to give it to yet.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'emoji' => ['nullable', 'string', 'max:16'],
        ]);

        $coupons->create($this->me()['id'], $other['id'], $data['title'], $data['description'] ?? null, ($data['emoji'] ?? '') ?: '🎟️');
        $this->changed();

        return response()->json($coupons->forUser($this->me()['id']), 201);
    }

    public function scratch(Coupons $coupons, string $coupon): JsonResponse
    {
        $found = $this->usable($coupons, $coupon);
        $scratched = $coupons->scratch($found);

        if (empty($found['scratched_at'])) {
            $this->changed();
        }

        return response()->json($scratched);
    }

    public function redeem(Coupons $coupons, string $coupon): JsonResponse
    {
        $found = $this->usable($coupons, $coupon);

        abort_if(! empty($found['redeemed_at']), 409, 'Already redeemed ♥');

        $coupons->redeem($found);
        $this->changed();

        return response()->json($coupons->forUser($this->me()['id']));
    }

    public function destroy(Coupons $coupons, string $coupon): JsonResponse
    {
        $found = $coupons->find($coupon);

        abort_if($found === null, 404);
        abort_unless(Permissions::canDeleteCoupon($this->me(), $found), 403);

        $coupons->delete($coupon);
        $this->changed();

        return response()->json($coupons->forUser($this->me()['id']));
    }

    private function usable(Coupons $coupons, string $id): array
    {
        $found = $coupons->find($id);

        abort_if($found === null || ! Permissions::canUseCoupon($this->me(), $found), 404);

        return $found;
    }
}
