<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// Kiem thu tim kiem lop hoc phan (SRS Bai 3, CS01–CS03)
// Luu y: chuoi co dau trong assert la chu hien tren giao dien, khong duoc doi
class SectionSearchTest extends TestCase
{
    // Moi du lieu them/sua trong test duoc hoan tac sau moi test
    use DatabaseTransactions;

    private const TEN_HOC_KY = 'Hoc ky 2 nam hoc 2026–2027';

    private User $nguoiDung;

    protected function setUp(): void
    {
        parent::setUp();

        Term::query()->update(['is_active' => false]);
        $hocKy = $this->taoHocKy('HK2-2026-KT', self::TEN_HOC_KY, true);
        $hocKyCu = $this->taoHocKy('HK1-2025-KT', 'Hoc ky 1 nam hoc 2025–2026', false);

        $this->nguoiDung = $this->taoSinhVien(1)->user;

        $huongDoiTuong = Course::forceCreate(['code' => 'LTHDT', 'name' => 'Lap trinh huong doi tuong', 'credits' => 3]);
        $web = Course::forceCreate(['code' => 'LTW', 'name' => 'Lap trinh web', 'credits' => 2]);
        $coSoLapTrinh = Course::forceCreate(['code' => 'CSLT', 'name' => 'Co so lap trinh', 'credits' => 4]);
        $coSoDuLieu = Course::forceCreate(['code' => 'CSDL', 'name' => 'Co so du lieu', 'credits' => 3]);

        $lopConCho = $this->taoLop('LHP-001', $huongDoiTuong, $hocKy, 2);
        $lopDay = $this->taoLop('LHP-002', $web, $hocKy, 1);
        $this->taoLop('LHP-003', $coSoLapTrinh, $hocKy, 5, 'draft');
        $this->taoLop('LHP-004', $coSoDuLieu, $hocKyCu, 5);

        $sinhVienKhac = $this->taoSinhVien(2);
        $this->dangKy($sinhVienKhac, $lopConCho, 'active');
        $this->dangKy($this->taoSinhVien(3), $lopConCho, 'cancelled');
        $this->dangKy($sinhVienKhac, $lopDay, 'active');
    }

    // TC01: ten hoc ky chi hien mot lan o tieu de
    public function test_tc01_ten_hoc_ky_chi_hien_mot_lan_o_tieu_de(): void
    {
        $html = $this->moTrang();

        $this->assertSame(1, substr_count($html, self::TEN_HOC_KY));
        $this->assertStringContainsString(self::TEN_HOC_KY, $this->xpath($html)->query('//h1')->item(0)->textContent);
    }

    // TC02: lop hien du thong tin
    public function test_tc02_lop_hien_du_thong_tin(): void
    {
        $o = $this->cacLop($this->moTrang())['LHP-001']['o'];

        foreach (['LHP-001', 'LTHDT', 'Lap trinh huong doi tuong'] as $chu) {
            $this->assertStringContainsString($chu, $o[0]);
        }
        $this->assertStringContainsString('Thứ 3', $o[1]);
        $this->assertStringContainsString('08:00–10:00', $o[1]);
        $this->assertSame('3', $o[2]);
        $this->assertSame('1/2', $o[3]);
        $this->assertSame('Còn chỗ', $o[4]);
    }

    // TC03: khong hien lop chua cong bo va lop hoc ky khac
    public function test_tc03_khong_hien_lop_chua_cong_bo_va_lop_hoc_ky_khac(): void
    {
        $this->assertSame(['LHP-001', 'LHP-002'], $this->maLop($this->moTrang()));
    }

    // TC04: si so khong tinh dang ky da huy
    public function test_tc04_si_so_khong_tinh_dang_ky_da_huy(): void
    {
        $this->assertSame('1/2', $this->cacLop($this->moTrang())['LHP-001']['o'][3]);
    }

    // TC05: tim theo ma lop
    public function test_tc05_tim_theo_ma_lop(): void
    {
        $this->assertSame(['LHP-001'], $this->maLop($this->moTrang('LHP-001')));
    }

    // TC06: tim theo ma mon
    public function test_tc06_tim_theo_ma_mon(): void
    {
        $this->assertSame(['LHP-002'], $this->maLop($this->moTrang('LTW')));
    }

    // TC07: tim theo ten mon
    public function test_tc07_tim_theo_ten_mon(): void
    {
        $this->assertSame(['LHP-001'], $this->maLop($this->moTrang('huong doi tuong')));
    }

    // TC08: tu khoa khong ton tai
    public function test_tc08_tu_khoa_khong_ton_tai(): void
    {
        $html = $this->moTrang('KHONGTONTAI');

        $this->assertSame([], $this->maLop($html));
        $this->assertStringContainsString('Không tìm thấy lớp phù hợp.', $html);
    }

