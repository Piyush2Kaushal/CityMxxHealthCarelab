<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CouponResource;
use App\Http\Resources\FaqResource;
use App\Http\Resources\GalleryImageResource;
use App\Http\Resources\LabTestResource;
use App\Http\Resources\PartnerResource;
use App\Http\Resources\SectionResource;
use App\Http\Resources\SpecialtyResource;
use App\Http\Resources\TestCategoryResource;
use App\Http\Resources\WorkingHourResource;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\LabTest;
use App\Models\MenuItem;
use App\Models\Partner;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Specialty;
use App\Models\TestCategory;
use App\Models\WorkingHour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Read-only endpoints consumed by the public React site.
 * Everything is cached — the public site should never feel the DB.
 * Cache is flushed automatically whenever the admin writes (see CacheService).
 */
class PublicContentController extends Controller
{
    private const TTL = 3600; // 1 hour

    /**
     * GET /api/site
     * One call that boots the entire site: settings, menus, socials, sections.
     * Saves the frontend four round-trips on first paint.
     */
    public function bootstrap(): JsonResponse
    {
        $data = Cache::remember('public.bootstrap', self::TTL, function () {
            return [
                'settings' => collect(Setting::public()->get())
                    ->mapWithKeys(fn ($s) => [$s->key => $s->typed_value]),

                'menus' => [
                    'header' => MenuItem::active()->location('header')->ordered()
                        ->get(['id', 'label', 'url', 'open_in_new_tab'])
                        ->map(fn ($m) => [
                            'label'  => $m->label,
                            'to'     => $m->url,
                            'newTab' => (bool) $m->open_in_new_tab,
                        ]),
                    'footer' => MenuItem::active()->location('footer')->ordered()
                        ->get(['id', 'label', 'url', 'open_in_new_tab'])
                        ->map(fn ($m) => [
                            'label'  => $m->label,
                            'href'   => $m->url,
                            'newTab' => (bool) $m->open_in_new_tab,
                        ]),
                ],

                'socials' => SocialLink::active()->ordered()
                    ->get(['platform', 'icon', 'url'])
                    ->map(fn ($s) => [
                        'platform' => $s->platform,
                        'icon'     => $s->icon,
                        'href'     => $s->url,
                    ]),

                'workingHours' => WorkingHourResource::collection(
                    WorkingHour::active()->ordered()->get()
                ),
            ];
        });

        return $this->success($data, 'Site data retrieved.');
    }

    /**
     * GET /api/pages/{page}
     * All sections + their items for one page (home|about|service|contact).
     */
    public function page(string $page): JsonResponse
    {
        abort_unless(
            in_array($page, ['home', 'about', 'service', 'contact', 'global'], true),
            404,
            'Unknown page.'
        );

        $sections = Cache::remember("public.page.{$page}", self::TTL, function () use ($page) {
            return Section::with(['media', 'activeItems.media'])
                ->forPage($page)
                ->active()
                ->orderBy('sort_order')
                ->get()
                ->keyBy('key');
        });

        return $this->success(
            collect($sections)->map(fn ($s) => new SectionResource($s)),
            'Page content retrieved.'
        );
    }

    /**
     * GET /api/tests
     * Optional: ?category=blood-test&search=cbc&popular=1
     * Returns the flat list, matching the existing `labTests` array shape.
     */
    public function tests(Request $request): JsonResponse
    {
        $request->validate([
            'category' => ['nullable', 'string', 'max:140'],
            'search'   => ['nullable', 'string', 'max:120'],
            'popular'  => ['nullable', 'boolean'],
        ]);

        // Only cache the unfiltered list — filtered variants are cheap enough
        // and caching every permutation would just churn the store.
        $isPlain = ! $request->hasAny(['category', 'search', 'popular']);

        $build = fn () => LabTest::with(['category:id,name,slug', 'media'])
            ->active()
            ->whereHas('category', fn ($c) => $c->where('is_active', true))
            ->inCategory($request->query('category'))
            ->search($request->query('search'))
            ->when($request->boolean('popular'), fn ($q) => $q->popular())
            ->orderBy('sort_order')
            ->get();

        $tests = $isPlain
            ? Cache::remember('public.tests.all', self::TTL, $build)
            : $build();

        return $this->success(
            LabTestResource::collection($tests),
            'Tests retrieved.'
        );
    }

    /** GET /api/tests/{slug} */
    public function test(string $slug): JsonResponse
    {
        $test = LabTest::with(['category:id,name,slug', 'media'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->success(new LabTestResource($test), 'Test retrieved.');
    }

    /** GET /api/categories — includes the active tests nested, in display order. */
    public function categories(): JsonResponse
    {
        $categories = Cache::remember('public.categories', self::TTL, function () {
            return TestCategory::with(['activeLabTests.media', 'activeLabTests.category:id,name'])
                ->active()
                ->withCount('labTests')
                ->orderBy('sort_order')
                ->get();
        });

        return $this->success(
            TestCategoryResource::collection($categories),
            'Categories retrieved.'
        );
    }

    /** GET /api/specialties */
    public function specialties(): JsonResponse
    {
        $items = Cache::remember('public.specialties', self::TTL, fn () =>
            Specialty::with('media')->active()->ordered()->get()
        );

        return $this->success(SpecialtyResource::collection($items), 'Specialties retrieved.');
    }

    /** GET /api/gallery */
    public function gallery(): JsonResponse
    {
        $items = Cache::remember('public.gallery', self::TTL, fn () =>
            GalleryImage::with('media')->active()->ordered()->get()
        );

        return $this->success(GalleryImageResource::collection($items), 'Gallery retrieved.');
    }

    /** GET /api/partners?placement=home|about */
    public function partners(Request $request): JsonResponse
    {
        $placement = $request->query('placement');

        $items = Partner::with('media')
            ->active()
            ->when($placement === 'home', fn ($q) => $q->onHome())
            ->when($placement === 'about', fn ($q) => $q->onAbout())
            ->ordered()
            ->get();

        return $this->success(PartnerResource::collection($items), 'Partners retrieved.');
    }

    /** GET /api/faqs?page=about */
    public function faqs(Request $request): JsonResponse
    {
        $page = $request->query('page', 'about');

        $items = Cache::remember("public.faqs.{$page}", self::TTL, fn () =>
            Faq::active()->forPage($page)->ordered()->get()
        );

        return $this->success(FaqResource::collection($items), 'FAQs retrieved.');
    }

    /** GET /api/coupons — only ones a customer can actually redeem today. */
    public function coupons(): JsonResponse
    {
        $items = Cache::remember('public.coupons', 900, fn () =>
            Coupon::redeemable()->ordered()->get()
        );

        return $this->success(CouponResource::collection($items), 'Coupons retrieved.');
    }

    /** GET /api/working-hours */
    public function workingHours(): JsonResponse
    {
        $items = Cache::remember('public.working_hours', self::TTL, fn () =>
            WorkingHour::active()->ordered()->get()
        );

        return $this->success(WorkingHourResource::collection($items), 'Working hours retrieved.');
    }
}
