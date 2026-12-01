<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')->update(['status' => 'INACTIVE']);
        DB::table('service_categories')->update(['is_active' => false]);

        $packages = [
            ['category' => 'Định hướng & Khủng hoảng giới trẻ', 'category_description' => 'Tham vấn 1-1 cho người trẻ.', 'name' => 'Tư vấn Định hướng & Khủng hoảng Giới trẻ', 'description' => 'Không gian tham vấn 1-1 an toàn cho người trẻ trong học tập, nghề nghiệp, các mối quan hệ và khủng hoảng tuổi 20.', 'introduction' => 'Gói dịch vụ giúp người trẻ từ 18 đến 25 tuổi tháo gỡ áp lực học tập, định hướng nghề nghiệp, áp lực đồng lứa và tìm lại sự vững vàng nội tại.', 'target_audience' => 'Sinh viên, người trẻ mới đi làm hoặc đang trải qua khủng hoảng tuổi 20.', 'duration_minutes' => 60, 'image_url' => '/images/services/service-1.png'],
            ['category' => 'Tiền hôn nhân & Gia đình', 'category_description' => 'Đối thoại trung lập cho cặp đôi và gia đình.', 'name' => 'Tham vấn Tiền hôn nhân & Gia đình', 'description' => 'Không gian đối thoại trung lập giúp cặp đôi chuẩn bị kết hôn hoặc vợ chồng trẻ thấu hiểu kỳ vọng và xây dựng nền tảng gia đình.', 'introduction' => 'Gói dịch vụ hỗ trợ các chủ đề hệ giá trị, tài chính, trách nhiệm, giao tiếp với gia đình hai bên và chuẩn bị tâm lý làm cha mẹ.', 'target_audience' => 'Cặp đôi chuẩn bị kết hôn, vợ chồng trẻ hoặc cặp đôi thường xuyên tranh cãi lặp lại.', 'duration_minutes' => 60, 'image_url' => '/images/services/service-2.png'],
            ['category' => 'Sức khỏe tinh thần phụ nữ', 'category_description' => 'Đồng hành tâm lý cho phụ nữ mang thai và sau sinh.', 'name' => 'Đồng hành & Trị liệu Tâm lý Phụ nữ Sau sinh', 'description' => 'Đồng hành tại nhà cho phụ nữ mang thai và sau sinh đang lo âu, mất ngủ, kiệt sức hoặc có nguy cơ trầm cảm sau sinh.', 'introduction' => 'Gói dịch vụ giúp người mẹ được lắng nghe tại nhà, tầm soát sớm nguy cơ và từng bước phục hồi cân bằng cảm xúc.', 'target_audience' => 'Phụ nữ mang thai, phụ nữ sau sinh trong 12 tháng đầu và người muốn tầm soát sớm nguy cơ trầm cảm sau sinh.', 'duration_minutes' => 60, 'image_url' => '/images/services/service-3.png'],
            ['category' => 'Tư vấn ẩn danh', 'category_description' => 'Phiên tham vấn ngắn, riêng tư bằng biệt danh.', 'name' => 'Tư vấn Ẩn danh (Anonymous Care)', 'description' => 'Phiên micro-session 30 phút qua Voice hoặc Chat bảo mật, bắt đầu bằng biệt danh và không cần bật camera.', 'introduction' => 'Dịch vụ dành cho người ngại định kiến, chưa sẵn sàng chia sẻ danh tính hoặc cần được lắng nghe nhanh trong ngày.', 'target_audience' => 'Người muốn giữ kín việc tìm kiếm hỗ trợ tâm lý hoặc lần đầu tiếp cận tham vấn.', 'duration_minutes' => 30, 'image_url' => '/images/services/service-4.png'],
            ['category' => 'Chăm sóc tinh thần tổ chức', 'category_description' => 'Giải pháp chăm sóc sức khỏe tinh thần cho trường học và doanh nghiệp.', 'name' => 'Gói Chăm sóc Tinh thần Doanh nghiệp / Trường học (B2B2C)', 'description' => 'Giải pháp phúc lợi tinh thần theo tháng hoặc năm cho trường đại học, câu lạc bộ sinh viên và doanh nghiệp vừa và nhỏ.', 'introduction' => 'Gói B2B2C giúp tổ chức triển khai chăm sóc sức khỏe tinh thần cho tập thể, bảo đảm ẩn danh và cung cấp báo cáo tổng quan đã mã hóa.', 'target_audience' => 'Trường học, câu lạc bộ sinh viên, doanh nghiệp SMEs và tổ chức cộng đồng.', 'duration_minutes' => 60, 'image_url' => '/images/services/service-5.png'],
        ];

        foreach ($packages as $index => $package) {
            DB::table('service_categories')->updateOrInsert(
                ['name' => $package['category']],
                ['description' => $package['category_description'], 'display_order' => $index + 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
            $categoryId = DB::table('service_categories')->where('name', $package['category'])->value('id');
            DB::table('services')->updateOrInsert(
                ['name' => $package['name']],
                [
                    'category_id' => $categoryId,
                    'description' => $package['description'],
                    'introduction' => $package['introduction'],
                    'target_audience' => $package['target_audience'],
                    'image_url' => $package['image_url'],
                    'duration_minutes' => $package['duration_minutes'],
                    'buffer_minutes' => 10,
                    'price' => null,
                    'status' => 'ACTIVE',
                    'display_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $serviceIds = DB::table('services')->whereIn('name', array_column($packages, 'name'))->pluck('id');
        $specialistIds = DB::table('specialist_profiles')->where('status', 'ACTIVE')->pluck('id');
        foreach ($specialistIds as $specialistId) {
            foreach ($serviceIds as $serviceId) {
                DB::table('specialist_services')->updateOrInsert(
                    ['specialist_profile_id' => $specialistId, 'service_id' => $serviceId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        DB::table('services')->whereIn('name', [
            'Tư vấn Định hướng & Khủng hoảng Giới trẻ',
            'Tham vấn Tiền hôn nhân & Gia đình',
            'Đồng hành & Trị liệu Tâm lý Phụ nữ Sau sinh',
            'Tư vấn Ẩn danh (Anonymous Care)',
            'Gói Chăm sóc Tinh thần Doanh nghiệp / Trường học (B2B2C)',
        ])->update(['status' => 'INACTIVE']);
    }
};
