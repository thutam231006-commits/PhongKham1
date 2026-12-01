<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $category = trim((string) $request->input('category', ''));
        $sort = trim((string) $request->input('sort', 'default'));
        try {
            $query = Service::query()->where('status', 'ACTIVE')->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('is_active', true))->with('category');

            if ($search !== '') {
                $query->where(fn ($builder) => $builder->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
            }
            if ($category !== '') {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->whereKey($category)->orWhere('name', $category));
            }
            match ($sort) {
                'price_asc' => $query->orderBy('price'),
                'price_desc' => $query->orderByDesc('price'),
                'duration_desc' => $query->orderByDesc('duration_minutes'),
                'name_asc' => $query->orderBy('name'),
                default => $query->orderBy('display_order'),
            };

            $services = $query->paginate(20)->withQueryString();
            $categories = ServiceCategory::query()->where('is_active', true)->orderBy('display_order')->get();
        } catch (\Throwable) {
            $fallback = $this->fallbackServices();

            if ($search !== '') {
                $fallback = $fallback->filter(fn (Service $service): bool => str_contains(mb_strtolower($service->name.' '.$service->description), mb_strtolower($search)))->values();
            }

            if ($category !== '') {
                $fallback = $fallback->filter(fn (Service $service): bool => (string) $service->category->name === $category || (string) $service->category->id === $category)->values();
            }

            if ($sort === 'name_asc') {
                $fallback = $fallback->sortBy('name')->values();
            } elseif ($sort === 'duration_desc') {
                $fallback = $fallback->sortByDesc('duration_minutes')->values();
            }

            $services = new LengthAwarePaginator($fallback, $fallback->count(), 20, 1, ['path' => $request->url(), 'query' => $request->query()]);
            $categories = $fallback->map(fn (Service $service): object => (object) ['id' => $service->display_order, 'name' => $service->category->name])->unique('name')->values();
        }

        return view('public.services', compact('services', 'categories', 'search', 'category', 'sort'));
    }

    /**
     * Show a package without letting implicit route binding fail before the
     * controller can provide the bundled fallback when PostgreSQL is offline.
     */
    public function show(string $service): View
    {
        try {
            $serviceModel = Service::query()->with('category')->findOrFail((int) $service);
            abort_unless($serviceModel->status === 'ACTIVE' && $serviceModel->category?->is_active, 404);
            $serviceModel->load(['category', 'specialists' => fn ($query) => $query->where('status', 'ACTIVE')->with('user')]);
            $relatedServices = Service::query()->where('status', 'ACTIVE')->where('category_id', $serviceModel->category_id)->whereKeyNot($serviceModel->id)->with('category')->orderBy('display_order')->limit(3)->get();
            $specialists = $serviceModel->specialists;
        } catch (\Throwable) {
            $serviceModel = $this->fallbackServices()->first(fn (Service $fallback): bool => $fallback->id === (int) $service || $fallback->display_order === ((int) $service - 16));

            abort_unless($serviceModel instanceof Service, 404);
            $relatedServices = $this->fallbackServices()->reject(fn (Service $fallback): bool => $fallback->id === $serviceModel->id)->take(3)->values();
            $specialists = collect();
        }

        return view('public.service-detail', ['service' => $serviceModel, 'specialists' => $specialists, 'relatedServices' => $relatedServices]);
    }

    /** @return Collection<int, Service> */
    private function fallbackServices(): Collection
    {
        $packages = [
            ['name' => 'Tư vấn Định hướng & Khủng hoảng Giới trẻ', 'category' => 'Định hướng & Khủng hoảng giới trẻ', 'description' => 'Không gian tham vấn 1-1 an toàn cho người trẻ trong học tập, nghề nghiệp, các mối quan hệ và khủng hoảng tuổi 20.', 'introduction' => 'Gói dịch vụ giúp người trẻ từ 18 đến 25 tuổi tháo gỡ áp lực học tập, định hướng nghề nghiệp, áp lực đồng lứa và tìm lại sự vững vàng nội tại.', 'target_audience' => 'Sinh viên, người trẻ mới đi làm hoặc đang trải qua khủng hoảng tuổi 20.', 'duration_minutes' => 60, 'image_url' => '/images/services/package-young-v2.png'],
            ['name' => 'Tham vấn Tiền hôn nhân & Gia đình', 'category' => 'Tiền hôn nhân & Gia đình', 'description' => 'Không gian đối thoại trung lập cho cặp đôi, vợ chồng trẻ và gia đình.', 'introduction' => 'Gói dịch vụ hỗ trợ các chủ đề hệ giá trị, tài chính, trách nhiệm, giao tiếp với gia đình hai bên và chuẩn bị tâm lý làm cha mẹ.', 'target_audience' => 'Cặp đôi chuẩn bị kết hôn, vợ chồng trẻ hoặc cặp đôi thường xuyên tranh cãi lặp lại.', 'duration_minutes' => 60, 'image_url' => '/images/services/package-family-v2.png'],
            ['name' => 'Đồng hành & Trị liệu Tâm lý Phụ nữ Sau sinh', 'category' => 'Sức khỏe tinh thần phụ nữ', 'description' => 'Đồng hành tại nhà cho phụ nữ mang thai và sau sinh đang lo âu, mất ngủ, kiệt sức hoặc có nguy cơ trầm cảm sau sinh.', 'introduction' => 'Gói dịch vụ giúp người mẹ được lắng nghe tại nhà, tầm soát sớm nguy cơ và từng bước phục hồi cân bằng cảm xúc.', 'target_audience' => 'Phụ nữ mang thai, phụ nữ sau sinh trong 12 tháng đầu và người muốn tầm soát sớm nguy cơ trầm cảm sau sinh.', 'duration_minutes' => 60, 'image_url' => '/images/services/package-postpartum-v2.png'],
            ['name' => 'Tư vấn Ẩn danh (Anonymous Care)', 'category' => 'Tư vấn ẩn danh', 'description' => 'Phiên micro-session 30 phút qua Voice hoặc Chat bảo mật, bắt đầu bằng biệt danh và không cần bật camera.', 'introduction' => 'Dịch vụ dành cho người ngại định kiến, chưa sẵn sàng chia sẻ danh tính hoặc cần được lắng nghe nhanh trong ngày.', 'target_audience' => 'Người muốn giữ kín việc tìm kiếm hỗ trợ tâm lý hoặc lần đầu tiếp cận tham vấn.', 'duration_minutes' => 30, 'image_url' => '/images/services/package-anonymous-v2.png'],
            ['name' => 'Gói Chăm sóc Tinh thần Doanh nghiệp / Trường học (B2B2C)', 'category' => 'Chăm sóc tinh thần tổ chức', 'description' => 'Giải pháp phúc lợi tinh thần theo tháng hoặc năm cho trường đại học, câu lạc bộ sinh viên và doanh nghiệp vừa và nhỏ.', 'introduction' => 'Gói B2B2C giúp tổ chức triển khai chăm sóc sức khỏe tinh thần cho tập thể, bảo đảm ẩn danh và cung cấp báo cáo tổng quan đã mã hóa.', 'target_audience' => 'Trường học, câu lạc bộ sinh viên, doanh nghiệp SMEs và tổ chức cộng đồng.', 'duration_minutes' => 60, 'image_url' => '/images/services/package-organization-v2.png'],
        ];

        return collect($packages)->values()->map(function (array $package, int $index): Service {
            $model = new Service($package);
            $model->id = $index + 1;
            $model->display_order = $index + 1;
            $model->status = 'ACTIVE';
            $model->setRelation('category', (object) ['id' => $index + 1, 'name' => $package['category'], 'is_active' => true]);
            $model->setRelation('specialists', collect());

            return $model;
        });
    }
}