    // TC09: xoa loc tra ve danh sach ban dau
    public function test_tc09_xoa_loc_tra_ve_danh_sach_ban_dau(): void
    {
        $banDau = $this->maLop($this->moTrang());
        $daLoc = $this->moTrang('LHP-001');
        $lienKet = $this->xpath($daLoc)->query('//a[normalize-space()="Xóa lọc"]')->item(0);

        $this->assertNotNull($lienKet);
        $sauKhiXoa = $this->get($lienKet->getAttribute('href'))->assertOk()->getContent();
        $this->assertSame($banDau, $this->maLop($sauKhiXoa));
    }

    // TC10: lop con mot cho bam duoc dang ky
    public function test_tc10_lop_con_mot_cho_bam_duoc_dang_ky(): void
    {
        $lop = $this->cacLop($this->moTrang())['LHP-001'];

        $this->assertSame('Còn chỗ', $lop['o'][4]);
        $this->assertTrue($lop['coNut']);
        $this->assertFalse($lop['nutBiKhoa']);
    }

    // TC11: lop da day khong bam duoc dang ky
    public function test_tc11_lop_da_day_khong_bam_duoc_dang_ky(): void
    {
        $lop = $this->cacLop($this->moTrang())['LHP-002'];

        $this->assertSame('1/1', $lop['o'][3]);
        $this->assertSame('Đã đầy', $lop['o'][4]);
        $this->assertTrue($lop['coNut']);
        $this->assertTrue($lop['nutBiKhoa']);
    }

    // ----- Ham ho tro -----

    private function moTrang(?string $tuKhoa = null): string
    {
        $duongDan = '/sections'.($tuKhoa === null ? '' : '?'.http_build_query(['q' => $tuKhoa]));

        return $this->actingAs($this->nguoiDung)->get($duongDan)->assertOk()->getContent();
    }

    private function xpath(string $html): DOMXPath
    {
        $taiLieu = new DOMDocument;
        @$taiLieu->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($taiLieu);
    }

    private function cacLop(string $html): array
    {
        $xpath = $this->xpath($html);
        $ketQua = [];

        foreach ($xpath->query('//table/tbody/tr') as $dong) {
            $ma = $xpath->query('.//span[@class="course-code"]', $dong)->item(0);
            if ($ma === null) {
                continue;
            }

            $o = [];
            foreach ($xpath->query('./td', $dong) as $cot) {
                $o[] = trim($cot->textContent);
            }
            $nut = $xpath->query('.//button', $dong)->item(0);

            $ketQua[trim($ma->textContent)] = [
                'o' => $o,
                'coNut' => $nut !== null,
                'nutBiKhoa' => $nut !== null && $nut->hasAttribute('disabled'),
            ];
        }

        return $ketQua;
    }

    private function maLop(string $html): array
    {
        return array_keys($this->cacLop($html));
    }

    private function taoHocKy(string $ma, string $ten, bool $dangHoatDong): Term
    {
        return Term::forceCreate([
            'code' => $ma, 'name' => $ten, 'is_active' => $dangHoatDong,
            'open_at' => now()->subDay(), 'close_at' => now()->addMonth(),
            'cancel_deadline' => now()->addMonth(),
        ]);
    }

    private function taoSinhVien(int $so): Student
    {
        $ma = "kiemthu0{$so}";
        $email = "{$ma}@stl.test";
        $user = User::forceCreate([
            'name' => ['Nguyen Van Binh', 'Tran Thi Mai', 'Le Minh Khoa'][$so - 1], 'username' => $ma, 'email' => $email,
            'password' => 'Lab@12345', 'role' => 'student',
        ]);

        return Student::forceCreate([
            'user_id' => $user->id, 'student_code' => strtoupper($ma),
            'full_name' => $user->name, 'department' => 'Cong nghe thong tin',
            'cohort' => 'K2023', 'email' => $email,
        ]);
    }

    private function taoLop(string $ma, Course $mon, Term $hocKy, int $siSo, string $trangThai = 'published'): CourseSection
    {
        return CourseSection::forceCreate([
            'section_code' => $ma, 'course_id' => $mon->id, 'term_id' => $hocKy->id,
            'capacity' => $siSo, 'weekday' => 2, 'start_time' => '08:00',
            'end_time' => '10:00', 'room' => 'A101', 'status' => $trangThai,
        ]);
    }

    private function dangKy(Student $sinhVien, CourseSection $lop, string $trangThai): void
    {
        Registration::forceCreate([
            'student_id' => $sinhVien->id, 'section_id' => $lop->id, 'status' => $trangThai,
        ]);
    }
}
